<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $clave = env('CLAVE_INICIAL');

        if (! $clave) {
            return;
        }

        $usuarios = [
            ['email' => 'admin@losgemelos.test', 'name' => 'Administradora', 'role' => 'admin', 'can_discount' => true],
            ['email' => 'cajera@losgemelos.test', 'name' => 'Cajera', 'role' => 'cajero', 'can_discount' => false],
        ];

        foreach ($usuarios as $datos) {
            $user = User::firstOrNew(['email' => $datos['email']]);

            if ($user->exists) {
                continue;
            }

            $user->forceFill($datos + ['is_active' => true, 'password' => Hash::make($clave)])->save();
        }
    }
}