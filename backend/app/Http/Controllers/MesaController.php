<?php

namespace App\Http\Controllers;

use App\Http\Resources\MesaResource;
use App\Models\Mesa;
use App\Models\ProcesoElectoral;
use App\Services\AlcanceUsuario;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MesaController extends Controller
{
    public function __construct(private AlcanceUsuario $alcance) {}

    /**
     * Listado para la oficina, con filtros: q (N° de mesa, local, DNI o nombre
     * del personero o del coordinador del local), distrito_id, local_id, situacion (Pendiente o nombre de estado).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $filtros = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'distrito_id' => ['nullable', 'integer'],
            'local_id' => ['nullable', 'integer'],
            'situacion' => ['nullable', 'string', 'max:50'],
            'por_pagina' => ['nullable', 'integer', 'min:5', 'max:200'],
        ]);
        $proceso = $this->procesoActivo();

        // DNI o nombre: coincide con el personero de la mesa o con el coordinador de su local.
        $persona = fn (string $t) => fn ($p) => $p->where(fn ($w) => $w->where('dni', 'like', "{$t}%")
            ->orWhereRaw("concat(nombres, ' ', apellidos) like ?", ["%{$t}%"]));

        $mesas = $this->consulta($request, $proceso)
            ->when($filtros['q'] ?? null, fn (Builder $q, string $t) => $q->where(fn (Builder $w) => $w
                ->where('numero', 'like', "%{$t}%")
                ->orWhereHas('local', fn ($l) => $l->where('nombre', 'like', "%{$t}%"))
                ->orWhereHas('personeros.persona', $persona($t))
                ->orWhereHas('coordinador', fn ($c) => $c->where('proceso_electoral_id', $proceso->id)
                    ->whereHas('persona', $persona($t)))))
            ->when($filtros['distrito_id'] ?? null, fn (Builder $q, $id) => $q->whereHas('local', fn ($l) => $l->where('distrito_id', $id)))
            ->when($filtros['local_id'] ?? null, fn (Builder $q, $id) => $q->where('local_votacion_id', $id))
            ->when($filtros['situacion'] ?? null, fn (Builder $q, string $s) => $s === 'Pendiente'
                ? $q->doesntHave('acta')
                : $q->whereHas('acta.estado', fn ($e) => $e->where('nombre', $s)))
            ->orderBy('numero')
            ->paginate($filtros['por_pagina'] ?? 25);

        return MesaResource::collection($mesas);
    }

    public function show(Request $request, string $numero): MesaResource
    {
        $proceso = $this->procesoActivo();
        $mesa = $this->consulta($request, $proceso)
            ->where('numero', str_pad($numero, 6, '0', STR_PAD_LEFT))
            ->firstOrFail();
        $mesa->acta?->load('historial.usuario', 'registrador');

        return new MesaResource($mesa);
    }

    /**
     * @return Builder<Mesa>
     */
    private function consulta(Request $request, ProcesoElectoral $proceso): Builder
    {
        $procesoId = $proceso->id;

        return $this->alcance->restringirMesas(Mesa::query(), $request->user(), $proceso)
            ->where('proceso_electoral_id', $procesoId)
            ->with([
                'local.distrito',
                'personeroTitular.persona',
                'coordinador' => fn ($q) => $q->where('proceso_electoral_id', $procesoId)->with('persona'),
                'acta.votos.candidato', 'acta.estado',
            ]);
    }
}
