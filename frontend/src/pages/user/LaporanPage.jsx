import { useCallback, useEffect, useState } from 'react';
import { Download, FileBarChart, Printer } from 'lucide-react';
import { apiRequest } from '../../lib/api';
import { formatDate, formatRupiah } from '../../lib/format';
import { AlertMessage, Badge, LoadingSpinner, StatCard } from '../../components/UI';

function defaultRange() {
  const now = new Date();
  const start = new Date(now.getFullYear(), now.getMonth(), 1).toISOString().slice(0, 10);
  const end = new Date(now.getFullYear(), now.getMonth() + 1, 0).toISOString().slice(0, 10);
  return { dari: start, sampai: end };
}

export default function LaporanPage() {
  const initial = defaultRange();
  const [tanggalDari, setTanggalDari] = useState(initial.dari);
  const [tanggalSampai, setTanggalSampai] = useState(initial.sampai);
  const [data, setData] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  const loadReport = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const res = await apiRequest('/laporan', {
        params: { tanggal_dari: tanggalDari, tanggal_sampai: tanggalSampai },
      });
      setData(res.data);
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  }, [tanggalDari, tanggalSampai]);

  useEffect(() => {
    loadReport();
  }, [loadReport]);

  const exportCsv = () => {
    const rows = data?.daftar_transaksi || [];
    const header = ['Tanggal', 'Kategori', 'Jenis', 'Nominal', 'Deskripsi'];
    const lines = [
      header.join(','),
      ...rows.map((r) =>
        [
          r.tanggal_transaksi?.slice(0, 10) || '',
          `"${(r.kategori?.nama || '').replace(/"/g, '""')}"`,
          r.jenis,
          r.nominal,
          `"${(r.deskripsi || '').replace(/"/g, '""')}"`,
        ].join(',')
      ),
    ];
    const blob = new Blob([lines.join('\n')], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `laporan-keuangan-${tanggalDari}-sd-${tanggalSampai}.csv`;
    a.click();
    URL.revokeObjectURL(url);
  };

  const r = data?.ringkasan || {};
  const tren = data?.tren_bulanan || [];
  const maxTren = Math.max(1, ...tren.flatMap((t) => [t.pemasukan, t.pengeluaran]));

  return (
    <div className="space-y-6">
      <div className="no-print flex flex-wrap items-center justify-between gap-4">
        <div>
          <h1 className="text-2xl font-bold text-slate-900">Laporan Keuangan</h1>
          <p className="text-sm text-slate-500">Analisis arus kas, distribusi kategori, dan ekspor laporan periode.</p>
        </div>
        <div className="flex flex-wrap items-center gap-2">
          <input
            type="date"
            value={tanggalDari}
            onChange={(e) => setTanggalDari(e.target.value)}
            className="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm outline-none"
          />
          <span className="text-xs font-medium text-slate-400">s/d</span>
          <input
            type="date"
            value={tanggalSampai}
            onChange={(e) => setTanggalSampai(e.target.value)}
            className="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm outline-none"
          />
          <button
            type="button"
            onClick={exportCsv}
            disabled={!data}
            className="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50"
          >
            <Download className="h-4 w-4" />
            CSV
          </button>
          <button
            type="button"
            onClick={() => window.print()}
            className="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-3.5 py-2 text-sm font-semibold text-white hover:bg-emerald-700"
          >
            <Printer className="h-4 w-4" />
            Cetak
          </button>
        </div>
      </div>

      <AlertMessage type="error" message={error} onClose={() => setError('')} />

      {loading ? (
        <LoadingSpinner />
      ) : (
        <>
          <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <StatCard title="Total Pemasukan" value={formatRupiah(r.total_pemasukan)} icon={FileBarChart} tone="emerald" />
            <StatCard title="Total Pengeluaran" value={formatRupiah(r.total_pengeluaran)} icon={FileBarChart} tone="rose" />
            <StatCard
              title="Arus Kas Bersih"
              value={formatRupiah(r.selisih_bersih)}
              subtitle={`${r.jumlah_transaksi || 0} transaksi pada periode`}
              tone={r.selisih_bersih >= 0 ? 'blue' : 'rose'}
            />
            <StatCard title="Rasio Tabungan" value={`${r.rasio_hemat || 0}%`} subtitle="Dari total pemasukan" tone="indigo" />
          </div>

          <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
              <h2 className="mb-4 text-base font-bold text-slate-900">Rincian Pengeluaran per Kategori</h2>
              {(data?.per_kategori_pengeluaran || []).length === 0 ? (
                <p className="py-6 text-center text-sm text-slate-400">Tidak ada pengeluaran pada periode ini.</p>
              ) : (
                <div className="space-y-3">
                  {data.per_kategori_pengeluaran.map((c) => (
                    <div key={c.kategori}>
                      <div className="mb-1 flex justify-between text-xs">
                        <span className="font-semibold text-slate-700">
                          {c.kategori} ({c.jumlah_transaksi}x)
                        </span>
                        <span className="font-bold text-slate-900">
                          {formatRupiah(c.total)} ({c.persentase}%)
                        </span>
                      </div>
                      <div className="h-2 overflow-hidden rounded-full bg-slate-100">
                        <div className="h-full rounded-full bg-rose-500" style={{ width: `${c.persentase}%` }} />
                      </div>
                    </div>
                  ))}
                </div>
              )}
            </div>

            <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
              <h2 className="mb-4 text-base font-bold text-slate-900">Rincian Pemasukan per Kategori</h2>
              {(data?.per_kategori_pemasukan || []).length === 0 ? (
                <p className="py-6 text-center text-sm text-slate-400">Tidak ada pemasukan pada periode ini.</p>
              ) : (
                <div className="space-y-3">
                  {data.per_kategori_pemasukan.map((c) => (
                    <div key={c.kategori}>
                      <div className="mb-1 flex justify-between text-xs">
                        <span className="font-semibold text-slate-700">
                          {c.kategori} ({c.jumlah_transaksi}x)
                        </span>
                        <span className="font-bold text-slate-900">
                          {formatRupiah(c.total)} ({c.persentase}%)
                        </span>
                      </div>
                      <div className="h-2 overflow-hidden rounded-full bg-slate-100">
                        <div className="h-full rounded-full bg-emerald-500" style={{ width: `${c.persentase}%` }} />
                      </div>
                    </div>
                  ))}
                </div>
              )}
            </div>
          </div>

          <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <h2 className="mb-4 text-base font-bold text-slate-900">Tren 6 Bulan</h2>
            <div className="grid h-48 grid-cols-6 items-end gap-3">
              {tren.map((t) => (
                <div key={t.label} className="flex h-full flex-col items-center justify-end gap-2">
                  <div className="flex h-36 w-full items-end justify-center gap-1.5">
                    <div
                      title={`Pemasukan: ${formatRupiah(t.pemasukan)}`}
                      style={{ height: `${Math.max(4, (t.pemasukan / maxTren) * 100)}%` }}
                      className="w-4 rounded-t bg-emerald-500 sm:w-5"
                    />
                    <div
                      title={`Pengeluaran: ${formatRupiah(t.pengeluaran)}`}
                      style={{ height: `${Math.max(4, (t.pengeluaran / maxTren) * 100)}%` }}
                      className="w-4 rounded-t bg-rose-400 sm:w-5"
                    />
                  </div>
                  <span className="text-[11px] font-medium text-slate-500">{t.label}</span>
                </div>
              ))}
            </div>
          </div>

          <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <h2 className="mb-4 text-base font-bold text-slate-900">
              Daftar Transaksi ({formatDate(tanggalDari)} – {formatDate(tanggalSampai)})
            </h2>
            {(data?.daftar_transaksi || []).length === 0 ? (
              <p className="py-6 text-center text-sm text-slate-400">Tidak ada transaksi pada rentang tanggal ini.</p>
            ) : (
              <div className="overflow-x-auto">
                <table className="w-full text-left text-sm">
                  <thead className="border-b border-slate-100 text-xs uppercase text-slate-400">
                    <tr>
                      <th className="py-2 pr-4">Tanggal</th>
                      <th className="py-2 pr-4">Kategori</th>
                      <th className="py-2 pr-4">Deskripsi</th>
                      <th className="py-2 pr-4">Jenis</th>
                      <th className="py-2 text-right">Nominal</th>
                    </tr>
                  </thead>
                  <tbody className="divide-y divide-slate-100">
                    {data.daftar_transaksi.map((tx) => (
                      <tr key={tx.id}>
                        <td className="py-2.5 pr-4 text-slate-600">{formatDate(tx.tanggal_transaksi)}</td>
                        <td className="py-2.5 pr-4 font-medium text-slate-900">{tx.kategori?.nama || '-'}</td>
                        <td className="py-2.5 pr-4 text-slate-500">{tx.deskripsi || '-'}</td>
                        <td className="py-2.5 pr-4">
                          <Badge variant={tx.jenis === 'Pemasukan' ? 'emerald' : 'rose'}>{tx.jenis}</Badge>
                        </td>
                        <td
                          className={`py-2.5 text-right font-bold ${
                            tx.jenis === 'Pemasukan' ? 'text-emerald-600' : 'text-rose-600'
                          }`}
                        >
                          {formatRupiah(tx.nominal)}
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            )}
          </div>
        </>
      )}
    </div>
  );
}
