<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Anggaran;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AnggaranController extends Controller
{
    use ApiHelperTrait;

    /**
     * GET /api/anggaran
     */
    public function index(Request $request): JsonResponse
    {
        $pengguna = $this->authPengguna($request);

        $query = Anggaran::with(['pengguna:id,nama', 'kategori:id,nama,jenis'])
            ->orderByDesc('tahun')
            ->orderByDesc('bulan');

        if ($pengguna->peran !== 'Admin') {
            $query->where('id_pengguna', $pengguna->id);
        }

        return response()->json([
            'status' => 'success',
            'data' => $query->get(),
        ], 200);
    }

    /**
     * POST /api/anggaran
     */
    public function store(Request $request): JsonResponse
    {
        $pengguna = $this->authPengguna($request);
        $validated = $this->validatedData($request);
        $validated['id_pengguna'] = $pengguna->id;

        $anggaran = Anggaran::create($validated);
        $anggaran->load(['pengguna:id,nama', 'kategori:id,nama,jenis']);

        return response()->json([
            'status' => 'success',
            'message' => 'Anggaran berhasil dibuat.',
            'data' => $anggaran,
        ], 201);
    }

    /**
     * GET /api/anggaran/{id}
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $anggaran = Anggaran::with(['pengguna:id,nama', 'kategori:id,nama,jenis'])->find($id);

        if (! $anggaran) {
            return response()->json([
                'status' => 'error',
                'message' => 'Anggaran tidak ditemukan.',
            ], 404);
        }

        if ($denied = $this->denyIfNotOwner($request, $anggaran->id_pengguna)) {
            return $denied;
        }

        return response()->json([
            'status' => 'success',
            'data' => $anggaran,
        ], 200);
    }

    /**
     * PUT /api/anggaran/{id}
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $anggaran = Anggaran::find($id);

        if (! $anggaran) {
            return response()->json([
                'status' => 'error',
                'message' => 'Anggaran tidak ditemukan.',
            ], 404);
        }

        if ($denied = $this->denyIfNotOwner($request, $anggaran->id_pengguna)) {
            return $denied;
        }

        $anggaran->update($this->validatedData($request));
        $anggaran->load(['pengguna:id,nama', 'kategori:id,nama,jenis']);

        return response()->json([
            'status' => 'success',
            'message' => 'Anggaran berhasil diperbarui.',
            'data' => $anggaran,
        ], 200);
    }

    /**
     * DELETE /api/anggaran/{id}
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $anggaran = Anggaran::find($id);

        if (! $anggaran) {
            return response()->json([
                'status' => 'error',
                'message' => 'Anggaran tidak ditemukan.',
            ], 404);
        }

        if ($denied = $this->denyIfNotOwner($request, $anggaran->id_pengguna)) {
            return $denied;
        }

        $anggaran->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Anggaran berhasil dihapus.',
        ], 200);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedData(Request $request): array
    {
        return $request->validate([
            'id_kategori' => ['required', 'integer', 'exists:kategori,id'],
            'nominal' => ['required', 'numeric', 'min:1'],
            'bulan' => ['required', 'integer', 'between:1,12'],
            'tahun' => ['required', 'integer', 'between:2000,2100'],
        ]);
    }
}
