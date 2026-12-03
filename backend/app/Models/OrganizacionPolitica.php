<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('organizaciones_politicas')]
#[Fillable(['nombre', 'sigla'])]
class OrganizacionPolitica extends Model
{
    public function candidatos(): HasMany
    {
        return $this->hasMany(Candidato::class);
    }
}
