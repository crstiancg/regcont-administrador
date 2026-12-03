<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        if (User::query()->where('usuario', 'admin')->exists()) {
            return;
        }

        $password = env('SEED_ADMIN_PASSWORD') ?: Str::password(12, symbols: false);

        User::query()->create([
            'name' => 'Administrador',
            'usuario' => 'admin',
            'password' => $password,
            'activo' => true,
        ])->assignRole('administrador');

        if (! env('SEED_ADMIN_PASSWORD')) {
            $this->command?->warn("Usuario: admin · Contraseña generada: {$password}  (cámbiela al ingresar)");
        }
    }
}
