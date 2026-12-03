import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import {
  ArrowDownLeft,
  ArrowRight,
  ArrowUpRight,
  HandCoins,
  PiggyBank,
  TrendingUp,
  Wallet,
} from 'lucide-react';
import { apiRequest } from '../../lib/api';
import { formatDate, formatRupiah } from '../../lib/format';
import { AlertMessage, Badge, LoadingSpinner, StatCard } from '../../components/UI';

export default function DashboardPage() {
  const [data, setData] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  useEffect(() => {
    let active = true;
    (async () => {
      try {
        const res = await apiRequest('/dashboard');
        if (active) setData(res.data);
      } catch (err) {
        if (active) setError(err.message);
      } finally {
        if (active) setLoading(false);
      }
    })();
    return () => {
      active = false;
    };
  }, []);

  if (loading) return <LoadingSpinner />;

  const r = data?.ringkasan || {};
  const tren = data?.tren_bulanan || [];
  const maxTren = Math.max(1, ...tren.flatMap((t) => [t.pemasukan, t.pengeluaran]));

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-center justify-between gap-4">
        <div>
          <h1 className="text-2xl font-bold text-slate-900">Dashboard Keuangan</h1>
          <p className="text-sm text-slate-500">Ringkasan arus kas, anggaran, tabungan, dan kewajiban Anda.</p>
        </div>
        <Link
          to="/transaksi"
          className="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-emerald-700"
        >
          <span>Catat Transaksi</span>
          <ArrowRight className="h-4 w-4" />
        </Link>
      </div>

      <AlertMessage type="error" message={error} onClose={() => setError('')} />

      <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard
          title="Saldo Keseluruhan"
          value={formatRupiah(r.saldo_keseluruhan)}
          subtitle={`Bulan ini: ${formatRupiah(r.saldo_bulan_ini)}`}
          icon={Wallet}
          tone="emerald"
        />
        <StatCard
          title="Pemasukan Bulan Ini"
          value={formatRupiah(r.pemasukan_bulan_ini)}
          subtitle={`Total: ${formatRupiah(r.total_pemasukan_keseluruhan)}`}
          icon={ArrowDownLeft}
          tone="blue"
        />
        <StatCard
          title="Pengeluaran Bulan Ini"
          value={formatRupiah(r.pengeluaran_bulan_ini)}
          subtitle={`Anggaran: ${formatRupiah(r.total_anggaran_bulan_ini)}`}
          icon={ArrowUpRight}
          tone="rose"
        />
        <StatCard
          title="Tabungan Terkumpul"
          value={formatRupiah(r.total_tabungan_terkumpul)}
          subtitle={`Target: ${formatRupiah(r.total_target_tabungan)}`}
          icon={PiggyBank}
          tone="indigo"
        />
      </div>

      {/* Tren & Kategori */}
      <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs lg:col-span-2">
          <div className="mb-4 flex items-center justify-between">
            <div>
              <h2 className="text-base font-bold text-slate-900">Tren Arus Kas 6 Bulan Terakhir</h2>
              <p className="text-xs text-slate-500">Perbandingan pemasukan dan pengeluaran bulanan</p>
            </div>
            <div className="flex items-center gap-4 text-xs font-medium text-slate-600">
              <span className="flex items-center gap-1.5">
                <span className="h-2.5 w-2.5 rounded-full bg-emerald-500" /> Pemasukan
              </span>
              <span className="flex items-center gap-1.5">
                <span className="h-2.5 w-2.5 rounded-full bg-rose-500" /> Pengeluaran
              </span>
            </div>
          </div>

          <div className="grid h-56 grid-cols-6 items-end gap-3 pt-4">
            {tren.map((item) => (
              <div key={item.label} className="flex h-full flex-col items-center justify-end gap-2">
                <div className="flex h-40 w-full items-end justify-center gap-1.5">
                  <div
                    title={`Pemasukan: ${formatRupiah(item.pemasukan)}`}
                    style={{ height: `${Math.max(4, (item.pemasukan / maxTren) * 100)}%` }}
                    className="w-4 rounded-t-md bg-emerald-500 transition-all sm:w-5"
                  />
                  <div
                    title={`Pengeluaran: ${formatRupiah(item.pengeluaran)}`}
                    style={{ height: `${Math.max(4, (item.pengeluaran / maxTren) * 100)}%` }}
                    className="w-4 rounded-t-md bg-rose-400 transition-all sm:w-5"
                  />
                </div>
                <span className="text-[11px] font-medium text-slate-500">{item.label}</span>
              </div>
            ))}
          </div>
        </div>

        <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
          <h2 className="text-base font-bold text-slate-900">Pengeluaran per Kategori</h2>
          <p className="mb-4 text-xs text-slate-500">Distribusi pengeluaran bulan ini</p>
          {(data?.pengeluaran_per_kategori || []).length === 0 ? (
            <p className="py-10 text-center text-sm text-slate-400">Belum ada pengeluaran bulan ini.</p>
          ) : (
            <div className="space-y-3.5">
              {data.pengeluaran_per_kategori.map((cat) => (
                <div key={cat.kategori}>
                  <div className="mb-1 flex items-center justify-between text-xs">
                    <span className="font-semibold text-slate-700">{cat.kategori}</span>
                    <span className="font-medium text-slate-500">
                      {formatRupiah(cat.total)} ({cat.persentase}%)
                    </span>
                  </div>
                  <div className="h-2 overflow-hidden rounded-full bg-slate-100">
                    <div
                      className="h-full rounded-full bg-emerald-500"
                      style={{ width: `${Math.min(100, cat.persentase)}%` }}
                    />
                  </div>
                </div>
              ))}
            </div>
          )}
        </div>
      </div>

      {/* Progres Anggaran, Tabungan, Utang Piutang */}
      <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
          <div className="mb-4 flex items-center justify-between">
            <h2 className="text-base font-bold text-slate-900">Anggaran Bulan Ini</h2>
            <Link to="/anggaran" className="text-xs font-semibold text-emerald-600 hover:underline">
              Kelola
            </Link>
          </div>
          {(data?.progres_anggaran || []).length === 0 ? (
            <p className="py-6 text-center text-sm text-slate-400">Belum ada anggaran diatur.</p>
          ) : (
            <div className="space-y-3.5">
              {data.progres_anggaran.slice(0, 4).map((b) => (
                <div key={b.id}>
                  <div className="mb-1 flex items-center justify-between text-xs">
                    <span className="font-semibold text-slate-700">{b.kategori}</span>
                    <span className="text-slate-500">
                      {formatRupiah(b.terpakai)} / {formatRupiah(b.nominal)}
                    </span>
                  </div>
                  <div className="h-2 overflow-hidden rounded-full bg-slate-100">
                    <div
                      className={`h-full rounded-full ${
                        b.status === 'melebihi'
                          ? 'bg-rose-500'
                          : b.status === 'peringatan'
                          ? 'bg-amber-500'
                          : 'bg-emerald-500'
                      }`}
                      style={{ width: `${Math.min(100, b.persentase)}%` }}
                    />
                  </div>
                </div>
              ))}
            </div>
          )}
        </div>

        <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
          <div className="mb-4 flex items-center justify-between">
            <h2 className="text-base font-bold text-slate-900">Target Tabungan</h2>
            <Link to="/tabungan" className="text-xs font-semibold text-emerald-600 hover:underline">
              Lihat Semua
            </Link>
          </div>
          {(data?.progres_tabungan || []).length === 0 ? (
            <p className="py-6 text-center text-sm text-slate-400">Belum ada target tabungan.</p>
          ) : (
            <div className="space-y-3.5">
              {data.progres_tabungan.slice(0, 4).map((t) => (
                <div key={t.id}>
                  <div className="mb-1 flex items-center justify-between text-xs">
                    <span className="font-semibold text-slate-700">{t.nama_target}</span>
                    <span className="font-semibold text-indigo-600">{t.persentase}%</span>
                  </div>
                  <div className="h-2 overflow-hidden rounded-full bg-slate-100">
                    <div
                      className="h-full rounded-full bg-indigo-500"
                      style={{ width: `${Math.min(100, t.persentase)}%` }}
                    />
                  </div>
                  <p className="mt-1 text-[11px] text-slate-400">
                    {formatRupiah(t.jumlah_terkumpul)} dari {formatRupiah(t.jumlah_target)}
                  </p>
                </div>
              ))}
            </div>
          )}
        </div>

        <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
          <div className="mb-4 flex items-center justify-between">
            <h2 className="text-base font-bold text-slate-900">Utang & Piutang Aktif</h2>
            <Link to="/utang-piutang" className="text-xs font-semibold text-emerald-600 hover:underline">
              Kelola
            </Link>
          </div>
          <div className="mb-3 grid grid-cols-2 gap-2 text-xs">
            <div className="rounded-xl bg-rose-50 p-3">
              <span className="text-rose-600">Sisa Utang</span>
              <p className="mt-0.5 font-bold text-rose-800">{formatRupiah(r.total_utang_aktif)}</p>
            </div>
            <div className="rounded-xl bg-emerald-50 p-3">
              <span className="text-emerald-600">Sisa Piutang</span>
              <p className="mt-0.5 font-bold text-emerald-800">{formatRupiah(r.total_piutang_aktif)}</p>
            </div>
          </div>
          {(data?.utang_piutang_jatuh_tempo || []).length === 0 ? (
            <p className="py-3 text-center text-xs text-slate-400">Tidak ada utang/piutang aktif.</p>
          ) : (
            <div className="space-y-2">
              {data.utang_piutang_jatuh_tempo.map((u) => (
                <div key={u.id} className="flex items-center justify-between rounded-xl border border-slate-100 px-3 py-2 text-xs">
                  <div>
                    <p className="font-semibold text-slate-800">{u.pihak}</p>
                    <p className="text-slate-400">Jatuh tempo: {formatDate(u.tanggal_jatuh_tempo)}</p>
                  </div>
                  <div className="text-right">
                    <Badge variant={u.jenis === 'Utang' ? 'rose' : 'emerald'}>{u.jenis}</Badge>
                    <p className="mt-1 font-bold text-slate-700">{formatRupiah(u.sisa)}</p>
                  </div>
                </div>
              ))}
            </div>
          )}
        </div>
      </div>

      {/* Transaksi Terbaru */}
      <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
        <div className="mb-4 flex items-center justify-between">
          <div className="flex items-center gap-2">
            <TrendingUp className="h-5 w-5 text-emerald-600" />
            <h2 className="text-base font-bold text-slate-900">Transaksi Terbaru</h2>
          </div>
          <Link to="/transaksi" className="text-xs font-semibold text-emerald-600 hover:underline">
            Lihat Semua
          </Link>
        </div>

        {(data?.transaksi_terbaru || []).length === 0 ? (
          <p className="py-6 text-center text-sm text-slate-400">Belum ada transaksi tercatat.</p>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
              <thead>
                <tr className="border-b border-slate-100 text-xs uppercase text-slate-400">
                  <th className="py-2.5 pr-4">Tanggal</th>
                  <th className="py-2.5 pr-4">Kategori</th>
                  <th className="py-2.5 pr-4">Deskripsi</th>
                  <th className="py-2.5 pr-4">Jenis</th>
                  <th className="py-2.5 text-right">Nominal</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {data.transaksi_terbaru.map((tx) => (
                  <tr key={tx.id} className="hover:bg-slate-50/70">
                    <td className="py-3 pr-4 text-slate-600">{formatDate(tx.tanggal_transaksi)}</td>
                    <td className="py-3 pr-4 font-medium text-slate-900">{tx.kategori?.nama || '-'}</td>
                    <td className="py-3 pr-4 text-slate-500">{tx.deskripsi || '-'}</td>
                    <td className="py-3 pr-4">
                      <Badge variant={tx.jenis === 'Pemasukan' ? 'emerald' : 'rose'}>{tx.jenis}</Badge>
                    </td>
                    <td
                      className={`py-3 text-right font-bold ${
                        tx.jenis === 'Pemasukan' ? 'text-emerald-600' : 'text-rose-600'
                      }`}
                    >
                      {tx.jenis === 'Pemasukan' ? '+' : '-'} {formatRupiah(tx.nominal)}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>
    </div>
  );
}
