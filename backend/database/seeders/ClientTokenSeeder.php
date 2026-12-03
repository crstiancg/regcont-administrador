<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Laravel\Passport\Client;

/**
 * Cliente del password grant que usan el frontend y la PWA, con ID y secret
 * tomados del .env (PASSPORT_PASSWORD_CLIENT_ID / _SECRET) para que el front
 * los conozca de antemano. Passport 13 guarda el secret hasheado.
 */
class ClientTokenSeeder extends Seeder
{
    public function run(): void
    {
        $id = config('passport.password_client.id');
        $secret = config('passport.password_client.secret');

        if (! $id || ! $secret) {
            $this->command?->error('Defina PASSPORT_PASSWORD_CLIENT_ID y PASSPORT_PASSWORD_CLIENT_SECRET en el .env.');

            return;
        }

        if (Client::query()->whereKey($id)->exists()) {
            return;
        }

        Client::forceCreate([
            'id' => $id,
            'name' => 'RegCont Password Grant Client',
            'secret' => $secret,
            'provider' => 'users',
            'redirect_uris' => [],
            'grant_types' => ['password', 'refresh_token'],
            'revoked' => false,
        ]);
    }
}
