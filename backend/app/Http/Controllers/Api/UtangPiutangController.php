<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PembayaranUtangPiutang;
use App\Models\UtangPiutang;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UtangPiutangController extends Controller
{
    use ApiHelperTrait;

    /**
     * GET /api/utang-piutang
     */
    public function index(Request $request): JsonResponse
    {
        $pengguna = $this->authPengguna($request);

        $query = UtangPiutang::with('pembayaran')
            ->where('id_pengguna', $pengguna->id)
            ->orderByRaw("CASE WHEN status = 'Lunas' THEN 1 ELSE 0 END")
            ->orderBy('tanggal_jatuh_tempo')
            ->orderByDesc('id');

        if ($jenis = $request->query('jenis')) {
            $query->where('jenis', $jenis);
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('pihak', 'like', '%' . $search . '%')
                    ->orWhere('deskripsi', 'like', '%' . $search . '%');
            });
        }

        $items = $query->get()->map(fn (UtangPiutang $item) => $this->formatItem($item));

        return response()->json([
            'status' => 'success',
            'data' => $items,
        ], 200);
    }

    /**
     * POST /api/utang-piutang
     */
    public function store(Request $request): JsonResponse
    {
        $pengguna = $this->authPengguna($request);
        $validated = $this->validatedData($request);
        $validated['id_pengguna'] = $pengguna->id;
        $validated['jumlah_terbayar'] = (float) ($validated['jumlah_terbayar'] ?? 0);
        $validated['status'] = $this->resolveStatus((float) $validated['nominal'], $validated['jumlah_terbayar']);

        $item = UtangPiutang::create($validated);
        $item->load('pembayaran');

        $this->recordActivity(
            $pengguna->id,
            'CREATE_UTANG_PIUTANG',
            'Mencatat ' . $item->jenis . ' dengan ' . $item->pihak . ' (Rp ' . $item->nominal . ')'
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Data utang/piutang berhasil ditambahkan.',
            'data' => $this->formatItem($item),
        ], 201);
    }

    /**
     * GET /api/utang-piutang/{id}
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $item = UtangPiutang::with('pembayaran')->find($id);

        if (! $item) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data utang/piutang tidak ditemukan.',
            ], 404);
        }

        if ($denied = $this->denyIfNotOwner($request, $item->id_pengguna)) {
            return $denied;
        }

        return response()->json([
            'status' => 'success',
            'data' => $this->formatItem($item),
        ], 200);
    }

    /**
     * PUT /api/utang-piutang/{id}
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $item = UtangPiutang::find($id);

        if (! $item) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data utang/piutang tidak ditemukan.',
            ], 404);
        }

        if ($denied = $this->denyIfNotOwner($request, $item->id_pengguna)) {
            return $denied;
        }

        $validated = $this->validatedData($request);
        $terbayar = array_key_exists('jumlah_terbayar', $validated)
            ? (float) $validated['jumlah_terbayar']
            : (float) $item->jumlah_terbayar;

        if ($terbayar > (float) $validated['nominal']) {
            return response()->json([
                'status' => 'error',
                'message' => 'Jumlah terbayar tidak boleh melebihi nominal utama.',
            ], 422);
        }

        $validated['jumlah_terbayar'] = $terbayar;
        $validated['status'] = $this->resolveStatus((float) $validated['nominal'], $terbayar);

        $item->update($validated);
        $item->load('pembayaran');

        $this->recordActivity(
            $this->authPengguna($request)->id,
            'UPDATE_UTANG_PIUTANG',
            'Memperbarui ' . $item->jenis . ' #' . $item->id
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Data utang/piutang berhasil diperbarui.',
            'data' => $this->formatItem($item),
        ], 200);
    }

    /**
     * DELETE /api/utang-piutang/{id}
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $item = UtangPiutang::find($id);

        if (! $item) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data utang/piutang tidak ditemukan.',
            ], 404);
        }

        if ($denied = $this->denyIfNotOwner($request, $item->id_pengguna)) {
            return $denied;
        }

        $item->delete();

        $this->recordActivity(
            $this->authPengguna($request)->id,
            'DELETE_UTANG_PIUTANG',
            'Menghapus data utang/piutang #' . $id
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Data utang/piutang berhasil dihapus.',
        ], 200);
    }

    /**
     * POST /api/utang-piutang/{id}/bayar
     */
    public function bayar(Request $request, int $id): JsonResponse
    {
        $item = UtangPiutang::find($id);

        if (! $item) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data utang/piutang tidak ditemukan.',
            ], 404);
        }

        if ($denied = $this->denyIfNotOwner($request, $item->id_pengguna)) {
            return $denied;
        }

        $validated = $request->validate([
            'nominal' => ['required', 'numeric', 'min:1'],
            'tanggal_bayar' => ['required', 'date'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $nominalBayar = (float) $validated['nominal'];
        $sisa = max(0, (float) $item->nominal - (float) $item->jumlah_terbayar);

        if ($sisa <= 0) {
            return response()->json([
                'status' => 'error',
                'message' => 'Utang/piutang ini sudah lunas.',
            ], 422);
        }

        if ($nominalBayar > $sisa) {
            return response()->json([
                'status' => 'error',
                'message' => 'Nominal pembayaran melebihi sisa tagihan (Rp ' . number_format($sisa, 0, ',', '.') . ').',
            ], 422);
        }

        DB::transaction(function () use ($item, $validated, $nominalBayar) {
            PembayaranUtangPiutang::create([
                'id_utang_piutang' => $item->id,
                'nominal' => $nominalBayar,
                'tanggal_bayar' => $validated['tanggal_bayar'],
                'catatan' => $validated['catatan'] ?? null,
            ]);

            $terbayarBaru = (float) $item->jumlah_terbayar + $nominalBayar;
            $item->update([
                'jumlah_terbayar' => $terbayarBaru,
                'status' => $this->resolveStatus((float) $item->nominal, $terbayarBaru),
            ]);
        });

        $item->refresh();
        $item->load('pembayaran');

        $this->recordActivity(
            $this->authPengguna($request)->id,
            'BAYAR_UTANG_PIUTANG',
            'Pembayaran ' . $item->jenis . ' (' . $item->pihak . ') sebesar Rp ' . $nominalBayar
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Pembayaran berhasil dicatat.',
            'data' => $this->formatItem($item),
        ], 201);
    }

    private function resolveStatus(float $nominal, float $terbayar): string
    {
        if ($terbayar >= $nominal) {
            return 'Lunas';
        }
        if ($terbayar > 0) {
            return 'Sebagian';
        }

        return 'Belum Lunas';
    }

    private function formatItem(UtangPiutang $item): array
    {
        $nominal = (float) $item->nominal;
        $terbayar = (float) $item->jumlah_terbayar;
        $sisa = max(0, $nominal - $terbayar);
        $persentase = $nominal > 0 ? min(100, round(($terbayar / $nominal) * 100, 1)) : 0;

        $data = $item->toArray();
        $data['sisa'] = $sisa;
        $data['persentase'] = $persentase;

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedData(Request $request): array
    {
        return $request->validate([
            'jenis' => ['required', 'in:Utang,Piutang'],
            'pihak' => ['required', 'string', 'max:255'],
            'nominal' => ['required', 'numeric', 'min:1'],
            'jumlah_terbayar' => ['sometimes', 'numeric', 'min:0'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_jatuh_tempo' => ['nullable', 'date'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
        ]);
    }
}
