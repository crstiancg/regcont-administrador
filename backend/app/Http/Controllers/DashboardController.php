<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardService $dashboard): JsonResponse
    {
        $datos = $request->validate(['distrito_id' => ['nullable', 'integer', 'exists:distritos,id']]);

        return response()->json($dashboard->resumen($this->procesoActivo(), $datos['distrito_id'] ?? null));
    }
}
