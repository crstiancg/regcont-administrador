<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Datos base. Los datos simulados van aparte y a pedido:
     *   php artisan db:seed --class=DemoSeeder
     */
    public function run(): void
    {
        $this->call([
            ClientTokenSeeder::class,
            PermissionSeeder::class,
            UserSeeder::class,
            CatalogoSeeder::class,
        ]);
    }
}
