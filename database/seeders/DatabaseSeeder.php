<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Desactiva el usuario de prueba, si existe
        User::where('email', 'test@example.com')->update(['is_active' => false]);

        $this->call(UserSeeder::class);
    }
}