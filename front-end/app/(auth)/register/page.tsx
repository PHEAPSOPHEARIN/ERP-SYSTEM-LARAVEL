'use client';

import { useState } from 'react';
import { useRouter } from 'next/navigation';
import Link from 'next/link';
import AuthShell from '@/components/AuthShell';
import { useAuthStore } from '@/store/auth';

export default function RegisterPage() {
  const router = useRouter();
  const { register, isLoading, error } = useAuthStore();
  const [form, setForm] = useState({ name: '', email: '', password: '', confirm: '' });
  const [localError, setLocalError] = useState('');

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (form.password !== form.confirm) {
      setLocalError('Passwords do not match');
      return;
    }
    setLocalError('');
    try {
      await register(form.name, form.email, form.password);
      router.push('/dashboard');
    } catch {}
  };

  const displayError = localError || error;

  return (
    <AuthShell title="Create Account" subtitle="បង្កើតគណនីថ្មី Get started in a minute.">
      {displayError && <div className="alert-error mb-4">{displayError}</div>}

      <form onSubmit={handleSubmit} className="space-y-4">
        <label className="block text-sm font-medium">
          <span className="mb-1 block">Full Name</span>
          <input type="text" required autoComplete="name" value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} className="input" placeholder="John Doe" />
        </label>
        <label className="block text-sm font-medium">
          <span className="mb-1 block">Email</span>
          <input type="email" required autoComplete="email" value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} className="input" placeholder="you@example.com" />
        </label>
        <label className="block text-sm font-medium">
          <span className="mb-1 block">Password</span>
          <input type="password" required minLength={6} autoComplete="new-password" value={form.password} onChange={(e) => setForm({ ...form, password: e.target.value })} className="input" placeholder="Min. 6 characters" />
        </label>
        <label className="block text-sm font-medium">
          <span className="mb-1 block">Confirm Password</span>
          <input type="password" required autoComplete="new-password" value={form.confirm} onChange={(e) => setForm({ ...form, confirm: e.target.value })} className="input" placeholder="Repeat password" />
        </label>
        <button type="submit" disabled={isLoading} className="btn-primary w-full py-2.5">
          {isLoading ? 'Creating account…' : 'Register'}
        </button>
      </form>

      <p className="mt-6 text-center text-sm text-slate-500">
        Already have an account?{' '}
        <Link href="/login" className="font-medium text-indigo-600 hover:underline">Sign In</Link>
      </p>
    </AuthShell>
  );
}
