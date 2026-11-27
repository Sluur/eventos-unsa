<?php

namespace Tests\Feature;

use App\Models\Disertante;
use App\Models\DisertanteEvento;
use App\Models\Evento;
use App\Models\User;
use App\Support\CertificadoPdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CertificadoDisertanteTest extends TestCase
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

    private function disertante(string $email): Disertante
    {
        return Disertante::where('email', $email)->firstOrFail();
    }

    public function test_el_disertante_descarga_su_certificado()
    {
        $linux = $this->evento('Taller de Linux desde cero');
        $diego = $this->disertante('diego@eventos.test');

        $this->actingAs($this->usuario('diego@eventos.test'))
            ->get("/eventos/{$linux->id}/disertantes/{$diego->id}/certificado")
            ->assertOk()
            ->assertDownload('certificado-disertante-taller-de-linux-desde-cero.pdf');

        $registro = DisertanteEvento::where('disertante_id', $diego->id)->where('evento_id', $linux->id)->sole();
        $this->assertMatchesRegularExpression('/^EXA-D-\d{4}-\d{6}$/', $registro->certificado_numero);

        $this->actingAs($this->usuario('diego@eventos.test'))
            ->get("/eventos/{$linux->id}/disertantes/{$diego->id}/certificado");
        $this->assertSame($registro->certificado_codigo, $registro->fresh()->certificado_codigo);
    }

    public function test_solo_para_los_disertantes_del_evento()
    {
        $arduino = $this->evento('Primeros pasos con Arduino');
        $diego = $this->disertante('diego@eventos.test');
        $cristian = $this->disertante('cristian@eventos.test');

        $this->actingAs($this->usuario('diego@eventos.test'))
            ->get("/eventos/{$arduino->id}/disertantes/{$diego->id}/certificado")
            ->assertNotFound();

        $this->actingAs($this->usuario('diego@eventos.test'))
            ->get("/eventos/{$arduino->id}/disertantes/{$cristian->id}/certificado")
            ->assertForbidden();

        $this->actingAs($this->usuario('alejandro@eventos.test'))
            ->get("/eventos/{$arduino->id}/disertantes/{$cristian->id}/certificado")
            ->assertForbidden();
    }

    public function test_el_organizador_lo_baja_para_un_disertante_sin_cuenta()
    {
        $sql = $this->evento('Introducción a SQL');
        $carlos = $this->disertante('carlos@eventos.test');

        $this->assertNull($carlos->user_id);

        $this->actingAs($this->usuario('organizador@eventos.test'))
            ->get("/eventos/{$sql->id}/disertantes/{$carlos->id}/certificado")
            ->assertOk();
    }

    public function test_no_hay_certificado_antes_de_que_termine()
    {
        $git = $this->evento('Git y GitHub para trabajos en grupo');
        $diego = $this->disertante('diego@eventos.test');

        $this->actingAs($this->usuario('diego@eventos.test'))
            ->get("/eventos/{$git->id}/disertantes/{$diego->id}/certificado")
            ->assertForbidden();
    }

    public function test_el_texto_dice_disertante_y_se_verifica()
    {
        $linux = $this->evento('Taller de Linux desde cero');
        $diego = $this->disertante('diego@eventos.test');
        $registro = $diego->certificadoEn($linux);

        $html = view('pdf.certificado', CertificadoPdf::datos($linux, 'Diego Rodríguez', '28333444', 'disertante', $registro->certificado_numero, $registro->certificado_codigo))->render();
        $this->assertStringContainsString('participó en carácter de disertante del taller', $html);

        $this->get("/certificados/verificar/{$registro->certificado_codigo}")
            ->assertInertia(fn ($page) => $page
                ->where('certificado.caracter', 'Disertante')
                ->where('certificado.nombre', 'Diego Rodríguez')
                ->where('certificado.dni', '****3444'));
    }
}
