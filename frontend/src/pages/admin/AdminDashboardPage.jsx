import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { Activity, FolderKanban, ShieldCheck, UserCheck, Users, UserX } from 'lucide-react';
import { apiRequest } from '../../lib/api';
import { formatDateTime } from '../../lib/format';
import { useAuth } from '../../context/AuthContext';
import { AlertMessage, Badge, LoadingSpinner, StatCard } from '../../components/UI';

export default function AdminDashboardPage() {
  const { publicSettings } = useAuth();
  const [data, setData] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  useEffect(() => {
    let active = true;
    (async () => {
      try {
        const res = await apiRequest('/admin/dashboard');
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

  if (loading) return <LoadingSpinner label="Memuat dashboard admin..." />;

  const users = data?.ringkasan_pengguna || {};
  const sys = data?.ringkasan_sistem || {};
  const mod = data?.penggunaan_modul || {};
  const growth = data?.pertumbuhan_pengguna || [];
  const maxGrowth = Math.max(1, ...growth.map((g) => g.jumlah));

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-center justify-between gap-4">
        <div>
          <span className="inline-flex items-center gap-1.5 rounded-full bg-indigo-50 px-3 py-1 text-xs font-bold text-indigo-700">
            <ShieldCheck className="h-3.5 w-3.5" />
            {publicSettings.admin_panel_label || 'DOMPETPRIORITAS – ADMIN PANEL'}
          </span>
          <h1 className="mt-2 text-2xl font-bold text-slate-900">Dashboard Sistem</h1>
          <p className="text-sm text-slate-500">
            Ringkasan pengguna, pemantauan sistem, dan penggunaan aplikasi secara agregat (privasi data pribadi user tetap terjaga).
          </p>
        </div>
        <Link
          to="/admin/pengguna"
          className="rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700"
        >
          Kelola Pengguna
        </Link>
      </div>

      <AlertMessage type="error" message={error} onClose={() => setError('')} />

      <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard
          title="Total Pengguna"
          value={users.total ?? 0}
          subtitle={`${users.user ?? 0} User · ${users.admin ?? 0} Admin`}
          icon={Users}
          tone="indigo"
        />
        <StatCard
          title="Pengguna Aktif"
          value={users.aktif ?? 0}
          subtitle={`Baru bulan ini: ${users.baru_bulan_ini ?? 0}`}
          icon={UserCheck}
          tone="emerald"
        />
        <StatCard
          title="Pengguna Nonaktif"
          value={users.nonaktif ?? 0}
          subtitle="Akun dibatasi/nonaktif"
          icon={UserX}
          tone="rose"
        />
        <StatCard
          title="Aktivitas Sistem"
          value={sys.total_log ?? 0}
          subtitle={`Hari ini: ${sys.log_hari_ini ?? 0} log · ${sys.kategori_bawaan ?? 0} kategori default`}
          icon={Activity}
          tone="blue"
        />
      </div>

      <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {/* Pertumbuhan Pengguna */}
        <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs lg:col-span-2">
          <h2 className="text-base font-bold text-slate-900">Pertumbuhan Pendaftaran Pengguna (6 Bulan)</h2>
          <p className="mb-4 text-xs text-slate-500">Jumlah akun baru yang mendaftar setiap bulan</p>
          <div className="grid h-48 grid-cols-6 items-end gap-3 pt-4">
            {growth.map((item) => (
              <div key={item.label} className="flex h-full flex-col items-center justify-end gap-2">
                <span className="text-xs font-bold text-indigo-700">{item.jumlah}</span>
                <div className="flex h-32 w-full items-end justify-center">
                  <div
                    style={{ height: `${Math.max(8, (item.jumlah / maxGrowth) * 100)}%` }}
                    className="w-8 rounded-t-lg bg-indigo-500 transition-all sm:w-10"
                  />
                </div>
                <span className="text-[11px] font-medium text-slate-500">{item.label}</span>
              </div>
            ))}
          </div>
        </div>

        {/* Ringkasan Modul Agregat */}
        <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
          <div className="mb-4 flex items-center gap-2">
            <FolderKanban className="h-5 w-5 text-indigo-600" />
            <h2 className="text-base font-bold text-slate-900">Volume Modul Aplikasi</h2>
          </div>
          <p className="mb-4 text-xs text-slate-500">Jumlah total entitas tercatat di sistem (tanpa detail pribadi)</p>
          <div className="space-y-3 text-sm">
            {[
              { label: 'Catatan Transaksi', count: mod.transaksi ?? 0 },
              { label: 'Rencana Anggaran', count: mod.anggaran ?? 0 },
              { label: 'Target Tabungan', count: mod.target_tabungan ?? 0 },
              { label: 'Catatan Utang & Piutang', count: mod.utang_piutang ?? 0 },
              { label: 'Kategori Bawaan', count: sys.kategori_bawaan ?? 0 },
              { label: 'Kategori Kustom User', count: sys.kategori_kustom ?? 0 },
            ].map((row) => (
              <div key={row.label} className="flex items-center justify-between rounded-xl bg-slate-50 px-3.5 py-2.5">
                <span className="font-medium text-slate-700">{row.label}</span>
                <span className="font-bold text-indigo-700">{row.count}</span>
              </div>
            ))}
          </div>
        </div>
      </div>

      {/* Aktivitas Terbaru */}
      <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
        <div className="mb-4 flex items-center justify-between">
          <h2 className="text-base font-bold text-slate-900">Activity Log Sistem Terbaru</h2>
          <Link to="/admin/activity-log" className="text-xs font-semibold text-indigo-600 hover:underline">
            Lihat Semua Log
          </Link>
        </div>
        {(data?.aktivitas_terbaru || []).length === 0 ? (
          <p className="py-6 text-center text-sm text-slate-400">Belum ada log aktivitas.</p>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
              <thead className="border-b border-slate-100 text-xs uppercase text-slate-400">
                <tr>
                  <th className="py-2.5 pr-4">Waktu</th>
                  <th className="py-2.5 pr-4">Pengguna</th>
                  <th className="py-2.5 pr-4">Aksi</th>
                  <th className="py-2.5">Deskripsi</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {data.aktivitas_terbaru.map((log) => (
                  <tr key={log.id} className="hover:bg-slate-50/70">
                    <td className="py-2.5 pr-4 text-xs text-slate-500">{formatDateTime(log.dibuat_pada)}</td>
                    <td className="py-2.5 pr-4">
                      <span className="font-medium text-slate-900">{log.pengguna?.nama || '-'}</span>
                      <span className="ml-1.5 text-xs text-slate-400">({log.pengguna?.peran || '-'})</span>
                    </td>
                    <td className="py-2.5 pr-4">
                      <Badge variant="indigo">{log.aksi}</Badge>
                    </td>
                    <td className="py-2.5 text-slate-600">{log.deskripsi || '-'}</td>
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
