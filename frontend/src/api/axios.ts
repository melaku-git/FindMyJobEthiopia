import axios, { isAxiosError } from 'axios';

/**
 * Normalize VITE_API_URL so a bare origin still targets the Laravel /api prefix.
 */
const resolveBaseUrl = (): string => {
  const raw = (import.meta.env.VITE_API_URL ?? '').trim().replace(/\/+$/, '');
  if (!raw) {
    return 'http://localhost:8000/api';
  }
  return raw.endsWith('/api') ? raw : `${raw}/api`;
};

const api = axios.create({
  baseURL: resolveBaseUrl(),
  headers: {
    'Content-Type': 'application/json',
    Accept: 'application/json',
  },
});

/**
 * Extract the most actionable message from an Axios error for UI alerts.
 */
export const getApiErrorMessage = (err: unknown, fallback: string): string => {
  if (!isAxiosError(err)) {
    return fallback;
  }

  const data = err.response?.data as
    | { message?: string; errors?: Record<string, string[]> }
    | undefined;

  const firstFieldError = data?.errors
    ? Object.values(data.errors).flat()[0]
    : null;

  if (firstFieldError) {
    return firstFieldError;
  }

  if (data?.message) {
    return data.message;
  }

  if (err.response) {
    return `Server error (HTTP ${err.response.status}).`;
  }

  return 'Cannot reach the API server. Verify VITE_API_URL and backend CORS/status.';
};

api.interceptors.request.use((config) => {
  const token = localStorage.getItem('token');
  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  return config;
});

export default api;
