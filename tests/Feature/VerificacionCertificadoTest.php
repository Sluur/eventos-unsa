<?php

namespace Tests\Feature;

use App\Models\Inscripcion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class VerificacionCertificadoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    private function certificadoDeAlejandro(): Inscripcion
    {
        $inscripcion = Inscripcion::whereRelation('evento', 'titulo', 'Taller de Linux desde cero')
            ->whereRelation('user', 'email', 'alejandro@eventos.test')
            ->firstOrFail();

        $inscripcion->emitirCertificado();

        return $inscripcion->fresh();
    }

    public function test_muestra_los_datos_con_el_dni_oculto()
    {
        $inscripcion = $this->certificadoDeAlejandro();

        $this->get("/certificados/verificar/{$inscripcion->certificado_codigo}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Certificados/Verificar')
                ->where('certificado.nombre', 'Alejandro Haro')
                ->where('certificado.dni', '****2333')
                ->where('certificado.caracter', 'Asistente')
                ->where('certificado.evento', 'Taller de Linux desde cero')
                ->where('certificado.carga_horaria', '3 horas reloj')
                ->where('certificado.numero', $inscripcion->certificado_numero));
    }

    public function test_el_codigo_se_busca_sin_importar_mayusculas()
    {
        $inscripcion = $this->certificadoDeAlejandro();

        $this->get('/certificados/verificar/'.strtolower($inscripcion->certificado_codigo))
            ->assertInertia(fn ($page) => $page->where('certificado.numero', $inscripcion->certificado_numero));
    }

    public function test_codigo_inexistente()
    {
        $this->get('/certificados/verificar/NOEXISTE1234')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('codigo', 'NOEXISTE1234')
                ->where('certificado', null));

        $this->get('/certificados/verificar')->assertOk();
    }

    public function test_no_hace_falta_iniciar_sesion_y_tiene_limite()
    {
        $inscripcion = $this->certificadoDeAlejandro();

        $this->assertGuest();
        $this->get("/certificados/verificar/{$inscripcion->certificado_codigo}")->assertOk();
        $this->assertContains('throttle:30,1', Route::getRoutes()->getByName('certificados.verificar')->gatherMiddleware());
    }
}
