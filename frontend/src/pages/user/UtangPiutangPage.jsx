import { useCallback, useEffect, useMemo, useState } from 'react';
import { CheckCircle2, HandCoins, History, Pencil, Plus, Search, Trash2 } from 'lucide-react';
import { apiRequest } from '../../lib/api';
import { formatDate, formatRupiah, toInputDate } from '../../lib/format';
import { AlertMessage, Badge, EmptyState, LoadingSpinner, Modal } from '../../components/UI';

const EMPTY_FORM = {
  jenis: 'Utang',
  pihak: '',
  nominal: '',
  tanggal_mulai: toInputDate(),
  tanggal_jatuh_tempo: '',
  deskripsi: '',
};

export default function UtangPiutangPage() {
  const [items, setItems] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [success, setSuccess] = useState('');

  const [filters, setFilters] = useState({ jenis: '', status: '', search: '' });

  const [modalOpen, setModalOpen] = useState(false);
  const [editing, setEditing] = useState(null);
  const [form, setForm] = useState(EMPTY_FORM);

  const [payTarget, setPayTarget] = useState(null);
  const [payForm, setPayForm] = useState({ nominal: '', tanggal_bayar: toInputDate(), catatan: '' });
  const [historyItem, setHistoryItem] = useState(null);
  const [saving, setSaving] = useState(false);

  const loadData = useCallback(async () => {
    setLoading(true);
    try {
      const res = await apiRequest('/utang-piutang', { params: filters });
      setItems(res.data || []);
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  }, [filters]);

  useEffect(() => {
    loadData();
  }, [loadData]);

  const summary = useMemo(() => {
    const sisaUtang = items.filter((i) => i.jenis === 'Utang').reduce((s, i) => s + Number(i.sisa || 0), 0);
    const sisaPiutang = items.filter((i) => i.jenis === 'Piutang').reduce((s, i) => s + Number(i.sisa || 0), 0);
    return { sisaUtang, sisaPiutang, bersih: sisaPiutang - sisaUtang };
  }, [items]);

  const openCreate = () => {
    setEditing(null);
    setForm({ ...EMPTY_FORM, tanggal_mulai: toInputDate() });
    setModalOpen(true);
  };

  const openEdit = (item) => {
    setEditing(item);
    setForm({
      jenis: item.jenis,
      pihak: item.pihak,
      nominal: String(Number(item.nominal)),
      tanggal_mulai: toInputDate(item.tanggal_mulai),
      tanggal_jatuh_tempo: item.tanggal_jatuh_tempo ? toInputDate(item.tanggal_jatuh_tempo) : '',
      deskripsi: item.deskripsi || '',
    });
    setModalOpen(true);
  };

  const openPay = (item) => {
    setPayTarget(item);
    setPayForm({
      nominal: String(Number(item.sisa)),
      tanggal_bayar: toInputDate(),
      catatan: '',
    });
  };

  const handleSave = async (e) => {
    e.preventDefault();
    setSaving(true);
    setError('');
    try {
      const payload = {
        ...form,
        nominal: Number(form.nominal),
        tanggal_jatuh_tempo: form.tanggal_jatuh_tempo || null,
      };
      if (editing) {
        await apiRequest(`/utang-piutang/${editing.id}`, { method: 'PUT', body: payload });
        setSuccess('Data utang/piutang berhasil diperbarui.');
      } else {
        await apiRequest('/utang-piutang', { method: 'POST', body: payload });
        setSuccess('Data utang/piutang berhasil ditambahkan.');
      }
      setModalOpen(false);
      await loadData();
    } catch (err) {
      setError(err.message);
    } finally {
      setSaving(false);
    }
  };

  const handlePay = async (e) => {
    e.preventDefault();
    if (!payTarget) return;
    setSaving(true);
    setError('');
    try {
      await apiRequest(`/utang-piutang/${payTarget.id}/bayar`, {
        method: 'POST',
        body: {
          nominal: Number(payForm.nominal),
          tanggal_bayar: payForm.tanggal_bayar,
          catatan: payForm.catatan,
        },
      });
      setSuccess('Pembayaran berhasil dicatat.');
      setPayTarget(null);
      await loadData();
    } catch (err) {
      setError(err.message);
    } finally {
      setSaving(false);
    }
  };

  const handleDelete = async (item) => {
    if (!window.confirm(`Hapus catatan ${item.jenis} dengan ${item.pihak}?`)) return;
    try {
      await apiRequest(`/utang-piutang/${item.id}`, { method: 'DELETE' });
      setSuccess('Data utang/piutang berhasil dihapus.');
      await loadData();
    } catch (err) {
      setError(err.message);
    }
  };

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-center justify-between gap-4">
        <div>
          <h1 className="text-2xl font-bold text-slate-900">Utang & Piutang</h1>
          <p className="text-sm text-slate-500">Pantau kewajiban utang dan tagihan piutang beserta cicilannya.</p>
        </div>
        <button
          type="button"
          onClick={openCreate}
          className="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700"
        >
          <Plus className="h-4 w-4" />
          <span>Catat Utang / Piutang</span>
        </button>
      </div>

      <AlertMessage type="success" message={success} onClose={() => setSuccess('')} />
      <AlertMessage type="error" message={error} onClose={() => setError('')} />

      <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div className="rounded-2xl border border-slate-200 bg-white p-4">
          <p className="text-xs font-semibold uppercase text-slate-400">Sisa Utang (Kewajiban)</p>
          <p className="mt-1 text-xl font-bold text-rose-600">{formatRupiah(summary.sisaUtang)}</p>
        </div>
        <div className="rounded-2xl border border-slate-200 bg-white p-4">
          <p className="text-xs font-semibold uppercase text-slate-400">Sisa Piutang (Tagihan)</p>
          <p className="mt-1 text-xl font-bold text-emerald-600">{formatRupiah(summary.sisaPiutang)}</p>
        </div>
        <div className="rounded-2xl border border-slate-200 bg-white p-4">
          <p className="text-xs font-semibold uppercase text-slate-400">Posisi Bersih</p>
          <p className={`mt-1 text-xl font-bold ${summary.bersih >= 0 ? 'text-emerald-600' : 'text-rose-600'}`}>
            {formatRupiah(summary.bersih)}
          </p>
        </div>
      </div>

      {/* Filters */}
      <div className="grid grid-cols-1 gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:grid-cols-3">
        <div className="relative">
          <Search className="pointer-events-none absolute top-3 left-3 h-4 w-4 text-slate-400" />
          <input
            type="text"
            placeholder="Cari nama pihak atau deskripsi..."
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
          <option value="Utang">Utang</option>
          <option value="Piutang">Piutang</option>
        </select>
        <select
          value={filters.status}
          onChange={(e) => setFilters((f) => ({ ...f, status: e.target.value }))}
          className="rounded-xl border border-slate-200 px-3 py-2 text-sm outline-none focus:border-emerald-500"
        >
          <option value="">Semua Status</option>
          <option value="Belum Lunas">Belum Lunas</option>
          <option value="Sebagian">Sebagian</option>
          <option value="Lunas">Lunas</option>
        </select>
      </div>

      {loading ? (
        <LoadingSpinner />
      ) : items.length === 0 ? (
        <EmptyState
          icon={HandCoins}
          title="Belum ada catatan utang atau piutang"
          description="Catat pinjaman atau piutang agar jatuh tempo dan cicilan selalu terpantau."
        />
      ) : (
        <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
          {items.map((item) => (
            <div key={item.id} className="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
              <div className="flex items-start justify-between gap-2">
                <div>
                  <div className="flex flex-wrap items-center gap-2">
                    <Badge variant={item.jenis === 'Utang' ? 'rose' : 'emerald'}>{item.jenis}</Badge>
                    <Badge
                      variant={
                        item.status === 'Lunas' ? 'emerald' : item.status === 'Sebagian' ? 'amber' : 'slate'
                      }
                    >
                      {item.status}
                    </Badge>
                  </div>
                  <h3 className="mt-2 text-base font-bold text-slate-900">{item.pihak}</h3>
                  {item.deskripsi && <p className="text-xs text-slate-500">{item.deskripsi}</p>}
                </div>
                <div className="flex items-center gap-1">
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
                <div className="mb-1 flex justify-between text-xs font-semibold">
                  <span className="text-slate-600">
                    Terbayar: {formatRupiah(item.jumlah_terbayar)} ({item.persentase}%)
                  </span>
                  <span className="text-slate-900">Total: {formatRupiah(item.nominal)}</span>
                </div>
                <div className="h-2 overflow-hidden rounded-full bg-slate-100">
                  <div
                    className={`h-full rounded-full ${item.status === 'Lunas' ? 'bg-emerald-500' : 'bg-amber-500'}`}
                    style={{ width: `${Math.min(100, item.persentase)}%` }}
                  />
                </div>
                <div className="mt-2 flex flex-wrap justify-between text-xs text-slate-500">
                  <span>Sisa: <strong className="text-slate-800">{formatRupiah(item.sisa)}</strong></span>
                  <span>Jatuh tempo: {formatDate(item.tanggal_jatuh_tempo)}</span>
                </div>
              </div>

              <div className="mt-4 flex items-center gap-2 border-t border-slate-100 pt-3">
                {item.status !== 'Lunas' && (
                  <button
                    type="button"
                    onClick={() => openPay(item)}
                    className="inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl bg-emerald-600 px-3 py-2 text-xs font-semibold text-white hover:bg-emerald-700"
                  >
                    <CheckCircle2 className="h-4 w-4" />
                    Catat Pembayaran
                  </button>
                )}
                <button
                  type="button"
                  onClick={() => setHistoryItem(item)}
                  className="inline-flex items-center justify-center gap-1.5 rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50"
                >
                  <History className="h-4 w-4" />
                  Riwayat ({item.pembayaran?.length || 0})
                </button>
              </div>
            </div>
          ))}
        </div>
      )}

      {/* Modal Create/Edit */}
      <Modal
        open={modalOpen}
        onClose={() => setModalOpen(false)}
        title={editing ? 'Edit Utang / Piutang' : 'Catat Utang / Piutang'}
      >
        <form onSubmit={handleSave} className="space-y-4">
          <div className="grid grid-cols-2 gap-2">
            {['Utang', 'Piutang'].map((j) => (
              <button
                key={j}
                type="button"
                onClick={() => setForm((f) => ({ ...f, jenis: j }))}
                className={`rounded-xl border px-3 py-2 text-sm font-semibold ${
                  form.jenis === j
                    ? j === 'Utang'
                      ? 'border-rose-600 bg-rose-50 text-rose-700'
                      : 'border-emerald-600 bg-emerald-50 text-emerald-700'
                    : 'border-slate-200 text-slate-600'
                }`}
              >
                {j}
              </button>
            ))}
          </div>
          <div>
            <label className="mb-1 block text-sm font-semibold text-slate-700">Nama Pihak</label>
            <input
              type="text"
              required
              value={form.pihak}
              onChange={(e) => setForm((f) => ({ ...f, pihak: e.target.value }))}
              placeholder="Contoh: Budi Santoso"
              className="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-emerald-500"
            />
          </div>
          <div>
            <label className="mb-1 block text-sm font-semibold text-slate-700">Nominal (Rp)</label>
            <input
              type="number"
              required
              min="1"
              value={form.nominal}
              onChange={(e) => setForm((f) => ({ ...f, nominal: e.target.value }))}
              className="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-emerald-500"
            />
          </div>
          <div className="grid grid-cols-2 gap-4">
            <div>
              <label className="mb-1 block text-sm font-semibold text-slate-700">Tanggal Mulai</label>
              <input
                type="date"
                required
                value={form.tanggal_mulai}
                onChange={(e) => setForm((f) => ({ ...f, tanggal_mulai: e.target.value }))}
                className="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-emerald-500"
              />
            </div>
            <div>
              <label className="mb-1 block text-sm font-semibold text-slate-700">Jatuh Tempo</label>
              <input
                type="date"
                value={form.tanggal_jatuh_tempo}
                onChange={(e) => setForm((f) => ({ ...f, tanggal_jatuh_tempo: e.target.value }))}
                className="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-emerald-500"
              />
            </div>
          </div>
          <div>
            <label className="mb-1 block text-sm font-semibold text-slate-700">Deskripsi</label>
            <textarea
              rows={2}
              value={form.deskripsi}
              onChange={(e) => setForm((f) => ({ ...f, deskripsi: e.target.value }))}
              className="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-emerald-500"
            />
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

      {/* Modal Bayar */}
      <Modal
        open={Boolean(payTarget)}
        onClose={() => setPayTarget(null)}
        title={`Catat Pembayaran — ${payTarget?.pihak || ''}`}
      >
        <form onSubmit={handlePay} className="space-y-4">
          <div className="rounded-xl bg-slate-50 p-3 text-xs text-slate-600">
            Sisa belum terbayar: <strong className="text-slate-900">{formatRupiah(payTarget?.sisa)}</strong>
          </div>
          <div className="grid grid-cols-2 gap-4">
            <div>
              <label className="mb-1 block text-sm font-semibold text-slate-700">Nominal Bayar (Rp)</label>
              <input
                type="number"
                required
                min="1"
                max={payTarget?.sisa || undefined}
                value={payForm.nominal}
                onChange={(e) => setPayForm((f) => ({ ...f, nominal: e.target.value }))}
                className="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-emerald-500"
              />
            </div>
            <div>
              <label className="mb-1 block text-sm font-semibold text-slate-700">Tanggal Bayar</label>
              <input
                type="date"
                required
                value={payForm.tanggal_bayar}
                onChange={(e) => setPayForm((f) => ({ ...f, tanggal_bayar: e.target.value }))}
                className="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-emerald-500"
              />
            </div>
          </div>
          <div>
            <label className="mb-1 block text-sm font-semibold text-slate-700">Catatan</label>
            <input
              type="text"
              value={payForm.catatan}
              onChange={(e) => setPayForm((f) => ({ ...f, catatan: e.target.value }))}
              placeholder="Contoh: Cicilan tahap 2"
              className="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-emerald-500"
            />
          </div>
          <div className="flex justify-end gap-2 pt-2">
            <button
              type="button"
              onClick={() => setPayTarget(null)}
              className="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600"
            >
              Batal
            </button>
            <button
              type="submit"
              disabled={saving}
              className="rounded-xl bg-emerald-600 px-5 py-2 text-sm font-semibold text-white hover:bg-emerald-700 disabled:opacity-60"
            >
              {saving ? 'Menyimpan...' : 'Simpan Pembayaran'}
            </button>
          </div>
        </form>
      </Modal>

      {/* Modal Riwayat */}
      <Modal
        open={Boolean(historyItem)}
        onClose={() => setHistoryItem(null)}
        title={`Riwayat Pembayaran — ${historyItem?.pihak || ''}`}
      >
        {(historyItem?.pembayaran || []).length === 0 ? (
          <p className="py-6 text-center text-sm text-slate-500">Belum ada riwayat pembayaran.</p>
        ) : (
          <div className="space-y-2.5">
            {historyItem.pembayaran.map((p) => (
              <div key={p.id} className="flex items-center justify-between rounded-xl border border-slate-100 p-3 text-sm">
                <div>
                  <p className="text-xs text-slate-500">{formatDate(p.tanggal_bayar)}</p>
                  {p.catatan && <p className="mt-0.5 text-xs font-medium text-slate-700">{p.catatan}</p>}
                </div>
                <span className="font-bold text-emerald-600">{formatRupiah(p.nominal)}</span>
              </div>
            ))}
          </div>
        )}
      </Modal>
    </div>
  );
}
