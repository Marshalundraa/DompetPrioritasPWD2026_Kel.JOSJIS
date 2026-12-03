import { useState } from 'react';
import { NavLink, Outlet, useNavigate } from 'react-router-dom';
import {
  Activity,
  ArrowLeftRight,
  BarChart3,
  FileBarChart,
  FolderKanban,
  HandCoins,
  LayoutDashboard,
  LogOut,
  Menu,
  PiggyBank,
  Settings,
  ShieldCheck,
  Tags,
  UserCircle,
  Users,
  Wallet,
  X,
} from 'lucide-react';
import { useAuth } from '../context/AuthContext';

const USER_MENUS = [
  { to: '/dashboard', label: 'Dashboard', icon: LayoutDashboard },
  { to: '/transaksi', label: 'Transaksi', icon: ArrowLeftRight },
  { to: '/anggaran', label: 'Anggaran', icon: Wallet },
  { to: '/tabungan', label: 'Tabungan', icon: PiggyBank },
  { to: '/utang-piutang', label: 'Utang & Piutang', icon: HandCoins },
  { to: '/kategori', label: 'Kategori', icon: Tags },
  { to: '/laporan', label: 'Laporan', icon: FileBarChart },
  { to: '/profil', label: 'Profil', icon: UserCircle },
];

const ADMIN_MENUS = [
  { to: '/admin/dashboard', label: 'Dashboard', icon: LayoutDashboard },
  { to: '/admin/pengguna', label: 'Manajemen Pengguna', icon: Users },
  { to: '/admin/kategori', label: 'Manajemen Kategori', icon: FolderKanban },
  { to: '/admin/activity-log', label: 'Activity Log', icon: Activity },
  { to: '/admin/statistik', label: 'Statistik & Laporan', icon: BarChart3 },
  { to: '/admin/pengaturan', label: 'Pengaturan Aplikasi', icon: Settings },
  { to: '/admin/profil', label: 'Profil Admin', icon: UserCircle },
];

