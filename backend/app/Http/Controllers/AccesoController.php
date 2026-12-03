<?php

namespace App\Http\Controllers;

use App\Models\Persona;
use App\Models\User;
use App\Services\AccesoService;
use Illuminate\Http\JsonResponse;

/**
 * Ver y restablecer el acceso de un coordinador o personero (para dictarlo o
 * reenviarlo por WhatsApp). Si la persona tiene asignaciones pero aún no
 * tiene cuenta (p. ej. cargada por importación), se crea en ese momento.
 */
class AccesoController extends Controller
{
    public function __construct(private readonly AccesoService $accesos) {}

    public function ver(Persona $persona): JsonResponse
    {
        $proceso = $this->procesoActivo();

        return response()->json($this->accesos->datos($this->cuenta($persona), $proceso));
    }

    public function restablecer(Persona $persona): JsonResponse
    {
        $proceso = $this->procesoActivo();
        $user = $this->accesos->restablecer($this->cuenta($persona));

        return response()->json($this->accesos->datos($user, $proceso));
    }

    private function cuenta(Persona $persona): User
    {
        $proceso = $this->procesoActivo();
        $asignaciones = $this->accesos->asignaciones($persona, $proceso);
        $roles = array_keys(array_filter($asignaciones));

        abort_if($roles === [], 422, 'La persona no es coordinador ni personero en este proceso.');

        $user = null;
        foreach ($roles as $rol) {
            $user = $this->accesos->asegurar($persona, $rol);
        }

        return $user;
    }
}
