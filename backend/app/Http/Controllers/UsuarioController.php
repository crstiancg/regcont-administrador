<?php

namespace App\Http\Controllers;

use App\Http\Requests\GuardarUsuarioRequest;
use App\Models\User;
use App\Services\AccesoService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Usuarios del sistema. Los de oficina se crean aquí; coordinadores y
 * personeros nacen al asignarlos (Locales / Mesas) y aquí solo se consultan.
 */
class UsuarioController extends Controller
{
    public const ROLES_OFICINA = ['administrador', 'supervisor', 'digitador'];

    public const ROLES_CAMPO = ['coordinador', 'personero'];

    public function __construct(private readonly AccesoService $accesos) {}

    public function index(Request $request): JsonResponse
    {
        $filtros = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'tipo' => ['nullable', 'in:oficina,campo'],
            'page' => ['nullable', 'integer'],
            'por_pagina' => ['nullable', 'integer', 'min:5', 'max:100'],
        ]);

        $usuarios = User::query()
            ->with(['roles:id,name', 'persona:id,dni,nombres,apellidos,celular'])
            ->addSelect(['ultimo_ingreso' => DB::table('oauth_access_tokens')
                ->selectRaw('max(created_at)')->whereColumn('user_id', 'users.id')])
            ->when($filtros['q'] ?? null, fn (Builder $q, string $t) => $q->where(fn (Builder $w) => $w
                ->where('name', 'like', "%{$t}%")
                ->orWhere('usuario', 'like', "{$t}%")
                ->orWhere('email', 'like', "{$t}%")))
            ->when($filtros['tipo'] ?? null, fn (Builder $q, string $tipo) => $q->whereHas('roles',
                fn ($r) => $r->whereIn('name', $tipo === 'oficina' ? self::ROLES_OFICINA : self::ROLES_CAMPO)))
            ->orderByDesc('activo')->orderBy('name')
            ->paginate($filtros['por_pagina'] ?? 25);

        return response()->json([
            'data' => $usuarios->getCollection()->map(fn (User $u) => $this->fila($u)),
            'total' => $usuarios->total(),
        ]);
    }

    public function store(GuardarUsuarioRequest $request): JsonResponse
    {
        $datos = $request->safe()->only(['name', 'usuario', 'email', 'celular']);
        $user = $this->accesos->crearOficina($datos, $request->validated('rol'));

        return response()->json([
            'usuario' => $this->fila($user->fresh(['roles', 'persona'])),
            'acceso' => $this->accesos->datos($user, $this->procesoActivo()),
        ], 201);
    }

    public function update(GuardarUsuarioRequest $request, User $user): JsonResponse
    {
        $yo = $request->user()->is($user);
        $activo = $request->validated('activo', $user->activo);
        $rol = $request->validated('rol');

        abort_if($yo && ! $activo, 422, 'No puedes desactivar tu propia cuenta.');
        abort_if($yo && $rol !== 'administrador', 422, 'No puedes quitarte el rol de administrador.');

        $user->update([...$request->safe()->only(['name', 'email', 'celular']), 'activo' => $activo]);
        // Cambia solo el rol de oficina; los de campo dependen de sus asignaciones.
        $user->syncRoles([$rol, ...$user->getRoleNames()->intersect(self::ROLES_CAMPO)]);

        if (! $activo) {
            $this->accesos->cerrarSesiones($user);
        }

        return response()->json($this->fila($user->fresh(['roles', 'persona'])));
    }

    public function acceso(User $user): JsonResponse
    {
        return response()->json($this->accesos->datos($user, $this->procesoActivo()));
    }

    public function restablecer(User $user): JsonResponse
    {
        $user = $this->accesos->restablecer($user);

        return response()->json($this->accesos->datos($user, $this->procesoActivo()));
    }

    /** @return array<string, mixed> */
    private function fila(User $u): array
    {
        $roles = $u->roles->pluck('name');

        return [
            'id' => $u->id,
            'name' => $u->name,
            'usuario' => $u->usuario,
            'email' => $u->email,
            'celular' => $u->persona?->celular ?? $u->celular,
            'activo' => $u->activo,
            'roles' => $roles,
            'rol_oficina' => $roles->first(fn ($r) => in_array($r, self::ROLES_OFICINA, true)),
            'es_campo' => $u->persona_id !== null,
            'persona_id' => $u->persona_id,
            'ultimo_ingreso' => $u->ultimo_ingreso ?? null,
        ];
    }
}
