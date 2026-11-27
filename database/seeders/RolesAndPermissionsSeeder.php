<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permisos = [
            'gestionar categorias',
            'gestionar lugares',
            'gestionar disertantes',
            'listar eventos',
            'crear eventos',
            'editar eventos',
            'editar contenido evento',
            'eliminar eventos',
            'inscribirse eventos',
            'tomar asistencia',
            'revisar inscripciones',
            'descargar reportes',
            'ver reportes',
            'ver dashboard',
        ];

        foreach ($permisos as $permiso) {
            Permission::create(['name' => $permiso]);
        }

        $admin = Role::create(['name' => 'admin']);
        $organizador = Role::create(['name' => 'organizador']);
        $alumno = Role::create(['name' => 'alumno']);
        $disertante = Role::create(['name' => 'disertante']);

        $admin->givePermissionTo(Permission::all());

        $organizador->givePermissionTo([
            'gestionar disertantes',
            'listar eventos',
            'crear eventos',
            'editar eventos',
            'eliminar eventos',
            'tomar asistencia',
            'revisar inscripciones',
            'descargar reportes',
            'ver reportes',
        ]);

        $disertante->givePermissionTo([
            'listar eventos',
            'editar contenido evento',
            'tomar asistencia',
            'ver reportes',
        ]);

        $alumno->givePermissionTo([
            'listar eventos',
            'inscribirse eventos',
            'descargar reportes',
        ]);

        $usuarios = [
            ['name' => 'Rodrigo Haro', 'email' => 'rodrigo@eventos.test', 'dni' => '30111222', 'rol' => 'admin'],
            ['name' => 'Neo', 'email' => 'organizador@eventos.test', 'dni' => '31222333', 'rol' => 'organizador'],
            ['name' => 'Oriana Figueroa', 'email' => 'oriana@eventos.test', 'dni' => '43111222', 'rol' => 'alumno'],
            ['name' => 'Alejandro Haro', 'email' => 'alejandro@eventos.test', 'dni' => '44222333', 'rol' => 'alumno'],
            ['name' => 'Franco Castilla', 'email' => 'franco@eventos.test', 'dni' => '43555666', 'rol' => 'alumno'],
            ['name' => 'Diego Rodríguez', 'email' => 'diego@eventos.test', 'dni' => '28333444', 'rol' => 'disertante'],
        ];

        foreach ($usuarios as $datos) {
            User::firstOrCreate(
                ['email' => $datos['email']],
                [
                    'name' => $datos['name'],
                    'dni' => $datos['dni'],
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                ]
            )->assignRole($datos['rol']);
        }
    }
}