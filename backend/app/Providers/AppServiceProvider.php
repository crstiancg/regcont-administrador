<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Passport::enablePasswordGrant();

        // El día de la elección un personero puede pasar horas sin señal: el
        // access token dura la jornada completa y el refresh token una semana,
        // así la cola offline se envía al volver la conexión sin pedir login.
        Passport::tokensExpireIn(now()->addHours(24));
        Passport::refreshTokensExpireIn(now()->addDays(7));
    }
}
