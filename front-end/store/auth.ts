import { create } from 'zustand';
import { persist } from 'zustand/middleware';
import api from '@/lib/api';

interface User {
  id: number;
  uuid: string;
  name: string;
  email: string;
  role: string;
}

interface AuthState {
  user: User | null;
  token: string | null;
  isLoading: boolean;
  error: string | null;
  login: (email: string, password: string) => Promise<void>;
  register: (name: string, email: string, password: string) => Promise<void>;
  logout: () => void;
}

export const useAuthStore = create<AuthState>()(
  persist(
    (set) => ({
      user: null,
      token: null,
      isLoading: false,
      error: null,

      login: async (email, password) => {
        set({ isLoading: true, error: null });
        try {
          const { data } = await api.post('/auth/login', { email, password });
          localStorage.setItem('access_token', data.access_token);
          set({ user: data.user, token: data.access_token, isLoading: false });
        } catch (err: any) {
          set({ error: err.response?.data?.message ?? 'Login failed', isLoading: false });
          throw err;
        }
      },

      register: async (name, email, password) => {
        set({ isLoading: true, error: null });
        try {
          const { data } = await api.post('/auth/register', { name, email, password });
          localStorage.setItem('access_token', data.access_token);
          set({ user: data.user, token: data.access_token, isLoading: false });
        } catch (err: any) {
          set({ error: err.response?.data?.message ?? 'Registration failed', isLoading: false });
          throw err;
        }
      },

      logout: () => {
        // Revoke the token on the server; the request keeps the token it was built with.
        const token = localStorage.getItem('access_token');
        if (token) api.post('/auth/logout', null, { headers: { Authorization: `Bearer ${token}` } }).catch(() => {});
        localStorage.removeItem('access_token');
        set({ user: null, token: null });
      },
    }),
    { name: 'auth-storage', partialize: (s) => ({ user: s.user, token: s.token }) },
  ),
);
