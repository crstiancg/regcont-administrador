<?php

namespace Database\Seeders;

use App\Models\CoordinadorLocal;
use App\Models\Mesa;
use App\Models\ProcesoElectoral;
use App\Models\User;
use App\Services\AccesoService;
use Illuminate\Database\Seeder;

/**
 * Ambiente de PRUEBA: carga el demo (639 mesas simuladas) y deja una cuenta
 * por rol para probar cada vista. Imprime usuario y clave en la consola.
 *
 *   php artisan db:seed --class=PruebaSeeder --force
 *
 * Se puede repetir: recarga el demo y reutiliza las mismas cuentas.
 */
class PruebaSeeder extends Seeder
{
    public function run(AccesoService $accesos): void
    {
        $this->call(DemoSeeder::class);

        $proceso = ProcesoElectoral::query()->where('activo', true)->firstOrFail();
        $cuentas = [];

        foreach (['supervisor' => 'Supervisor de prueba', 'digitador' => 'Digitador de prueba'] as $rol => $nombre) {
            $usuario = "prueba.{$rol}";
            $user = User::query()->where('usuario', $usuario)->first()
                ?? $accesos->crearOficina(['name' => $nombre, 'usuario' => $usuario], $rol);
            $cuentas[] = $this->fila($rol, $user, 'Oficina: /');
        }

        // Coordinador de un local con varias mesas: ve todas las de su local.
        $localConMasMesas = Mesa::query()
            ->where('proceso_electoral_id', $proceso->id)
            ->whereIn('local_votacion_id', CoordinadorLocal::query()->where('proceso_electoral_id', $proceso->id)->select('local_votacion_id'))
            ->groupBy('local_votacion_id')
            ->orderByRaw('count(*) desc')
            ->value('local_votacion_id');

        $coordinacion = CoordinadorLocal::query()
            ->where('proceso_electoral_id', $proceso->id)
            ->where('local_votacion_id', $localConMasMesas)
            ->with(['persona', 'local'])
            ->first();

        if ($coordinacion) {
            $user = $accesos->asegurar($coordinacion->persona, 'coordinador');
            $cuentas[] = $this->fila('coordinador', $user, "Campo: /campo · {$coordinacion->local->nombre}");
        }

        // Personero de una mesa todavía sin acta: puede registrarla desde el celular.
        $mesa = Mesa::query()
            ->where('proceso_electoral_id', $proceso->id)
            ->whereDoesntHave('acta')
            ->whereHas('personeroTitular')
            ->with('personeroTitular.persona')
            ->orderBy('numero')
            ->first();

        if ($mesa) {
            $user = $accesos->asegurar($mesa->personeroTitular->persona, 'personero');
            $cuentas[] = $this->fila('personero', $user, "Campo: /campo · mesa {$mesa->numero}");
        }

        $this->command?->newLine();
        $this->command?->warn('Cuentas de PRUEBA (no usar en la elección real):');
        $this->command?->table(['Rol', 'Usuario', 'Clave', 'Dónde entra'], $cuentas);
        $this->command?->line('Si una clave sale vacía es porque ya se cambió: regenérela con la llave 🔑 en el sistema.');
    }

    /** @return list<string> */
    private function fila(string $rol, User $user, string $donde): array
    {
        return [$rol, $user->usuario, (string) $user->clave_inicial, $donde];
    }
}
