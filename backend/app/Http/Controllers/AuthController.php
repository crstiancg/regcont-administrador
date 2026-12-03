<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * El login es POST /oauth/token (password grant de Passport); aquí lo que
 * viene después.
 */
class AuthController extends Controller
{
    public function user(Request $request): JsonResponse
    {
        $user = $request->user()->load('persona:id,dni,nombres,apellidos,celular');

        return response()->json([
            'user' => $user->makeHidden(['roles', 'permissions']),
            'roles' => $user->getRoleNames(),
            'permisos' => $user->getAllPermissions()->pluck('name')->unique()->values(),
        ]);
    }

    public function logout(Request $request): Response
    {
        $token = $request->user()->token();
        $token->refreshToken?->revoke();
        $token->revoke();

        return response()->noContent();
    }
}
