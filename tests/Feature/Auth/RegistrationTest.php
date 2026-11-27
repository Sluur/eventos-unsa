<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use Laravel\Fortify\Features;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->skipUnlessFortifyHas(Features::registration());

        Role::findOrCreate('alumno');
    }

    public function test_registration_screen_can_be_rendered()
    {
        $response = $this->get(route('register'));

        $response->assertOk();
    }

    public function test_new_users_can_register()
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'dni' => '45123456',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('eventos.index', absolute: false));
        $usuario = User::where('email', 'test@example.com')->first();
        $this->assertTrue($usuario->hasRole('alumno'));
        $this->assertSame('45123456', $usuario->dni);
    }

    public function test_el_dni_es_obligatorio_al_registrarse()
    {
        $datos = [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ];

        $this->post(route('register.store'), $datos)->assertSessionHasErrors(['dni' => 'Ingresá tu DNI.']);
        $this->post(route('register.store'), [...$datos, 'dni' => '12.345.678'])
            ->assertSessionHasErrors(['dni' => 'El DNI tiene que tener 7 u 8 números, sin puntos.']);

        $this->assertGuest();
    }
}
