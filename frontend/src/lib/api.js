const API_BASE = import.meta.env.VITE_API_BASE_URL || '/api';

const TOKEN_KEY = 'dp_jwt_token';

export function getToken() {
  return localStorage.getItem(TOKEN_KEY);
}

export function setToken(token) {
  if (token) {
    localStorage.setItem(TOKEN_KEY, token);
  } else {
    localStorage.removeItem(TOKEN_KEY);
  }
}

export class ApiError extends Error {
  constructor(message, status, errors = null) {
    super(message);
    this.status = status;
    this.errors = errors;
  }
}

export async function apiRequest(path, options = {}) {
  const { method = 'GET', body, params, skipAuth = false } = options;

  let url = `${API_BASE}${path}`;
  if (params && Object.keys(params).length > 0) {
    const qs = new URLSearchParams();
    Object.entries(params).forEach(([k, v]) => {
      if (v !== undefined && v !== null && v !== '') {
        qs.append(k, String(v));
      }
    });
    const qsStr = qs.toString();
    if (qsStr) {
      url += `?${qsStr}`;
    }
  }

  const headers = {
    Accept: 'application/json',
  };

  if (body !== undefined) {
    headers['Content-Type'] = 'application/json';
  }

  if (!skipAuth) {
    const token = getToken();
    if (token) {
      headers.Authorization = `Bearer ${token}`;
    }
  }

  const response = await fetch(url, {
    method,
    headers,
    body: body !== undefined ? JSON.stringify(body) : undefined,
  });

  const payload = await response.json().catch(() => ({}));

  if (!response.ok) {
    if (response.status === 401 && !skipAuth) {
      window.dispatchEvent(new CustomEvent('dp:unauthorized'));
    }

    let message = payload.message || `Terjadi kesalahan (${response.status})`;
    if (payload.errors && typeof payload.errors === 'object') {
      const firstErr = Object.values(payload.errors).flat()[0];
      if (firstErr) {
        message = firstErr;
      }
    }

    throw new ApiError(message, response.status, payload.errors || null);
  }

  return payload;
}
