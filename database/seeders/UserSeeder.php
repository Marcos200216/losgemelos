<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $usuarios = [
            [
                'email' => 'admin@losgemelos.test',
                'name' => 'Administradora',
                'role' => 'admin',
                'can_discount' => true,
            ],
            [
                'email' => 'cajera@losgemelos.test',
                'name' => 'Cajera',
                'role' => 'cajero',
                'can_discount' => false,
            ],
        ];

        foreach ($usuarios as $datos) {
            $user = User::firstOrNew(['email' => $datos['email']]);

            // forceFill evita depender de $fillable
            $user->forceFill([
                'name' => $datos['name'],
                'role' => $datos['role'],
                'is_active' => true,
                'can_discount' => $datos['can_discount'],
                'password' => Hash::make('Cambiar-123'),
            ])->save();
        }
    }
}