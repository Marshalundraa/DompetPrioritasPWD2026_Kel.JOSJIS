<?php

namespace App\Http\Middleware;

use App\Models\Pengguna;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Restrict access to Pengguna whose `peran` is in the allowed list.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        /** @var Pengguna|null $pengguna */
        $pengguna = $request->attributes->get('auth_pengguna');

        if (! $pengguna) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized.',
            ], 401);
        }

        if (! in_array($pengguna->peran, $roles, true)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akses ditolak. Peran Anda (' . $pengguna->peran . ') tidak memiliki izin untuk aksi ini.',
            ], 403);
        }

        return $next($request);
    }
}
