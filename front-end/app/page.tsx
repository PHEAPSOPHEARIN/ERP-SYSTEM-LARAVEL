import Link from 'next/link';
import { ArrowRight, Boxes } from 'lucide-react';
import { MODULES } from '@/lib/modules';

export default function Home() {
  return (
    <main className="relative flex min-h-screen flex-col items-center justify-center overflow-hidden bg-slate-950 px-6 py-16 text-center text-white">
      <div className="absolute -left-32 top-0 h-[28rem] w-[28rem] rounded-full bg-indigo-600/35 blur-3xl" />
      <div className="absolute -right-32 bottom-0 h-[28rem] w-[28rem] rounded-full bg-violet-600/30 blur-3xl" />

      <div className="relative flex max-w-4xl animate-fade-up flex-col items-center gap-6">
        <span className="rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-500 p-4 shadow-2xl shadow-indigo-500/40"><Boxes size={36} /></span>
        <h1 className="bg-gradient-to-r from-white via-indigo-200 to-violet-300 bg-clip-text text-5xl font-bold tracking-tight text-transparent sm:text-6xl">ERP System</h1>
        <p className="max-w-xl text-slate-300">Finance · Inventory · Sales &amp; CRM · HR &amp; Payroll · Supply Chain</p>

        <div className="flex flex-wrap justify-center gap-3">
          <Link href="/login" className="btn-primary px-7 py-3">Login <ArrowRight size={16} /></Link>
          <Link href="/register" className="btn border border-white/20 bg-white/5 px-7 py-3 backdrop-blur hover:bg-white/10">Register</Link>
        </div>

        <div className="mt-8 grid w-full gap-3 sm:grid-cols-2 lg:grid-cols-5">
          {MODULES.map((module) => (
            <div key={module.en} className="rounded-2xl border border-white/10 bg-white/5 p-4 backdrop-blur">
              <span className={`mx-auto mb-3 block h-2.5 w-2.5 rounded-full ${module.dot}`} />
              <p className="text-sm font-medium">{module.name}</p>
              <p className="mt-1 text-xs text-slate-400">{module.en}</p>
            </div>
          ))}
        </div>
      </div>
    </main>
  );
}
