<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class KategoriController extends Controller
{
    use ApiHelperTrait;

    /**
     * GET /api/kategori
     */
    public function index(): JsonResponse
    {
        $categories = Kategori::orderBy('jenis')->orderBy('nama')->get();

        return response()->json([
            'status' => 'success',
            'data' => $categories,
        ], 200);
    }

    /**
     * POST /api/kategori (Admin only)
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'jenis' => ['required', 'in:Pemasukan,Pengeluaran'],
            'apakah_bawaan' => ['sometimes', 'boolean'],
        ]);

        $pengguna = $this->authPengguna($request);

        $kategori = Kategori::create([
            'id_pengguna' => $pengguna->id,
            'nama' => $validated['nama'],
            'jenis' => $validated['jenis'],
            'apakah_bawaan' => (bool) ($validated['apakah_bawaan'] ?? false),
        ]);

        $this->recordActivity($pengguna->id, 'CREATE_KATEGORI', 'Membuat kategori #' . $kategori->id . ' (' . $kategori->nama . ')');

        return response()->json([
            'status' => 'success',
            'message' => 'Kategori berhasil dibuat.',
            'data' => $kategori,
        ], 201);
    }

    /**
     * GET /api/kategori/{id}
     */
    public function show(int $id): JsonResponse
    {
        $kategori = Kategori::find($id);

        if (! $kategori) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kategori tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $kategori,
        ], 200);
    }

    /**
     * PUT /api/kategori/{id} (Admin only)
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $kategori = Kategori::find($id);

        if (! $kategori) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kategori tidak ditemukan.',
            ], 404);
        }

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'jenis' => ['required', 'in:Pemasukan,Pengeluaran'],
            'apakah_bawaan' => ['sometimes', 'boolean'],
        ]);

        $kategori->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Kategori berhasil diperbarui.',
            'data' => $kategori,
        ], 200);
    }

    /**
     * DELETE /api/kategori/{id} (Admin only)
     */
    public function destroy(int $id): JsonResponse
    {
        $kategori = Kategori::find($id);

        if (! $kategori) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kategori tidak ditemukan.',
            ], 404);
        }

        if ($kategori->transaksi()->exists() || $kategori->anggaran()->exists()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kategori tidak dapat dihapus karena masih digunakan oleh transaksi atau anggaran.',
            ], 409);
        }

        $kategori->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Kategori berhasil dihapus.',
        ], 200);
    }
}
