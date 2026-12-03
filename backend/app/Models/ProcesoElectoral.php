<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('procesos_electorales')]
#[Fillable(['nombre', 'cargo', 'ambito', 'fecha_eleccion', 'oficina', 'responsable', 'activo'])]
class ProcesoElectoral extends Model
{
    protected function casts(): array
    {
        return ['fecha_eleccion' => 'date', 'activo' => 'boolean'];
    }

    public static function activo(): ?self
    {
        return static::query()->where('activo', true)->latest('id')->first();
    }

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    public function candidatos(): HasMany
    {
        return $this->hasMany(Candidato::class)->orderBy('orden');
    }

    public function mesas(): HasMany
    {
        return $this->hasMany(Mesa::class);
    }

    public function coordinadores(): HasMany
    {
        return $this->hasMany(CoordinadorLocal::class);
    }

    public function referencias(): HasMany
    {
        return $this->hasMany(ReferenciaDistrito::class);
    }
}
