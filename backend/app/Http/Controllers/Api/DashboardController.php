<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Anggaran;
use App\Models\TargetTabungan;
use App\Models\Transaksi;
use App\Models\UtangPiutang;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    use ApiHelperTrait;

    /**
     * GET /api/dashboard
     */
    public function index(Request $request): JsonResponse
    {
        $pengguna = $this->authPengguna($request);
        $now = Carbon::now();
        $bulan = (int) $request->query('bulan', $now->month);
        $tahun = (int) $request->query('tahun', $now->year);

        $allTx = Transaksi::where('id_pengguna', $pengguna->id)->get();
        $totalPemasukanAll = (float) $allTx->where('jenis', 'Pemasukan')->sum('nominal');
        $totalPengeluaranAll = (float) $allTx->where('jenis', 'Pengeluaran')->sum('nominal');

        $monthStart = Carbon::createFromDate($tahun, $bulan, 1)->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();

        $monthTx = Transaksi::with('kategori:id,nama,jenis')
            ->where('id_pengguna', $pengguna->id)
            ->whereBetween('tanggal_transaksi', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->get();

        $pemasukanBulanIni = (float) $monthTx->where('jenis', 'Pemasukan')->sum('nominal');
        $pengeluaranBulanIni = (float) $monthTx->where('jenis', 'Pengeluaran')->sum('nominal');

        $budgets = Anggaran::with('kategori:id,nama,jenis')
            ->where('id_pengguna', $pengguna->id)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->get();

        $spentByCategory = $monthTx->where('jenis', 'Pengeluaran')
            ->groupBy('id_kategori')
            ->map(fn ($items) => (float) $items->sum('nominal'));

        $progresAnggaran = $budgets->map(function (Anggaran $budget) use ($spentByCategory) {
            $batas = (float) $budget->nominal;
            $terpakai = (float) ($spentByCategory[$budget->id_kategori] ?? 0);
            $persen = $batas > 0 ? round(($terpakai / $batas) * 100, 1) : 0;

            return [
                'id' => $budget->id,
                'kategori' => $budget->kategori?->nama ?? 'Lainnya',
                'nominal' => $batas,
                'terpakai' => $terpakai,
                'sisa' => $batas - $terpakai,
                'persentase' => $persen,
                'status' => $persen >= 100 ? 'melebihi' : ($persen >= 80 ? 'peringatan' : 'aman'),
            ];
        })->values();

        $savings = TargetTabungan::where('id_pengguna', $pengguna->id)
            ->orderBy('tanggal_target')
            ->get();

        $progresTabungan = $savings->map(function (TargetTabungan $item) {
            $target = (float) $item->jumlah_target;
            $terkumpul = (float) $item->jumlah_terkumpul;
            $persen = $target > 0 ? min(100, round(($terkumpul / $target) * 100, 1)) : 0;

            return [
                'id' => $item->id,
                'nama_target' => $item->nama_target,
                'jumlah_target' => $target,
                'jumlah_terkumpul' => $terkumpul,
                'tanggal_target' => $item->tanggal_target?->format('Y-m-d'),
                'persentase' => $persen,
            ];
        })->values();

        $debts = UtangPiutang::where('id_pengguna', $pengguna->id)->get();
        $sisaUtang = (float) $debts->where('jenis', 'Utang')->sum(fn ($d) => max(0, (float) $d->nominal - (float) $d->jumlah_terbayar));
        $sisaPiutang = (float) $debts->where('jenis', 'Piutang')->sum(fn ($d) => max(0, (float) $d->nominal - (float) $d->jumlah_terbayar));

        $utangJatuhTempo = $debts->where('status', '!=', 'Lunas')
            ->sortBy('tanggal_jatuh_tempo')
            ->take(4)
            ->map(fn (UtangPiutang $d) => [
                'id' => $d->id,
                'jenis' => $d->jenis,
                'pihak' => $d->pihak,
                'nominal' => (float) $d->nominal,
                'jumlah_terbayar' => (float) $d->jumlah_terbayar,
                'sisa' => max(0, (float) $d->nominal - (float) $d->jumlah_terbayar),
                'tanggal_jatuh_tempo' => $d->tanggal_jatuh_tempo?->format('Y-m-d'),
                'status' => $d->status,
            ])
            ->values();

        $transaksiTerbaru = Transaksi::with('kategori:id,nama,jenis')
            ->where('id_pengguna', $pengguna->id)
            ->orderByDesc('tanggal_transaksi')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        $pengeluaranPerKategori = $monthTx->where('jenis', 'Pengeluaran')
            ->groupBy('id_kategori')
            ->map(function ($group) use ($pengeluaranBulanIni) {
                $total = (float) $group->sum('nominal');
                $first = $group->first();

                return [
                    'kategori' => $first?->kategori?->nama ?? 'Lainnya',
                    'total' => $total,
                    'persentase' => $pengeluaranBulanIni > 0 ? round(($total / $pengeluaranBulanIni) * 100, 1) : 0,
                ];
            })
            ->sortByDesc('total')
            ->values()
            ->take(6);

        $trenBulanan = [];
        for ($i = 5; $i >= 0; $i--) {
            $cursor = $monthStart->copy()->subMonths($i);
            $start = $cursor->copy()->startOfMonth()->toDateString();
            $end = $cursor->copy()->endOfMonth()->toDateString();

            $slice = $allTx->filter(function (Transaksi $tx) use ($start, $end) {
                $tgl = $tx->tanggal_transaksi?->format('Y-m-d');

                return $tgl !== null && $tgl >= $start && $tgl <= $end;
            });

            $trenBulanan[] = [
                'label' => $cursor->translatedFormat('M Y'),
                'bulan' => (int) $cursor->month,
                'tahun' => (int) $cursor->year,
                'pemasukan' => (float) $slice->where('jenis', 'Pemasukan')->sum('nominal'),
                'pengeluaran' => (float) $slice->where('jenis', 'Pengeluaran')->sum('nominal'),
            ];
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'periode' => ['bulan' => $bulan, 'tahun' => $tahun],
                'ringkasan' => [
                    'saldo_keseluruhan' => $totalPemasukanAll - $totalPengeluaranAll,
                    'total_pemasukan_keseluruhan' => $totalPemasukanAll,
                    'total_pengeluaran_keseluruhan' => $totalPengeluaranAll,
                    'pemasukan_bulan_ini' => $pemasukanBulanIni,
                    'pengeluaran_bulan_ini' => $pengeluaranBulanIni,
                    'saldo_bulan_ini' => $pemasukanBulanIni - $pengeluaranBulanIni,
                    'total_anggaran_bulan_ini' => (float) $budgets->sum('nominal'),
                    'total_terpakai_anggaran' => (float) $progresAnggaran->sum('terpakai'),
                    'total_tabungan_terkumpul' => (float) $savings->sum('jumlah_terkumpul'),
                    'total_target_tabungan' => (float) $savings->sum('jumlah_target'),
                    'total_utang_aktif' => $sisaUtang,
                    'total_piutang_aktif' => $sisaPiutang,
                ],
                'transaksi_terbaru' => $transaksiTerbaru,
                'progres_anggaran' => $progresAnggaran,
                'progres_tabungan' => $progresTabungan,
                'utang_piutang_jatuh_tempo' => $utangJatuhTempo,
                'pengeluaran_per_kategori' => $pengeluaranPerKategori,
                'tren_bulanan' => $trenBulanan,
            ],
        ], 200);
    }
}
