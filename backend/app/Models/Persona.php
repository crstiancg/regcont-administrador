<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Table('personas')]
#[Fillable(['dni', 'nombres', 'apellidos', 'celular'])]
#[Appends(['nombre_completo'])]
class Persona extends Model
{
    protected function nombreCompleto(): Attribute
    {
        return Attribute::get(fn () => trim("{$this->nombres} {$this->apellidos}"));
    }

    protected function nombres(): Attribute
    {
        return Attribute::set(fn (?string $v) => $v === null ? null : mb_strtoupper(trim($v)));
    }

    protected function apellidos(): Attribute
    {
        return Attribute::set(fn (?string $v) => $v === null ? null : mb_strtoupper(trim($v)));
    }

    public function coordinaciones(): HasMany
    {
        return $this->hasMany(CoordinadorLocal::class);
    }

    public function personerias(): HasMany
    {
        return $this->hasMany(PersoneroMesa::class);
    }

    public function usuario(): HasOne
    {
        return $this->hasOne(User::class);
    }
}
