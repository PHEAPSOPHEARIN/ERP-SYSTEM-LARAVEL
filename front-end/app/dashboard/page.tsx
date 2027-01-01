'use client';

import { useEffect, useState } from 'react';
import Link from 'next/link';
import api, { errorMessage } from '@/lib/api';
import { MODULES, RESOURCES, Row, can, money } from '@/lib/modules';
import { useAuthStore } from '@/store/auth';

const FLOW = [
  ['១. ផ្នែកលក់', 'sales-orders'],
  ['២. ផ្នែកឃ្លាំង', 'products'],
  ['៣. គណនេយ្យ', 'invoices'],
  ['៤. ដឹកជញ្ជូន', 'shipments'],
];

export default function DashboardPage() {
  const role = useAuthStore((s) => s.user?.role);
  const [data, setData] = useState<Row | null>(null);
  const [error, setError] = useState('');
  const allowed = can(role, 'readers');

  useEffect(() => {
    if (allowed) api.get('/dashboard').then((r) => setData(r.data)).catch((e) => setError(errorMessage(e)));
  }, [allowed]);

  if (!allowed) {
    return <p className="bg-amber-50 border border-amber-300 rounded-xl p-6">គណនីរបស់អ្នកកំពុងរង់ចាំ Admin ផ្ដល់ role។ (Your account is waiting for an admin to assign a role.)</p>;
  }

  const cards: [string, string | number | undefined][] = [
    ['ចំណូល Income', data?.income === undefined ? undefined : money(data.income)],
    ['ចំណាយ Expense', data?.expense === undefined ? undefined : money(data.expense)],
    ['ចំណេញ Profit', data?.profit === undefined ? undefined : money(data.profit)],
    ['វិក្កយបត្រមិនទាន់ទូទាត់', data?.unpaid_invoices === undefined ? undefined : money(data.unpaid_invoices)],
    ['ទំនិញ Products', data?.products],
    ['អតិថិជន Customers', data?.customers],
    ['បុគ្គលិក Employees', data?.employees],
    ['ការបញ្ជាទិញ Draft', data?.draft_orders],
    ['ការទិញកំពុងរង់ចាំ', data?.open_purchases],
    ['ការដឹកមិនទាន់ដល់', data?.pending_shipments],
  ];

  return (
    <div className="space-y-6">
      <h2 className="text-2xl font-semibold">ផ្ទាំងសង្ខេប Dashboard</h2>
      {error && <div className="p-3 bg-red-50 text-red-600 rounded-lg text-sm">{error}</div>}

      <div className="grid grid-cols-2 lg:grid-cols-4 gap-4">
        {cards.filter(([, value]) => value !== undefined).map(([label, value]) => (
          <div key={label} className="bg-white rounded-xl shadow-sm p-4">
            <p className="text-xs text-gray-500 mb-1">{label}</p>
            <p className="text-2xl font-semibold">{value}</p>
          </div>
        ))}
      </div>

      <section className="bg-white rounded-xl shadow-sm p-4">
        <h3 className="font-semibold mb-3">របៀបដែល ERP ដំណើរការ</h3>
        <div className="flex flex-wrap items-center gap-2">
          {FLOW.map(([label, key], i) => (
            <div key={key} className="flex items-center gap-2">
              {i > 0 && <span className="text-blue-400">→</span>}
              {can(role, RESOURCES[key].read)
                ? <Link href={`/dashboard/${key}`} className="border rounded-lg px-4 py-2 hover:bg-blue-50">{label}</Link>
                : <span className="border rounded-lg px-4 py-2 text-gray-400">{label}</span>}
            </div>
          ))}
        </div>
      </section>

      <div className="grid sm:grid-cols-2 lg:grid-cols-5 gap-3">
        {MODULES.map((m) => (
          <div key={m.en} className={`border rounded-xl p-4 text-center ${m.color}`}>
            <p className="font-semibold text-sm">{m.name}</p>
            <p className="text-xs">{m.en}</p>
          </div>
        ))}
      </div>

      {!!data?.low_stock?.length && (
        <section className="bg-white rounded-xl shadow-sm p-4">
          <h3 className="font-semibold mb-2">⚠️ ស្តុកជិតអស់ Low stock</h3>
          <ul className="text-sm space-y-1">
            {data.low_stock.map((p: Row) => <li key={p.id}>{p.sku} — {p.name}: {p.stock_qty}</li>)}
          </ul>
        </section>
      )}
    </div>
  );
}
