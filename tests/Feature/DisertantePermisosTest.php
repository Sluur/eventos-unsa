<?php

namespace Tests\Feature;

use App\Models\Disertante;
use App\Models\Evento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class DisertantePermisosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Mail::fake();
    }

    private function usuario(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    private function evento(string $titulo): Evento
    {
        return Evento::where('titulo', $titulo)->firstOrFail();
    }

    private function diego(): User
    {
        return $this->usuario('diego@eventos.test');
    }

    public function test_el_disertante_edita_el_contenido_de_su_evento()
    {
        $git = $this->evento('Git y GitHub para trabajos en grupo');

        $this->actingAs($this->diego())
            ->put("/eventos/{$git->id}/contenido", [
                'titulo' => 'Git en equipo',
                'descripcion' => 'Nueva descripción',
            ])
            ->assertRedirect("/eventos/{$git->id}");

        $git->refresh();
        $this->assertSame('Git en equipo', $git->titulo);
        $this->assertSame('Nueva descripción', $git->descripcion);
    }

    public function test_no_puede_cambiar_fecha_lugar_ni_cupo_aunque_los_mande()
    {
        $git = $this->evento('Git y GitHub para trabajos en grupo');
        $antes = $git->only(['fecha_inicio', 'lugar_id', 'cupo', 'duracion_minutos', 'estado']);

        $this->actingAs($this->diego())
            ->put("/eventos/{$git->id}/contenido", [
                'titulo' => 'Git en equipo',
                'descripcion' => 'Nueva descripción',
                'fecha_inicio' => now()->addMonth()->format('Y-m-d\TH:i'),
                'lugar_id' => $git->lugar_id + 1,
                'cupo' => 100,
                'duracion_minutos' => 30,
                'estado' => 'cancelado',
            ]);

        $this->assertEquals($antes, $git->fresh()->only(['fecha_inicio', 'lugar_id', 'cupo', 'duracion_minutos', 'estado']));

        $this->actingAs($this->diego())
            ->put("/eventos/{$git->id}", ['titulo' => 'Otro', 'cupo' => 100])
            ->assertForbidden();
    }

    public function test_no_puede_eliminar_cancelar_ni_revisar()
    {
        $git = $this->evento('Git y GitHub para trabajos en grupo');
        $diego = $this->diego();

        $this->actingAs($diego)->delete("/eventos/{$git->id}")->assertForbidden();
        $this->actingAs($diego)->patch("/eventos/{$git->id}/cancelar", ['motivo_cancelacion' => 'No puedo ir'])->assertForbidden();
        $this->actingAs($diego)->get("/eventos/{$git->id}/edit")->assertForbidden();
        $this->actingAs($diego)->get("/eventos/{$git->id}/inscripciones")->assertForbidden();
        $this->actingAs($diego)->get("/eventos/create?duplicar={$git->id}")->assertForbidden();

        $this->assertSame('publicado', $git->fresh()->estado);
    }

    public function test_no_accede_a_eventos_donde_no_esta_asignado()
    {
        $redes = $this->evento('Cómo funciona Internet');
        $diego = $this->diego();

        $this->actingAs($diego)->get("/eventos/{$redes->id}/contenido")->assertForbidden();
        $this->actingAs($diego)->put("/eventos/{$redes->id}/contenido", ['titulo' => 'X', 'descripcion' => 'X'])->assertForbidden();
        $this->actingAs($diego)->get("/eventos/{$redes->id}/asistencia")->assertForbidden();
        $this->actingAs($diego)->get("/eventos/{$redes->id}/planilla")->assertForbidden();
        $this->actingAs($diego)->post("/eventos/{$redes->id}/mensajes", [
            'asunto' => 'Hola',
            'cuerpo' => 'Mensaje',
            'destinatarios' => 'todos',
        ])->assertForbidden();
    }

    public function test_toma_asistencia_y_ve_los_inscriptos_de_su_evento()
    {
        $git = $this->evento('Git y GitHub para trabajos en grupo');
        $franco = $git->inscripciones()->whereRelation('user', 'email', 'franco@eventos.test')->firstOrFail();

        $this->actingAs($this->diego())
            ->get("/eventos/{$git->id}")
            ->assertInertia(fn ($page) => $page
                ->where('puedeGestionar', false)
                ->where('puedeEditarContenido', true)
                ->has('inscriptos', 3));

        $this->actingAs($this->diego())
            ->put("/eventos/{$git->id}/asistencia", ['asistentes' => [$franco->id]])
            ->assertSessionHas('success');

        $this->assertTrue($franco->fresh()->asistio);
        $this->actingAs($this->diego())->get("/eventos/{$git->id}/planilla")->assertOk();
    }

    public function test_ve_sus_borradores_y_su_pantalla_de_eventos()
    {
        $api = $this->evento('Introducción a las APIs REST');

        $this->actingAs($this->diego())->get("/eventos/{$api->id}")->assertOk();
        $this->actingAs($this->usuario('franco@eventos.test'))->get("/eventos/{$api->id}")->assertNotFound();

        $this->actingAs($this->diego())
            ->get('/mis-eventos')
            ->assertInertia(fn ($page) => $page
                ->component('MisEventos/Index')
                ->where('proximos', fn ($eventos) => collect($eventos)->pluck('titulo')->contains('Git y GitHub para trabajos en grupo'))
                ->where('pasados', fn ($eventos) => collect($eventos)->pluck('titulo')->contains('Taller de Linux desde cero')));

        $this->actingAs($this->usuario('franco@eventos.test'))->get('/mis-eventos')->assertForbidden();
    }

    public function test_un_disertante_sin_usuario_sigue_funcionando_como_antes()
    {
        $carlos = Disertante::where('email', 'carlos@eventos.test')->firstOrFail();
        $sql = $this->evento('Introducción a SQL');

        $this->assertNull($carlos->user_id);
        $this->assertTrue($sql->disertantes->contains($carlos));

        $this->actingAs($this->usuario('alejandro@eventos.test'))
            ->get("/eventos/{$sql->id}")
            ->assertInertia(fn ($page) => $page
                ->where('evento.disertantes.0.email', 'carlos@eventos.test')
                ->where('puedeEditarContenido', false));
    }
}
