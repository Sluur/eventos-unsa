<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Lugar;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AsistenciaQrTest extends TestCase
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

    private function eventoQueEmpieza($inicio): Evento
    {
        $evento = Evento::create([
            'titulo' => 'Charla para el QR',
            'descripcion' => 'Prueba',
            'fecha_inicio' => $inicio,
            'duracion_minutos' => 60,
            'cupo' => 10,
            'estado' => 'publicado',
            'categoria_id' => Categoria::where('nombre', 'Charla')->value('id'),
            'lugar_id' => Lugar::where('nombre', 'Aula Magna')->value('id'),
            'organizador_id' => $this->usuario('organizador@eventos.test')->id,
        ]);

        Inscripcion::create([
            'user_id' => $this->usuario('franco@eventos.test')->id,
            'evento_id' => $evento->id,
            'estado' => 'confirmada',
        ]);

        return $evento;
    }

    private function inscripcionDeFranco(Evento $evento): Inscripcion
    {
        return $evento->inscripciones()->where('user_id', $this->usuario('franco@eventos.test')->id)->sole();
    }

    private function resultado($respuesta, bool $ok, string $mensaje): void
    {
        $respuesta->assertInertia(fn ($page) => $page
            ->component('Qr/Resultado')
            ->where('ok', $ok)
            ->where('mensaje', $mensaje));
    }

    public function test_marca_la_asistencia_con_el_qr_vigente()
    {
        $evento = $this->eventoQueEmpieza(now()->subMinutes(10));

        $this->resultado(
            $this->actingAs($this->usuario('franco@eventos.test'))->get($evento->urlAsistenciaQr()),
            true,
            'Asistencia registrada.'
        );

        $inscripcion = $this->inscripcionDeFranco($evento);
        $this->assertTrue($inscripcion->asistio);
        $this->assertSame('qr', $inscripcion->asistencia_via);
        $this->assertNotNull($inscripcion->asistencia_marcada_at);
    }

    public function test_el_qr_vencido_o_alterado_no_sirve()
    {
        $evento = $this->eventoQueEmpieza(now()->subMinutes(10));
        $franco = $this->usuario('franco@eventos.test');
        $url = $evento->urlAsistenciaQr();

        $this->travel(2)->minutes();
        $this->resultado($this->actingAs($franco)->get($url), false, 'El código venció, volvé a escanear.');
        $this->travelBack();

        $alterada = preg_replace('/expires=\d+/', 'expires='.now()->addDay()->timestamp, $evento->urlAsistenciaQr());
        $this->resultado($this->actingAs($franco)->get($alterada), false, 'El código venció, volvé a escanear.');

        $this->assertFalse($this->inscripcionDeFranco($evento)->asistio);
    }

    public function test_fuera_del_horario_no_marca()
    {
        $franco = $this->usuario('franco@eventos.test');

        $temprano = $this->eventoQueEmpieza(now()->addHour());
        $this->resultado($this->actingAs($franco)->get($temprano->urlAsistenciaQr()), false, 'La asistencia se habilita 15 minutos antes.');

        $temprano->update(['fecha_inicio' => now()->addMinutes(10)]);
        $this->resultado($this->actingAs($franco)->get($temprano->urlAsistenciaQr()), true, 'Asistencia registrada.');

        $terminado = $this->eventoQueEmpieza(now()->subHours(3));
        $this->resultado($this->actingAs($franco)->get($terminado->urlAsistenciaQr()), false, 'La toma de asistencia de este evento ya cerró.');
        $this->assertFalse($this->inscripcionDeFranco($terminado)->asistio);
    }

    public function test_un_no_inscripto_no_queda_presente()
    {
        $evento = $this->eventoQueEmpieza(now()->subMinutes(10));
        $oriana = $this->usuario('oriana@eventos.test');

        $this->resultado($this->actingAs($oriana)->get($evento->urlAsistenciaQr()), false, 'No estás inscripto a este evento.');

        $this->assertFalse($evento->inscripciones()->where('user_id', $oriana->id)->exists());
    }

    public function test_dos_escaneos_no_duplican()
    {
        $evento = $this->eventoQueEmpieza(now()->subMinutes(10));
        $franco = $this->usuario('franco@eventos.test');

        $this->actingAs($franco)->get($evento->urlAsistenciaQr());
        $hora = $this->inscripcionDeFranco($evento)->asistencia_marcada_at;

        $this->travel(5)->minutes();
        $this->resultado($this->actingAs($franco)->get($evento->urlAsistenciaQr()), false, 'Tu asistencia ya estaba registrada.');

        $this->assertEquals($hora, $this->inscripcionDeFranco($evento)->asistencia_marcada_at);
        $this->assertSame(1, $evento->inscripciones()->where('asistio', true)->count());
    }

    public function test_sin_sesion_va_al_login_y_vuelve()
    {
        $evento = $this->eventoQueEmpieza(now()->subMinutes(10));
        $url = $evento->urlAsistenciaQr();

        $this->get($url)->assertRedirect('/login');

        $this->post('/login', ['email' => 'franco@eventos.test', 'password' => 'password'])
            ->assertRedirect($url);

        $this->resultado($this->get($url), true, 'Asistencia registrada.');
    }

    public function test_el_disertante_ve_la_pantalla_del_qr_y_otro_organizador_no()
    {
        $terminal = Evento::where('titulo', 'Taller de comandos de la terminal')->firstOrFail();

        $this->actingAs($this->usuario('diego@eventos.test'))
            ->get("/eventos/{$terminal->id}/qr")
            ->assertInertia(fn ($page) => $page
                ->component('Qr/Proyectar')
                ->where('abierta', true)
                ->where('qr', fn ($svg) => str_starts_with($svg, '<svg'))
                ->where('presentes.total', 3));

        $otro = User::create(['name' => 'Otra Organizadora', 'email' => 'otra@eventos.test', 'password' => 'password']);
        $otro->assignRole('organizador');

        $this->actingAs($otro)->get("/eventos/{$terminal->id}/qr")->assertForbidden();
        $this->actingAs($this->usuario('franco@eventos.test'))->get("/eventos/{$terminal->id}/qr")->assertForbidden();
    }

    public function test_fuera_del_horario_la_pantalla_no_muestra_el_qr()
    {
        $git = Evento::where('titulo', 'Git y GitHub para trabajos en grupo')->firstOrFail();

        $this->actingAs($this->usuario('organizador@eventos.test'))
            ->get("/eventos/{$git->id}/qr")
            ->assertInertia(fn ($page) => $page
                ->where('abierta', false)
                ->where('qr', null)
                ->where('terminado', false));
    }

    public function test_la_toma_manual_guarda_el_medio_y_conserva_el_qr()
    {
        $evento = $this->eventoQueEmpieza(now()->subMinutes(10));
        $alejandro = Inscripcion::create([
            'user_id' => $this->usuario('alejandro@eventos.test')->id,
            'evento_id' => $evento->id,
            'estado' => 'confirmada',
        ]);

        $this->actingAs($this->usuario('franco@eventos.test'))->get($evento->urlAsistenciaQr());
        $franco = $this->inscripcionDeFranco($evento);

        $this->actingAs($this->usuario('organizador@eventos.test'))
            ->put("/eventos/{$evento->id}/asistencia", ['asistentes' => [$franco->id, $alejandro->id]])
            ->assertSessionHas('success');

        $this->assertSame('qr', $franco->fresh()->asistencia_via);
        $this->assertSame('manual', $alejandro->fresh()->asistencia_via);
    }
}
