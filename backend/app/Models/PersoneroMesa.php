<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('personeros_mesa')]
#[Fillable(['mesa_id', 'persona_id', 'tipo'])]
class PersoneroMesa extends Model
{
    public function mesa(): BelongsTo
    {
        return $this->belongsTo(Mesa::class);
    }

    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class);
    }
}
