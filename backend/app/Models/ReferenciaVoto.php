<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('referencia_votos')]
#[Fillable(['referencia_distrito_id', 'candidato_id', 'votos'])]
class ReferenciaVoto extends Model
{
    public function referencia(): BelongsTo
    {
        return $this->belongsTo(ReferenciaDistrito::class, 'referencia_distrito_id');
    }

    public function candidato(): BelongsTo
    {
        return $this->belongsTo(Candidato::class);
    }
}
