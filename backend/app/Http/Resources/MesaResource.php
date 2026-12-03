<?php

namespace App\Http\Resources;

use App\Models\Mesa;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Mesa */
class MesaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $personero = $this->personeroTitular?->persona;
        $coordinador = $this->coordinador?->persona;

        return [
            'id' => $this->id,
            'numero' => $this->numero,
            'electores_habiles' => $this->electores_habiles,
            'local' => [
                'id' => $this->local->id,
                'nombre' => $this->local->nombre,
                'distrito_id' => $this->local->distrito_id,
                'distrito' => $this->local->distrito->nombre,
            ],
            'coordinador' => $coordinador ? $coordinador->only(['id', 'dni', 'nombres', 'apellidos', 'celular']) : null,
            'personero' => $personero ? $personero->only(['id', 'dni', 'nombres', 'apellidos', 'celular']) : null,
            'situacion' => $this->acta ? $this->acta->estado->nombre : 'Pendiente',
            'acta' => $this->acta ? new ActaResource($this->acta) : null,
        ];
    }
}
