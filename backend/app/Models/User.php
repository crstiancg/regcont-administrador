<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\Contracts\OAuthenticatable;
use Laravel\Passport\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'usuario', 'email', 'celular', 'password', 'activo', 'persona_id'])]
#[Hidden(['password', 'clave_inicial', 'remember_token'])]
class User extends Authenticatable implements OAuthenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    /** Roles y permisos viven en el guard de Passport. */
    protected string $guard_name = 'api';

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'clave_inicial' => 'encrypted',
            'activo' => 'boolean',
        ];
    }

    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class);
    }

    protected function setUsuarioAttribute(string $value): void
    {
        $this->attributes['usuario'] = mb_strtolower(trim($value));
    }

    protected function setEmailAttribute(?string $value): void
    {
        $this->attributes['email'] = $value === null ? null : mb_strtolower(trim($value));
    }

    /**
     * El login acepta usuario (o DNI del personero) o email. Un usuario
     * inactivo se trata igual que uno inexistente.
     */
    public function findForPassport(string $username): ?self
    {
        $login = mb_strtolower(trim($username));

        return $this->where(fn ($q) => $q->where('usuario', $login)->orWhere('email', $login))
            ->where('activo', true)
            ->first();
    }
}
