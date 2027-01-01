import axios from 'axios';

const api = axios.create({
  baseURL: `${process.env.NEXT_PUBLIC_API_URL ?? 'http://localhost:8000/api'}/v1`,
  headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
});

// Attach JWT token on every request
api.interceptors.request.use((config) => {
  if (typeof window !== 'undefined') {
    const token = localStorage.getItem('access_token');
    if (token) config.headers.Authorization = `Bearer ${token}`;
  }
  return config;
});

// Redirect to login on 401
api.interceptors.response.use(
  (res) => res,
  (err) => {
    if (err.response?.status === 401 && typeof window !== 'undefined') {
      localStorage.removeItem('access_token');
      localStorage.removeItem('auth-storage');
      window.location.href = '/login';
    }
    return Promise.reject(err);
  },
);

export default api;

export const errorMessage = (err: unknown): string => {
  if (!axios.isAxiosError(err)) return 'Something went wrong';
  // No response at all means the request never reached the API.
  if (!err.response) return `Cannot reach the server at ${api.defaults.baseURL}. Is the back end running?`;
  return err.response.data?.message ?? err.message;
};
