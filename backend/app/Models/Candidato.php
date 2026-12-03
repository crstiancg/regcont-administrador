<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('candidatos')]
#[Fillable(['proceso_electoral_id', 'organizacion_politica_id', 'codigo', 'nombre', 'color', 'foto', 'orden'])]
class Candidato extends Model
{
    public function proceso(): BelongsTo
    {
        return $this->belongsTo(ProcesoElectoral::class, 'proceso_electoral_id');
    }

    public function organizacion(): BelongsTo
    {
        return $this->belongsTo(OrganizacionPolitica::class, 'organizacion_politica_id');
    }
}
