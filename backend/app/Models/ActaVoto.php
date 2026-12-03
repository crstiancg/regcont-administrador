<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('acta_votos')]
#[Fillable(['acta_id', 'candidato_id', 'votos'])]
class ActaVoto extends Model
{
    public function acta(): BelongsTo
    {
        return $this->belongsTo(Acta::class);
    }

    public function candidato(): BelongsTo
    {
        return $this->belongsTo(Candidato::class);
    }
}
