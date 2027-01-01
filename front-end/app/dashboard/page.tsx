'use client';

import { useEffect, useState } from 'react';
import Link from 'next/link';
import {
  AlertTriangle, ArrowRight, Contact, FileClock, LucideIcon, Package, PiggyBank,
  ShoppingCart, TrendingDown, TrendingUp, Truck, Users, ClipboardList,
} from 'lucide-react';
import CashflowChart from '@/components/CashflowChart';
import { ICONS } from '@/components/icons';
import api, { errorMessage } from '@/lib/api';
import { MODULES, RESOURCES, Row, can, money } from '@/lib/modules';
import { useAuthStore } from '@/store/auth';

const FLOW = [
  ['១. ផ្នែកលក់', 'sales-orders'],
  ['២. ផ្នែកឃ្លាំង', 'products'],
  ['៣. គណនេយ្យ', 'invoices'],
  ['៤. ដឹកជញ្ជូន', 'shipments'],
];

type Card = { label: string; value: string | number | undefined; page: string; icon: LucideIcon; tone: string };

/** Only the figures the API sent for this role are shown. */
function Cards({ cards, className, compact }: { cards: Card[]; className: string; compact?: boolean }) {
  const visible = cards.filter((card) => card.value !== undefined);
  if (!visible.length) return null;

  return (
    <div className={`grid gap-4 ${className}`}>
      {visible.map(({ label, value, page, icon: Icon, tone }) => (
        <Link key={label} href={`/dashboard/${page}`} className={`card card-hover flex gap-3 p-4 ${compact ? 'flex-col' : 'items-center'}`}>
          <span className={`grid h-11 w-11 shrink-0 place-items-center rounded-xl ${tone}`}><Icon size={20} /></span>
          <span className="min-w-0">
            <span className="block text-xs text-slate-500">{label}</span>
            <span className="block truncate text-2xl font-bold tabular-nums">{value}</span>
          </span>
        </Link>
      ))}
    </div>
  );
}