export default function Layout({ mode = 'user' }) {
  const { user, publicSettings, logout } = useAuth();
  const navigate = useNavigate();
  const [sidebarOpen, setSidebarOpen] = useState(false);

  const isAdmin = mode === 'admin';
  const menus = isAdmin ? ADMIN_MENUS : USER_MENUS;
  const appName = publicSettings.app_name || 'DompetPrioritas';
  const adminPanelLabel = publicSettings.admin_panel_label || 'DOMPETPRIORITAS – ADMIN PANEL';

  const handleLogout = () => {
    logout();
    navigate('/login');
  };

  const SidebarContent = () => (
    <div className={`flex h-full flex-col ${isAdmin ? 'bg-slate-900 text-slate-100' : 'bg-white text-slate-800 border-r border-slate-200'}`}>
      <div className={`flex items-center justify-between px-5 py-5 border-b ${isAdmin ? 'border-slate-800' : 'border-slate-100'}`}>
        <div className="min-w-0">
          <div className="flex items-center gap-2.5">
            <div className={`flex h-9 w-9 shrink-0 items-center justify-center rounded-xl font-bold text-white ${isAdmin ? 'bg-indigo-600' : 'bg-emerald-600'}`}>
              {isAdmin ? <ShieldCheck className="h-5 w-5" /> : <Wallet className="h-5 w-5" />}
            </div>
            <div className="min-w-0">
              <p className={`truncate text-sm font-bold ${isAdmin ? 'text-white' : 'text-slate-900'}`}>
                {appName}
              </p>
              <p className={`truncate text-[10px] font-semibold tracking-wider uppercase ${isAdmin ? 'text-indigo-300' : 'text-emerald-600'}`}>
                {isAdmin ? adminPanelLabel : 'Personal Finance'}
              </p>
            </div>
          </div>
        </div>
        <button
          type="button"
          onClick={() => setSidebarOpen(false)}
          className={`rounded-lg p-1 lg:hidden ${isAdmin ? 'text-slate-400 hover:bg-slate-800' : 'text-slate-400 hover:bg-slate-100'}`}
        >
          <X className="h-5 w-5" />
        </button>
      </div>

      {isAdmin && (
        <div className="mx-4 mt-4 rounded-xl border border-indigo-500/30 bg-indigo-500/10 px-3 py-2 text-[11px] font-medium text-indigo-200">
          {adminPanelLabel}
        </div>
      )}

      <nav className="flex-1 space-y-1 overflow-y-auto px-3 py-4">
        {menus.map((item) => {
          const Icon = item.icon;
          return (
            <NavLink
              key={item.to}
              to={item.to}
              onClick={() => setSidebarOpen(false)}
              className={({ isActive }) => {
                if (isAdmin) {
                  return `flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-medium transition ${
                    isActive
                      ? 'bg-indigo-600 text-white shadow-xs'
                      : 'text-slate-300 hover:bg-slate-800 hover:text-white'
                  }`;
                }
                return `flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-medium transition ${
                  isActive
                    ? 'bg-emerald-50 text-emerald-700 font-semibold'
                    : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'
                }`;
              }}
            >
              <Icon className="h-4.5 w-4.5 shrink-0" />
              <span className="truncate">{item.label}</span>
            </NavLink>
          );
        })}
      </nav>

      <div className={`border-t p-4 ${isAdmin ? 'border-slate-800' : 'border-slate-100'}`}>
        <div className="mb-3 flex items-center gap-3">
          <div className={`flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-xs font-bold ${isAdmin ? 'bg-indigo-500/20 text-indigo-300' : 'bg-emerald-100 text-emerald-700'}`}>
            {(user?.nama || 'U').slice(0, 2).toUpperCase()}
          </div>
          <div className="min-w-0 flex-1">
            <p className={`truncate text-sm font-semibold ${isAdmin ? 'text-white' : 'text-slate-900'}`}>{user?.nama}</p>
            <p className={`truncate text-xs ${isAdmin ? 'text-slate-400' : 'text-slate-500'}`}>{user?.email}</p>
          </div>
        </div>
        <button
          type="button"
          onClick={handleLogout}
          className={`flex w-full items-center justify-center gap-2 rounded-xl px-3 py-2 text-sm font-semibold transition ${
            isAdmin
              ? 'bg-slate-800 text-rose-300 hover:bg-rose-600 hover:text-white'
              : 'bg-rose-50 text-rose-700 hover:bg-rose-100'
          }`}
        >
          <LogOut className="h-4 w-4" />
          <span>Keluar</span>
        </button>
      </div>
    </div>
  );

  return (
    <div className="flex min-h-screen bg-slate-50">
      {/* Desktop Sidebar */}
      <aside className="no-print hidden w-68 shrink-0 lg:block">
        <div className="sticky top-0 h-screen">
          <SidebarContent />
        </div>
      </aside>

      {/* Mobile Drawer */}
      {sidebarOpen && (
        <div className="no-print fixed inset-0 z-50 flex lg:hidden">
          <div className="fixed inset-0 bg-slate-900/50" onClick={() => setSidebarOpen(false)} />
          <div className="relative z-10 w-72 max-w-[85vw]">
            <SidebarContent />
          </div>
        </div>
      )}

      {/* Main Content */}
      <div className="flex min-w-0 flex-1 flex-col">
        <header className="no-print sticky top-0 z-30 flex items-center justify-between border-b border-slate-200 bg-white/90 px-4 py-3 backdrop-blur-sm sm:px-6">
          <div className="flex items-center gap-3">
            <button
              type="button"
              onClick={() => setSidebarOpen(true)}
              className="rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden"
            >
              <Menu className="h-5 w-5" />
            </button>
            <div>
              <p className="text-xs font-semibold uppercase tracking-wider text-slate-400">
                {isAdmin ? adminPanelLabel : appName}
              </p>
            </div>
          </div>

          <div className="flex items-center gap-3">
            <span
              className={`rounded-full px-3 py-1 text-xs font-semibold ${
                isAdmin ? 'bg-indigo-50 text-indigo-700' : 'bg-emerald-50 text-emerald-700'
              }`}
            >
              {user?.peran}
            </span>
          </div>
        </header>

        <main className="print-full mx-auto w-full max-w-7xl flex-1 p-4 sm:p-6">
          <Outlet />
        </main>
      </div>
    </div>
  );
}
