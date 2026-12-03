<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LogAktivitas;
use App\Models\PengaturanAplikasi;
use App\Models\Pengguna;
use App\Services\JwtService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    use ApiHelperTrait;

    public function __construct(private readonly JwtService $jwtService)
    {
    }

    /**
     * POST /api/register
     */
    public function register(Request $request): JsonResponse
    {
        if ($this->isSettingFalse('allow_registration')) {
            return response()->json([
                'status' => 'error',
                'message' => 'Pendaftaran akun baru sedang dinonaktifkan oleh administrator.',
            ], 403);
        }

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:pengguna,email'],
            'kata_sandi' => ['required', 'string', 'min:6', 'max:255'],
        ]);

        $pengguna = Pengguna::create([
            'nama' => $validated['nama'],
            'email' => $validated['email'],
            'kata_sandi' => Hash::make($validated['kata_sandi']),
            'peran' => 'User',
            'status' => 'aktif',
        ]);

        $this->recordActivity($pengguna->id, 'REGISTER', 'Pengguna baru mendaftar melalui API.');

        $token = $this->jwtService->generateToken($pengguna);

        return response()->json([
            'status' => 'success',
            'message' => 'Registrasi berhasil.',
            'data' => [
                'pengguna' => $pengguna,
                'access_token' => $token,
                'token_type' => 'Bearer',
                'expires_in' => $this->jwtService->getTtlSeconds(),
            ],
        ], 201);
    }

    /**
     * POST /api/login
     */
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'kata_sandi' => ['required', 'string'],
        ]);

        $pengguna = Pengguna::where('email', $validated['email'])->first();

        if (! $this->verifyPassword($validated['kata_sandi'], $pengguna)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Email atau kata sandi salah.',
            ], 401);
        }

        if ($pengguna->status !== 'aktif') {
            return response()->json([
                'status' => 'error',
                'message' => 'Akun pengguna tidak aktif.',
            ], 403);
        }

        if ($pengguna->peran !== 'Admin' && $this->isSettingTrue('maintenance_mode')) {
            $maintenanceMsg = $this->getSettingValue(
                'maintenance_message',
                'Sistem sedang dalam pemeliharaan berkala. Silakan coba beberapa saat lagi.'
            );

            return response()->json([
                'status' => 'error',
                'message' => $maintenanceMsg,
            ], 503);
        }

        $this->recordActivity($pengguna->id, 'LOGIN', 'Pengguna login melalui API.');

        $token = $this->jwtService->generateToken($pengguna);

        return response()->json([
            'status' => 'success',
            'message' => 'Login berhasil.',
            'data' => [
                'pengguna' => $pengguna,
                'access_token' => $token,
                'token_type' => 'Bearer',
                'expires_in' => $this->jwtService->getTtlSeconds(),
            ],
        ], 200);
    }

    /**
     * GET /api/me
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data' => $this->authPengguna($request),
        ], 200);
    }

    /**
     * PUT /api/profile
     */
    public function updateProfile(Request $request): JsonResponse
    {
        $pengguna = $this->authPengguna($request);

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('pengguna', 'email')->ignore($pengguna->id)],
        ]);

        $pengguna->update($validated);
        $this->recordActivity($pengguna->id, 'UPDATE_PROFIL', 'Memperbarui informasi profil akun.');

        return response()->json([
            'status' => 'success',
            'message' => 'Profil berhasil diperbarui.',
            'data' => $pengguna->fresh(),
        ], 200);
    }

    /**
     * PUT /api/profile/password
     */
    public function updatePassword(Request $request): JsonResponse
    {
        $pengguna = $this->authPengguna($request);

        $validated = $request->validate([
            'kata_sandi_lama' => ['required', 'string'],
            'kata_sandi_baru' => ['required', 'string', 'min:6', 'max:255', 'confirmed'],
        ]);

        if (! $this->verifyPassword($validated['kata_sandi_lama'], $pengguna)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kata sandi lama tidak sesuai.',
            ], 422);
        }

        $pengguna->update([
            'kata_sandi' => Hash::make($validated['kata_sandi_baru']),
        ]);

        $this->recordActivity($pengguna->id, 'CHANGE_PASSWORD', 'Mengubah kata sandi akun.');

        return response()->json([
            'status' => 'success',
            'message' => 'Kata sandi berhasil diperbarui.',
        ], 200);
    }

    /**
     * GET /api/admin/users (Admin only - kept for backward compatibility)
     */
    public function listUsers(): JsonResponse
    {
        $users = Pengguna::orderBy('id')->get();

        return response()->json([
            'status' => 'success',
            'data' => $users,
        ], 200);
    }

    /**
     * GET /api/admin/logs (Admin only - kept for backward compatibility)
     */
    public function listLogs(): JsonResponse
    {
        $logs = LogAktivitas::with('pengguna:id,nama,email,peran')
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $logs,
        ], 200);
    }

    private function verifyPassword(string $plainPassword, ?Pengguna $pengguna): bool
    {
        if ($pengguna === null) {
            return false;
        }

        return Hash::check($plainPassword, $pengguna->kata_sandi)
            || (! str_starts_with($pengguna->kata_sandi, '$2y$') && hash_equals($pengguna->kata_sandi, $plainPassword));
    }

    private function isSettingTrue(string $key): bool
    {
        if (! Schema::hasTable('pengaturan_aplikasi')) {
            return false;
        }

        return PengaturanAplikasi::getBool($key, false);
    }

    private function isSettingFalse(string $key): bool
    {
        if (! Schema::hasTable('pengaturan_aplikasi')) {
            return false;
        }

        return ! PengaturanAplikasi::getBool($key, true);
    }

    private function getSettingValue(string $key, string $default): string
    {
        if (! Schema::hasTable('pengaturan_aplikasi')) {
            return $default;
        }

        return PengaturanAplikasi::getValue($key, $default) ?? $default;
    }
}
