import { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { AlertTriangle, Lock, Mail, Wallet } from 'lucide-react';
import { useAuth } from '../context/AuthContext';
import { AlertMessage } from '../components/UI';

export default function LoginPage() {
  const { login, publicSettings } = useAuth();
  const navigate = useNavigate();

  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [error, setError] = useState('');
  const [submitting, setSubmitting] = useState(false);

  const handleSubmit = async (e) => {
    e.preventDefault();
    setError('');
    setSubmitting(true);
    try {
      const loggedIn = await login(email, password);
      navigate(loggedIn.peran === 'Admin' ? '/admin/dashboard' : '/dashboard', { replace: true });
    } catch (err) {
      setError(err.message || 'Gagal masuk. Periksa kembali kredensial Anda.');
    } finally {
      setSubmitting(false);
    }
  };

  const fillDemo = (demoEmail) => {
    setEmail(demoEmail);
    setPassword('password');
  };

  return (
    <div className="flex min-h-screen items-center justify-center bg-gradient-to-br from-emerald-50 via-slate-50 to-indigo-50 p-4">
      <div className="w-full max-w-md rounded-3xl border border-slate-200 bg-white p-8 shadow-lg">
        <div className="mb-6 flex items-center gap-3">
          <div className="flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-600 text-white shadow-sm">
            <Wallet className="h-6 w-6" />
          </div>
          <div>
            <h1 className="text-xl font-bold text-slate-900">{publicSettings.app_name || 'DompetPrioritas'}</h1>
            <p className="text-xs text-slate-500">{publicSettings.app_tagline}</p>
          </div>
        </div>

        {publicSettings.maintenance_mode && (
          <div className="mb-4 flex items-start gap-2.5 rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800">
            <AlertTriangle className="mt-0.5 h-4 w-4 shrink-0" />
            <div>
              <p className="font-semibold">Mode Pemeliharaan Aktif</p>
              <p className="mt-0.5">{publicSettings.maintenance_message}</p>
            </div>
          </div>
        )}

        <AlertMessage type="error" message={error} onClose={() => setError('')} />

        <form onSubmit={handleSubmit} className="space-y-4">
          <div>
            <label className="mb-1.5 block text-sm font-semibold text-slate-700">Email</label>
            <div className="relative">
              <Mail className="pointer-events-none absolute top-3 left-3.5 h-4 w-4 text-slate-400" />
              <input
                type="email"
                required
                value={email}
                onChange={(e) => setEmail(e.target.value)}
                placeholder="nama@dompetprioritas.local"
                className="w-full rounded-xl border border-slate-300 py-2.5 pr-3.5 pl-10 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20"
              />
            </div>
          </div>

          <div>
            <label className="mb-1.5 block text-sm font-semibold text-slate-700">Kata Sandi</label>
            <div className="relative">
              <Lock className="pointer-events-none absolute top-3 left-3.5 h-4 w-4 text-slate-400" />
              <input
                type="password"
                required
                value={password}
                onChange={(e) => setPassword(e.target.value)}
                placeholder="Masukkan kata sandi"
                className="w-full rounded-xl border border-slate-300 py-2.5 pr-3.5 pl-10 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20"
              />
            </div>
          </div>

          <button
            type="submit"
            disabled={submitting}
            className="w-full rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700 disabled:opacity-60"
          >
            {submitting ? 'Memproses...' : 'Masuk'}
          </button>
        </form>

        {publicSettings.allow_registration && (
          <p className="mt-5 text-center text-sm text-slate-600">
            Belum punya akun?{' '}
            <Link to="/register" className="font-semibold text-emerald-600 hover:text-emerald-700">
              Daftar Sekarang
            </Link>
          </p>
        )}

        <div className="mt-6 rounded-2xl border border-slate-200 bg-slate-50 p-4">
          <p className="mb-2 text-xs font-semibold uppercase tracking-wider text-slate-500">Akun Demo Cepat</p>
          <div className="grid grid-cols-2 gap-2">
            <button
              type="button"
              onClick={() => fillDemo('user@dompetprioritas.local')}
              className="rounded-xl border border-emerald-200 bg-white px-3 py-2 text-left text-xs transition hover:border-emerald-400 hover:bg-emerald-50"
            >
              <span className="block font-bold text-emerald-700">User Demo</span>
              <span className="block truncate text-slate-500">user@dompetprioritas.local</span>
            </button>
            <button
              type="button"
              onClick={() => fillDemo('admin@dompetprioritas.local')}
              className="rounded-xl border border-indigo-200 bg-white px-3 py-2 text-left text-xs transition hover:border-indigo-400 hover:bg-indigo-50"
            >
              <span className="block font-bold text-indigo-700">Admin Demo</span>
              <span className="block truncate text-slate-500">admin@dompetprioritas.local</span>
            </button>
          </div>
        </div>
      </div>
    </div>
  );
}
