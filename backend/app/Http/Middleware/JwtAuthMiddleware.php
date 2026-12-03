<?php

namespace App\Http\Middleware;

use App\Models\Pengguna;
use App\Services\JwtService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class JwtAuthMiddleware
{
    public function __construct(private readonly JwtService $jwtService)
    {
    }

    /**
     * Handle an incoming request and attach authenticated Pengguna.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (! $token) {
            return response()->json([
                'status' => 'error',
                'message' => 'Token JWT tidak ditemukan. Sertakan header Authorization: Bearer <token>.',
            ], 401);
        }

        try {
            $payload = $this->jwtService->decodeToken($token);
            $pengguna = Pengguna::find($payload['sub'] ?? null);

            if (! $pengguna) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Pengguna pada token tidak ditemukan.',
                ], 401);
            }

            if ($pengguna->status !== 'aktif') {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Akun pengguna tidak aktif.',
                ], 403);
            }

            $request->attributes->set('auth_pengguna', $pengguna);
            $request->attributes->set('jwt_payload', $payload);
        } catch (Throwable $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Token JWT tidak valid atau kedaluwarsa.',
                'detail' => $e->getMessage(),
            ], 401);
        }

        return $next($request);
    }
}
