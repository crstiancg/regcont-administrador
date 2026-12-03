<?php

namespace App\Services;

use App\Models\CoordinadorLocal;
use App\Models\Mesa;
use App\Models\PersoneroMesa;
use App\Models\ProcesoElectoral;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Qué mesas puede ver/registrar cada usuario:
 * - con permiso actas.editar (administrador, digitador): todas;
 * - coordinador: las mesas de los locales que coordina;
 * - personero: las mesas donde es personero.
 */
class AlcanceUsuario
{
    public function esGlobal(User $user): bool
    {
        return $user->can('actas.editar') || $user->can('dashboard.ver');
    }

    /**
     * @param  Builder<Mesa>  $query
     * @return Builder<Mesa>
     */
    public function restringirMesas(Builder $query, User $user, ProcesoElectoral $proceso): Builder
    {
        if ($this->esGlobal($user)) {
            return $query;
        }

        if (! $user->persona_id) {
            return $query->whereRaw('1 = 0');
        }

        $localesCoordinados = CoordinadorLocal::query()
            ->where('proceso_electoral_id', $proceso->id)
            ->where('persona_id', $user->persona_id)
            ->select('local_votacion_id');

        $mesasPersonero = PersoneroMesa::query()
            ->where('persona_id', $user->persona_id)
            ->select('mesa_id');

        return $query->where(fn (Builder $q) => $q
            ->whereIn('local_votacion_id', $localesCoordinados)
            ->orWhereIn('id', $mesasPersonero));
    }

    public function puedeRegistrar(User $user, Mesa $mesa): bool
    {
        if ($user->can('actas.editar')) {
            return true;
        }

        if (! $user->can('actas.registrar') || ! $user->persona_id) {
            return false;
        }

        return $this->restringirMesas(Mesa::query()->whereKey($mesa->id), $user, $mesa->proceso)->exists();
    }
}
