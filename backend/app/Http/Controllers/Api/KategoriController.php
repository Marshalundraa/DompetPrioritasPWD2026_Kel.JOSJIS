<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use App\Models\PengaturanAplikasi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class KategoriController extends Controller
{
    use ApiHelperTrait;

    /**
     * GET /api/kategori
     * Returns default categories + current user's own custom categories (or all defaults for Admin).
     */
    public function index(Request $request): JsonResponse
    {
        $pengguna = $this->authPengguna($request);

        $query = Kategori::orderBy('jenis')->orderBy('nama');

        if ($pengguna->peran === 'Admin') {
            if ($request->query('scope') === 'default') {
                $query->where('apakah_bawaan', true);
            }
        } else {
            $query->where(function ($q) use ($pengguna) {
                $q->where('apakah_bawaan', true)
                    ->orWhere('id_pengguna', $pengguna->id);
            });
        }

        if ($jenis = $request->query('jenis')) {
            $query->where('jenis', $jenis);
        }

        return response()->json([
            'status' => 'success',
            'data' => $query->get(),
        ], 200);
    }

    /**
     * POST /api/kategori (Admin only - kept for M02 RBAC)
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
    public function show(Request $request, int $id): JsonResponse
    {
        $kategori = Kategori::find($id);

        if (! $kategori) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kategori tidak ditemukan.',
            ], 404);
        }

        $pengguna = $this->authPengguna($request);
        if ($pengguna->peran !== 'Admin' && ! $kategori->apakah_bawaan && (int) $kategori->id_pengguna !== $pengguna->id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akses ditolak.',
            ], 403);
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

    /**
     * POST /api/user/kategori (User custom category)
     */
    public function userStore(Request $request): JsonResponse
    {
        $pengguna = $this->authPengguna($request);

        $maxCustom = 20;
        if (Schema::hasTable('pengaturan_aplikasi')) {
            $maxCustom = max(1, (int) (PengaturanAplikasi::getValue('max_custom_categories', '20') ?? 20));
        }

        $currentCount = Kategori::where('id_pengguna', $pengguna->id)
            ->where('apakah_bawaan', false)
            ->count();

        if ($currentCount >= $maxCustom) {
            return response()->json([
                'status' => 'error',
                'message' => "Anda telah mencapai batas maksimal {$maxCustom} kategori kustom.",
            ], 422);
        }

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'jenis' => ['required', 'in:Pemasukan,Pengeluaran'],
        ]);

        $kategori = Kategori::create([
            'id_pengguna' => $pengguna->id,
            'nama' => $validated['nama'],
            'jenis' => $validated['jenis'],
            'apakah_bawaan' => false,
        ]);

        $this->recordActivity($pengguna->id, 'CREATE_KATEGORI_KUSTOM', 'Membuat kategori kustom: ' . $kategori->nama);

        return response()->json([
            'status' => 'success',
            'message' => 'Kategori kustom berhasil ditambahkan.',
            'data' => $kategori,
        ], 201);
    }

    /**
     * PUT /api/user/kategori/{id}
     */
    public function userUpdate(Request $request, int $id): JsonResponse
    {
        $pengguna = $this->authPengguna($request);
        $kategori = Kategori::find($id);

        if (! $kategori) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kategori tidak ditemukan.',
            ], 404);
        }

        if ($kategori->apakah_bawaan || (int) $kategori->id_pengguna !== $pengguna->id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kategori bawaan atau milik pengguna lain tidak dapat diubah.',
            ], 403);
        }

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'jenis' => ['required', 'in:Pemasukan,Pengeluaran'],
        ]);

        $kategori->update($validated);
        $this->recordActivity($pengguna->id, 'UPDATE_KATEGORI_KUSTOM', 'Memperbarui kategori kustom: ' . $kategori->nama);

        return response()->json([
            'status' => 'success',
            'message' => 'Kategori kustom berhasil diperbarui.',
            'data' => $kategori,
        ], 200);
    }

    /**
     * DELETE /api/user/kategori/{id}
     */
    public function userDestroy(Request $request, int $id): JsonResponse
    {
        $pengguna = $this->authPengguna($request);
        $kategori = Kategori::find($id);

        if (! $kategori) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kategori tidak ditemukan.',
            ], 404);
        }

        if ($kategori->apakah_bawaan || (int) $kategori->id_pengguna !== $pengguna->id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kategori bawaan atau milik pengguna lain tidak dapat dihapus.',
            ], 403);
        }

        if ($kategori->transaksi()->exists() || $kategori->anggaran()->exists()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kategori tidak dapat dihapus karena masih digunakan oleh transaksi atau anggaran.',
            ], 409);
        }

        $nama = $kategori->nama;
        $kategori->delete();

        $this->recordActivity($pengguna->id, 'DELETE_KATEGORI_KUSTOM', 'Menghapus kategori kustom: ' . $nama);

        return response()->json([
            'status' => 'success',
            'message' => 'Kategori kustom berhasil dihapus.',
        ], 200);
    }
}
