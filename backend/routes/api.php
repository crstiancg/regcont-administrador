<?php

use App\Http\Controllers\AccesoController;
use App\Http\Controllers\ActaController;
use App\Http\Controllers\AsignacionController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CatalogoController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MesaController;
use App\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Route;

// El login es POST /oauth/token (password grant), lo registra Passport.

Route::middleware('auth:api')->group(function () {
    Route::get('user', [AuthController::class, 'user'])->name('auth.user');
    Route::post('logout', [AuthController::class, 'logout'])->name('auth.logout');

    // Paquete offline (cada usuario recibe solo las mesas a su alcance).
    Route::get('catalogo', CatalogoController::class)->name('catalogo');

    Route::get('dashboard', DashboardController::class)
        ->middleware('permission:dashboard.ver')->name('dashboard');

    Route::middleware('permission:actas.ver|actas.registrar')->group(function () {
        Route::get('mesas', [MesaController::class, 'index'])->name('mesas.index');
        Route::get('mesas/{numero}', [MesaController::class, 'show'])->whereNumber('numero')->name('mesas.show');
    });

    Route::middleware('permission:actas.registrar')->group(function () {
        Route::post('actas', [ActaController::class, 'store'])->name('actas.store');
        Route::post('actas/sincronizar', [ActaController::class, 'sincronizar'])->name('actas.sincronizar');
    });

    Route::get('personas/{dni}', [AsignacionController::class, 'buscarPersona'])
        ->whereNumber('dni')->middleware('permission:personas.gestionar')->name('personas.buscar');

    // Acceso (usuario = DNI + clave generada) para dictarlo o enviarlo por WhatsApp.
    Route::middleware('permission:coordinadores.gestionar|personeros.gestionar')->group(function () {
        Route::post('personas/{persona}/acceso', [AccesoController::class, 'ver'])->whereNumber('persona')->name('personas.acceso');
        Route::post('personas/{persona}/acceso/restablecer', [AccesoController::class, 'restablecer'])->whereNumber('persona')->name('personas.acceso.restablecer');
    });

    Route::middleware('permission:usuarios.gestionar')->group(function () {
        Route::get('usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
        Route::post('usuarios', [UsuarioController::class, 'store'])->name('usuarios.store');
        Route::put('usuarios/{user}', [UsuarioController::class, 'update'])->whereNumber('user')->name('usuarios.update');
        Route::post('usuarios/{user}/acceso', [UsuarioController::class, 'acceso'])->whereNumber('user')->name('usuarios.acceso');
        Route::post('usuarios/{user}/restablecer', [UsuarioController::class, 'restablecer'])->whereNumber('user')->name('usuarios.restablecer');
    });

    Route::middleware('permission:coordinadores.gestionar')->group(function () {
        Route::put('locales/{local}/coordinador', [AsignacionController::class, 'coordinador'])->name('locales.coordinador');
        Route::delete('locales/{local}/coordinador', [AsignacionController::class, 'quitarCoordinador'])->name('locales.coordinador.quitar');
    });

    Route::middleware('permission:personeros.gestionar')->group(function () {
        Route::put('mesas/{mesa}/personero', [AsignacionController::class, 'personero'])->name('mesas.personero');
        Route::delete('mesas/{mesa}/personero/{tipo?}', [AsignacionController::class, 'quitarPersonero'])
            ->whereIn('tipo', ['titular', 'alterno'])->name('mesas.personero.quitar');
    });
});
