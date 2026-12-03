<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TargetTabungan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TargetTabunganController extends Controller
{
    use ApiHelperTrait;

    /**
     * GET /api/target-tabungan
     */
    public function index(Request $request): JsonResponse
    {
        $pengguna = $this->authPengguna($request);

        $query = TargetTabungan::with('pengguna:id,nama')->orderBy('tanggal_target');

        if ($pengguna->peran !== 'Admin') {
            $query->where('id_pengguna', $pengguna->id);
        }

        return response()->json([
            'status' => 'success',
            'data' => $query->get(),
        ], 200);
    }

    /**
     * POST /api/target-tabungan
     */
    public function store(Request $request): JsonResponse
    {
        $pengguna = $this->authPengguna($request);
        $validated = $this->validatedData($request);
        $validated['id_pengguna'] = $pengguna->id;
        $validated['jumlah_terkumpul'] = $validated['jumlah_terkumpul'] ?? 0;

        $target = TargetTabungan::create($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Target tabungan berhasil dibuat.',
            'data' => $target,
        ], 201);
    }

    /**
     * GET /api/target-tabungan/{id}
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $target = TargetTabungan::with('transaksiTabungan')->find($id);

        if (! $target) {
            return response()->json([
                'status' => 'error',
                'message' => 'Target tabungan tidak ditemukan.',
            ], 404);
        }

        if ($denied = $this->denyIfNotOwner($request, $target->id_pengguna)) {
            return $denied;
        }

        return response()->json([
            'status' => 'success',
            'data' => $target,
        ], 200);
    }

    /**
     * PUT /api/target-tabungan/{id}
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $target = TargetTabungan::find($id);

        if (! $target) {
            return response()->json([
                'status' => 'error',
                'message' => 'Target tabungan tidak ditemukan.',
            ], 404);
        }

        if ($denied = $this->denyIfNotOwner($request, $target->id_pengguna)) {
            return $denied;
        }

        $target->update($this->validatedData($request));

        return response()->json([
            'status' => 'success',
            'message' => 'Target tabungan berhasil diperbarui.',
            'data' => $target,
        ], 200);
    }

    /**
     * DELETE /api/target-tabungan/{id}
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $target = TargetTabungan::find($id);

        if (! $target) {
            return response()->json([
                'status' => 'error',
                'message' => 'Target tabungan tidak ditemukan.',
            ], 404);
        }

        if ($denied = $this->denyIfNotOwner($request, $target->id_pengguna)) {
            return $denied;
        }

        $target->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Target tabungan berhasil dihapus.',
        ], 200);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedData(Request $request): array
    {
        return $request->validate([
            'nama_target' => ['required', 'string', 'max:255'],
            'jumlah_target' => ['required', 'numeric', 'min:1'],
            'jumlah_terkumpul' => ['sometimes', 'numeric', 'min:0'],
            'tanggal_target' => ['required', 'date'],
        ]);
    }
}
