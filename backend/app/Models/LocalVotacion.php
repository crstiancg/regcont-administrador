<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('locales_votacion')]
#[Fillable(['distrito_id', 'codigo_onpe', 'nombre', 'direccion', 'latitud', 'longitud'])]
class LocalVotacion extends Model
{
    protected function casts(): array
    {
        return ['latitud' => 'float', 'longitud' => 'float'];
    }

    public function distrito(): BelongsTo
    {
        return $this->belongsTo(Distrito::class);
    }

    public function mesas(): HasMany
    {
        return $this->hasMany(Mesa::class);
    }

    public function coordinadores(): HasMany
    {
        return $this->hasMany(CoordinadorLocal::class);
    }
}
