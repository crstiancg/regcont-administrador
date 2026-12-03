<?php

namespace Database\Seeders;

use App\Models\Candidato;
use App\Models\Distrito;
use App\Models\EstadoActa;
use App\Models\LocalVotacion;
use App\Models\OrganizacionPolitica;
use App\Models\ProcesoElectoral;
use App\Models\Provincia;
use App\Models\ReferenciaDistrito;
use App\Models\ReferenciaVoto;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Catálogo oficial tomado de Conteo_Personeros_Prov_Puno_2V2026.xlsm:
 * proceso, candidatos, estados de acta, 15 distritos con datos ONPE
 * (mesas, electores, 1.ª vuelta) y 84 locales de votación.
 */
class CatalogoSeeder extends Seeder
{
    /** Colores por defecto para gráficos (editables en el sistema). */
    private const COLORES = ['C1' => '#E3191F', 'C2' => '#2563EB'];

    /** Fotos en frontend/public/img (fuente: página pública de campaña). */
    private const FOTOS = ['C1' => 'img/candidato-c1.webp'];

    private const ESTADOS = [
        'Normal' => ['color' => '#16A34A', 'orden' => 1],
        'Con votos impugnados' => ['color' => '#0EA5E9', 'orden' => 2],
        'Observada' => ['color' => '#F59E0B', 'orden' => 3],
        'Anulada' => ['color' => '#DC2626', 'orden' => 4],
    ];

    public function run(): void
    {
        $data = json_decode(file_get_contents(__DIR__.'/data/catalogo_puno_2v2026.json'), true, flags: JSON_THROW_ON_ERROR);
        $cfg = $data['config'];

        DB::transaction(function () use ($data, $cfg) {
            foreach ($cfg['estados'] as $e) {
                EstadoActa::query()->updateOrCreate(['nombre' => $e['nombre']], [
                    'computa' => $e['computa'],
                    'descripcion' => $e['descripcion'],
                    ...self::ESTADOS[$e['nombre']] ?? [],
                ]);
            }

            $proceso = ProcesoElectoral::query()->updateOrCreate(['nombre' => $cfg['proceso']['nombre'], 'ambito' => $cfg['proceso']['ambito']], [
                'cargo' => $cfg['proceso']['cargo'],
                'fecha_eleccion' => Carbon::createFromFormat('d/m/Y', $cfg['proceso']['fecha'])->startOfDay(),
                'oficina' => $cfg['proceso']['oficina'],
                'activo' => true,
            ]);

            $candidatos = [];
            foreach ($cfg['candidatos'] as $i => $c) {
                $org = OrganizacionPolitica::query()->firstOrCreate(['nombre' => $c['organizacion']]);
                $candidatos[$c['codigo']] = Candidato::query()->updateOrCreate(
                    ['proceso_electoral_id' => $proceso->id, 'codigo' => $c['codigo']],
                    ['organizacion_politica_id' => $org->id, 'nombre' => $c['nombre'], 'color' => self::COLORES[$c['codigo']] ?? null, 'foto' => self::FOTOS[$c['codigo']] ?? null, 'orden' => $i + 1],
                );
            }

            $provincia = Provincia::query()->updateOrCreate(['ubigeo' => '2001'], ['nombre' => 'PUNO', 'departamento' => 'PUNO']);

            $distritos = [];
            foreach ($data['distritos'] as $d) {
                $distrito = Distrito::query()->updateOrCreate(['ubigeo' => $d['ubigeo']], ['provincia_id' => $provincia->id, 'nombre' => $d['nombre']]);
                $distritos[$d['nombre']] = $distrito;

                $ref = ReferenciaDistrito::query()->updateOrCreate(
                    ['proceso_electoral_id' => $proceso->id, 'distrito_id' => $distrito->id],
                    ['mesas_onpe' => $d['mesas_onpe'], 'electores_onpe' => $d['electores_onpe'], 'votos_validos_1v' => $d['validos_1v']],
                );
                foreach (['C1' => 'votos_1v_c1', 'C2' => 'votos_1v_c2'] as $codigo => $campo) {
                    ReferenciaVoto::query()->updateOrCreate(
                        ['referencia_distrito_id' => $ref->id, 'candidato_id' => $candidatos[$codigo]->id],
                        ['votos' => $d[$campo]],
                    );
                }
            }

            foreach ($data['locales'] as $l) {
                LocalVotacion::query()->updateOrCreate(
                    ['codigo_onpe' => $l['codigo_onpe']],
                    ['distrito_id' => $distritos[$l['distrito']]->id, 'nombre' => $l['nombre']],
                );
            }
        });
    }
}