export default function DashboardPage() {
  const user = useAuthStore((s) => s.user);
  const role = user?.role;
  const [data, setData] = useState<Row | null>(null);
  const [error, setError] = useState('');
  const allowed = can(role, 'readers');

  useEffect(() => {
    if (allowed) api.get('/dashboard').then((r) => setData(r.data)).catch((e) => setError(errorMessage(e)));
  }, [allowed]);

  if (!allowed) {
    return <p className="rounded-2xl border border-amber-300 bg-amber-50 p-6">គណនីរបស់អ្នកកំពុងរង់ចាំ Admin ផ្ដល់ role។ (Your account is waiting for an admin to assign a role.)</p>;
  }

  const amount = (value: unknown) => (value === undefined ? undefined : money(value));
  const loss = Number(data?.profit) < 0;

  const finance: Card[] = [
    { label: 'ចំណូល Income', value: amount(data?.income), page: 'transactions', icon: TrendingUp, tone: 'bg-indigo-50 text-indigo-600' },
    { label: 'ចំណាយ Expense', value: amount(data?.expense), page: 'transactions', icon: TrendingDown, tone: 'bg-orange-50 text-orange-600' },
    { label: 'ចំណេញ Profit', value: amount(data?.profit), page: 'transactions', icon: PiggyBank, tone: loss ? 'bg-red-50 text-red-600' : 'bg-emerald-50 text-emerald-600' },
    { label: 'វិក្កយបត្រមិនទាន់ទូទាត់', value: amount(data?.unpaid_invoices), page: 'invoices', icon: FileClock, tone: 'bg-amber-50 text-amber-600' },
  ];

  const counts: Card[] = [
    { label: 'ទំនិញ Products', value: data?.products, page: 'products', icon: Package, tone: 'bg-amber-50 text-amber-600' },
    { label: 'អតិថិជន Customers', value: data?.customers, page: 'customers', icon: Contact, tone: 'bg-blue-50 text-blue-600' },
    { label: 'បុគ្គលិក Employees', value: data?.employees, page: 'employees', icon: Users, tone: 'bg-purple-50 text-purple-600' },
    { label: 'ការបញ្ជាទិញ Draft', value: data?.draft_orders, page: 'sales-orders', icon: ShoppingCart, tone: 'bg-blue-50 text-blue-600' },
    { label: 'ការទិញកំពុងរង់ចាំ', value: data?.open_purchases, page: 'purchase-orders', icon: ClipboardList, tone: 'bg-teal-50 text-teal-600' },
    { label: 'ការដឹកមិនទាន់ដល់', value: data?.pending_shipments, page: 'shipments', icon: Truck, tone: 'bg-teal-50 text-teal-600' },
  ];

  const today = new Date().toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });

  return (
    <div className="animate-fade-up space-y-6">
      <div className="relative overflow-hidden rounded-3xl bg-gradient-to-r from-indigo-600 via-violet-600 to-fuchsia-600 p-6 text-white shadow-xl shadow-indigo-500/20 md:p-8">
        <div className="absolute -right-10 -top-16 h-56 w-56 rounded-full bg-white/10" />
        <div className="absolute -bottom-24 right-32 h-48 w-48 rounded-full bg-white/10" />
        <p className="relative text-sm text-indigo-100">{today}</p>
        <h2 className="relative mt-1 text-2xl font-bold md:text-3xl">សួស្តី, {user?.name} 👋</h2>
        <p className="relative mt-1 text-sm text-indigo-100">ផ្ទាំងសង្ខេប Dashboard</p>
      </div>

      {error && <div className="alert-error">{error}</div>}
      {!data && !error && (
        <div className="grid grid-cols-2 gap-4 xl:grid-cols-4">
          {[0, 1, 2, 3].map((i) => <div key={i} className="skeleton h-20" />)}
        </div>
      )}

      <Cards cards={finance} className="sm:grid-cols-2 xl:grid-cols-4" />

      {can(role, 'managers') && <CashflowChart />}

      <Cards cards={counts} compact className="grid-cols-2 sm:grid-cols-3 xl:grid-cols-6" />

      <div className="grid gap-4 lg:grid-cols-2">
        {!!data?.low_stock?.length && (
          <section className="card p-5">
            <h3 className="mb-3 flex items-center gap-2 font-semibold">
              <AlertTriangle size={18} className="text-amber-500" />
              ស្តុកជិតអស់ Low stock
            </h3>
            <ul className="max-h-64 divide-y divide-slate-100 overflow-y-auto text-sm">
              {data.low_stock.map((p: Row) => (
                <li key={p.id} className="flex items-center justify-between gap-3 py-2.5">
                  <span className="min-w-0">
                    <span className="block truncate font-medium">{p.name}</span>
                    <span className="text-xs text-slate-500">{p.sku}</span>
                  </span>
                  <span className="shrink-0 rounded-full bg-red-50 px-3 py-1 text-xs font-semibold tabular-nums text-red-700 ring-1 ring-inset ring-red-600/20">{p.stock_qty} left</span>
                </li>
              ))}
            </ul>
          </section>
        )}

        <section className="card p-5">
          <h3 className="mb-4 font-semibold">របៀបដែល ERP ដំណើរការ</h3>
          <div className="grid grid-cols-2 gap-3">
            {FLOW.map(([label, key]) => {
              const Icon = ICONS[key];
              const body = (
                <>
                  <span className="grid h-9 w-9 place-items-center rounded-lg bg-indigo-50 text-indigo-600"><Icon size={18} /></span>
                  <span className="flex-1 text-sm font-medium">{label}</span>
                  <ArrowRight size={14} className="text-slate-300" />
                </>
              );
              const style = 'flex items-center gap-3 rounded-xl border border-slate-200 p-3';

              return can(role, RESOURCES[key].read)
                ? <Link key={key} href={`/dashboard/${key}`} className={`${style} transition hover:border-indigo-300 hover:bg-indigo-50/50`}>{body}</Link>
                : <span key={key} className={`${style} opacity-50`}>{body}</span>;
            })}
          </div>
        </section>
      </div>

      <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
        {MODULES.map((m) => {
          const first = m.items.find((key) => can(role, RESOURCES[key].read));
          const Icon = ICONS[m.items[0]];
          const tile = (
            <>
              <Icon size={22} className="mx-auto mb-2" />
              <p className="text-sm font-semibold">{m.name}</p>
              <p className="text-xs opacity-75">{m.en}</p>
            </>
          );
          const style = `rounded-2xl border p-4 text-center ${m.color}`;

          return first
            ? <Link key={m.en} href={`/dashboard/${first}`} className={`${style} transition hover:-translate-y-0.5 hover:shadow-md`}>{tile}</Link>
            : <div key={m.en} className={`${style} opacity-50`}>{tile}</div>;
        })}
      </div>
    </div>
  );
}
