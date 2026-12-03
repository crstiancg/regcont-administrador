<?php

namespace App\Services;

use App\Models\CoordinadorLocal;
use App\Models\Persona;
use App\Models\PersoneroMesa;
use App\Models\ProcesoElectoral;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Cuentas de acceso de coordinadores y personeros. Usuario = DNI; la clave
 * la genera el sistema (fácil de dictar y teclear en el celular) y se guarda
 * cifrada para poder reenviarla por WhatsApp.
 */
class AccesoService
{
    private const CONSONANTES = 'bcdfgjkmnprstv';

    private const VOCALES = 'aeiou';

    /** Crea o reactiva la cuenta de la persona y le asigna el rol. */
    public function asegurar(Persona $persona, string $rol): User
    {
        $user = User::query()->where('persona_id', $persona->id)->first()
            ?? User::query()->where('usuario', $persona->dni)->first()
            ?? new User;

        $user->fill(['name' => $persona->nombre_completo, 'persona_id' => $persona->id, 'activo' => true]);

        if (! $user->exists) {
            $user->usuario = $persona->dni;
            $this->ponerClave($user);
        }

        $user->save();
        $user->assignRole($rol);

        return $user;
    }

    /** Cuenta de oficina (administrador, supervisor, digitador): clave más larga. */
    public function crearOficina(array $datos, string $rol): User
    {
        $user = new User([...$datos, 'activo' => true]);
        $this->ponerClave($user);
        $user->save();
        $user->assignRole($rol);

        return $user;
    }

    /** Genera una clave nueva y cierra las sesiones abiertas con la anterior. */
    public function restablecer(User $user): User
    {
        $this->ponerClave($user);
        $user->save();
        $this->cerrarSesiones($user);

        return $user;
    }

    /**
     * Quita el rol si la persona ya no tiene asignaciones de ese tipo en el
     * proceso; sin roles, la cuenta se desactiva.
     */
    public function revocar(Persona $persona, string $rol, ProcesoElectoral $proceso): void
    {
        $user = User::query()->where('persona_id', $persona->id)->first();
        if (! $user || ! empty($this->asignaciones($persona, $proceso)[$rol])) {
            return;
        }

        $user->removeRole($rol);

        if ($user->roles()->doesntExist()) {
            $user->update(['activo' => false]);
            $this->cerrarSesiones($user);
        }
    }

    /**
     * Qué tiene a cargo la persona en el proceso (para el rol y el mensaje).
     *
     * @return array{coordinador: list<string>, personero: list<string>}
     */
    public function asignaciones(Persona $persona, ProcesoElectoral $proceso): array
    {
        return [
            'coordinador' => CoordinadorLocal::query()
                ->where('proceso_electoral_id', $proceso->id)->where('persona_id', $persona->id)
                ->with('local:id,nombre')->get()
                ->map(fn ($c) => $c->local->nombre)->all(),
            'personero' => PersoneroMesa::query()
                ->where('persona_id', $persona->id)
                ->whereHas('mesa', fn ($q) => $q->where('proceso_electoral_id', $proceso->id))
                ->with('mesa:id,numero')->get()
                ->map(fn ($p) => $p->mesa->numero)->sort()->values()->all(),
        ];
    }

    /** @return array<string, mixed> */
    public function datos(User $user, ProcesoElectoral $proceso): array
    {
        $persona = $user->persona;

        return [
            'id' => $user->id,
            'nombre' => $user->name,
            'celular' => $persona?->celular ?? $user->celular,
            'roles' => $user->getRoleNames(),
            'usuario' => $user->usuario,
            'clave' => $user->clave_inicial,
            'activo' => $user->activo,
            'persona' => $persona?->only(['id', 'dni', 'nombres', 'apellidos', 'celular']),
            'asignaciones' => $persona ? $this->asignaciones($persona, $proceso) : null,
        ];
    }

    private function ponerClave(User $user): void
    {
        // Campo: 2 sílabas (se teclea en el celular). Oficina: 3 sílabas, tiene más alcance.
        $esCampo = $user->persona_id !== null;
        $clave = $this->generarClave($esCampo ? 2 : 3);
        $user->password = $clave;
        $user->clave_inicial = $clave;
    }

    /** Sílabas + 4 dígitos, p. ej. "pamu4827": se dicta por teléfono sin confusiones. */
    private function generarClave(int $silabas): string
    {
        $texto = '';
        for ($i = 0; $i < $silabas; $i++) {
            $texto .= self::CONSONANTES[random_int(0, strlen(self::CONSONANTES) - 1)]
                .self::VOCALES[random_int(0, strlen(self::VOCALES) - 1)];
        }

        return $texto.str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
    }

    public function cerrarSesiones(User $user): void
    {
        $tokens = DB::table('oauth_access_tokens')->where('user_id', $user->id)->pluck('id');
        DB::table('oauth_access_tokens')->whereIn('id', $tokens)->update(['revoked' => true]);
        DB::table('oauth_refresh_tokens')->whereIn('access_token_id', $tokens)->update(['revoked' => true]);
    }
}
