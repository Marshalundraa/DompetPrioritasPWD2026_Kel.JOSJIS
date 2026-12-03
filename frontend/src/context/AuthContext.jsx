import { createContext, useCallback, useContext, useEffect, useState } from 'react';
import { apiRequest, getToken, setToken } from '../lib/api';

const AuthContext = createContext(null);

const DEFAULT_PUBLIC_SETTINGS = {
  app_name: 'DompetPrioritas',
  app_tagline: 'Manajemen Keuangan Personal Berbasis Prioritas',
  admin_panel_label: 'DOMPETPRIORITAS – ADMIN PANEL',
  app_version: '1.0.0',
  support_email: 'support@dompetprioritas.local',
  currency_code: 'IDR',
  allow_registration: true,
  maintenance_mode: false,
  maintenance_message: 'Sistem sedang dalam pemeliharaan berkala. Silakan coba beberapa saat lagi.',
};

export function AuthProvider({ children }) {
  const [user, setUser] = useState(null);
  const [loading, setLoading] = useState(true);
  const [publicSettings, setPublicSettings] = useState(DEFAULT_PUBLIC_SETTINGS);

  const refreshPublicSettings = useCallback(async () => {
    try {
      const res = await apiRequest('/settings/public', { skipAuth: true });
      if (res?.data) {
        setPublicSettings((prev) => ({ ...prev, ...res.data }));
      }
    } catch {
      // Keep defaults if settings endpoint unavailable
    }
  }, []);

  const logout = useCallback(() => {
    setToken(null);
    setUser(null);
  }, []);

  const refreshMe = useCallback(async () => {
    const token = getToken();
    if (!token) {
      setUser(null);
      setLoading(false);
      return;
    }

    try {
      const res = await apiRequest('/me');
      setUser(res.data);
    } catch {
      setToken(null);
      setUser(null);
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    refreshPublicSettings();
    refreshMe();
  }, [refreshPublicSettings, refreshMe]);

  useEffect(() => {
    const handleUnauthorized = () => {
      logout();
    };
    window.addEventListener('dp:unauthorized', handleUnauthorized);
    return () => window.removeEventListener('dp:unauthorized', handleUnauthorized);
  }, [logout]);

  const login = async (email, kata_sandi) => {
    const res = await apiRequest('/login', {
      method: 'POST',
      body: { email, kata_sandi },
      skipAuth: true,
    });
    setToken(res.data.access_token);
    setUser(res.data.pengguna);
    return res.data.pengguna;
  };

  const register = async (nama, email, kata_sandi) => {
    const res = await apiRequest('/register', {
      method: 'POST',
      body: { nama, email, kata_sandi },
      skipAuth: true,
    });
    setToken(res.data.access_token);
    setUser(res.data.pengguna);
    return res.data.pengguna;
  };

  return (
    <AuthContext.Provider
      value={{
        user,
        setUser,
        loading,
        publicSettings,
        refreshPublicSettings,
        refreshMe,
        login,
        register,
        logout,
      }}
    >
      {children}
    </AuthContext.Provider>
  );
}

export function useAuth() {
  const ctx = useContext(AuthContext);
  if (!ctx) {
    throw new Error('useAuth must be used inside AuthProvider');
  }
  return ctx;
}
