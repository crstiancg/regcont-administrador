<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('coordinadores_local')]
#[Fillable(['proceso_electoral_id', 'local_votacion_id', 'persona_id'])]
class CoordinadorLocal extends Model
{
    public function proceso(): BelongsTo
    {
        return $this->belongsTo(ProcesoElectoral::class, 'proceso_electoral_id');
    }

    public function local(): BelongsTo
    {
        return $this->belongsTo(LocalVotacion::class, 'local_votacion_id');
    }

    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class);
    }
}
