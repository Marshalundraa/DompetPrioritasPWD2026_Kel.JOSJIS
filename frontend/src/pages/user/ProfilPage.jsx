import { useState } from 'react';
import { KeyRound, Save, UserCircle } from 'lucide-react';
import { apiRequest } from '../../lib/api';
import { formatDateTime } from '../../lib/format';
import { useAuth } from '../../context/AuthContext';
import { AlertMessage, Badge } from '../../components/UI';

export default function ProfilPage({ isAdmin = false }) {
  const { user, setUser } = useAuth();

  const [profileForm, setProfileForm] = useState({
    nama: user?.nama || '',
    email: user?.email || '',
  });
  const [pwdForm, setPwdForm] = useState({
    kata_sandi_lama: '',
    kata_sandi_baru: '',
    kata_sandi_baru_confirmation: '',
  });

  const [savingProfile, setSavingProfile] = useState(false);
  const [savingPwd, setSavingPwd] = useState(false);
  const [success, setSuccess] = useState('');
  const [error, setError] = useState('');

  const accentBtn = isAdmin ? 'bg-indigo-600 hover:bg-indigo-700' : 'bg-emerald-600 hover:bg-emerald-700';

  const handleProfileSubmit = async (e) => {
    e.preventDefault();
    setSavingProfile(true);
    setError('');
    setSuccess('');
    try {
      const res = await apiRequest('/profile', { method: 'PUT', body: profileForm });
      setUser(res.data);
      setSuccess('Profil akun berhasil diperbarui.');
    } catch (err) {
      setError(err.message);
    } finally {
      setSavingProfile(false);
    }
  };

  const handlePasswordSubmit = async (e) => {
    e.preventDefault();
    setSavingPwd(true);
    setError('');
    setSuccess('');
    try {
      await apiRequest('/profile/password', { method: 'PUT', body: pwdForm });
      setPwdForm({ kata_sandi_lama: '', kata_sandi_baru: '', kata_sandi_baru_confirmation: '' });
      setSuccess('Kata sandi berhasil diperbarui.');
    } catch (err) {
      setError(err.message);
    } finally {
      setSavingPwd(false);
    }
  };

  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-2xl font-bold text-slate-900">{isAdmin ? 'Profil Admin' : 'Profil Akun'}</h1>
        <p className="text-sm text-slate-500">
          {isAdmin
            ? 'Kelola informasi akun administrator dan keamanan kata sandi.'
            : 'Kelola data diri dan keamanan akun Anda.'}
        </p>
      </div>

      <AlertMessage type="success" message={success} onClose={() => setSuccess('')} />
      <AlertMessage type="error" message={error} onClose={() => setError('')} />

      <div className="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
        <div className="flex flex-wrap items-center gap-4">
          <div
            className={`flex h-16 w-16 items-center justify-center rounded-2xl text-xl font-bold ${
              isAdmin ? 'bg-indigo-100 text-indigo-700' : 'bg-emerald-100 text-emerald-700'
            }`}
          >
            {(user?.nama || 'U').slice(0, 2).toUpperCase()}
          </div>
          <div>
            <div className="flex items-center gap-2">
              <h2 className="text-lg font-bold text-slate-900">{user?.nama}</h2>
              <Badge variant={isAdmin ? 'indigo' : 'emerald'}>{user?.peran}</Badge>
              <Badge variant={user?.status === 'aktif' ? 'emerald' : 'rose'}>{user?.status}</Badge>
            </div>
            <p className="text-sm text-slate-500">{user?.email}</p>
            <p className="mt-1 text-xs text-slate-400">Terdaftar sejak: {formatDateTime(user?.dibuat_pada)}</p>
          </div>
        </div>
      </div>

      <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <form onSubmit={handleProfileSubmit} className="space-y-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
          <div className="flex items-center gap-2 border-b border-slate-100 pb-3">
            <UserCircle className="h-5 w-5 text-slate-500" />
            <h3 className="text-base font-bold text-slate-900">Informasi Akun</h3>
          </div>
          <div>
            <label className="mb-1 block text-sm font-semibold text-slate-700">Nama Lengkap</label>
            <input
              type="text"
              required
              value={profileForm.nama}
              onChange={(e) => setProfileForm((f) => ({ ...f, nama: e.target.value }))}
              className="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-emerald-500"
            />
          </div>
          <div>
            <label className="mb-1 block text-sm font-semibold text-slate-700">Email</label>
            <input
              type="email"
              required
              value={profileForm.email}
              onChange={(e) => setProfileForm((f) => ({ ...f, email: e.target.value }))}
              className="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-emerald-500"
            />
          </div>
          <button
            type="submit"
            disabled={savingProfile}
            className={`inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold text-white transition disabled:opacity-60 ${accentBtn}`}
          >
            <Save className="h-4 w-4" />
            <span>{savingProfile ? 'Menyimpan...' : 'Simpan Profil'}</span>
          </button>
        </form>

        <form onSubmit={handlePasswordSubmit} className="space-y-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
          <div className="flex items-center gap-2 border-b border-slate-100 pb-3">
            <KeyRound className="h-5 w-5 text-slate-500" />
            <h3 className="text-base font-bold text-slate-900">Ubah Kata Sandi</h3>
          </div>
          <div>
            <label className="mb-1 block text-sm font-semibold text-slate-700">Kata Sandi Lama</label>
            <input
              type="password"
              required
              value={pwdForm.kata_sandi_lama}
              onChange={(e) => setPwdForm((f) => ({ ...f, kata_sandi_lama: e.target.value }))}
              className="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-emerald-500"
            />
          </div>
          <div>
            <label className="mb-1 block text-sm font-semibold text-slate-700">Kata Sandi Baru</label>
            <input
              type="password"
              required
              minLength={6}
              value={pwdForm.kata_sandi_baru}
              onChange={(e) => setPwdForm((f) => ({ ...f, kata_sandi_baru: e.target.value }))}
              className="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-emerald-500"
            />
          </div>
          <div>
            <label className="mb-1 block text-sm font-semibold text-slate-700">Konfirmasi Kata Sandi Baru</label>
            <input
              type="password"
              required
              minLength={6}
              value={pwdForm.kata_sandi_baru_confirmation}
              onChange={(e) => setPwdForm((f) => ({ ...f, kata_sandi_baru_confirmation: e.target.value }))}
              className="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-emerald-500"
            />
          </div>
          <button
            type="submit"
            disabled={savingPwd}
            className={`inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold text-white transition disabled:opacity-60 ${accentBtn}`}
          >
            <KeyRound className="h-4 w-4" />
            <span>{savingPwd ? 'Memproses...' : 'Perbarui Kata Sandi'}</span>
          </button>
        </form>
      </div>
    </div>
  );
}
