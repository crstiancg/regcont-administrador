<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('distritos')]
#[Fillable(['provincia_id', 'ubigeo', 'nombre'])]
class Distrito extends Model
{
    public function provincia(): BelongsTo
    {
        return $this->belongsTo(Provincia::class);
    }

    public function locales(): HasMany
    {
        return $this->hasMany(LocalVotacion::class);
    }
}
