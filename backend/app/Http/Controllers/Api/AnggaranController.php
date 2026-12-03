<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Anggaran;
use App\Models\Transaksi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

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
            ->where('id_pengguna', $pengguna->id)
            ->orderByDesc('tahun')
            ->orderByDesc('bulan');

        if ($bulan = $request->query('bulan')) {
            $query->where('bulan', (int) $bulan);
        }

        if ($tahun = $request->query('tahun')) {
            $query->where('tahun', (int) $tahun);
        }

        $items = $query->get()->map(fn (Anggaran $item) => $this->appendRealization($item));

        return response()->json([
            'status' => 'success',
            'data' => $items,
        ], 200);
    }

    /**
     * POST /api/anggaran
     */
    public function store(Request $request): JsonResponse
    {
        $pengguna = $this->authPengguna($request);
        $validated = $this->validatedData($request);

        $exists = Anggaran::where('id_pengguna', $pengguna->id)
            ->where('id_kategori', $validated['id_kategori'])
            ->where('bulan', $validated['bulan'])
            ->where('tahun', $validated['tahun'])
            ->exists();

        if ($exists) {
            return response()->json([
                'status' => 'error',
                'message' => 'Anggaran untuk kategori dan periode bulan/tahun tersebut sudah ada.',
            ], 409);
        }

        $validated['id_pengguna'] = $pengguna->id;

        $anggaran = Anggaran::create($validated);
        $anggaran->load(['pengguna:id,nama', 'kategori:id,nama,jenis']);

        $this->recordActivity(
            $pengguna->id,
            'CREATE_ANGGARAN',
            'Membuat anggaran #' . $anggaran->id . ' (' . ($anggaran->kategori?->nama ?? '') . ')'
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Anggaran berhasil dibuat.',
            'data' => $this->appendRealization($anggaran),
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
            'data' => $this->appendRealization($anggaran),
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

        $validated = $this->validatedData($request);

        $duplicate = Anggaran::where('id_pengguna', $anggaran->id_pengguna)
            ->where('id_kategori', $validated['id_kategori'])
            ->where('bulan', $validated['bulan'])
            ->where('tahun', $validated['tahun'])
            ->where('id', '!=', $anggaran->id)
            ->exists();

        if ($duplicate) {
            return response()->json([
                'status' => 'error',
                'message' => 'Anggaran untuk kategori dan periode bulan/tahun tersebut sudah ada.',
            ], 409);
        }

        $anggaran->update($validated);
        $anggaran->load(['pengguna:id,nama', 'kategori:id,nama,jenis']);

        $this->recordActivity(
            $this->authPengguna($request)->id,
            'UPDATE_ANGGARAN',
            'Memperbarui anggaran #' . $anggaran->id
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Anggaran berhasil diperbarui.',
            'data' => $this->appendRealization($anggaran),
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

        $this->recordActivity(
            $this->authPengguna($request)->id,
            'DELETE_ANGGARAN',
            'Menghapus anggaran #' . $id
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Anggaran berhasil dihapus.',
        ], 200);
    }

    private function appendRealization(Anggaran $anggaran): array
    {
        $start = Carbon::createFromDate($anggaran->tahun, $anggaran->bulan, 1)->startOfMonth()->toDateString();
        $end = Carbon::createFromDate($anggaran->tahun, $anggaran->bulan, 1)->endOfMonth()->toDateString();

        $terpakai = (float) Transaksi::where('id_pengguna', $anggaran->id_pengguna)
            ->where('id_kategori', $anggaran->id_kategori)
            ->where('jenis', 'Pengeluaran')
            ->whereBetween('tanggal_transaksi', [$start, $end])
            ->sum('nominal');

        $batas = (float) $anggaran->nominal;
        $persentase = $batas > 0 ? round(($terpakai / $batas) * 100, 1) : 0;

        $data = $anggaran->toArray();
        $data['terpakai'] = $terpakai;
        $data['sisa'] = $batas - $terpakai;
        $data['persentase'] = $persentase;
        $data['status_anggaran'] = $persentase >= 100 ? 'melebihi' : ($persentase >= 80 ? 'peringatan' : 'aman');

        return $data;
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
