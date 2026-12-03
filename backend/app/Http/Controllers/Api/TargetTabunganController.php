<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TargetTabungan;
use App\Models\TransaksiTabungan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TargetTabunganController extends Controller
{
    use ApiHelperTrait;

    /**
     * GET /api/target-tabungan
     */
    public function index(Request $request): JsonResponse
    {
        $pengguna = $this->authPengguna($request);

        $items = TargetTabungan::with([
            'pengguna:id,nama',
            'transaksiTabungan' => fn ($q) => $q->orderByDesc('tanggal_transaksi')->orderByDesc('id'),
        ])
            ->where('id_pengguna', $pengguna->id)
            ->orderBy('tanggal_target')
            ->get()
            ->map(fn (TargetTabungan $item) => $this->formatTarget($item));

        return response()->json([
            'status' => 'success',
            'data' => $items,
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
        $target->load('transaksiTabungan');

        $this->recordActivity(
            $pengguna->id,
            'CREATE_TABUNGAN',
            'Membuat target tabungan #' . $target->id . ' (' . $target->nama_target . ')'
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Target tabungan berhasil dibuat.',
            'data' => $this->formatTarget($target),
        ], 201);
    }

    /**
     * GET /api/target-tabungan/{id}
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $target = TargetTabungan::with([
            'transaksiTabungan' => fn ($q) => $q->orderByDesc('tanggal_transaksi')->orderByDesc('id'),
        ])->find($id);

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
            'data' => $this->formatTarget($target),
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
        $target->load('transaksiTabungan');

        $this->recordActivity(
            $this->authPengguna($request)->id,
            'UPDATE_TABUNGAN',
            'Memperbarui target tabungan #' . $target->id
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Target tabungan berhasil diperbarui.',
            'data' => $this->formatTarget($target),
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

        $this->recordActivity(
            $this->authPengguna($request)->id,
            'DELETE_TABUNGAN',
            'Menghapus target tabungan #' . $id
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Target tabungan berhasil dihapus.',
        ], 200);
    }

    /**
     * POST /api/target-tabungan/{id}/transaksi
     */
    public function storeTransaction(Request $request, int $id): JsonResponse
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

        $validated = $request->validate([
            'jenis' => ['required', 'in:Setor,Tarik'],
            'nominal' => ['required', 'numeric', 'min:1'],
            'tanggal_transaksi' => ['required', 'date'],
            'deskripsi' => ['nullable', 'string', 'max:500'],
        ]);

        $nominal = (float) $validated['nominal'];
        $current = (float) $target->jumlah_terkumpul;

        if ($validated['jenis'] === 'Tarik' && $nominal > $current) {
            return response()->json([
                'status' => 'error',
                'message' => 'Saldo tabungan terkumpul tidak mencukupi untuk penarikan ini.',
            ], 422);
        }

        DB::transaction(function () use ($target, $validated, $nominal, $current) {
            TransaksiTabungan::create([
                'id_target_tabungan' => $target->id,
                'jenis' => $validated['jenis'],
                'nominal' => $nominal,
                'tanggal_transaksi' => $validated['tanggal_transaksi'],
                'deskripsi' => $validated['deskripsi'] ?? null,
            ]);

            $updatedBalance = $validated['jenis'] === 'Setor'
                ? $current + $nominal
                : max(0, $current - $nominal);

            $target->update(['jumlah_terkumpul' => $updatedBalance]);
        });

        $target->refresh();
        $target->load(['transaksiTabungan' => fn ($q) => $q->orderByDesc('tanggal_transaksi')->orderByDesc('id')]);

        $this->recordActivity(
            $this->authPengguna($request)->id,
            strtoupper($validated['jenis']) . '_TABUNGAN',
            $validated['jenis'] . ' tabungan "' . $target->nama_target . '" sebesar Rp ' . $nominal
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Transaksi tabungan berhasil dicatat.',
            'data' => $this->formatTarget($target),
        ], 201);
    }

    private function formatTarget(TargetTabungan $target): array
    {
        $jumlahTarget = (float) $target->jumlah_target;
        $terkumpul = (float) $target->jumlah_terkumpul;
        $persentase = $jumlahTarget > 0 ? min(100, round(($terkumpul / $jumlahTarget) * 100, 1)) : 0;

        $data = $target->toArray();
        $data['sisa_target'] = max(0, $jumlahTarget - $terkumpul);
        $data['persentase'] = $persentase;
        $data['tercapai'] = $terkumpul >= $jumlahTarget;

        return $data;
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
