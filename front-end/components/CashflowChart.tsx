'use client';

import { useEffect, useState } from 'react';
import api, { errorMessage } from '@/lib/api';
import { Row, money } from '@/lib/modules';

const SERIES = [
  { key: 'income', label: 'ចំណូល Income', color: '#4f46e5' },
  { key: 'expense', label: 'ចំណាយ Expense', color: '#eb6834' },
] as const;

type Month = { month: string; income: number; expense: number };

const monthName = (month: string) => new Date(`${month}-01T00:00:00`).toLocaleDateString('en-US', { month: 'short', year: '2-digit' });

/** Ledger totals per month, oldest first, for the latest 12 months that have entries. */
const byMonth = (rows: Row[]): Month[] => {
  const months = new Map<string, Month>();
  rows.forEach((row) => {
    const month = String(row.date).slice(0, 7);
    const total = months.get(month) ?? { month, income: 0, expense: 0 };
    total[row.type as 'income' | 'expense'] += Number(row.amount);
    months.set(month, total);
  });

  return [...months.values()].sort((a, b) => a.month.localeCompare(b.month)).slice(-12);
};

/** A round number at or above the largest value, so the gridlines read cleanly. */
const ceiling = (value: number) => {
  const step = 10 ** Math.floor(Math.log10(value || 1));

  return [1, 2, 2.5, 4, 5, 10].map((n) => n * step).find((n) => n >= value) ?? value;
};

const short = (value: number) => (value >= 1000 ? `$${+(value / 1000).toFixed(1)}K` : `$${value}`);

export default function CashflowChart() {
  const [months, setMonths] = useState<Month[] | null>(null);
  const [error, setError] = useState('');
  const [table, setTable] = useState(false);

  useEffect(() => {
    api.get('/transactions').then((r) => setMonths(byMonth(r.data))).catch((e) => setError(errorMessage(e)));
  }, []);

  if (months && !months.length) return null;

  const max = ceiling(Math.max(0, ...(months ?? []).flatMap((m) => [m.income, m.expense])));

  return (
    <section className="card p-5">
      <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
          <h3 className="font-semibold">ចំណូល និងចំណាយប្រចាំខែ</h3>
          <p className="text-xs text-slate-500">Monthly income and expense</p>
        </div>
        <div className="flex flex-wrap items-center gap-4 text-xs text-slate-600">
          {SERIES.map((s) => (
            <span key={s.key} className="flex items-center gap-1.5">
              <span className="h-2.5 w-2.5 rounded-sm" style={{ background: s.color }} />
              {s.label}
            </span>
          ))}
          <button onClick={() => setTable(!table)} className="rounded-lg border border-slate-200 px-2.5 py-1 hover:bg-slate-50">
            {table ? 'Chart' : 'Table'}
          </button>
        </div>
      </div>

      {error && <div className="alert-error">{error}</div>}
      {!months && !error && <div className="skeleton h-56" />}

      {months && table && (
        <div className="overflow-x-auto">
          <table className="w-full text-sm tabular-nums">
            <thead className="text-left text-xs text-slate-500">
              <tr><th className="py-2 font-medium">Month</th>{SERIES.map((s) => <th key={s.key} className="py-2 text-right font-medium">{s.label}</th>)}</tr>
            </thead>
            <tbody>
              {months.map((m) => (
                <tr key={m.month} className="border-t border-slate-100">
                  <td className="py-2">{monthName(m.month)}</td>
                  {SERIES.map((s) => <td key={s.key} className="py-2 text-right">{money(m[s.key])}</td>)}
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {months && !table && (
        <div className="flex gap-2">
          <div className="flex h-52 flex-col justify-between text-right text-[11px] tabular-nums text-slate-400">
            {[1, 0.75, 0.5, 0.25, 0].map((part) => <span key={part} className="-my-2 leading-4">{short(max * part)}</span>)}
          </div>
          <div className="min-w-0 flex-1">
            <div className="relative h-52">
              {[0, 25, 50, 75, 100].map((top) => <div key={top} className="absolute inset-x-0 border-t border-slate-100" style={{ top: `${top}%` }} />)}
              <div className="absolute inset-0 flex">
                {months.map((m, i) => (
                  <div key={m.month} tabIndex={0} className="group relative flex h-full flex-1 items-end justify-center gap-0.5 rounded-lg px-0.5 outline-none sm:px-1 hover:bg-slate-500/5 focus-visible:bg-slate-500/5">
                    {SERIES.map((s) => (
                      <div key={s.key} className="w-full max-w-6 rounded-t" style={{ height: `${(m[s.key] / max) * 100}%`, background: s.color }} />
                    ))}
                    <div className={`pointer-events-none absolute top-0 z-10 hidden whitespace-nowrap rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs shadow-lg group-hover:block group-focus:block ${i < months.length / 2 ? 'left-1/2' : 'right-1/2'}`}>
                      <p className="mb-1 font-semibold">{monthName(m.month)}</p>
                      {SERIES.map((s) => (
                        <p key={s.key} className="flex items-center gap-2 text-slate-600">
                          <span className="h-2 w-2 rounded-sm" style={{ background: s.color }} />
                          {s.label}
                          <span className="ml-auto pl-3 font-medium tabular-nums text-slate-900">{money(m[s.key])}</span>
                        </p>
                      ))}
                    </div>
                  </div>
                ))}
              </div>
            </div>
            <div className="mt-2 flex text-center text-[11px] text-slate-500">
              {months.map((m) => <span key={m.month} className="flex-1 truncate">{monthName(m.month)}</span>)}
            </div>
          </div>
        </div>
      )}
    </section>
  );
}
