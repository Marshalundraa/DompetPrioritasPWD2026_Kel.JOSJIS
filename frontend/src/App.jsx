import { BrowserRouter, Navigate, Route, Routes } from 'react-router-dom';
import { AuthProvider, useAuth } from './context/AuthContext';
import { LoadingSpinner } from './components/UI';
import Layout from './components/Layout';
import LoginPage from './pages/LoginPage';
import RegisterPage from './pages/RegisterPage';
import DashboardPage from './pages/user/DashboardPage';
import TransaksiPage from './pages/user/TransaksiPage';
import AnggaranPage from './pages/user/AnggaranPage';
import TabunganPage from './pages/user/TabunganPage';
import UtangPiutangPage from './pages/user/UtangPiutangPage';
import KategoriPage from './pages/user/KategoriPage';
import LaporanPage from './pages/user/LaporanPage';
import ProfilPage from './pages/user/ProfilPage';
import AdminDashboardPage from './pages/admin/AdminDashboardPage';
import AdminUsersPage from './pages/admin/AdminUsersPage';
import AdminKategoriPage from './pages/admin/AdminKategoriPage';
import AdminLogsPage from './pages/admin/AdminLogsPage';
import AdminStatistikPage from './pages/admin/AdminStatistikPage';
import AdminSettingsPage from './pages/admin/AdminSettingsPage';

function GuestRoute({ children }) {
  const { user, loading } = useAuth();
  if (loading) return <LoadingSpinner />;
  if (user) {
    return <Navigate to={user.peran === 'Admin' ? '/admin/dashboard' : '/dashboard'} replace />;
  }
  return children;
}

function ProtectedRoute({ allowedRole, children }) {
  const { user, loading } = useAuth();
  if (loading) return <LoadingSpinner />;
  if (!user) return <Navigate to="/login" replace />;
  if (allowedRole && user.peran !== allowedRole) {
    return <Navigate to={user.peran === 'Admin' ? '/admin/dashboard' : '/dashboard'} replace />;
  }
  return children;
}

function RootRedirect() {
  const { user, loading } = useAuth();
  if (loading) return <LoadingSpinner />;
  if (!user) return <Navigate to="/login" replace />;
  return <Navigate to={user.peran === 'Admin' ? '/admin/dashboard' : '/dashboard'} replace />;
}

export default function App() {
  return (
    <AuthProvider>
      <BrowserRouter>
        <Routes>
          <Route path="/" element={<RootRedirect />} />
          <Route
            path="/login"
            element={
              <GuestRoute>
                <LoginPage />
              </GuestRoute>
            }
          />
          <Route
            path="/register"
            element={
              <GuestRoute>
                <RegisterPage />
              </GuestRoute>
            }
          />

          {/* User Portal (8 menus) */}
          <Route
            element={
              <ProtectedRoute allowedRole="User">
                <Layout mode="user" />
              </ProtectedRoute>
            }
          >
            <Route path="/dashboard" element={<DashboardPage />} />
            <Route path="/transaksi" element={<TransaksiPage />} />
            <Route path="/anggaran" element={<AnggaranPage />} />
            <Route path="/tabungan" element={<TabunganPage />} />
            <Route path="/utang-piutang" element={<UtangPiutangPage />} />
            <Route path="/kategori" element={<KategoriPage />} />
            <Route path="/laporan" element={<LaporanPage />} />
            <Route path="/profil" element={<ProfilPage />} />
          </Route>

          {/* Admin Panel (7 menus) */}
          <Route
            path="/admin"
            element={
              <ProtectedRoute allowedRole="Admin">
                <Layout mode="admin" />
              </ProtectedRoute>
            }
          >
            <Route index element={<Navigate to="/admin/dashboard" replace />} />
            <Route path="dashboard" element={<AdminDashboardPage />} />
            <Route path="pengguna" element={<AdminUsersPage />} />
            <Route path="kategori" element={<AdminKategoriPage />} />
            <Route path="activity-log" element={<AdminLogsPage />} />
            <Route path="statistik" element={<AdminStatistikPage />} />
            <Route path="pengaturan" element={<AdminSettingsPage />} />
            <Route path="profil" element={<ProfilPage isAdmin />} />
          </Route>

          <Route path="*" element={<RootRedirect />} />
        </Routes>
      </BrowserRouter>
    </AuthProvider>
  );
}
