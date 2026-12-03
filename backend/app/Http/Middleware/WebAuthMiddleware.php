<?php

namespace App\Http\Middleware;

use App\Models\Pengguna;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class WebAuthMiddleware
{
    /**
     * Ensure the user is logged in via web session.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $penggunaId = $request->session()->get('pengguna_id');

        if (! $penggunaId) {
            return redirect()
                ->route('login')
                ->with('error', 'Silakan login terlebih dahulu.');
        }

        $pengguna = Pengguna::find($penggunaId);

        if (! $pengguna || $pengguna->status !== 'aktif') {
            $request->session()->forget(['pengguna_id', 'pengguna_nama', 'pengguna_peran']);

            return redirect()
                ->route('login')
                ->with('error', 'Sesi tidak valid atau akun tidak aktif.');
        }

        $request->attributes->set('web_pengguna', $pengguna);

        return $next($request);
    }
}
