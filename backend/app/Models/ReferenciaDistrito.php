<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Datos oficiales ONPE por distrito (mesas, electores, resultados de 1.ª vuelta). */
#[Table('referencias_distrito')]
#[Fillable(['proceso_electoral_id', 'distrito_id', 'mesas_onpe', 'electores_onpe', 'votos_validos_1v'])]
class ReferenciaDistrito extends Model
{
    public function proceso(): BelongsTo
    {
        return $this->belongsTo(ProcesoElectoral::class, 'proceso_electoral_id');
    }

    public function distrito(): BelongsTo
    {
        return $this->belongsTo(Distrito::class);
    }

    public function votos(): HasMany
    {
        return $this->hasMany(ReferenciaVoto::class);
    }
}
