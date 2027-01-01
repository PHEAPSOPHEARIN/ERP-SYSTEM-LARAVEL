'use client';

import { useEffect, useState } from 'react';
import Link from 'next/link';
import { usePathname, useRouter } from 'next/navigation';
import api from '@/lib/api';
import { MODULES, RESOURCES, can } from '@/lib/modules';
import { useAuthStore } from '@/store/auth';

export default function DashboardLayout({ children }: { children: React.ReactNode }) {
  const router = useRouter();
  const pathname = usePathname();
  const { user, logout } = useAuthStore();
  const [mounted, setMounted] = useState(false);

  useEffect(() => {
    setMounted(true);
    if (!useAuthStore.getState().user) return router.replace('/login');
    // The role may have changed since login.
    api.get('/auth/me').then(({ data }) => useAuthStore.setState({ user: data })).catch(() => {});
  }, [router]);

  if (!mounted || !user) return null;

  const link = (href: string, label: string) => (
    <Link key={href} href={href} className={`block rounded-lg px-3 py-1.5 text-sm ${pathname === href ? 'bg-blue-600 text-white' : 'hover:bg-gray-100'}`}>
      {label}
    </Link>
  );

  return (
    <div className="min-h-screen md:flex">
      <aside className="md:w-64 shrink-0 bg-white border-r p-4 space-y-4">
        <h1 className="text-xl font-bold text-blue-600">DRSB ERP</h1>
        {link('/dashboard', 'ផ្ទាំងសង្ខេប Dashboard')}
        {MODULES.map((module) => {
          const items = module.items.filter((key) => can(user.role, RESOURCES[key].read));
          if (!items.length) return null;
          return (
            <div key={module.en}>
              <p className={`text-xs font-semibold border rounded-md px-2 py-1 mb-1 ${module.color}`}>{module.name}</p>
              {items.map((key) => link(`/dashboard/${key}`, RESOURCES[key].title))}
            </div>
          );
        })}
        {can(user.role, 'managers') && link('/dashboard/users', RESOURCES.users.title)}
        <div className="border-t pt-3 text-sm">
          <p className="truncate">{user.name}</p>
          <p className="text-xs text-gray-500">{user.role}</p>
          <button onClick={() => { logout(); router.push('/login'); }} className="text-red-500 hover:underline mt-1">ចាកចេញ Logout</button>
        </div>
      </aside>
      <main className="flex-1 min-w-0 p-6">{children}</main>
    </div>
  );
}
