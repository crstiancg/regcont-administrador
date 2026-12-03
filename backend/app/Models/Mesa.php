<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Table('mesas')]
#[Fillable(['proceso_electoral_id', 'local_votacion_id', 'numero', 'electores_habiles'])]
class Mesa extends Model
{
    public function proceso(): BelongsTo
    {
        return $this->belongsTo(ProcesoElectoral::class, 'proceso_electoral_id');
    }

    public function local(): BelongsTo
    {
        return $this->belongsTo(LocalVotacion::class, 'local_votacion_id');
    }

    public function personeros(): HasMany
    {
        return $this->hasMany(PersoneroMesa::class);
    }

    public function personeroTitular(): HasOne
    {
        return $this->hasOne(PersoneroMesa::class)->where('tipo', 'titular');
    }

    public function acta(): HasOne
    {
        return $this->hasOne(Acta::class);
    }
}
