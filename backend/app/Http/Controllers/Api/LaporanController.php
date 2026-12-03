<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TargetTabungan;
use App\Models\Transaksi;
use App\Models\UtangPiutang;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class LaporanController extends Controller
{
    use ApiHelperTrait;

    /**
     * GET /api/laporan
     */
    public function index(Request $request): JsonResponse
    {
        $pengguna = $this->authPengguna($request);
        $now = Carbon::now();

        $dari = $request->query('tanggal_dari');
        $sampai = $request->query('tanggal_sampai');

        if (! $dari || ! $sampai) {
            $bulan = (int) $request->query('bulan', $now->month);
            $tahun = (int) $request->query('tahun', $now->year);
            $start = Carbon::createFromDate($tahun, $bulan, 1)->startOfMonth();
            $end = $start->copy()->endOfMonth();
            $dari = $start->toDateString();
            $sampai = $end->toDateString();
        }

        $transactions = Transaksi::with('kategori:id,nama,jenis')
            ->where('id_pengguna', $pengguna->id)
            ->whereBetween('tanggal_transaksi', [$dari, $sampai])
            ->orderByDesc('tanggal_transaksi')
            ->orderByDesc('id')
            ->get();

        $totalPemasukan = (float) $transactions->where('jenis', 'Pemasukan')->sum('nominal');
        $totalPengeluaran = (float) $transactions->where('jenis', 'Pengeluaran')->sum('nominal');
        $selisih = $totalPemasukan - $totalPengeluaran;
        $rasioHemat = $totalPemasukan > 0 ? round(($selisih / $totalPemasukan) * 100, 1) : 0;

        $breakdown = function (string $jenis, float $grandTotal) use ($transactions) {
            return $transactions->where('jenis', $jenis)
                ->groupBy('id_kategori')
                ->map(function ($items) use ($grandTotal) {
                    $total = (float) $items->sum('nominal');
                    $first = $items->first();

                    return [
                        'id_kategori' => $first?->id_kategori,
                        'kategori' => $first?->kategori?->nama ?? 'Lainnya',
                        'jumlah_transaksi' => $items->count(),
                        'total' => $total,
                        'persentase' => $grandTotal > 0 ? round(($total / $grandTotal) * 100, 1) : 0,
                    ];
                })
                ->sortByDesc('total')
                ->values();
        };

        $allTx = Transaksi::where('id_pengguna', $pengguna->id)->get();
        $endRef = Carbon::parse($sampai)->startOfMonth();
        $trenBulanan = [];
        for ($i = 5; $i >= 0; $i--) {
            $cursor = $endRef->copy()->subMonths($i);
            $mStart = $cursor->copy()->startOfMonth()->toDateString();
            $mEnd = $cursor->copy()->endOfMonth()->toDateString();

            $slice = $allTx->filter(function (Transaksi $tx) use ($mStart, $mEnd) {
                $tgl = $tx->tanggal_transaksi?->format('Y-m-d');

                return $tgl !== null && $tgl >= $mStart && $tgl <= $mEnd;
            });

            $in = (float) $slice->where('jenis', 'Pemasukan')->sum('nominal');
            $out = (float) $slice->where('jenis', 'Pengeluaran')->sum('nominal');

            $trenBulanan[] = [
                'label' => $cursor->translatedFormat('M Y'),
                'pemasukan' => $in,
                'pengeluaran' => $out,
                'selisih' => $in - $out,
            ];
        }

        $savings = TargetTabungan::where('id_pengguna', $pengguna->id)->get();
        $debts = UtangPiutang::where('id_pengguna', $pengguna->id)->get();

        return response()->json([
            'status' => 'success',
            'data' => [
                'periode' => [
                    'tanggal_dari' => $dari,
                    'tanggal_sampai' => $sampai,
                ],
                'ringkasan' => [
                    'total_pemasukan' => $totalPemasukan,
                    'total_pengeluaran' => $totalPengeluaran,
                    'selisih_bersih' => $selisih,
                    'rasio_hemat' => $rasioHemat,
                    'jumlah_transaksi' => $transactions->count(),
                ],
                'per_kategori_pemasukan' => $breakdown('Pemasukan', $totalPemasukan),
                'per_kategori_pengeluaran' => $breakdown('Pengeluaran', $totalPengeluaran),
                'tren_bulanan' => $trenBulanan,
                'ringkasan_tabungan' => [
                    'jumlah_target' => $savings->count(),
                    'total_target' => (float) $savings->sum('jumlah_target'),
                    'total_terkumpul' => (float) $savings->sum('jumlah_terkumpul'),
                ],
                'ringkasan_utang_piutang' => [
                    'sisa_utang' => (float) $debts->where('jenis', 'Utang')->sum(fn ($d) => max(0, (float) $d->nominal - (float) $d->jumlah_terbayar)),
                    'sisa_piutang' => (float) $debts->where('jenis', 'Piutang')->sum(fn ($d) => max(0, (float) $d->nominal - (float) $d->jumlah_terbayar)),
                ],
                'daftar_transaksi' => $transactions,
            ],
        ], 200);
    }
}
