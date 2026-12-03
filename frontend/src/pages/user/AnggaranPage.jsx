import { useCallback, useEffect, useMemo, useState } from 'react';
import { Pencil, Plus, Trash2, Wallet } from 'lucide-react';
import { apiRequest } from '../../lib/api';
import { formatRupiah, getCurrentMonthYear, MONTH_NAMES } from '../../lib/format';
import { AlertMessage, Badge, EmptyState, LoadingSpinner, Modal } from '../../components/UI';

export default function AnggaranPage() {
  const { bulan: curMonth, tahun: curYear } = getCurrentMonthYear();
  const [bulan, setBulan] = useState(curMonth);
  const [tahun, setTahun] = useState(curYear);
  const [items, setItems] = useState([]);
  const [categories, setCategories] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [success, setSuccess] = useState('');

  const [modalOpen, setModalOpen] = useState(false);
  const [editing, setEditing] = useState(null);
  const [form, setForm] = useState({ id_kategori: '', nominal: '', bulan: curMonth, tahun: curYear });
  const [saving, setSaving] = useState(false);

  const loadData = useCallback(async () => {
    setLoading(true);
    try {
      const [angRes, catRes] = await Promise.all([
        apiRequest('/anggaran', { params: { bulan, tahun } }),
        apiRequest('/kategori', { params: { jenis: 'Pengeluaran' } }),
      ]);
      setItems(angRes.data || []);
      setCategories(catRes.data || []);
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  }, [bulan, tahun]);

  useEffect(() => {
    loadData();
  }, [loadData]);

  const summary = useMemo(() => {
    const total = items.reduce((s, i) => s + Number(i.nominal || 0), 0);
    const terpakai = items.reduce((s, i) => s + Number(i.terpakai || 0), 0);
    return { total, terpakai, sisa: total - terpakai };
  }, [items]);

  const openCreate = () => {
    setEditing(null);
    setForm({
      id_kategori: categories[0] ? String(categories[0].id) : '',
      nominal: '',
      bulan,
      tahun,
    });
    setModalOpen(true);
  };

  const openEdit = (item) => {
    setEditing(item);
    setForm({
      id_kategori: String(item.id_kategori),
      nominal: String(Number(item.nominal)),
      bulan: item.bulan,
      tahun: item.tahun,
    });
    setModalOpen(true);
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    setSaving(true);
    setError('');
    try {
      const payload = {
        id_kategori: Number(form.id_kategori),
        nominal: Number(form.nominal),
        bulan: Number(form.bulan),
        tahun: Number(form.tahun),
      };
      if (editing) {
        await apiRequest(`/anggaran/${editing.id}`, { method: 'PUT', body: payload });
        setSuccess('Anggaran berhasil diperbarui.');
      } else {
        await apiRequest('/anggaran', { method: 'POST', body: payload });
        setSuccess('Anggaran berhasil dibuat.');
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
    if (!window.confirm(`Hapus anggaran kategori ${item.kategori?.nama}?`)) return;
    try {
      await apiRequest(`/anggaran/${item.id}`, { method: 'DELETE' });
      setSuccess('Anggaran berhasil dihapus.');
      await loadData();
    } catch (err) {
      setError(err.message);
    }
  };

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-center justify-between gap-4">
        <div>
          <h1 className="text-2xl font-bold text-slate-900">Anggaran Bulanan</h1>
          <p className="text-sm text-slate-500">Tetapkan batas pengeluaran per kategori dan pantau realisasinya.</p>
        </div>
        <div className="flex flex-wrap items-center gap-2">
          <select
            value={bulan}
            onChange={(e) => setBulan(Number(e.target.value))}
            className="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-medium outline-none"
          >
            {MONTH_NAMES.map((name, idx) => (
              <option key={name} value={idx + 1}>
                {name}
              </option>
            ))}
          </select>
          <input
            type="number"
            value={tahun}
            min="2000"
            max="2100"
            onChange={(e) => setTahun(Number(e.target.value))}
            className="w-24 rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-medium outline-none"
          />
          <button
            type="button"
            onClick={openCreate}
            className="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700"
          >
            <Plus className="h-4 w-4" />
            <span>Tambah Anggaran</span>
          </button>
        </div>
      </div>

      <AlertMessage type="success" message={success} onClose={() => setSuccess('')} />
      <AlertMessage type="error" message={error} onClose={() => setError('')} />

      <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div className="rounded-2xl border border-slate-200 bg-white p-4">
          <p className="text-xs font-semibold uppercase text-slate-400">Total Dianggarkan</p>
          <p className="mt-1 text-xl font-bold text-slate-900">{formatRupiah(summary.total)}</p>
        </div>
        <div className="rounded-2xl border border-slate-200 bg-white p-4">
          <p className="text-xs font-semibold uppercase text-slate-400">Total Terpakai</p>
          <p className="mt-1 text-xl font-bold text-rose-600">{formatRupiah(summary.terpakai)}</p>
        </div>
        <div className="rounded-2xl border border-slate-200 bg-white p-4">
          <p className="text-xs font-semibold uppercase text-slate-400">Sisa Anggaran</p>
          <p className={`mt-1 text-xl font-bold ${summary.sisa >= 0 ? 'text-emerald-600' : 'text-rose-600'}`}>
            {formatRupiah(summary.sisa)}
          </p>
        </div>
      </div>

      {loading ? (
        <LoadingSpinner />
      ) : items.length === 0 ? (
        <EmptyState
          icon={Wallet}
          title={`Belum ada anggaran untuk ${MONTH_NAMES[bulan - 1]} ${tahun}`}
          description="Buat batas pengeluaran per kategori agar keuangan tetap terkendali."
          action={
            <button
              type="button"
              onClick={openCreate}
              className="rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700"
            >
              + Buat Anggaran
            </button>
          }
        />
      ) : (
        <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
          {items.map((item) => {
            const variant =
              item.status_anggaran === 'melebihi'
                ? 'rose'
                : item.status_anggaran === 'peringatan'
                ? 'amber'
                : 'emerald';
            const barColor =
              item.status_anggaran === 'melebihi'
                ? 'bg-rose-500'
                : item.status_anggaran === 'peringatan'
                ? 'bg-amber-500'
                : 'bg-emerald-500';
            const statusText =
              item.status_anggaran === 'melebihi'
                ? 'Melebihi Batas'
                : item.status_anggaran === 'peringatan'
                ? 'Mendekati Batas'
                : 'Aman';

            return (
              <div key={item.id} className="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                <div className="flex items-start justify-between gap-2">
                  <div>
                    <h3 className="text-base font-bold text-slate-900">{item.kategori?.nama || 'Kategori'}</h3>
                    <p className="text-xs text-slate-500">
                      {MONTH_NAMES[item.bulan - 1]} {item.tahun}
                    </p>
                  </div>
                  <div className="flex items-center gap-1">
                    <Badge variant={variant}>{statusText}</Badge>
                    <button
                      type="button"
                      onClick={() => openEdit(item)}
                      className="rounded-lg p-1.5 text-slate-400 hover:bg-amber-50 hover:text-amber-600"
                    >
                      <Pencil className="h-4 w-4" />
                    </button>
                    <button
                      type="button"
                      onClick={() => handleDelete(item)}
                      className="rounded-lg p-1.5 text-slate-400 hover:bg-rose-50 hover:text-rose-600"
                    >
                      <Trash2 className="h-4 w-4" />
                    </button>
                  </div>
                </div>

                <div className="mt-4">
                  <div className="mb-1.5 flex items-center justify-between text-xs font-semibold">
                    <span className="text-slate-600">
                      Terpakai: {formatRupiah(item.terpakai)} ({item.persentase}%)
                    </span>
                    <span className="text-slate-900">Batas: {formatRupiah(item.nominal)}</span>
                  </div>
                  <div className="h-2.5 overflow-hidden rounded-full bg-slate-100">
                    <div
                      className={`h-full rounded-full transition-all ${barColor}`}
                      style={{ width: `${Math.min(100, item.persentase)}%` }}
                    />
                  </div>
                  <p className="mt-2 text-xs text-slate-500">
                    Sisa anggaran:{' '}
                    <span className={`font-semibold ${item.sisa >= 0 ? 'text-emerald-600' : 'text-rose-600'}`}>
                      {formatRupiah(item.sisa)}
                    </span>
                  </p>
                </div>
              </div>
            );
          })}
        </div>
      )}

      <Modal open={modalOpen} onClose={() => setModalOpen(false)} title={editing ? 'Edit Anggaran' : 'Tambah Anggaran'}>
        <form onSubmit={handleSubmit} className="space-y-4">
          <div>
            <label className="mb-1 block text-sm font-semibold text-slate-700">Kategori Pengeluaran</label>
            <select
              required
              value={form.id_kategori}
              onChange={(e) => setForm((f) => ({ ...f, id_kategori: e.target.value }))}
              className="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-emerald-500"
            >
              <option value="">-- Pilih Kategori --</option>
              {categories.map((c) => (
                <option key={c.id} value={c.id}>
                  {c.nama}
                </option>
              ))}
            </select>
          </div>
          <div>
            <label className="mb-1 block text-sm font-semibold text-slate-700">Batas Nominal (Rp)</label>
            <input
              type="number"
              required
              min="1"
              value={form.nominal}
              onChange={(e) => setForm((f) => ({ ...f, nominal: e.target.value }))}
              placeholder="1000000"
              className="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-emerald-500"
            />
          </div>
          <div className="grid grid-cols-2 gap-4">
            <div>
              <label className="mb-1 block text-sm font-semibold text-slate-700">Bulan</label>
              <select
                value={form.bulan}
                onChange={(e) => setForm((f) => ({ ...f, bulan: Number(e.target.value) }))}
                className="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-emerald-500"
              >
                {MONTH_NAMES.map((name, idx) => (
                  <option key={name} value={idx + 1}>
                    {name}
                  </option>
                ))}
              </select>
            </div>
            <div>
              <label className="mb-1 block text-sm font-semibold text-slate-700">Tahun</label>
              <input
                type="number"
                required
                min="2000"
                max="2100"
                value={form.tahun}
                onChange={(e) => setForm((f) => ({ ...f, tahun: Number(e.target.value) }))}
                className="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-emerald-500"
              />
            </div>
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
