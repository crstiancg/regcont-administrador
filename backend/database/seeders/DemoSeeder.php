<?php

namespace Database\Seeders;

use App\Models\Acta;
use App\Models\ActaVoto;
use App\Models\Candidato;
use App\Models\CoordinadorLocal;
use App\Models\EstadoActa;
use App\Models\LocalVotacion;
use App\Models\Mesa;
use App\Models\OrganizacionPolitica;
use App\Models\Persona;
use App\Models\PersoneroMesa;
use App\Models\ProcesoElectoral;
use App\Models\ReferenciaDistrito;
use App\Models\ReferenciaVoto;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Datos SIMULADOS de Conteo_Personeros_Prov_Puno_2V2026_DEMO.xlsm (639 mesas,
 * coordinadores, personeros y actas). Se cargan en un proceso propio, con
 * candidatos ficticios, y ese proceso queda como activo para demostración.
 *
 *   php artisan db:seed --class=DemoSeeder
 *
 * Para volver al proceso real: activar el proceso real desde el sistema (o
 * php artisan migrate:fresh --seed).
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(CatalogoSeeder::class);

        $data = json_decode(file_get_contents(__DIR__.'/data/demo_puno_2v2026.json'), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($data) {
            // El real puede no estar activo si ya se cargó un demo antes (re-ejecución).
            $real = ProcesoElectoral::query()->where('nombre', 'not like', 'DEMO%')
                ->orderByDesc('activo')->latest('id')->firstOrFail();

            ProcesoElectoral::query()->where('nombre', 'like', 'DEMO%')->get()->each(function (ProcesoElectoral $p) {
                // Limpia una carga demo anterior: primero mesas (→ actas → votos en
                // cascada), luego el proceso, que ya no deja votos apuntando a sus candidatos.
                $p->mesas()->delete();
                $p->delete();
            });

            $demo = ProcesoElectoral::query()->create([
                'nombre' => 'DEMO · Datos simulados',
                'cargo' => $real->cargo,
                'ambito' => $real->ambito,
                'fecha_eleccion' => $real->fecha_eleccion,
                'oficina' => $real->oficina,
                'activo' => true,
            ]);
            ProcesoElectoral::query()->whereKeyNot($demo->id)->update(['activo' => false]);

            $candidatos = [];
            foreach (['C1' => ['CANDIDATO A (SIMULADO)', 'Organización A', '#E3191F'], 'C2' => ['CANDIDATO B (SIMULADO)', 'Organización B', '#2563EB']] as $codigo => [$nombre, $org, $color]) {
                $candidatos[$codigo] = Candidato::query()->create([
                    'proceso_electoral_id' => $demo->id,
                    'organizacion_politica_id' => OrganizacionPolitica::query()->firstOrCreate(['nombre' => $org])->id,
                    'codigo' => $codigo,
                    'nombre' => $nombre,
                    'color' => $color,
                    'orden' => (int) substr($codigo, 1),
                ]);
            }

            // Referencias ONPE: mismas cifras oficiales de mesas y electores; la 1.ª vuelta se copia a los candidatos ficticios.
            foreach ($real->referencias()->with('votos.candidato')->get() as $ref) {
                $nueva = ReferenciaDistrito::query()->create([
                    'proceso_electoral_id' => $demo->id,
                    'distrito_id' => $ref->distrito_id,
                    'mesas_onpe' => $ref->mesas_onpe,
                    'electores_onpe' => $ref->electores_onpe,
                    'votos_validos_1v' => $ref->votos_validos_1v,
                ]);
                foreach ($ref->votos as $v) {
                    ReferenciaVoto::query()->create([
                        'referencia_distrito_id' => $nueva->id,
                        'candidato_id' => $candidatos[$v->candidato->codigo]->id,
                        'votos' => $v->votos,
                    ]);
                }
            }

            $locales = LocalVotacion::query()->with('distrito')->get()
                ->keyBy(fn (LocalVotacion $l) => $l->distrito->nombre.'|'.$l->nombre);

            $mesas = [];
            foreach ($data['mesas'] as $m) {
                $mesas[$m['numero']] = Mesa::query()->create([
                    'proceso_electoral_id' => $demo->id,
                    'local_votacion_id' => $locales[$m['distrito'].'|'.$m['local']]->id,
                    'numero' => $m['numero'],
                    'electores_habiles' => $m['electores'] ?: null,
                ]);
            }

            $estados = EstadoActa::query()->pluck('id', 'nombre');
            $digitadores = [];
            $persona = fn (string $dni, ?string $nom, ?string $ape, ?string $cel) => Persona::query()->firstOrCreate(
                ['dni' => $dni],
                ['nombres' => $nom ?? '', 'apellidos' => $ape ?? '', 'celular' => $cel],
            );

            foreach ($data['base'] as $f) {
                $mesa = $mesas[$f['D']];

                if ($f['G']) {
                    CoordinadorLocal::query()->firstOrCreate(
                        ['proceso_electoral_id' => $demo->id, 'local_votacion_id' => $mesa->local_votacion_id],
                        ['persona_id' => $persona($f['G'], $f['E'], $f['F'], $f['H'])->id],
                    );
                }

                if ($f['K']) {
                    PersoneroMesa::query()->create([
                        'mesa_id' => $mesa->id,
                        'persona_id' => $persona($f['K'], $f['I'], $f['J'], $f['L'])->id,
                        'tipo' => 'titular',
                    ]);
                }

                if ($f['M'] && ! $mesa->electores_habiles) {
                    $mesa->update(['electores_habiles' => $f['M']]);
                }

                if ($f['N'] === null && $f['O'] === null) {
                    continue;
                }

                $registrador = null;
                if ($f['X']) {
                    $usuario = Str::slug($f['X'], '');
                    $registrador = $digitadores[$usuario] ??= User::query()->firstOrCreate(
                        ['usuario' => $usuario],
                        ['name' => $f['X'].' (demo)', 'password' => Str::password(16), 'activo' => false],
                    )->id;
                }

                $momento = $f['W'] ? Carbon::createFromFormat('d/m/Y H:i', $f['W']) : now();

                $acta = Acta::query()->create([
                    'uuid' => (string) Str::uuid(),
                    'mesa_id' => $mesa->id,
                    'estado_acta_id' => $estados[$f['U'] ?? 'Normal'] ?? $estados['Normal'],
                    'votos_blancos' => (int) $f['P'],
                    'votos_nulos' => (int) $f['Q'],
                    'votos_impugnados' => (int) $f['R'],
                    'observaciones' => $f['V'],
                    'origen' => 'importacion',
                    'registrado_por' => $registrador,
                    'capturado_en' => $momento,
                    'sincronizado_en' => $momento,
                ]);

                foreach (['C1' => 'N', 'C2' => 'O'] as $codigo => $col) {
                    ActaVoto::query()->create([
                        'acta_id' => $acta->id,
                        'candidato_id' => $candidatos[$codigo]->id,
                        'votos' => (int) $f[$col],
                    ]);
                }
            }
        });

        $this->command?->warn('Proceso «DEMO · Datos simulados» cargado y marcado como activo.');
    }
}
