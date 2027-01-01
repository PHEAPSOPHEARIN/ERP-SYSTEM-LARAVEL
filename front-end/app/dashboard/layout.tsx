'use client';

import { useEffect, useState } from 'react';
import Link from 'next/link';
import { usePathname, useRouter } from 'next/navigation';
import { Boxes, LogOut, LucideIcon, Menu, X } from 'lucide-react';
import { DASHBOARD_ICON, ICONS } from '@/components/icons';
import api from '@/lib/api';
import { MODULES, RESOURCES, can } from '@/lib/modules';
import { useAuthStore } from '@/store/auth';

export default function DashboardLayout({ children }: { children: React.ReactNode }) {
  const router = useRouter();
  const pathname = usePathname();
  const { user, logout } = useAuthStore();
  const [mounted, setMounted] = useState(false);
  const [open, setOpen] = useState(false); // the menu drawer on small screens

  useEffect(() => {
    setMounted(true);
    if (!useAuthStore.getState().user) return router.replace('/login');
    // The role may have changed since login.
    api.get('/auth/me').then(({ data }) => useAuthStore.setState({ user: data })).catch(() => {});
  }, [router]);

  useEffect(() => setOpen(false), [pathname]);

  if (!mounted || !user) return null;

  const link = (href: string, label: string, Icon: LucideIcon) => {
    const active = pathname === href;

    return (
      <Link
        key={href}
        href={href}
        aria-current={active ? 'page' : undefined}
        className={`flex items-center gap-3 rounded-xl px-3 py-2 text-sm transition ${active ? 'bg-gradient-to-r from-indigo-600 to-violet-600 font-medium text-white shadow-lg shadow-indigo-900/50' : 'text-slate-300 hover:bg-white/5 hover:text-white'}`}
      >
        <Icon size={17} className="shrink-0" />
        <span className="truncate">{label}</span>
      </Link>
    );
  };

  return (
    <div className="min-h-screen md:flex">
      <header className="sticky top-0 z-10 flex items-center gap-3 bg-slate-950 px-4 py-3 text-white md:hidden">
        <button onClick={() => setOpen(true)} aria-label="Open menu" className="rounded-lg p-1 hover:bg-white/10">
          <Menu size={22} />
        </button>
        <span className="font-bold">ERP System</span>
      </header>

      {open && <div className="fixed inset-0 z-20 bg-slate-950/60 backdrop-blur-sm md:hidden" onClick={() => setOpen(false)} />}

      <aside className={`fixed inset-y-0 left-0 z-30 flex w-64 shrink-0 flex-col bg-slate-950 transition-all md:visible md:sticky md:top-0 md:h-screen md:translate-x-0 ${open ? 'translate-x-0' : 'invisible -translate-x-full'}`}>
        <div className="flex items-center justify-between px-5 pb-4 pt-5">
          <Link href="/dashboard" className="flex items-center gap-3 font-semibold text-white">
            <span className="rounded-xl bg-gradient-to-br from-indigo-500 to-violet-500 p-2"><Boxes size={20} /></span>
            ERP System
          </Link>
          <button onClick={() => setOpen(false)} aria-label="Close menu" className="rounded-lg p-1 text-slate-300 hover:bg-white/10 md:hidden">
            <X size={20} />
          </button>
        </div>

        <nav className="flex-1 space-y-5 overflow-y-auto px-3 pb-4 [scrollbar-width:thin] [scrollbar-color:#334155_transparent]">
          {link('/dashboard', 'ផ្ទាំងសង្ខេប Dashboard', DASHBOARD_ICON)}
          {MODULES.map((module) => {
            const items = module.items.filter((key) => can(user.role, RESOURCES[key].read));
            if (!items.length) return null;
            return (
              <div key={module.en} className="space-y-0.5">
                <p className="mb-1.5 flex items-center gap-2 px-3 text-[11px] font-semibold text-slate-500">
                  <span className={`h-1.5 w-1.5 rounded-full ${module.dot}`} />
                  {module.name}
                </p>
                {items.map((key) => link(`/dashboard/${key}`, RESOURCES[key].title, ICONS[key]))}
              </div>
            );
          })}
          {can(user.role, 'managers') && link('/dashboard/users', RESOURCES.users.title, ICONS.users)}
        </nav>

        <div className="border-t border-white/10 p-4">
          <div className="flex items-center gap-3">
            <span className="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-gradient-to-br from-indigo-500 to-violet-500 font-semibold uppercase text-white">
              {user.name.charAt(0)}
            </span>
            <div className="min-w-0 flex-1">
              <p className="truncate text-sm font-medium text-white">{user.name}</p>
              <p className="text-xs text-slate-400">{user.role}</p>
            </div>
            <button
              onClick={() => { logout(); router.push('/login'); }}
              aria-label="ចាកចេញ Logout"
              title="ចាកចេញ Logout"
              className="rounded-lg p-2 text-slate-400 transition hover:bg-red-500/15 hover:text-red-300"
            >
              <LogOut size={18} />
            </button>
          </div>
        </div>
      </aside>

      <main className="min-w-0 flex-1 p-4 md:p-8">
        <div className="mx-auto max-w-7xl">{children}</div>
      </main>
    </div>
  );
}
