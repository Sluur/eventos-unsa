<?php

namespace Tests\Feature;

use App\Mail\InvitacionDisertante;
use App\Models\Disertante;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class DisertanteAccesoTest extends TestCase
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

    public function test_la_invitacion_crea_el_usuario_y_manda_el_mail()
    {
        $this->actingAs($this->usuario('organizador@eventos.test'))
            ->post('/disertantes', [
                'nombre' => 'Laura',
                'apellido' => 'Sosa',
                'email' => 'laura.sosa@example.com',
                'acceso' => true,
            ])
            ->assertSessionHas('success');

        $disertante = Disertante::where('email', 'laura.sosa@example.com')->sole();
        $usuario = $disertante->user;

        $this->assertSame('Laura Sosa', $usuario->name);
        $this->assertTrue($usuario->hasRole('disertante'));

        Mail::assertQueued(InvitacionDisertante::class, function ($mail) use ($usuario) {
            return $mail->hasTo($usuario->email) && Password::tokenExists($usuario, $mail->token);
        });
    }

    public function test_si_el_usuario_ya_existe_se_vincula_sin_mandar_mail()
    {
        $oriana = $this->usuario('oriana@eventos.test');

        $this->actingAs($this->usuario('organizador@eventos.test'))
            ->post('/disertantes', [
                'nombre' => 'Oriana',
                'apellido' => 'Figueroa',
                'email' => 'oriana@eventos.test',
                'acceso' => true,
            ]);

        $this->assertSame($oriana->id, Disertante::where('email', 'oriana@eventos.test')->value('user_id'));
        $this->assertTrue($oriana->fresh()->hasRole(['alumno', 'disertante']));
        Mail::assertNotQueued(InvitacionDisertante::class);
    }

    public function test_sin_tildar_el_acceso_no_se_crea_usuario()
    {
        $this->actingAs($this->usuario('organizador@eventos.test'))
            ->post('/disertantes', [
                'nombre' => 'Pablo',
                'apellido' => 'Ruiz',
                'email' => 'pablo.ruiz@example.com',
            ]);

        $this->assertNull(Disertante::where('email', 'pablo.ruiz@example.com')->value('user_id'));
        $this->assertFalse(User::where('email', 'pablo.ruiz@example.com')->exists());
    }

    public function test_reenviar_invitacion()
    {
        $diego = Disertante::where('email', 'diego@eventos.test')->firstOrFail();
        $carlos = Disertante::where('email', 'carlos@eventos.test')->firstOrFail();
        $organizador = $this->usuario('organizador@eventos.test');

        $this->actingAs($organizador)->post("/disertantes/{$diego->id}/invitacion")->assertSessionHas('success');
        Mail::assertQueued(InvitacionDisertante::class, fn ($mail) => $mail->hasTo('diego@eventos.test'));

        $this->actingAs($organizador)->post("/disertantes/{$carlos->id}/invitacion")->assertSessionHas('error');
        $this->actingAs($this->usuario('franco@eventos.test'))->post("/disertantes/{$diego->id}/invitacion")->assertForbidden();
    }
}
