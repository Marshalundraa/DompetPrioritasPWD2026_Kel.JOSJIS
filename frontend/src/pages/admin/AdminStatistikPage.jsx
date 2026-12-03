import { useEffect, useState } from 'react';
import { Activity, BarChart3, Users } from 'lucide-react';
import { apiRequest } from '../../lib/api';
import { AlertMessage, Badge, LoadingSpinner, StatCard } from '../../components/UI';

export default function AdminStatistikPage() {
  const [data, setData] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  useEffect(() => {
    let active = true;
    (async () => {
      try {
        const res = await apiRequest('/admin/statistik');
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
  const bulanan = data?.pertumbuhan_bulanan || [];
  const harian = data?.aktivitas_harian || [];
  const maxAktivitasBulan = Math.max(1, ...bulanan.map((b) => Math.max(b.pengguna_baru, b.aktivitas_sistem)));
  const maxHarian = Math.max(1, ...harian.map((h) => h.jumlah));

  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-2xl font-bold text-slate-900">Statistik & Laporan Penggunaan</h1>
        <p className="text-sm text-slate-500">
          Metrik perkembangan pengguna dan adopsi fitur aplikasi secara agregat.
        </p>
      </div>

      <AlertMessage type="error" message={error} onClose={() => setError('')} />

      <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <StatCard
          title="Adopsi Transaksi"
          value={`${r.adopsi_transaksi ?? 0} user`}
          subtitle={`Dari ${r.total_pengguna ?? 0} akun terdaftar`}
          icon={Users}
          tone="indigo"
        />
        <StatCard
          title="Adopsi Anggaran"
          value={`${r.adopsi_anggaran ?? 0} user`}
          subtitle="Pengguna aktif membuat anggaran"
          icon={BarChart3}
          tone="emerald"
        />
        <StatCard
          title="Adopsi Tabungan"
          value={`${r.adopsi_tabungan ?? 0} user`}
          subtitle="Pengguna memiliki target tabungan"
          icon={BarChart3}
          tone="blue"
        />
        <StatCard
          title="Adopsi Utang/Piutang"
          value={`${r.adopsi_utang_piutang ?? 0} user`}
          subtitle={`Total log sistem: ${r.total_aktivitas ?? 0}`}
          icon={Activity}
          tone="amber"
        />
      </div>

      <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
          <h2 className="text-base font-bold text-slate-900">Aktivitas Sistem 14 Hari Terakhir</h2>
          <p className="mb-4 text-xs text-slate-500">Frekuensi interaksi sistem per hari</p>
          <div className="grid h-48 grid-cols-14 items-end gap-1.5 pt-4">
            {harian.map((d) => (
              <div key={d.tanggal} className="flex h-full flex-col items-center justify-end gap-1.5">
                <div className="flex h-36 w-full items-end justify-center">
                  <div
                    title={`${d.tanggal}: ${d.jumlah} aktivitas`}
                    style={{ height: `${Math.max(6, (d.jumlah / maxHarian) * 100)}%` }}
                    className="w-full rounded-t bg-indigo-500"
                  />
                </div>
                <span className="text-[9px] text-slate-400">{d.tanggal.split(' ')[0]}</span>
              </div>
            ))}
          </div>
        </div>

        <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
          <h2 className="text-base font-bold text-slate-900">Pertumbuhan Bulanan (6 Bulan)</h2>
          <p className="mb-4 text-xs text-slate-500">Pengguna baru vs aktivitas sistem</p>
          <div className="space-y-3">
            {bulanan.map((b) => (
              <div key={b.label} className="space-y-1">
                <div className="flex justify-between text-xs font-medium">
                  <span className="text-slate-700">{b.label}</span>
                  <span className="text-slate-500">
                    {b.pengguna_baru} user baru · {b.aktivitas_sistem} aktivitas
                  </span>
                </div>
                <div className="h-2 overflow-hidden rounded-full bg-slate-100">
                  <div
                    className="h-full rounded-full bg-indigo-500"
                    style={{ width: `${Math.min(100, (b.aktivitas_sistem / maxAktivitasBulan) * 100)}%` }}
                  />
                </div>
              </div>
            ))}
          </div>
        </div>
      </div>

      <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
          <h2 className="mb-4 text-base font-bold text-slate-900">Distribusi Aktivitas Sistem</h2>
          <div className="space-y-2.5">
            {(data?.distribusi_aksi || []).map((a) => (
              <div key={a.aksi} className="flex items-center justify-between rounded-xl bg-slate-50 px-3.5 py-2.5 text-sm">
                <Badge variant="indigo">{a.aksi}</Badge>
                <span className="font-bold text-slate-800">{a.total} kali</span>
              </div>
            ))}
          </div>
        </div>

        <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
          <h2 className="mb-4 text-base font-bold text-slate-900">Kategori Bawaan Paling Sering Dipakai</h2>
          <div className="space-y-2.5">
            {(data?.popularitas_kategori_bawaan || []).map((k) => (
              <div key={k.id} className="flex items-center justify-between rounded-xl bg-slate-50 px-3.5 py-2.5 text-sm">
                <div className="flex items-center gap-2">
                  <span className="font-medium text-slate-800">{k.nama}</span>
                  <Badge variant={k.jenis === 'Pemasukan' ? 'emerald' : 'rose'}>{k.jenis}</Badge>
                </div>
                <span className="font-bold text-slate-700">{k.transaksi_count} transaksi</span>
              </div>
            ))}
          </div>
        </div>
      </div>
    </div>
  );
}
