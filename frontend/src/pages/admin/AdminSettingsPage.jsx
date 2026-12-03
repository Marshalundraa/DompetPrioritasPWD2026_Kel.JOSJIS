import { useCallback, useEffect, useState } from 'react';
import { Save, Settings } from 'lucide-react';
import { apiRequest } from '../../lib/api';
import { useAuth } from '../../context/AuthContext';
import { AlertMessage, LoadingSpinner } from '../../components/UI';

export default function AdminSettingsPage() {
  const { refreshPublicSettings } = useAuth();
  const [settings, setSettings] = useState([]);
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState('');
  const [success, setSuccess] = useState('');

  const loadSettings = useCallback(async () => {
    setLoading(true);
    try {
      const res = await apiRequest('/admin/settings');
      setSettings(res.data || []);
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    loadSettings();
  }, [loadSettings]);

  const updateValue = (kunci, nilai) => {
    setSettings((prev) => prev.map((s) => (s.kunci === kunci ? { ...s, nilai } : s)));
  };

  const handleSave = async (e) => {
    e.preventDefault();
    setSaving(true);
    setError('');
    setSuccess('');
    try {
      await apiRequest('/admin/settings', {
        method: 'PUT',
        body: {
          settings: settings.map((s) => ({ kunci: s.kunci, nilai: String(s.nilai ?? '') })),
        },
      });
      await refreshPublicSettings();
      setSuccess('Pengaturan aplikasi berhasil disimpan dan diterapkan.');
    } catch (err) {
      setError(err.message);
    } finally {
      setSaving(false);
    }
  };

  if (loading) return <LoadingSpinner />;

  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-2xl font-bold text-slate-900">Pengaturan Aplikasi</h1>
        <p className="text-sm text-slate-500">Kelola informasi identitas, keamanan pendaftaran, dan konfigurasi sistem.</p>
      </div>

      <AlertMessage type="success" message={success} onClose={() => setSuccess('')} />
      <AlertMessage type="error" message={error} onClose={() => setError('')} />

      <form onSubmit={handleSave} className="space-y-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
        <div className="flex items-center gap-2 border-b border-slate-100 pb-3">
          <Settings className="h-5 w-5 text-indigo-600" />
          <h2 className="text-base font-bold text-slate-900">Konfigurasi Sistem</h2>
        </div>

        <div className="grid grid-cols-1 gap-5 md:grid-cols-2">
          {settings.map((item) => (
            <div key={item.kunci} className={item.tipe === 'textarea' ? 'md:col-span-2' : ''}>
              <label className="mb-1 block text-sm font-semibold text-slate-700">{item.label}</label>
              {item.deskripsi && <p className="mb-2 text-xs text-slate-400">{item.deskripsi}</p>}

              {item.tipe === 'boolean' ? (
                <select
                  value={String(item.nilai) === 'true' ? 'true' : 'false'}
                  onChange={(e) => updateValue(item.kunci, e.target.value)}
                  className="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-indigo-500"
                >
                  <option value="true">Aktif (Ya)</option>
                  <option value="false">Nonaktif (Tidak)</option>
                </select>
              ) : item.tipe === 'textarea' ? (
                <textarea
                  rows={3}
                  value={item.nilai ?? ''}
                  onChange={(e) => updateValue(item.kunci, e.target.value)}
                  className="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-indigo-500"
                />
              ) : (
                <input
                  type={item.tipe === 'number' ? 'number' : item.tipe === 'email' ? 'email' : 'text'}
                  value={item.nilai ?? ''}
                  onChange={(e) => updateValue(item.kunci, e.target.value)}
                  className="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-indigo-500"
                />
              )}
            </div>
          ))}
        </div>

        <div className="flex justify-end border-t border-slate-100 pt-4">
          <button
            type="submit"
            disabled={saving}
            className="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-60"
          >
            <Save className="h-4 w-4" />
            <span>{saving ? 'Menyimpan...' : 'Simpan Pengaturan'}</span>
          </button>
        </div>
      </form>
    </div>
  );
}
