<?php

namespace Tests\Feature;

use App\Models\Evento;
use App\Models\Material;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MaterialesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Storage::fake('local');
    }

    private function usuario(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    private function git(): Evento
    {
        return Evento::where('titulo', 'Git y GitHub para trabajos en grupo')->firstOrFail();
    }

    public function test_el_disertante_sube_y_borra_materiales()
    {
        $git = $this->git();
        $diego = $this->usuario('diego@eventos.test');

        $this->actingAs($diego)->post("/eventos/{$git->id}/materiales", [
            'nombre' => 'Ejercicios',
            'archivo' => UploadedFile::fake()->create('ejercicios.zip', 500, 'application/zip'),
        ])->assertSessionHas('success');

        $material = Material::where('nombre', 'Ejercicios')->sole();
        $this->assertSame($diego->id, $material->subido_por);
        Storage::disk('local')->assertExists($material->archivo);

        $this->actingAs($diego)->delete("/materiales/{$material->id}")->assertSessionHas('success');

        Storage::disk('local')->assertMissing($material->archivo);
        $this->assertModelMissing($material);
    }

    public function test_sin_nombre_usa_el_del_archivo_y_valida_el_tipo()
    {
        $git = $this->git();
        $organizador = $this->usuario('organizador@eventos.test');

        $this->actingAs($organizador)->post("/eventos/{$git->id}/materiales", [
            'archivo' => UploadedFile::fake()->create('presentacion.pptx', 300, 'application/vnd.openxmlformats-officedocument.presentationml.presentation'),
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Material::where('nombre', 'presentacion')->exists());

        $this->actingAs($organizador)->post("/eventos/{$git->id}/materiales", [
            'archivo' => UploadedFile::fake()->create('foto.jpg', 300, 'image/jpeg'),
        ])->assertSessionHasErrors(['archivo' => 'El material tiene que ser PDF, PPTX o ZIP.']);
    }

    public function test_descargan_los_inscriptos_confirmados_y_no_los_demas()
    {
        $git = $this->git();
        $material = $git->materiales()->create([
            'nombre' => 'Apunte',
            'archivo' => "materiales/evento-{$git->id}/apunte.pdf",
        ]);
        Storage::disk('local')->put($material->archivo, 'pdf');

        $this->actingAs($this->usuario('franco@eventos.test'))->get("/materiales/{$material->id}")->assertOk();
        $this->actingAs($this->usuario('diego@eventos.test'))->get("/materiales/{$material->id}")->assertOk();
        $this->actingAs($this->usuario('oriana@eventos.test'))->get("/materiales/{$material->id}")->assertForbidden();
    }

    public function test_solo_suben_los_del_evento()
    {
        $redes = Evento::where('titulo', 'Cómo funciona Internet')->firstOrFail();
        $archivo = fn () => UploadedFile::fake()->create('apunte.pdf', 100, 'application/pdf');

        $this->actingAs($this->usuario('diego@eventos.test'))
            ->post("/eventos/{$redes->id}/materiales", ['archivo' => $archivo()])
            ->assertForbidden();

        $this->actingAs($this->usuario('oriana@eventos.test'))
            ->post("/eventos/{$redes->id}/materiales", ['archivo' => $archivo()])
            ->assertForbidden();
    }
}
