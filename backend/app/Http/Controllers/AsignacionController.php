<?php

namespace App\Http\Controllers;

use App\Http\Requests\AsignarPersonaRequest;
use App\Models\CoordinadorLocal;
use App\Models\LocalVotacion;
use App\Models\Mesa;
use App\Models\Persona;
use App\Models\PersoneroMesa;
use App\Services\AccesoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/**
 * Coordinador por local y personeros por mesa. La persona se identifica por
 * DNI: si existe se actualizan sus datos, si no se crea. Asignar crea (o
 * reactiva) su cuenta de acceso; quitar la desactiva si ya no tiene nada a cargo.
 */
class AsignacionController extends Controller
{
    public function __construct(private readonly AccesoService $accesos) {}

    public function buscarPersona(string $dni): JsonResponse
    {
        return response()->json(Persona::query()->where('dni', $dni)->firstOrFail());
    }

    public function coordinador(AsignarPersonaRequest $request, LocalVotacion $local): JsonResponse
    {
        $proceso = $this->procesoActivo();

        [$coordinador, $user] = DB::transaction(function () use ($request, $proceso, $local) {
            $anterior = CoordinadorLocal::query()
                ->where('proceso_electoral_id', $proceso->id)->where('local_votacion_id', $local->id)
                ->with('persona')->first()?->persona;
            $persona = $this->persona($request->validated());

            $coordinador = CoordinadorLocal::query()->updateOrCreate(
                ['proceso_electoral_id' => $proceso->id, 'local_votacion_id' => $local->id],
                ['persona_id' => $persona->id],
            );

            if ($anterior && $anterior->isNot($persona)) {
                $this->accesos->revocar($anterior, 'coordinador', $proceso);
            }

            return [$coordinador, $this->accesos->asegurar($persona, 'coordinador')];
        });

        return response()->json([
            ...$coordinador->load('persona')->toArray(),
            'acceso' => $this->accesos->datos($user, $proceso),
        ]);
    }

    public function quitarCoordinador(LocalVotacion $local): Response
    {
        $proceso = $this->procesoActivo();
        $coordinador = CoordinadorLocal::query()
            ->where('proceso_electoral_id', $proceso->id)
            ->where('local_votacion_id', $local->id)
            ->with('persona')->first();

        if ($coordinador) {
            DB::transaction(function () use ($coordinador, $proceso) {
                $coordinador->delete();
                $this->accesos->revocar($coordinador->persona, 'coordinador', $proceso);
            });
        }

        return response()->noContent();
    }

    public function personero(AsignarPersonaRequest $request, Mesa $mesa): JsonResponse
    {
        $proceso = $this->procesoActivo();
        abort_unless($mesa->proceso_electoral_id === $proceso->id, 404);
        $tipo = $request->validated('tipo', 'titular');

        [$personero, $user] = DB::transaction(function () use ($request, $proceso, $mesa, $tipo) {
            $anterior = PersoneroMesa::query()->where('mesa_id', $mesa->id)->where('tipo', $tipo)
                ->with('persona')->first()?->persona;
            $persona = $this->persona($request->validated());

            $personero = PersoneroMesa::query()->updateOrCreate(
                ['mesa_id' => $mesa->id, 'tipo' => $tipo],
                ['persona_id' => $persona->id],
            );

            if ($anterior && $anterior->isNot($persona)) {
                $this->accesos->revocar($anterior, 'personero', $proceso);
            }

            return [$personero, $this->accesos->asegurar($persona, 'personero')];
        });

        return response()->json([
            ...$personero->load('persona')->toArray(),
            'acceso' => $this->accesos->datos($user, $proceso),
        ]);
    }

    public function quitarPersonero(Mesa $mesa, string $tipo = 'titular'): Response
    {
        $personero = PersoneroMesa::query()->where('mesa_id', $mesa->id)->where('tipo', $tipo)->with('persona')->first();

        if ($personero) {
            DB::transaction(function () use ($personero) {
                $personero->delete();
                $this->accesos->revocar($personero->persona, 'personero', $this->procesoActivo());
            });
        }

        return response()->noContent();
    }

    /**
     * @param  array{dni: string, nombres: string, apellidos: string, celular?: string|null}  $datos
     */
    private function persona(array $datos): Persona
    {
        return Persona::query()->updateOrCreate(
            ['dni' => $datos['dni']],
            ['nombres' => $datos['nombres'], 'apellidos' => $datos['apellidos'], 'celular' => $datos['celular'] ?? null],
        );
    }
}
