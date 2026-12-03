<?php

namespace Tests\Concerns;

use App\Models\Candidato;
use App\Models\CoordinadorLocal;
use App\Models\Distrito;
use App\Models\LocalVotacion;
use App\Models\Mesa;
use App\Models\Persona;
use App\Models\PersoneroMesa;
use App\Models\ProcesoElectoral;
use App\Models\User;
use Database\Seeders\CatalogoSeeder;
use Database\Seeders\PermissionSeeder;

/**
 * Catálogo real (CatalogoSeeder) + 3 mesas en un local de PUNO y 1 en ACORA.
 */
trait CreaEscenarioElectoral
{
    protected ProcesoElectoral $proceso;

    /** @var array<string, Mesa> */
    protected array $mesas = [];

    protected function crearEscenario(): void
    {
        $this->seed([PermissionSeeder::class, CatalogoSeeder::class]);
        $this->proceso = ProcesoElectoral::activo();

        $puno = LocalVotacion::query()->whereHas('distrito', fn ($q) => $q->where('nombre', 'PUNO'))->firstOrFail();
        $acora = LocalVotacion::query()->whereHas('distrito', fn ($q) => $q->where('nombre', 'ACORA'))->firstOrFail();

        foreach (['000001' => $puno, '000002' => $puno, '000003' => $puno, '000100' => $acora] as $numero => $local) {
            $this->mesas[$numero] = Mesa::query()->create([
                'proceso_electoral_id' => $this->proceso->id,
                'local_votacion_id' => $local->id,
                'numero' => $numero,
                'electores_habiles' => 300,
            ]);
        }
    }

    protected function usuarioConRol(string $rol, ?Persona $persona = null): User
    {
        return User::factory()->create(['persona_id' => $persona?->id])->assignRole($rol);
    }

    protected function personeroDe(string $numero): User
    {
        $persona = Persona::query()->create(['dni' => fake()->unique()->numerify('4#######'), 'nombres' => 'Ana', 'apellidos' => 'Quispe']);
        PersoneroMesa::query()->create(['mesa_id' => $this->mesas[$numero]->id, 'persona_id' => $persona->id]);

        return $this->usuarioConRol('personero', $persona);
    }

    protected function coordinadorDe(string $numero): User
    {
        $persona = Persona::query()->create(['dni' => fake()->unique()->numerify('5#######'), 'nombres' => 'Luis', 'apellidos' => 'Mamani']);
        CoordinadorLocal::query()->create([
            'proceso_electoral_id' => $this->proceso->id,
            'local_votacion_id' => $this->mesas[$numero]->local_votacion_id,
            'persona_id' => $persona->id,
        ]);

        return $this->usuarioConRol('coordinador', $persona);
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    protected function acta(string $numero, int $c1, int $c2, array $extra = []): array
    {
        return [
            'uuid' => (string) fake()->uuid(),
            'mesa' => $numero,
            'estado' => 'Normal',
            'votos' => ['C1' => $c1, 'C2' => $c2],
            'votos_blancos' => 5,
            'votos_nulos' => 3,
            'votos_impugnados' => 0,
            'capturado_en' => now()->toIso8601String(),
            ...$extra,
        ];
    }

    protected function distrito(string $nombre): Distrito
    {
        return Distrito::query()->where('nombre', $nombre)->firstOrFail();
    }

    protected function candidato(string $codigo): Candidato
    {
        return $this->proceso->candidatos()->where('codigo', $codigo)->firstOrFail();
    }
}
