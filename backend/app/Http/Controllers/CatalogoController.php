<?php

namespace App\Http\Controllers;

use App\Http\Resources\MesaResource;
use App\Models\Distrito;
use App\Models\EstadoActa;
use App\Models\LocalVotacion;
use App\Models\Mesa;
use App\Services\AlcanceUsuario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Paquete para trabajar sin conexión: todo lo que el celular u oficina
 * necesita guardar en IndexedDB (proceso, candidatos, estados, distritos,
 * locales y las mesas a su alcance con su acta actual).
 */
class CatalogoController extends Controller
{
    public function __invoke(Request $request, AlcanceUsuario $alcance): JsonResponse
    {
        $proceso = $this->procesoActivo();
        $user = $request->user();

        $mesas = $alcance->restringirMesas(Mesa::query(), $user, $proceso)
            ->where('proceso_electoral_id', $proceso->id)
            ->with([
                'local.distrito',
                'personeroTitular.persona',
                'coordinador' => fn ($q) => $q->where('proceso_electoral_id', $proceso->id)->with('persona'),
                'acta.votos.candidato', 'acta.estado',
            ])
            ->orderBy('numero')
            ->get();

        $localIds = $mesas->pluck('local_votacion_id')->unique();

        return response()->json([
            'proceso' => $proceso->only(['id', 'nombre', 'cargo', 'ambito', 'fecha_eleccion']),
            'candidatos' => $proceso->candidatos()->with('organizacion:id,nombre,sigla')->get()
                ->map(fn ($c) => ['id' => $c->id, 'codigo' => $c->codigo, 'nombre' => $c->nombre, 'color' => $c->color, 'organizacion' => $c->organizacion?->nombre]),
            'estados' => EstadoActa::query()->orderBy('orden')->get(['id', 'nombre', 'computa', 'color']),
            'distritos' => Distrito::query()->whereIn('id', LocalVotacion::query()->whereIn('id', $localIds)->select('distrito_id'))->orderBy('ubigeo')->get(['id', 'ubigeo', 'nombre']),
            'locales' => LocalVotacion::query()->whereIn('id', $localIds)->orderBy('nombre')->get(['id', 'distrito_id', 'codigo_onpe', 'nombre']),
            'mesas' => MesaResource::collection($mesas),
            'generado_en' => now()->toIso8601String(),
        ]);
    }
}
