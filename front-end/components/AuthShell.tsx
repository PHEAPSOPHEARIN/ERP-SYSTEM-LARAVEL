import Link from 'next/link';
import { Boxes } from 'lucide-react';
import { MODULES } from '@/lib/modules';

/** Brand panel beside the sign-in and register forms. */
export default function AuthShell({ title, subtitle, children }: { title: string; subtitle: string; children: React.ReactNode }) {
  return (
    <div className="grid min-h-screen lg:grid-cols-2">
      <aside className="relative hidden overflow-hidden bg-slate-950 p-12 text-white lg:flex lg:flex-col lg:justify-between">
        <div className="absolute -left-24 -top-24 h-96 w-96 rounded-full bg-indigo-600/40 blur-3xl" />
        <div className="absolute -bottom-32 right-0 h-96 w-96 rounded-full bg-violet-600/30 blur-3xl" />

        <Link href="/" className="relative flex items-center gap-3 text-lg font-semibold">
          <span className="rounded-xl bg-gradient-to-br from-indigo-500 to-violet-500 p-2"><Boxes size={22} /></span>
          ERP System
        </Link>

        <div className="relative space-y-6">
          <h2 className="max-w-md text-4xl font-bold leading-tight">គ្រប់គ្រងអាជីវកម្មរបស់អ្នកក្នុងកន្លែងតែមួយ</h2>
          <p className="max-w-md text-slate-300">Run sales, stock, accounting, payroll and delivery from one place.</p>
          <div className="flex flex-wrap gap-2">
            {MODULES.map((module) => (
              <span key={module.en} className="flex items-center gap-2 rounded-full border border-white/10 bg-white/5 px-3 py-1.5 text-sm backdrop-blur">
                <span className={`h-2 w-2 rounded-full ${module.dot}`} />
                {module.en}
              </span>
            ))}
          </div>
        </div>

        <p className="relative text-xs text-slate-500">Next.js + Laravel</p>
      </aside>

      <main className="flex items-center justify-center bg-gradient-to-br from-slate-50 to-indigo-50 p-6">
        <div className="card w-full max-w-md animate-fade-up p-8">
          <span className="mb-4 inline-block rounded-xl bg-gradient-to-br from-indigo-500 to-violet-500 p-2 text-white lg:hidden"><Boxes size={22} /></span>
          <h1 className="text-2xl font-bold">{title}</h1>
          <p className="mb-6 mt-1 text-sm text-slate-500">{subtitle}</p>
          {children}
        </div>
      </main>
    </div>
  );
}
