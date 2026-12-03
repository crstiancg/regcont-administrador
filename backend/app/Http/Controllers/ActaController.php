<?php

namespace App\Http\Controllers;

use App\Http\Requests\SincronizarActasRequest;
use App\Http\Resources\ActaResource;
use App\Services\ActaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ActaController extends Controller
{
    public function __construct(private ActaService $actas) {}

    /**
     * Registro en línea (oficina o celular con señal). 201/200 si se guardó,
     * 422 si no es válida, 409 si hay conflicto, 403 si la mesa no es suya.
     */
    public function store(Request $request): JsonResponse
    {
        $origen = $request->input('origen') === 'campo' ? 'campo' : 'oficina';
        $resultado = $this->actas->registrar($request->all(), $request->user(), $origen, $this->procesoActivo());

        $status = match ($resultado['resultado']) {
            ActaService::OK => 201,
            ActaService::SIN_CAMBIOS => 200,
            ActaService::CONFLICTO => 409,
            ActaService::NO_AUTORIZADO => 403,
            default => 422,
        };

        return response()->json($this->presentar($resultado), $status);
    }

    /**
     * Cola offline: procesa cada acta por separado y devuelve el resultado de
     * cada una (el cliente borra de su cola las ok / sin_cambios).
     */
    public function sincronizar(SincronizarActasRequest $request): JsonResponse
    {
        $proceso = $this->procesoActivo();

        $resultados = collect($request->input('actas'))
            ->map(fn (array $datos) => $this->presentar($this->actas->registrar($datos, $request->user(), 'campo', $proceso)));

        return response()->json([
            'resultados' => $resultados->values(),
            'servidor_en' => now()->toIso8601String(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $resultado
     * @return array<string, mixed>
     */
    private function presentar(array $resultado): array
    {
        if (isset($resultado['acta'])) {
            $resultado['acta'] = new ActaResource($resultado['acta']);
        }

        if ($resultado['resultado'] === ActaService::INVALIDO && ! isset($resultado['errores'])) {
            $resultado['errores'] = [];
        }

        return $resultado;
    }
}
