<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LogAktivitas;
use App\Models\Pengguna;
use App\Services\JwtService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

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

        $passwordValid = $pengguna !== null && (
            Hash::check($validated['kata_sandi'], $pengguna->kata_sandi)
            || (! str_starts_with($pengguna->kata_sandi, '$2y$') && hash_equals($pengguna->kata_sandi, $validated['kata_sandi']))
        );

        if (! $passwordValid) {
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
     * GET /api/admin/users (Admin only)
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
     * GET /api/admin/logs (Admin only)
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
}
