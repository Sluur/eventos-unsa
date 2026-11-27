<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Disertante;
use App\Models\Evento;
use App\Models\Lugar;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SolapamientoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    private function usuario(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    private function evento(string $titulo): Evento
    {
        return Evento::where('titulo', $titulo)->firstOrFail();
    }

    private function datosEvento(Evento $referencia, array $cambios = []): array
    {
        return array_merge([
            'titulo' => 'Charla nueva',
            'descripcion' => 'Prueba',
            'fecha_inicio' => $referencia->fecha_inicio->format('Y-m-d\TH:i'),
            'duracion_minutos' => 120,
            'categoria_id' => Categoria::where('nombre', 'Charla')->value('id'),
            'lugar_id' => $referencia->lugar_id,
            'cupo' => 10,
            'estado' => 'publicado',
            'disertantes' => Disertante::where('email', 'cristian@eventos.test')->pluck('id')->all(),
        ], $cambios);
    }

    public function test_no_se_puede_usar_un_lugar_ocupado()
    {
        $git = $this->evento('Git y GitHub para trabajos en grupo');

        $this->actingAs($this->usuario('organizador@eventos.test'))
            ->post('/eventos', $this->datosEvento($git, [
                'fecha_inicio' => $git->fecha_inicio->copy()->addHour()->format('Y-m-d\TH:i'),
            ]))
            ->assertSessionHasErrors([
                'lugar_id' => 'El Aula 101 ya está ocupado por «Git y GitHub para trabajos en grupo» de 18:00 a 20:00.',
            ]);
    }

    public function test_no_se_puede_asignar_un_disertante_ocupado()
    {
        $git = $this->evento('Git y GitHub para trabajos en grupo');
        $diego = Disertante::where('email', 'diego@eventos.test')->firstOrFail();

        $this->actingAs($this->usuario('organizador@eventos.test'))
            ->post('/eventos', $this->datosEvento($git, [
                'lugar_id' => Lugar::where('nombre', 'Laboratorio de Informática 1')->value('id'),
                'disertantes' => [$diego->id],
            ]))
            ->assertSessionHasErrors([
                'disertantes' => "{$diego->nombre} {$diego->apellido} ya da «Git y GitHub para trabajos en grupo» en ese horario.",
            ]);
    }

    public function test_los_eventos_cancelados_no_bloquean()
    {
        $cancelado = $this->evento('Seguridad informática básica');

        $this->actingAs($this->usuario('organizador@eventos.test'))
            ->post('/eventos', $this->datosEvento($cancelado))
            ->assertSessionHasNoErrors();

        $this->assertTrue(Evento::where('titulo', 'Charla nueva')->exists());
    }

    public function test_editar_un_evento_no_choca_consigo_mismo()
    {
        $git = $this->evento('Git y GitHub para trabajos en grupo');

        $this->actingAs($this->usuario('organizador@eventos.test'))
            ->put("/eventos/{$git->id}", $this->datosEvento($git, [
                'titulo' => 'Git en equipo',
                'cupo' => $git->cupo,
                'disertantes' => $git->disertantes()->pluck('disertantes.id')->all(),
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame('Git en equipo', $git->fresh()->titulo);
    }

    public function test_si_uno_termina_cuando_empieza_el_otro_no_se_superponen()
    {
        $git = $this->evento('Git y GitHub para trabajos en grupo');

        $this->actingAs($this->usuario('organizador@eventos.test'))
            ->post('/eventos', $this->datosEvento($git, [
                'fecha_inicio' => $git->fecha_fin->format('Y-m-d\TH:i'),
            ]))
            ->assertSessionHasNoErrors();
    }

    public function test_la_duracion_define_el_fin()
    {
        $git = $this->evento('Git y GitHub para trabajos en grupo');

        $this->actingAs($this->usuario('organizador@eventos.test'))
            ->post('/eventos', $this->datosEvento($git, [
                'fecha_inicio' => $git->fecha_inicio->copy()->addDay()->format('Y-m-d\TH:i'),
                'duracion_minutos' => 90,
            ]));

        $evento = $this->evento('Charla nueva');
        $this->assertSame('18:00 a 19:30', $evento->horario());
    }

    public function test_un_alumno_no_se_inscribe_a_dos_eventos_superpuestos()
    {
        $markdown = $this->evento('Documentar proyectos con Markdown');

        $this->actingAs($this->usuario('franco@eventos.test'))
            ->post("/eventos/{$markdown->id}/inscripcion")
            ->assertSessionHas('error', 'Ya estás inscripto a «Git y GitHub para trabajos en grupo» en ese horario.');

        $this->actingAs($this->usuario('oriana@eventos.test'))
            ->post("/eventos/{$markdown->id}/inscripcion")
            ->assertSessionHas('success');
    }

    public function test_un_invitado_tampoco_se_inscribe_a_dos_superpuestos()
    {
        $markdown = $this->evento('Documentar proyectos con Markdown');

        $this->post("/cartelera/{$markdown->id}/inscripcion", [
            'nombre' => 'Lucía',
            'apellido' => 'Gómez',
            'email' => 'lucia.gomez@example.com',
            'dni' => '40123456',
        ])->assertSessionHas('error', 'Ya estás inscripto a «Git y GitHub para trabajos en grupo» en ese horario.');
    }
}
