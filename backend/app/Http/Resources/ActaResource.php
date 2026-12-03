<?php

namespace App\Http\Resources;

use App\Models\Acta;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Acta */
class ActaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $this->resource->loadMissing('votos.candidato', 'estado');

        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'estado' => $this->estado->nombre,
            'computa' => $this->estado->computa,
            'votos' => $this->votos->mapWithKeys(fn ($v) => [$v->candidato->codigo => (int) $v->votos]),
            'votos_blancos' => $this->votos_blancos,
            'votos_nulos' => $this->votos_nulos,
            'votos_impugnados' => $this->votos_impugnados,
            'votos_validos' => $this->votos_validos,
            'total_emitidos' => $this->total_emitidos,
            'observaciones' => $this->observaciones,
            'origen' => $this->origen,
            'registrado_por' => $this->whenLoaded('registrador', fn () => $this->registrador?->name),
            'capturado_en' => $this->capturado_en?->toIso8601String(),
            'sincronizado_en' => $this->sincronizado_en?->toIso8601String(),
            'version' => $this->version,
            'historial' => $this->whenLoaded('historial', fn () => $this->historial->map(fn ($h) => [
                'accion' => $h->accion,
                'origen' => $h->origen,
                'usuario' => $h->usuario?->name,
                'datos_anteriores' => $h->datos_anteriores,
                'datos_nuevos' => $h->datos_nuevos,
                'fecha' => $h->created_at?->toIso8601String(),
            ])),
        ];
    }
}
