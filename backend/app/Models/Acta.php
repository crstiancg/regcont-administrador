<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('actas')]
#[Fillable([
    'uuid', 'mesa_id', 'estado_acta_id', 'votos_blancos', 'votos_nulos', 'votos_impugnados',
    'observaciones', 'origen', 'registrado_por', 'capturado_en', 'sincronizado_en', 'version',
])]
class Acta extends Model
{
    protected function casts(): array
    {
        return [
            'capturado_en' => 'datetime',
            'sincronizado_en' => 'datetime',
        ];
    }

    public function mesa(): BelongsTo
    {
        return $this->belongsTo(Mesa::class);
    }

    public function estado(): BelongsTo
    {
        return $this->belongsTo(EstadoActa::class, 'estado_acta_id');
    }

    public function registrador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registrado_por');
    }

    public function votos(): HasMany
    {
        return $this->hasMany(ActaVoto::class);
    }

    public function historial(): HasMany
    {
        return $this->hasMany(ActaHistorial::class)->latest('id');
    }

    /** Votos válidos = suma de votos por candidato (requiere relación votos cargada). */
    protected function votosValidos(): Attribute
    {
        return Attribute::get(fn () => (int) $this->votos->sum('votos'));
    }

    /** Total emitidos = válidos + blancos + nulos + impugnados. */
    protected function totalEmitidos(): Attribute
    {
        return Attribute::get(fn () => $this->votos_validos + $this->votos_blancos + $this->votos_nulos + $this->votos_impugnados);
    }
}
