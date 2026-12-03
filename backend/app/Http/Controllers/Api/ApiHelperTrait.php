<?php

namespace App\Http\Controllers\Api;

use App\Models\LogAktivitas;
use App\Models\Pengguna;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

trait ApiHelperTrait
{
    /**
     * Get the authenticated Pengguna attached by JwtAuthMiddleware.
     */
    protected function authPengguna(Request $request): Pengguna
    {
        /** @var Pengguna $pengguna */
        $pengguna = $request->attributes->get('auth_pengguna');

        return $pengguna;
    }

    /**
     * Ensure User role can only access their own resources; Admin can access all.
     */
    protected function denyIfNotOwner(Request $request, int $ownerId): ?JsonResponse
    {
        $pengguna = $this->authPengguna($request);

        if ($pengguna->peran !== 'Admin' && $pengguna->id !== $ownerId) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akses ditolak. Anda tidak memiliki izin untuk mengakses data milik pengguna lain.',
            ], 403);
        }

        return null;
    }

    /**
     * Record user activity into `log_aktivitas`.
     */
    protected function recordActivity(int $penggunaId, string $aksi, ?string $deskripsi = null): void
    {
        LogAktivitas::create([
            'id_pengguna' => $penggunaId,
            'aksi' => $aksi,
            'deskripsi' => $deskripsi,
        ]);
    }
}
