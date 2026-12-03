import { useCallback, useEffect, useMemo, useState } from 'react';
import { ArrowDownCircle, ArrowUpCircle, History, Pencil, PiggyBank, Plus, Trash2 } from 'lucide-react';
import { apiRequest } from '../../lib/api';
import { formatDate, formatRupiah, toInputDate } from '../../lib/format';
import { AlertMessage, Badge, EmptyState, LoadingSpinner, Modal } from '../../components/UI';

export default function TabunganPage() {
  const [items, setItems] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [success, setSuccess] = useState('');

  const [targetModal, setTargetModal] = useState(false);
  const [editing, setEditing] = useState(null);
  const [form, setForm] = useState({ nama_target: '', jumlah_target: '', tanggal_target: toInputDate() });

  const [txModal, setTxModal] = useState(false);
  const [selectedTarget, setSelectedTarget] = useState(null);
  const [txForm, setTxForm] = useState({ jenis: 'Setor', nominal: '', tanggal_transaksi: toInputDate(), deskripsi: '' });

  const [historyTarget, setHistoryTarget] = useState(null);
  const [saving, setSaving] = useState(false);

  const loadData = useCallback(async () => {
    setLoading(true);
    try {
      const res = await apiRequest('/target-tabungan');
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

  const summary = useMemo(() => {
    const totalTarget = items.reduce((s, i) => s + Number(i.jumlah_target || 0), 0);
    const totalTerkumpul = items.reduce((s, i) => s + Number(i.jumlah_terkumpul || 0), 0);
    const tercapai = items.filter((i) => i.tercapai).length;
    return { totalTarget, totalTerkumpul, tercapai };
  }, [items]);

  const openCreate = () => {
    setEditing(null);
    setForm({ nama_target: '', jumlah_target: '', tanggal_target: toInputDate() });
    setTargetModal(true);
  };

  const openEdit = (item) => {
    setEditing(item);
    setForm({
      nama_target: item.nama_target,
      jumlah_target: String(Number(item.jumlah_target)),
      tanggal_target: toInputDate(item.tanggal_target),
    });
    setTargetModal(true);
  };

  const openTx = (item, jenis) => {
    setSelectedTarget(item);
    setTxForm({ jenis, nominal: '', tanggal_transaksi: toInputDate(), deskripsi: '' });
    setTxModal(true);
  };

  const handleSaveTarget = async (e) => {
    e.preventDefault();
    setSaving(true);
    setError('');
    try {
      const payload = {
        nama_target: form.nama_target,
        jumlah_target: Number(form.jumlah_target),
        tanggal_target: form.tanggal_target,
      };
      if (editing) {
        await apiRequest(`/target-tabungan/${editing.id}`, { method: 'PUT', body: payload });
        setSuccess('Target tabungan berhasil diperbarui.');
      } else {
        await apiRequest('/target-tabungan', { method: 'POST', body: payload });
        setSuccess('Target tabungan baru berhasil dibuat.');
      }
      setTargetModal(false);
      await loadData();
    } catch (err) {
      setError(err.message);
    } finally {
      setSaving(false);
    }
  };

  const handleSaveTx = async (e) => {
    e.preventDefault();
    if (!selectedTarget) return;
    setSaving(true);
    setError('');
    try {
      await apiRequest(`/target-tabungan/${selectedTarget.id}/transaksi`, {
        method: 'POST',
        body: {
          ...txForm,
          nominal: Number(txForm.nominal),
        },
      });
      setSuccess(`${txForm.jenis} tabungan "${selectedTarget.nama_target}" berhasil dicatat.`);
      setTxModal(false);
      await loadData();
    } catch (err) {
      setError(err.message);
    } finally {
      setSaving(false);
    }
  };

  const handleDelete = async (item) => {
    if (!window.confirm(`Hapus target tabungan "${item.nama_target}"?`)) return;
    try {
      await apiRequest(`/target-tabungan/${item.id}`, { method: 'DELETE' });
      setSuccess('Target tabungan berhasil dihapus.');
      await loadData();
    } catch (err) {
      setError(err.message);
    }
  };

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-center justify-between gap-4">
        <div>
          <h1 className="text-2xl font-bold text-slate-900">Target Tabungan</h1>
          <p className="text-sm text-slate-500">Rencanakan tujuan keuangan, setor dana, dan pantau progresnya.</p>
        </div>
        <button
          type="button"
          onClick={openCreate}
          className="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700"
        >
          <Plus className="h-4 w-4" />
          <span>Tambah Target</span>
        </button>
      </div>

      <AlertMessage type="success" message={success} onClose={() => setSuccess('')} />
      <AlertMessage type="error" message={error} onClose={() => setError('')} />

      <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div className="rounded-2xl border border-slate-200 bg-white p-4">
          <p className="text-xs font-semibold uppercase text-slate-400">Total Terkumpul</p>
          <p className="mt-1 text-xl font-bold text-emerald-600">{formatRupiah(summary.totalTerkumpul)}</p>
        </div>
        <div className="rounded-2xl border border-slate-200 bg-white p-4">
          <p className="text-xs font-semibold uppercase text-slate-400">Total Target</p>
          <p className="mt-1 text-xl font-bold text-slate-900">{formatRupiah(summary.totalTarget)}</p>
        </div>
        <div className="rounded-2xl border border-slate-200 bg-white p-4">
          <p className="text-xs font-semibold uppercase text-slate-400">Target Tercapai</p>
          <p className="mt-1 text-xl font-bold text-indigo-600">
            {summary.tercapai} / {items.length}
          </p>
        </div>
      </div>

      {loading ? (
        <LoadingSpinner />
      ) : items.length === 0 ? (
        <EmptyState
          icon={PiggyBank}
          title="Belum ada target tabungan"
          description="Buat target tabungan seperti Dana Darurat, Gadget, atau Liburan."
          action={
            <button
              type="button"
              onClick={openCreate}
              className="rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700"
            >
              + Buat Target Tabungan
            </button>
          }
        />
      ) : (
        <div className="grid grid-cols-1 gap-5 md:grid-cols-2">
          {items.map((item) => (
            <div key={item.id} className="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
              <div>
                <div className="flex items-start justify-between gap-2">
                  <div>
                    <div className="flex items-center gap-2">
                      <h3 className="text-base font-bold text-slate-900">{item.nama_target}</h3>
                      {item.tercapai && <Badge variant="emerald">Tercapai</Badge>}
                    </div>
                    <p className="mt-0.5 text-xs text-slate-500">Target tanggal: {formatDate(item.tanggal_target)}</p>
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
                  <div className="mb-1.5 flex items-center justify-between text-xs font-semibold">
                    <span className="text-emerald-700">{formatRupiah(item.jumlah_terkumpul)}</span>
                    <span className="text-slate-600">
                      {item.persentase}% dari {formatRupiah(item.jumlah_target)}
                    </span>
                  </div>
                  <div className="h-2.5 overflow-hidden rounded-full bg-slate-100">
                    <div
                      className="h-full rounded-full bg-indigo-500 transition-all"
                      style={{ width: `${Math.min(100, item.persentase)}%` }}
                    />
                  </div>
                  <p className="mt-2 text-xs text-slate-500">Kurang: {formatRupiah(item.sisa_target)}</p>
                </div>
              </div>

              <div className="mt-4 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-4">
                <button
                  type="button"
                  onClick={() => openTx(item, 'Setor')}
                  className="inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-700 hover:bg-emerald-100"
                >
                  <ArrowDownCircle className="h-4 w-4" />
                  Setor
                </button>
                <button
                  type="button"
                  onClick={() => openTx(item, 'Tarik')}
                  className="inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-100"
                >
                  <ArrowUpCircle className="h-4 w-4" />
                  Tarik
                </button>
                <button
                  type="button"
                  onClick={() => setHistoryTarget(item)}
                  className="inline-flex items-center justify-center gap-1.5 rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50"
                >
                  <History className="h-4 w-4" />
                  Riwayat ({item.transaksi_tabungan?.length || 0})
                </button>
              </div>
            </div>
          ))}
        </div>
      )}

      {/* Modal Target */}
      <Modal
        open={targetModal}
        onClose={() => setTargetModal(false)}
        title={editing ? 'Edit Target Tabungan' : 'Tambah Target Tabungan'}
      >
        <form onSubmit={handleSaveTarget} className="space-y-4">
          <div>
            <label className="mb-1 block text-sm font-semibold text-slate-700">Nama Target</label>
            <input
              type="text"
              required
              value={form.nama_target}
              onChange={(e) => setForm((f) => ({ ...f, nama_target: e.target.value }))}
              placeholder="Contoh: Dana Darurat"
              className="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-emerald-500"
            />
          </div>
          <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
              <label className="mb-1 block text-sm font-semibold text-slate-700">Jumlah Target (Rp)</label>
              <input
                type="number"
                required
                min="1"
                value={form.jumlah_target}
                onChange={(e) => setForm((f) => ({ ...f, jumlah_target: e.target.value }))}
                placeholder="10000000"
                className="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-emerald-500"
              />
            </div>
            <div>
              <label className="mb-1 block text-sm font-semibold text-slate-700">Tanggal Target</label>
              <input
                type="date"
                required
                value={form.tanggal_target}
                onChange={(e) => setForm((f) => ({ ...f, tanggal_target: e.target.value }))}
                className="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-emerald-500"
              />
            </div>
          </div>
          <div className="flex justify-end gap-2 pt-2">
            <button
              type="button"
              onClick={() => setTargetModal(false)}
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

      {/* Modal Setor / Tarik */}
      <Modal
        open={txModal}
        onClose={() => setTxModal(false)}
        title={`${txForm.jenis} Tabungan — ${selectedTarget?.nama_target || ''}`}
      >
        <form onSubmit={handleSaveTx} className="space-y-4">
          <div className="rounded-xl bg-slate-50 p-3 text-xs text-slate-600">
            Saldo terkumpul saat ini:{' '}
            <strong className="text-slate-900">{formatRupiah(selectedTarget?.jumlah_terkumpul)}</strong>
          </div>
          <div className="grid grid-cols-2 gap-4">
            <div>
              <label className="mb-1 block text-sm font-semibold text-slate-700">Nominal (Rp)</label>
              <input
                type="number"
                required
                min="1"
                value={txForm.nominal}
                onChange={(e) => setTxForm((f) => ({ ...f, nominal: e.target.value }))}
                className="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-emerald-500"
              />
            </div>
            <div>
              <label className="mb-1 block text-sm font-semibold text-slate-700">Tanggal</label>
              <input
                type="date"
                required
                value={txForm.tanggal_transaksi}
                onChange={(e) => setTxForm((f) => ({ ...f, tanggal_transaksi: e.target.value }))}
                className="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-emerald-500"
              />
            </div>
          </div>
          <div>
            <label className="mb-1 block text-sm font-semibold text-slate-700">Deskripsi (Opsional)</label>
            <input
              type="text"
              value={txForm.deskripsi}
              onChange={(e) => setTxForm((f) => ({ ...f, deskripsi: e.target.value }))}
              placeholder="Catatan setoran / penarikan"
              className="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-emerald-500"
            />
          </div>
          <div className="flex justify-end gap-2 pt-2">
            <button
              type="button"
              onClick={() => setTxModal(false)}
              className="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50"
            >
              Batal
            </button>
            <button
              type="submit"
              disabled={saving}
              className="rounded-xl bg-emerald-600 px-5 py-2 text-sm font-semibold text-white hover:bg-emerald-700 disabled:opacity-60"
            >
              {saving ? 'Memproses...' : `Catat ${txForm.jenis}`}
            </button>
          </div>
        </form>
      </Modal>

      {/* Modal Riwayat */}
      <Modal
        open={Boolean(historyTarget)}
        onClose={() => setHistoryTarget(null)}
        title={`Riwayat Tabungan — ${historyTarget?.nama_target || ''}`}
      >
        {(historyTarget?.transaksi_tabungan || []).length === 0 ? (
          <p className="py-6 text-center text-sm text-slate-500">Belum ada transaksi setoran atau penarikan.</p>
        ) : (
          <div className="space-y-2.5">
            {historyTarget.transaksi_tabungan.map((tx) => (
              <div key={tx.id} className="flex items-center justify-between rounded-xl border border-slate-100 p-3 text-sm">
                <div>
                  <div className="flex items-center gap-2">
                    <Badge variant={tx.jenis === 'Setor' ? 'emerald' : 'rose'}>{tx.jenis}</Badge>
                    <span className="text-xs text-slate-500">{formatDate(tx.tanggal_transaksi)}</span>
                  </div>
                  {tx.deskripsi && <p className="mt-1 text-xs text-slate-600">{tx.deskripsi}</p>}
                </div>
                <span className={`font-bold ${tx.jenis === 'Setor' ? 'text-emerald-600' : 'text-rose-600'}`}>
                  {tx.jenis === 'Setor' ? '+' : '-'} {formatRupiah(tx.nominal)}
                </span>
              </div>
            ))}
          </div>
        )}
      </Modal>
    </div>
  );
}
