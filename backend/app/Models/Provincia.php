<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('provincias')]
#[Fillable(['ubigeo', 'nombre', 'departamento'])]
class Provincia extends Model
{
    public function distritos(): HasMany
    {
        return $this->hasMany(Distrito::class);
    }
}
