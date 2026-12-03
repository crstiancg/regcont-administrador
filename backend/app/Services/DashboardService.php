<?php

namespace App\Services;

use App\Models\ProcesoElectoral;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * KPIs del conteo (equivalente a las hojas DISTRITOS, LOCALES y DASHBOARD del
 * Excel). Solo suman a resultados las actas cuyo estado "computa".
 */
class DashboardService
{
    /**
     * @return array<string, mixed>
     */
    public function resumen(ProcesoElectoral $proceso, ?int $distritoId = null): array
    {
        $candidatos = $proceso->candidatos()->with('organizacion:id,nombre,sigla')->get(['id', 'codigo', 'nombre', 'color', 'foto', 'orden', 'organizacion_politica_id']);
        $distritos = $this->porDistrito($proceso, $candidatos);
        $filtrados = $distritoId ? $distritos->where('id', $distritoId)->values() : $distritos;

        return [
            'proceso' => $proceso->only(['id', 'nombre', 'cargo', 'ambito', 'fecha_eleccion']),
            'candidatos' => $candidatos->map(fn ($c) => [
                'id' => $c->id, 'codigo' => $c->codigo, 'nombre' => $c->nombre, 'color' => $c->color, 'foto' => $c->foto,
                'organizacion' => $c->organizacion?->nombre,
                'sigla' => $c->organizacion?->sigla,
            ]),
            'filtro' => ['distrito_id' => $distritoId],
            'totales' => $this->totalizar($filtrados, $candidatos),
            'distritos' => $distritos,
            'estados' => $this->porEstado($proceso, $distritoId),
            'locales' => $this->porLocal($proceso, $candidatos, $distritoId),
            'linea_tiempo' => $this->lineaTiempo($proceso, $distritoId),
            'generado_en' => now()->toIso8601String(),
        ];
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function porDistrito(ProcesoElectoral $proceso, Collection $candidatos): Collection
    {
        $pid = $proceso->id;

        $ref = DB::table('referencias_distrito')->where('proceso_electoral_id', $pid)->get()->keyBy('distrito_id');
        $refVotos = DB::table('referencia_votos as rv')
            ->join('referencias_distrito as r', 'r.id', '=', 'rv.referencia_distrito_id')
            ->where('r.proceso_electoral_id', $pid)
            ->get(['r.distrito_id', 'rv.candidato_id', 'rv.votos'])
            ->groupBy('distrito_id');

        $locales = DB::table('locales_votacion')->selectRaw('distrito_id, count(*) as total')->groupBy('distrito_id')->pluck('total', 'distrito_id');
        $coordinados = DB::table('coordinadores_local as c')
            ->join('locales_votacion as l', 'l.id', '=', 'c.local_votacion_id')
            ->where('c.proceso_electoral_id', $pid)
            ->selectRaw('l.distrito_id, count(*) as total')->groupBy('l.distrito_id')->pluck('total', 'distrito_id');

        $mesas = $this->mesas($pid)
            ->selectRaw('l.distrito_id, count(*) as total, sum(exists(select 1 from personeros_mesa p where p.mesa_id = m.id)) as con_personero')
            ->groupBy('l.distrito_id')->get()->keyBy('distrito_id');

        $actas = $this->actas($pid)
            ->selectRaw('l.distrito_id, count(*) as registradas, sum(e.computa) as computadas,
                sum(case when e.computa then m.electores_habiles end) as electores,
                sum(case when e.computa and m.electores_habiles is not null then a.votos_blancos + a.votos_nulos + a.votos_impugnados end) as no_validos_con_electores,
                sum(case when e.computa then a.votos_blancos end) as blancos,
                sum(case when e.computa then a.votos_nulos end) as nulos,
                sum(case when e.computa then a.votos_impugnados end) as impugnados')
            ->groupBy('l.distrito_id')->get()->keyBy('distrito_id');

        $votos = $this->votos($pid)
            ->selectRaw('l.distrito_id, v.candidato_id, sum(v.votos) as votos,
                sum(case when m.electores_habiles is not null then v.votos else 0 end) as votos_con_electores')
            ->groupBy('l.distrito_id', 'v.candidato_id')->get()->groupBy('distrito_id');

        return DB::table('distritos as d')
            ->join('referencias_distrito as r', fn ($j) => $j->on('r.distrito_id', '=', 'd.id')->where('r.proceso_electoral_id', $pid))
            ->orderBy('d.ubigeo')
            ->get(['d.id', 'd.ubigeo', 'd.nombre'])
            ->map(function ($d) use ($ref, $refVotos, $locales, $coordinados, $mesas, $actas, $votos, $candidatos) {
                $r = $ref[$d->id];
                $a = $actas[$d->id] ?? null;
                $porCandidato = $candidatos->mapWithKeys(fn ($c) => [$c->codigo => (int) ($votos[$d->id] ?? collect())->firstWhere('candidato_id', $c->id)?->votos]);
                $votosConElectores = (int) ($votos[$d->id] ?? collect())->sum('votos_con_electores');

                return $this->metricas([
                    'id' => $d->id,
                    'ubigeo' => $d->ubigeo,
                    'nombre' => $d->nombre,
                    'mesas_onpe' => (int) $r->mesas_onpe,
                    'electores_onpe' => (int) $r->electores_onpe,
                    'locales' => (int) ($locales[$d->id] ?? 0),
                    'locales_con_coordinador' => (int) ($coordinados[$d->id] ?? 0),
                    'mesas_catalogo' => (int) ($mesas[$d->id]->total ?? 0),
                    'mesas_con_personero' => (int) ($mesas[$d->id]->con_personero ?? 0),
                    'actas_registradas' => (int) ($a->registradas ?? 0),
                    'actas_computadas' => (int) ($a->computadas ?? 0),
                    'electores_computados' => (int) ($a->electores ?? 0),
                    'emitidos_con_electores' => $votosConElectores + (int) ($a->no_validos_con_electores ?? 0),
                    'blancos' => (int) ($a->blancos ?? 0),
                    'nulos' => (int) ($a->nulos ?? 0),
                    'impugnados' => (int) ($a->impugnados ?? 0),
                    'votos' => $porCandidato->all(),
                    'primera_vuelta' => [
                        'validos' => (int) $r->votos_validos_1v,
                        'votos' => $candidatos->mapWithKeys(fn ($c) => [$c->codigo => (int) ($refVotos[$d->id] ?? collect())->firstWhere('candidato_id', $c->id)?->votos])->all(),
                    ],
                ], $candidatos);
            });
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $distritos
     * @return array<string, mixed>
     */
    private function totalizar(Collection $distritos, Collection $candidatos): array
    {
        $sumables = [
            'mesas_onpe', 'electores_onpe', 'locales', 'locales_con_coordinador', 'mesas_catalogo', 'mesas_con_personero',
            'actas_registradas', 'actas_computadas', 'electores_computados', 'emitidos_con_electores', 'blancos', 'nulos', 'impugnados',
        ];
        $total = collect($sumables)->mapWithKeys(fn ($k) => [$k => (int) $distritos->sum($k)])->all();
        $total['votos'] = $candidatos->mapWithKeys(fn ($c) => [$c->codigo => (int) $distritos->sum(fn ($d) => $d['votos'][$c->codigo])])->all();
        $total['primera_vuelta'] = [
            'validos' => (int) $distritos->sum('primera_vuelta.validos'),
            'votos' => $candidatos->mapWithKeys(fn ($c) => [$c->codigo => (int) $distritos->sum(fn ($d) => $d['primera_vuelta']['votos'][$c->codigo])])->all(),
        ];

        return $this->metricas($total, $candidatos);
    }

    /**
     * Derivados: válidos, emitidos, porcentajes, avance, cobertura, ganador.
     *
     * @param  array<string, mixed>  $m
     * @return array<string, mixed>
     */
    private function metricas(array $m, Collection $candidatos): array
    {
        $pct = fn ($a, $b) => $b > 0 ? round($a / $b * 100, 2) : 0.0;

        $m['validos'] = array_sum($m['votos']);
        $m['emitidos'] = $m['validos'] + $m['blancos'] + $m['nulos'] + $m['impugnados'];
        $m['observadas_anuladas'] = $m['actas_registradas'] - $m['actas_computadas'];
        $m['pct_avance'] = min(100.0, $pct($m['actas_computadas'], $m['mesas_onpe']));
        $m['pct_registro'] = min(100.0, $pct($m['actas_registradas'], $m['mesas_onpe']));
        $m['pct_participacion'] = $pct($m['emitidos_con_electores'], $m['electores_computados']);
        $m['pct_cobertura_personeros'] = $pct($m['mesas_con_personero'], $m['mesas_onpe']);
        $m['pct_cobertura_coordinadores'] = $pct($m['locales_con_coordinador'], $m['locales']);
        $m['pct_votos'] = collect($m['votos'])->map(fn ($v) => $pct($v, $m['validos']))->all();
        $m['primera_vuelta']['pct_votos'] = collect($m['primera_vuelta']['votos'])->map(fn ($v) => $pct($v, $m['primera_vuelta']['validos']))->all();

        $orden = collect($m['votos'])->sortDesc();
        $m['ganador'] = $m['validos'] > 0 && $orden->values()->get(0) !== $orden->values()->get(1) ? $orden->keys()->first() : null;
        $m['ventaja'] = $orden->count() > 1 ? $orden->values()->get(0) - $orden->values()->get(1) : 0;

        return $m;
    }

    /**
     * @return list<array{id: int, nombre: string, computa: bool, color: string|null, total: int}>
     */
    private function porEstado(ProcesoElectoral $proceso, ?int $distritoId): array
    {
        $conteo = $this->actas($proceso->id, $distritoId)->selectRaw('e.id, count(*) as total')->groupBy('e.id')->pluck('total', 'e.id');
        $registradas = (int) $conteo->sum();
        $mesasOnpe = (int) DB::table('referencias_distrito')->where('proceso_electoral_id', $proceso->id)
            ->when($distritoId, fn ($q) => $q->where('distrito_id', $distritoId))->sum('mesas_onpe');

        return DB::table('estados_acta')->orderBy('orden')->get()
            ->map(fn ($e) => ['id' => $e->id, 'nombre' => $e->nombre, 'computa' => (bool) $e->computa, 'color' => $e->color, 'total' => (int) ($conteo[$e->id] ?? 0)])
            ->push(['id' => null, 'nombre' => 'Pendiente', 'computa' => false, 'color' => '#94A3B8', 'total' => max(0, $mesasOnpe - $registradas)])
            ->all();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function porLocal(ProcesoElectoral $proceso, Collection $candidatos, ?int $distritoId): Collection
    {
        $pid = $proceso->id;

        $mesas = $this->mesas($pid, $distritoId)
            ->selectRaw('m.local_votacion_id, count(*) as total, min(m.numero) as desde, max(m.numero) as hasta,
                sum(exists(select 1 from personeros_mesa p where p.mesa_id = m.id)) as con_personero')
            ->groupBy('m.local_votacion_id')->get()->keyBy('local_votacion_id');
        $actas = $this->actas($pid, $distritoId)
            ->selectRaw('m.local_votacion_id, count(*) as registradas, sum(e.computa) as computadas')
            ->groupBy('m.local_votacion_id')->get()->keyBy('local_votacion_id');
        $votos = $this->votos($pid, $distritoId)
            ->selectRaw('m.local_votacion_id, v.candidato_id, sum(v.votos) as votos')
            ->groupBy('m.local_votacion_id', 'v.candidato_id')->get()->groupBy('local_votacion_id');

        return DB::table('locales_votacion as l')
            ->join('distritos as d', 'd.id', '=', 'l.distrito_id')
            ->leftJoin('coordinadores_local as c', fn ($j) => $j->on('c.local_votacion_id', '=', 'l.id')->where('c.proceso_electoral_id', $pid))
            ->leftJoin('personas as p', 'p.id', '=', 'c.persona_id')
            ->when($distritoId, fn ($q) => $q->where('l.distrito_id', $distritoId))
            ->orderBy('d.ubigeo')->orderBy('l.nombre')
            ->get(['l.id', 'l.nombre', 'l.codigo_onpe', 'l.latitud', 'l.longitud', 'd.id as distrito_id', 'd.nombre as distrito', 'p.id as persona_id', 'p.nombres', 'p.apellidos', 'p.celular'])
            ->map(function ($l) use ($mesas, $actas, $votos, $candidatos) {
                $porCandidato = $candidatos->mapWithKeys(fn ($c) => [$c->codigo => (int) ($votos[$l->id] ?? collect())->firstWhere('candidato_id', $c->id)?->votos]);
                $total = (int) ($mesas[$l->id]->total ?? 0);

                return [
                    'id' => $l->id,
                    'nombre' => $l->nombre,
                    'codigo_onpe' => $l->codigo_onpe,
                    'distrito_id' => $l->distrito_id,
                    'distrito' => $l->distrito,
                    'latitud' => $l->latitud,
                    'longitud' => $l->longitud,
                    'coordinador' => $l->nombres ? trim("{$l->nombres} {$l->apellidos}") : null,
                    'coordinador_celular' => $l->celular,
                    'coordinador_persona_id' => $l->persona_id,
                    'mesas' => $total,
                    'rango_mesas' => $total ? "{$mesas[$l->id]->desde} – {$mesas[$l->id]->hasta}" : null,
                    'mesas_con_personero' => (int) ($mesas[$l->id]->con_personero ?? 0),
                    'actas_registradas' => (int) ($actas[$l->id]->registradas ?? 0),
                    'actas_computadas' => (int) ($actas[$l->id]->computadas ?? 0),
                    'votos' => $porCandidato->all(),
                    'ganador' => $porCandidato->sum() > 0 && $porCandidato->unique()->count() > 1 ? $porCandidato->sortDesc()->keys()->first() : null,
                ];
            });
    }

    /**
     * Actas computadas acumuladas por hora (para la curva de avance).
     *
     * @return list<array{hora: string, actas: int, acumulado: int}>
     */
    private function lineaTiempo(ProcesoElectoral $proceso, ?int $distritoId): array
    {
        $acumulado = 0;

        return $this->actas($proceso->id, $distritoId)
            ->where('e.computa', true)
            ->selectRaw("date_format(coalesce(a.capturado_en, a.created_at), '%Y-%m-%d %H:00') as hora, count(*) as actas")
            ->groupBy('hora')->orderBy('hora')->get()
            ->map(function ($f) use (&$acumulado) {
                $acumulado += $f->actas;

                return ['hora' => $f->hora, 'actas' => (int) $f->actas, 'acumulado' => $acumulado];
            })->all();
    }

    private function mesas(int $procesoId, ?int $distritoId = null): Builder
    {
        return DB::table('mesas as m')
            ->join('locales_votacion as l', 'l.id', '=', 'm.local_votacion_id')
            ->where('m.proceso_electoral_id', $procesoId)
            ->when($distritoId, fn ($q) => $q->where('l.distrito_id', $distritoId));
    }

    private function actas(int $procesoId, ?int $distritoId = null): Builder
    {
        return $this->mesas($procesoId, $distritoId)
            ->join('actas as a', 'a.mesa_id', '=', 'm.id')
            ->join('estados_acta as e', 'e.id', '=', 'a.estado_acta_id');
    }

    private function votos(int $procesoId, ?int $distritoId = null): Builder
    {
        return $this->actas($procesoId, $distritoId)
            ->join('acta_votos as v', 'v.acta_id', '=', 'a.id')
            ->where('e.computa', true);
    }
}
