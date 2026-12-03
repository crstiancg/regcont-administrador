<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('estados_acta')]
#[Fillable(['nombre', 'computa', 'descripcion', 'color', 'orden'])]
class EstadoActa extends Model
{
    protected function casts(): array
    {
        return ['computa' => 'boolean'];
    }

    public function actas(): HasMany
    {
        return $this->hasMany(Acta::class);
    }
}
