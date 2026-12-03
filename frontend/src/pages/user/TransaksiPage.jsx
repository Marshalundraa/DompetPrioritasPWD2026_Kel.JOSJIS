import { useCallback, useEffect, useMemo, useState } from 'react';
import { ArrowLeftRight, Pencil, Plus, Search, Trash2 } from 'lucide-react';
import { apiRequest } from '../../lib/api';
import { formatDate, formatRupiah, toInputDate } from '../../lib/format';
import { AlertMessage, Badge, EmptyState, LoadingSpinner, Modal } from '../../components/UI';

const EMPTY_FORM = {
  jenis: 'Pengeluaran',
  id_kategori: '',
  nominal: '',
  tanggal_transaksi: toInputDate(),
  deskripsi: '',
};

export default function TransaksiPage() {
  const [items, setItems] = useState([]);
  const [categories, setCategories] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [success, setSuccess] = useState('');

  const [filters, setFilters] = useState({
    search: '',
    jenis: '',
    id_kategori: '',
    tanggal_dari: '',
    tanggal_sampai: '',
  });

  const [modalOpen, setModalOpen] = useState(false);
  const [editing, setEditing] = useState(null);
  const [form, setForm] = useState(EMPTY_FORM);
  const [saving, setSaving] = useState(false);

  const loadAll = useCallback(async () => {
    setLoading(true);
    try {
      const [txRes, catRes] = await Promise.all([
        apiRequest('/transaksi', { params: filters }),
        apiRequest('/kategori'),
      ]);
      setItems(txRes.data || []);
      setCategories(catRes.data || []);
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  }, [filters]);

  useEffect(() => {
    loadAll();
  }, [loadAll]);

  const filteredCategoriesForForm = useMemo(
    () => categories.filter((c) => c.jenis === form.jenis),
    [categories, form.jenis]
  );

  const summary = useMemo(() => {
    const masuk = items.filter((i) => i.jenis === 'Pemasukan').reduce((s, i) => s + Number(i.nominal), 0);
    const keluar = items.filter((i) => i.jenis === 'Pengeluaran').reduce((s, i) => s + Number(i.nominal), 0);
    return { masuk, keluar, selisih: masuk - keluar };
  }, [items]);

  const openCreate = () => {
    setEditing(null);
    const defaultCat = categories.find((c) => c.jenis === 'Pengeluaran');
    setForm({
      ...EMPTY_FORM,
      id_kategori: defaultCat ? String(defaultCat.id) : '',
      tanggal_transaksi: toInputDate(),
    });
    setModalOpen(true);
  };

  const openEdit = (tx) => {
    setEditing(tx);
    setForm({
      jenis: tx.jenis,
      id_kategori: String(tx.id_kategori),
      nominal: String(Number(tx.nominal)),
      tanggal_transaksi: toInputDate(tx.tanggal_transaksi),
      deskripsi: tx.deskripsi || '',
    });
    setModalOpen(true);
  };

  const handleJenisChange = (newJenis) => {
    const firstMatch = categories.find((c) => c.jenis === newJenis);
    setForm((prev) => ({
      ...prev,
      jenis: newJenis,
      id_kategori: firstMatch ? String(firstMatch.id) : '',
    }));
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    setSaving(true);
    setError('');
    try {
      const payload = {
        ...form,
        id_kategori: Number(form.id_kategori),
        nominal: Number(form.nominal),
      };
      if (editing) {
        await apiRequest(`/transaksi/${editing.id}`, { method: 'PUT', body: payload });
        setSuccess('Transaksi berhasil diperbarui.');
      } else {
        await apiRequest('/transaksi', { method: 'POST', body: payload });
        setSuccess('Transaksi berhasil ditambahkan.');
      }
      setModalOpen(false);
      await loadAll();
    } catch (err) {
      setError(err.message);
    } finally {
      setSaving(false);
    }
  };

  const handleDelete = async (tx) => {
    if (!window.confirm(`Hapus transaksi ${tx.kategori?.nama || ''} (${formatRupiah(tx.nominal)})?`)) return;
    try {
      await apiRequest(`/transaksi/${tx.id}`, { method: 'DELETE' });
      setSuccess('Transaksi berhasil dihapus.');
      await loadAll();
    } catch (err) {
      setError(err.message);
    }
  };

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-center justify-between gap-4">
        <div>
          <h1 className="text-2xl font-bold text-slate-900">Transaksi</h1>
          <p className="text-sm text-slate-500">Catat dan kelola seluruh pemasukan serta pengeluaran Anda.</p>
        </div>
        <button
          type="button"
          onClick={openCreate}
          className="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-emerald-700"
        >
          <Plus className="h-4 w-4" />
          <span>Tambah Transaksi</span>
        </button>
      </div>

      <AlertMessage type="success" message={success} onClose={() => setSuccess('')} />
      <AlertMessage type="error" message={error} onClose={() => setError('')} />

      {/* Ringkasan */}
      <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div className="rounded-2xl border border-slate-200 bg-white p-4">
          <p className="text-xs font-semibold uppercase text-slate-400">Total Pemasukan</p>
          <p className="mt-1 text-xl font-bold text-emerald-600">{formatRupiah(summary.masuk)}</p>
        </div>
        <div className="rounded-2xl border border-slate-200 bg-white p-4">
          <p className="text-xs font-semibold uppercase text-slate-400">Total Pengeluaran</p>
          <p className="mt-1 text-xl font-bold text-rose-600">{formatRupiah(summary.keluar)}</p>
        </div>
        <div className="rounded-2xl border border-slate-200 bg-white p-4">
          <p className="text-xs font-semibold uppercase text-slate-400">Selisih Bersih</p>
          <p className={`mt-1 text-xl font-bold ${summary.selisih >= 0 ? 'text-slate-900' : 'text-rose-600'}`}>
            {formatRupiah(summary.selisih)}
          </p>
        </div>
      </div>

      {/* Filter */}
      <div className="grid grid-cols-1 gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-5">
        <div className="relative">
          <Search className="pointer-events-none absolute top-3 left-3 h-4 w-4 text-slate-400" />
          <input
            type="text"
            placeholder="Cari deskripsi/kategori..."
            value={filters.search}
            onChange={(e) => setFilters((f) => ({ ...f, search: e.target.value }))}
            className="w-full rounded-xl border border-slate-200 py-2 pr-3 pl-9 text-sm outline-none focus:border-emerald-500"
          />
        </div>
        <select
          value={filters.jenis}
          onChange={(e) => setFilters((f) => ({ ...f, jenis: e.target.value }))}
          className="rounded-xl border border-slate-200 px-3 py-2 text-sm outline-none focus:border-emerald-500"
        >
          <option value="">Semua Jenis</option>
          <option value="Pemasukan">Pemasukan</option>
          <option value="Pengeluaran">Pengeluaran</option>
        </select>
        <select
          value={filters.id_kategori}
          onChange={(e) => setFilters((f) => ({ ...f, id_kategori: e.target.value }))}
          className="rounded-xl border border-slate-200 px-3 py-2 text-sm outline-none focus:border-emerald-500"
        >
          <option value="">Semua Kategori</option>
          {categories.map((c) => (
            <option key={c.id} value={c.id}>
              {c.nama} ({c.jenis})
            </option>
          ))}
        </select>
        <input
          type="date"
          value={filters.tanggal_dari}
          onChange={(e) => setFilters((f) => ({ ...f, tanggal_dari: e.target.value }))}
          className="rounded-xl border border-slate-200 px-3 py-2 text-sm outline-none focus:border-emerald-500"
        />
        <input
          type="date"
          value={filters.tanggal_sampai}
          onChange={(e) => setFilters((f) => ({ ...f, tanggal_sampai: e.target.value }))}
          className="rounded-xl border border-slate-200 px-3 py-2 text-sm outline-none focus:border-emerald-500"
        />
      </div>

      {/* Table */}
      {loading ? (
        <LoadingSpinner />
      ) : items.length === 0 ? (
        <EmptyState
          icon={ArrowLeftRight}
          title="Belum ada transaksi"
          description="Tambahkan transaksi pemasukan atau pengeluaran pertama Anda."
          action={
            <button
              type="button"
              onClick={openCreate}
              className="rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700"
            >
              + Tambah Transaksi
            </button>
          }
        />
      ) : (
        <div className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
          <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
              <thead className="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                  <th className="px-4 py-3">Tanggal</th>
                  <th className="px-4 py-3">Kategori</th>
                  <th className="px-4 py-3">Jenis</th>
                  <th className="px-4 py-3">Deskripsi</th>
                  <th className="px-4 py-3 text-right">Nominal</th>
                  <th className="px-4 py-3 text-right">Aksi</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {items.map((tx) => (
                  <tr key={tx.id} className="hover:bg-slate-50/70">
                    <td className="px-4 py-3 text-slate-600">{formatDate(tx.tanggal_transaksi)}</td>
                    <td className="px-4 py-3 font-semibold text-slate-900">{tx.kategori?.nama || '-'}</td>
                    <td className="px-4 py-3">
                      <Badge variant={tx.jenis === 'Pemasukan' ? 'emerald' : 'rose'}>{tx.jenis}</Badge>
                    </td>
                    <td className="px-4 py-3 text-slate-500">{tx.deskripsi || '-'}</td>
                    <td
                      className={`px-4 py-3 text-right font-bold ${
                        tx.jenis === 'Pemasukan' ? 'text-emerald-600' : 'text-rose-600'
                      }`}
                    >
                      {tx.jenis === 'Pemasukan' ? '+' : '-'} {formatRupiah(tx.nominal)}
                    </td>
                    <td className="px-4 py-3 text-right">
                      <div className="inline-flex items-center gap-1">
                        <button
                          type="button"
                          onClick={() => openEdit(tx)}
                          className="rounded-lg p-1.5 text-slate-500 hover:bg-amber-50 hover:text-amber-600"
                          title="Edit"
                        >
                          <Pencil className="h-4 w-4" />
                        </button>
                        <button
                          type="button"
                          onClick={() => handleDelete(tx)}
                          className="rounded-lg p-1.5 text-slate-500 hover:bg-rose-50 hover:text-rose-600"
                          title="Hapus"
                        >
                          <Trash2 className="h-4 w-4" />
                        </button>
                      </div>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </div>
      )}

      <Modal
        open={modalOpen}
        onClose={() => setModalOpen(false)}
        title={editing ? 'Edit Transaksi' : 'Tambah Transaksi'}
      >
        <form onSubmit={handleSubmit} className="space-y-4">
          <div className="grid grid-cols-2 gap-2">
            {['Pengeluaran', 'Pemasukan'].map((j) => (
              <button
                key={j}
                type="button"
                onClick={() => handleJenisChange(j)}
                className={`rounded-xl border px-3 py-2 text-sm font-semibold transition ${
                  form.jenis === j
                    ? j === 'Pemasukan'
                      ? 'border-emerald-600 bg-emerald-50 text-emerald-700'
                      : 'border-rose-600 bg-rose-50 text-rose-700'
                    : 'border-slate-200 text-slate-600 hover:bg-slate-50'
                }`}
              >
                {j}
              </button>
            ))}
          </div>

          <div>
            <label className="mb-1 block text-sm font-semibold text-slate-700">Kategori</label>
            <select
              required
              value={form.id_kategori}
              onChange={(e) => setForm((f) => ({ ...f, id_kategori: e.target.value }))}
              className="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-emerald-500"
            >
              <option value="">-- Pilih Kategori --</option>
              {filteredCategoriesForForm.map((c) => (
                <option key={c.id} value={c.id}>
                  {c.nama}
                </option>
              ))}
            </select>
          </div>

          <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
              <label className="mb-1 block text-sm font-semibold text-slate-700">Nominal (Rp)</label>
              <input
                type="number"
                required
                min="1"
                step="1"
                value={form.nominal}
                onChange={(e) => setForm((f) => ({ ...f, nominal: e.target.value }))}
                placeholder="50000"
                className="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-emerald-500"
              />
            </div>
            <div>
              <label className="mb-1 block text-sm font-semibold text-slate-700">Tanggal</label>
              <input
                type="date"
                required
                value={form.tanggal_transaksi}
                onChange={(e) => setForm((f) => ({ ...f, tanggal_transaksi: e.target.value }))}
                className="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-emerald-500"
              />
            </div>
          </div>

          <div>
            <label className="mb-1 block text-sm font-semibold text-slate-700">Deskripsi (Opsional)</label>
            <textarea
              rows={3}
              value={form.deskripsi}
              onChange={(e) => setForm((f) => ({ ...f, deskripsi: e.target.value }))}
              placeholder="Catatan singkat transaksi"
              className="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-emerald-500"
            />
          </div>

          <div className="flex justify-end gap-2 pt-2">
            <button
              type="button"
              onClick={() => setModalOpen(false)}
              className="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50"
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
