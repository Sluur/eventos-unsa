<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Disertante;
use App\Models\Evento;
use App\Models\Lugar;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ResolucionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Storage::fake('public');
    }

    private function organizador(): User
    {
        return User::where('email', 'organizador@eventos.test')->firstOrFail();
    }

    private function evento(string $titulo): Evento
    {
        return Evento::where('titulo', $titulo)->firstOrFail();
    }

    private function datos(Evento $evento, array $cambios = []): array
    {
        return array_merge([
            'titulo' => $evento->titulo,
            'descripcion' => $evento->descripcion,
            'fecha_inicio' => $evento->fecha_inicio->format('Y-m-d\TH:i'),
            'duracion_minutos' => $evento->duracion_minutos,
            'categoria_id' => $evento->categoria_id,
            'lugar_id' => $evento->lugar_id,
            'cupo' => $evento->cupo,
            'estado' => $evento->estado,
            'disertantes' => $evento->disertantes()->pluck('disertantes.id')->all(),
        ], $cambios);
    }

    public function test_se_sube_la_resolucion_al_crear()
    {
        $this->actingAs($this->organizador())->post('/eventos', [
            'titulo' => 'Jornada con resolución',
            'descripcion' => 'Prueba',
            'fecha_inicio' => now()->addDays(40)->setTime(10, 0)->format('Y-m-d\TH:i'),
            'duracion_minutos' => 120,
            'categoria_id' => Categoria::where('nombre', 'Charla')->value('id'),
            'lugar_id' => Lugar::where('nombre', 'Aula Magna')->value('id'),
            'cupo' => 50,
            'estado' => 'publicado',
            'disertantes' => Disertante::where('email', 'cristian@eventos.test')->pluck('id')->all(),
            'resolucion_numero' => 'Res. CD N° 100/2026',
            'resolucion' => UploadedFile::fake()->create('resolucion.pdf', 500, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $evento = $this->evento('Jornada con resolución');
        $this->assertSame('Res. CD N° 100/2026', $evento->resolucion_numero);
        Storage::disk('public')->assertExists($evento->resolucion_archivo);
        $this->assertStringStartsWith('resoluciones/', $evento->resolucion_archivo);
    }

    public function test_la_resolucion_tiene_que_ser_pdf()
    {
        $evento = $this->evento('Cómo funciona Internet');

        $this->actingAs($this->organizador())
            ->put("/eventos/{$evento->id}", $this->datos($evento, [
                'resolucion' => UploadedFile::fake()->create('resolucion.docx', 100, 'application/msword'),
            ]))
            ->assertSessionHasErrors(['resolucion' => 'La resolución tiene que ser un PDF.']);

        $this->actingAs($this->organizador())
            ->put("/eventos/{$evento->id}", $this->datos($evento, [
                'resolucion' => UploadedFile::fake()->create('grande.pdf', 11000, 'application/pdf'),
            ]))
            ->assertSessionHasErrors('resolucion');
    }

    public function test_reemplazar_y_quitar_borra_el_archivo_anterior()
    {
        $evento = $this->evento('Cómo funciona Internet');

        $this->actingAs($this->organizador())->put("/eventos/{$evento->id}", $this->datos($evento, [
            'resolucion' => UploadedFile::fake()->create('primera.pdf', 100, 'application/pdf'),
        ]))->assertSessionHasNoErrors();

        $primera = $evento->fresh()->resolucion_archivo;
        Storage::disk('public')->assertExists($primera);

        $this->actingAs($this->organizador())->put("/eventos/{$evento->id}", $this->datos($evento, [
            'resolucion' => UploadedFile::fake()->create('segunda.pdf', 100, 'application/pdf'),
        ]));

        $segunda = $evento->fresh()->resolucion_archivo;
        Storage::disk('public')->assertMissing($primera);
        Storage::disk('public')->assertExists($segunda);

        $this->actingAs($this->organizador())->put("/eventos/{$evento->id}", $this->datos($evento, ['quitar_resolucion' => true]));

        Storage::disk('public')->assertMissing($segunda);
        $this->assertNull($evento->fresh()->resolucion_archivo);
    }

    public function test_el_numero_se_puede_cargar_sin_pdf()
    {
        $evento = $this->evento('Cómo funciona Internet');

        $this->actingAs($this->organizador())
            ->put("/eventos/{$evento->id}", $this->datos($evento, ['resolucion_numero' => 'Res. CD N° 9/2026']))
            ->assertSessionHasNoErrors();

        $this->assertSame('Res. CD N° 9/2026', $evento->fresh()->resolucion_numero);
        $this->assertNull($evento->fresh()->resolucion_archivo);
    }

    public function test_se_ve_en_el_detalle_publico()
    {
        $git = $this->evento('Git y GitHub para trabajos en grupo');

        $this->get("/cartelera/{$git->id}")
            ->assertInertia(fn ($page) => $page
                ->component('Cartelera/Show')
                ->where('evento.resolucion_numero', 'Res. CD N° 783/2025')
                ->where('evento.resolucion_url', Storage::disk('public')->url($git->resolucion_archivo)));
    }

    public function test_duplicar_no_copia_la_resolucion()
    {
        $git = $this->evento('Git y GitHub para trabajos en grupo');

        $this->actingAs($this->organizador())
            ->get("/eventos/create?duplicar={$git->id}")
            ->assertInertia(fn ($page) => $page
                ->component('Eventos/Create')
                ->missing('copia.resolucion_numero')
                ->missing('copia.resolucion_archivo'));
    }
}
