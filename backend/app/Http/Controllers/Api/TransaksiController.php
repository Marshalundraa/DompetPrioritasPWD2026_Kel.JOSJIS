<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use App\Models\Transaksi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TransaksiController extends Controller
{
    use ApiHelperTrait;

    /**
     * GET /api/transaksi
     */
    public function index(Request $request): JsonResponse
    {
        $pengguna = $this->authPengguna($request);

        $query = Transaksi::with(['pengguna:id,nama,email', 'kategori:id,nama,jenis,apakah_bawaan'])
            ->where('id_pengguna', $pengguna->id)
            ->orderByDesc('tanggal_transaksi')
            ->orderByDesc('id');

        if ($jenis = $request->query('jenis')) {
            $query->where('jenis', $jenis);
        }

        if ($kategoriId = $request->query('id_kategori')) {
            $query->where('id_kategori', (int) $kategoriId);
        }

        if ($dari = $request->query('tanggal_dari')) {
            $query->whereDate('tanggal_transaksi', '>=', $dari);
        }

        if ($sampai = $request->query('tanggal_sampai')) {
            $query->whereDate('tanggal_transaksi', '<=', $sampai);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('deskripsi', 'like', '%' . $search . '%')
                    ->orWhereHas('kategori', fn ($kq) => $kq->where('nama', 'like', '%' . $search . '%'));
            });
        }

        $items = $query->get();

        return response()->json([
            'status' => 'success',
            'data' => $items,
        ], 200);
    }

    /**
     * POST /api/transaksi
     */
    public function store(Request $request): JsonResponse
    {
        $pengguna = $this->authPengguna($request);
        $validated = $this->validatedData($request);

        if ($error = $this->validateCategoryOwnership($pengguna->id, (int) $validated['id_kategori'])) {
            return $error;
        }

        $validated['id_pengguna'] = $pengguna->id;

        $transaksi = Transaksi::create($validated);
        $transaksi->load(['pengguna:id,nama,email', 'kategori:id,nama,jenis']);

        $this->recordActivity(
            $pengguna->id,
            'CREATE_TRANSAKSI',
            'Membuat transaksi #' . $transaksi->id . ' (' . $transaksi->jenis . ' Rp ' . $transaksi->nominal . ')'
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Transaksi berhasil dibuat.',
            'data' => $transaksi,
        ], 201);
    }

    /**
     * GET /api/transaksi/{id}
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $transaksi = Transaksi::with(['pengguna:id,nama,email', 'kategori:id,nama,jenis'])->find($id);

        if (! $transaksi) {
            return response()->json([
                'status' => 'error',
                'message' => 'Transaksi tidak ditemukan.',
            ], 404);
        }

        if ($denied = $this->denyIfNotOwner($request, $transaksi->id_pengguna)) {
            return $denied;
        }

        return response()->json([
            'status' => 'success',
            'data' => $transaksi,
        ], 200);
    }

    /**
     * PUT /api/transaksi/{id}
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $transaksi = Transaksi::find($id);

        if (! $transaksi) {
            return response()->json([
                'status' => 'error',
                'message' => 'Transaksi tidak ditemukan.',
            ], 404);
        }

        if ($denied = $this->denyIfNotOwner($request, $transaksi->id_pengguna)) {
            return $denied;
        }

        $validated = $this->validatedData($request);

        if ($error = $this->validateCategoryOwnership($transaksi->id_pengguna, (int) $validated['id_kategori'])) {
            return $error;
        }

        $transaksi->update($validated);
        $transaksi->load(['pengguna:id,nama,email', 'kategori:id,nama,jenis']);

        $this->recordActivity(
            $this->authPengguna($request)->id,
            'UPDATE_TRANSAKSI',
            'Memperbarui transaksi #' . $transaksi->id
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Transaksi berhasil diperbarui.',
            'data' => $transaksi,
        ], 200);
    }

    /**
     * DELETE /api/transaksi/{id}
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $transaksi = Transaksi::find($id);

        if (! $transaksi) {
            return response()->json([
                'status' => 'error',
                'message' => 'Transaksi tidak ditemukan.',
            ], 404);
        }

        if ($denied = $this->denyIfNotOwner($request, $transaksi->id_pengguna)) {
            return $denied;
        }

        $transaksi->delete();

        $this->recordActivity(
            $this->authPengguna($request)->id,
            'DELETE_TRANSAKSI',
            'Menghapus transaksi #' . $id
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Transaksi berhasil dihapus.',
        ], 200);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedData(Request $request): array
    {
        return $request->validate([
            'id_kategori' => ['required', 'integer', 'exists:kategori,id'],
            'jenis' => ['required', 'in:Pemasukan,Pengeluaran'],
            'nominal' => ['required', 'numeric', 'min:1'],
            'tanggal_transaksi' => ['required', 'date'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
        ]);
    }

    private function validateCategoryOwnership(int $userId, int $categoryId): ?JsonResponse
    {
        $kategori = Kategori::find($categoryId);
        if (! $kategori) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kategori tidak ditemukan.',
            ], 404);
        }

        if (! $kategori->apakah_bawaan && $kategori->id_pengguna !== null && (int) $kategori->id_pengguna !== $userId) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kategori bukan milik Anda.',
            ], 403);
        }

        return null;
    }
}
