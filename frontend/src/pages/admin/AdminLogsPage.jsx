import { useCallback, useEffect, useState } from 'react';
import { Activity, Search } from 'lucide-react';
import { apiRequest } from '../../lib/api';
import { formatDateTime } from '../../lib/format';
import { AlertMessage, Badge, EmptyState, LoadingSpinner } from '../../components/UI';

export default function AdminLogsPage() {
  const [logs, setLogs] = useState([]);
  const [actions, setActions] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [filters, setFilters] = useState({
    search: '',
    aksi: '',
    tanggal_dari: '',
    tanggal_sampai: '',
  });

  const loadLogs = useCallback(async () => {
    setLoading(true);
    try {
      const res = await apiRequest('/admin/logs', { params: filters });
      setLogs(res.data || []);
      setActions(res.meta?.available_actions || []);
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  }, [filters]);

  useEffect(() => {
    loadLogs();
  }, [loadLogs]);

  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-2xl font-bold text-slate-900">Activity Log Sistem</h1>
        <p className="text-sm text-slate-500">Riwayat audit aktivitas login, registrasi, dan perubahan pada sistem.</p>
      </div>

      <AlertMessage type="error" message={error} onClose={() => setError('')} />

      <div className="grid grid-cols-1 gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-4">
        <div className="relative">
          <Search className="pointer-events-none absolute top-3 left-3 h-4 w-4 text-slate-400" />
          <input
            type="text"
            placeholder="Cari user, aksi, deskripsi..."
            value={filters.search}
            onChange={(e) => setFilters((f) => ({ ...f, search: e.target.value }))}
            className="w-full rounded-xl border border-slate-200 py-2 pr-3 pl-9 text-sm outline-none focus:border-indigo-500"
          />
        </div>
        <select
          value={filters.aksi}
          onChange={(e) => setFilters((f) => ({ ...f, aksi: e.target.value }))}
          className="rounded-xl border border-slate-200 px-3 py-2 text-sm outline-none focus:border-indigo-500"
        >
          <option value="">Semua Aksi</option>
          {actions.map((act) => (
            <option key={act} value={act}>
              {act}
            </option>
          ))}
        </select>
        <input
          type="date"
          value={filters.tanggal_dari}
          onChange={(e) => setFilters((f) => ({ ...f, tanggal_dari: e.target.value }))}
          className="rounded-xl border border-slate-200 px-3 py-2 text-sm outline-none focus:border-indigo-500"
        />
        <input
          type="date"
          value={filters.tanggal_sampai}
          onChange={(e) => setFilters((f) => ({ ...f, tanggal_sampai: e.target.value }))}
          className="rounded-xl border border-slate-200 px-3 py-2 text-sm outline-none focus:border-indigo-500"
        />
      </div>

      {loading ? (
        <LoadingSpinner />
      ) : logs.length === 0 ? (
        <EmptyState icon={Activity} title="Belum ada log aktivitas" description="Tidak ada catatan aktivitas yang cocok dengan filter." />
      ) : (
        <div className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
          <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
              <thead className="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                  <th className="px-4 py-3">Waktu</th>
                  <th className="px-4 py-3">Pengguna</th>
                  <th className="px-4 py-3">Peran</th>
                  <th className="px-4 py-3">Aksi</th>
                  <th className="px-4 py-3">Deskripsi</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {logs.map((log) => (
                  <tr key={log.id} className="hover:bg-slate-50/70">
                    <td className="px-4 py-3 text-xs text-slate-500">{formatDateTime(log.dibuat_pada)}</td>
                    <td className="px-4 py-3">
                      <p className="font-semibold text-slate-900">{log.pengguna?.nama || '-'}</p>
                      <p className="text-xs text-slate-400">{log.pengguna?.email || ''}</p>
                    </td>
                    <td className="px-4 py-3">
                      <Badge variant={log.pengguna?.peran === 'Admin' ? 'indigo' : 'blue'}>
                        {log.pengguna?.peran || '-'}
                      </Badge>
                    </td>
                    <td className="px-4 py-3">
                      <Badge variant="slate">{log.aksi}</Badge>
                    </td>
                    <td className="px-4 py-3 text-slate-600">{log.deskripsi || '-'}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </div>
      )}
    </div>
  );
}
