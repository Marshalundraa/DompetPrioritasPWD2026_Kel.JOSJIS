import { useCallback, useEffect, useMemo, useState } from 'react';
import { Lock, Pencil, Plus, Tags, Trash2 } from 'lucide-react';
import { apiRequest } from '../../lib/api';
import { AlertMessage, Badge, LoadingSpinner, Modal } from '../../components/UI';

export default function KategoriPage() {
  const [items, setItems] = useState([]);
  const [loading, setLoading] = useState(true);
  const [jenisFilter, setJenisFilter] = useState('');
  const [error, setError] = useState('');
  const [success, setSuccess] = useState('');

  const [modalOpen, setModalOpen] = useState(false);
  const [editing, setEditing] = useState(null);
  const [form, setForm] = useState({ nama: '', jenis: 'Pengeluaran' });
  const [saving, setSaving] = useState(false);

  const loadData = useCallback(async () => {
    setLoading(true);
    try {
      const res = await apiRequest('/kategori');
      setItems(res.data || []);
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    loadData();
  }, [loadData]);

  const filtered = useMemo(
    () => items.filter((i) => (!jenisFilter ? true : i.jenis === jenisFilter)),
    [items, jenisFilter]
  );

  const customCats = filtered.filter((i) => !i.apakah_bawaan);
  const defaultCats = filtered.filter((i) => i.apakah_bawaan);

  const openCreate = () => {
    setEditing(null);
    setForm({ nama: '', jenis: 'Pengeluaran' });
    setModalOpen(true);
  };

  const openEdit = (item) => {
    setEditing(item);
    setForm({ nama: item.nama, jenis: item.jenis });
    setModalOpen(true);
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    setSaving(true);
    setError('');
    try {
      if (editing) {
        await apiRequest(`/user/kategori/${editing.id}`, { method: 'PUT', body: form });
        setSuccess('Kategori kustom berhasil diperbarui.');
      } else {
        await apiRequest('/user/kategori', { method: 'POST', body: form });
        setSuccess('Kategori kustom berhasil ditambahkan.');
      }
      setModalOpen(false);
      await loadData();
    } catch (err) {
      setError(err.message);
    } finally {
      setSaving(false);
    }
  };

  const handleDelete = async (item) => {
    if (!window.confirm(`Hapus kategori kustom "${item.nama}"?`)) return;
    try {
      await apiRequest(`/user/kategori/${item.id}`, { method: 'DELETE' });
      setSuccess('Kategori kustom berhasil dihapus.');
      await loadData();
    } catch (err) {
      setError(err.message);
    }
  };

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-center justify-between gap-4">
        <div>
          <h1 className="text-2xl font-bold text-slate-900">Kategori Keuangan</h1>
          <p className="text-sm text-slate-500">Kelola kategori kustom pribadi atau gunakan kategori bawaan aplikasi.</p>
        </div>
        <div className="flex items-center gap-2">
          <select
            value={jenisFilter}
            onChange={(e) => setJenisFilter(e.target.value)}
            className="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-medium outline-none"
          >
            <option value="">Semua Jenis</option>
            <option value="Pemasukan">Pemasukan</option>
            <option value="Pengeluaran">Pengeluaran</option>
          </select>
          <button
            type="button"
            onClick={openCreate}
            className="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700"
          >
            <Plus className="h-4 w-4" />
            <span>Kategori Kustom</span>
          </button>
        </div>
      </div>

      <AlertMessage type="success" message={success} onClose={() => setSuccess('')} />
      <AlertMessage type="error" message={error} onClose={() => setError('')} />

      {loading ? (
        <LoadingSpinner />
      ) : (
        <div className="space-y-6">
          {/* Kategori Kustom */}
          <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <div className="mb-4 flex items-center justify-between">
              <div className="flex items-center gap-2">
                <Tags className="h-5 w-5 text-emerald-600" />
                <h2 className="text-base font-bold text-slate-900">Kategori Kustom Saya ({customCats.length})</h2>
              </div>
            </div>

            {customCats.length === 0 ? (
              <p className="py-4 text-sm text-slate-500">
                Belum ada kategori kustom. Klik <strong>+ Kategori Kustom</strong> untuk menambahkan kategori pribadi.
              </p>
            ) : (
              <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                {customCats.map((cat) => (
                  <div
                    key={cat.id}
                    className="flex items-center justify-between rounded-xl border border-slate-200 px-4 py-3"
                  >
                    <div>
                      <p className="font-semibold text-slate-900">{cat.nama}</p>
                      <div className="mt-1">
                        <Badge variant={cat.jenis === 'Pemasukan' ? 'emerald' : 'rose'}>{cat.jenis}</Badge>
                      </div>
                    </div>
                    <div className="flex items-center gap-1">
                      <button
                        type="button"
                        onClick={() => openEdit(cat)}
                        className="rounded-lg p-1.5 text-slate-400 hover:bg-amber-50 hover:text-amber-600"
                      >
                        <Pencil className="h-4 w-4" />
                      </button>
                      <button
                        type="button"
                        onClick={() => handleDelete(cat)}
                        className="rounded-lg p-1.5 text-slate-400 hover:bg-rose-50 hover:text-rose-600"
                      >
                        <Trash2 className="h-4 w-4" />
                      </button>
                    </div>
                  </div>
                ))}
              </div>
            )}
          </div>

          {/* Kategori Bawaan */}
          <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <div className="mb-4 flex items-center justify-between">
              <div className="flex items-center gap-2">
                <Lock className="h-4 w-4 text-slate-500" />
                <h2 className="text-base font-bold text-slate-900">Kategori Bawaan Aplikasi ({defaultCats.length})</h2>
              </div>
              <span className="text-xs text-slate-400">Dikelola oleh Admin</span>
            </div>

            <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
              {defaultCats.map((cat) => (
                <div
                  key={cat.id}
                  className="flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50/70 px-4 py-3"
                >
                  <div>
                    <p className="font-semibold text-slate-800">{cat.nama}</p>
                    <div className="mt-1 flex items-center gap-1.5">
                      <Badge variant={cat.jenis === 'Pemasukan' ? 'emerald' : 'rose'}>{cat.jenis}</Badge>
                      <Badge variant="slate">Bawaan</Badge>
                    </div>
                  </div>
                </div>
              ))}
            </div>
          </div>
        </div>
      )}

      <Modal
        open={modalOpen}
        onClose={() => setModalOpen(false)}
        title={editing ? 'Edit Kategori Kustom' : 'Tambah Kategori Kustom'}
      >
        <form onSubmit={handleSubmit} className="space-y-4">
          <div>
            <label className="mb-1 block text-sm font-semibold text-slate-700">Nama Kategori</label>
            <input
              type="text"
              required
              value={form.nama}
              onChange={(e) => setForm((f) => ({ ...f, nama: e.target.value }))}
              placeholder="Contoh: Langganan Cloud"
              className="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-emerald-500"
            />
          </div>
          <div>
            <label className="mb-1 block text-sm font-semibold text-slate-700">Jenis</label>
            <select
              value={form.jenis}
              onChange={(e) => setForm((f) => ({ ...f, jenis: e.target.value }))}
              className="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-emerald-500"
            >
              <option value="Pengeluaran">Pengeluaran</option>
              <option value="Pemasukan">Pemasukan</option>
            </select>
          </div>
          <div className="flex justify-end gap-2 pt-2">
            <button
              type="button"
              onClick={() => setModalOpen(false)}
              className="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600"
            >
              Batal
            </button>
            <button
              type="submit"
              disabled={saving}
              className="rounded-xl bg-emerald-600 px-5 py-2 text-sm font-semibold text-white hover:bg-emerald-700 disabled:opacity-60"
            >
              {saving ? 'Menyimpan...' : 'Simpan'}
            </button>
          </div>
        </form>
      </Modal>
    </div>
  );
}
