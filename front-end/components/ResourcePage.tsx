'use client';

import { FormEvent, useCallback, useEffect, useState } from 'react';
import { ChevronLeft, ChevronRight, Pencil, Plus, Search, Trash2, X } from 'lucide-react';
import StatusBadge from '@/components/StatusBadge';
import { ICONS } from '@/components/icons';
import api, { errorMessage } from '@/lib/api';
import { Action, Field, Resource, Row, can, money } from '@/lib/modules';
import { useAuthStore } from '@/store/auth';

type Dialog = { title: string; url: string; method: 'post' | 'patch'; fields: Field[]; record?: Row; items?: Resource['itemPrice'] };

const PAGE_SIZE = 15;

export default function ResourcePage({ resource }: { resource: Resource }) {
  const role = useAuthStore((s) => s.user?.role);
  const [rows, setRows] = useState<Row[] | null>(null);
  const [error, setError] = useState('');
  const [search, setSearch] = useState('');
  const [dialog, setDialog] = useState<Dialog | null>(null);
  const [busy, setBusy] = useState(false);
  const [page, setPage] = useState(0);
  const writable = can(role, resource.write);

  const load = useCallback(async () => {
    try {
      setRows((await api.get(`/${resource.endpoint}`)).data);
    } catch (e) {
      setError(errorMessage(e));
    }
  }, [resource.endpoint]);

  useEffect(() => {
    load();
  }, [load]);

  const run = async (request: () => Promise<unknown>) => {
    setError('');
    setBusy(true);
    try {
      await request();
      await load();
    } catch (e) {
      setError(errorMessage(e));
    } finally {
      setBusy(false);
    }
  };

  const act = (action: Action, row: Row) => {
    const url = `/${resource.endpoint}/${row.uuid}/${action.path}`;
    if (action.fields) setDialog({ title: `${action.label}: ${row.name}`, url, method: 'post', fields: action.fields });
    else if (!action.confirm || window.confirm(action.confirm)) run(() => api.post(url));
  };

  const shown = rows?.filter((row) =>
    resource.columns.map(([, value]) => value(row)).join(' ').toLowerCase().includes(search.toLowerCase()),
  );

  const Icon = ICONS[resource.endpoint];
  const pages = Math.max(1, Math.ceil((shown?.length ?? 0) / PAGE_SIZE));
  // Deleting or searching can leave the current page past the end.
  const current = Math.min(page, pages - 1);
  const visible = shown?.slice(current * PAGE_SIZE, (current + 1) * PAGE_SIZE);

  return (
    <div className="animate-fade-up">
      <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div className="flex items-center gap-3">
          <span className="grid h-11 w-11 place-items-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-500 text-white shadow-lg shadow-indigo-500/25">
            <Icon size={20} />
          </span>
          <div>
            <h2 className="text-2xl font-bold">{resource.title}</h2>
            <p className="text-xs text-slate-500">{rows ? `${rows.length} records` : 'កំពុងផ្ទុក…'}</p>
          </div>
        </div>
        <div className="flex w-full gap-2 sm:w-auto">
          <div className="relative flex-1 sm:w-64">
            <Search size={16} className="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
            <input value={search} onChange={(e) => { setSearch(e.target.value); setPage(0); }} aria-label="Search" placeholder="ស្វែងរក Search…" className="input pl-9" />
          </div>
          {writable && resource.create && (
            <button
              onClick={() => setDialog({ title: `បន្ថែម: ${resource.title}`, url: `/${resource.endpoint}`, method: 'post', fields: resource.fields ?? [], items: resource.itemPrice })}
              className="btn-primary shrink-0"
            >
              <Plus size={16} />
              បន្ថែម
            </button>
          )}
        </div>
      </div>

      {error && <div className="alert-error mb-4">{error}</div>}

      <div className="card overflow-hidden">
        <div className="overflow-x-auto">
          <table className="w-full text-sm">
            <thead className="border-b border-slate-200 bg-slate-50/80 text-left text-xs text-slate-500">
              <tr>
                {resource.columns.map(([label, , kind]) => <th key={label} className={`whitespace-nowrap px-4 py-3 font-semibold ${kind === 'money' ? 'text-right' : ''}`}>{label}</th>)}
                <th />
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-100">
              {visible?.map((row) => (
                <tr key={row.id} className="transition-colors hover:bg-indigo-50/40">
                  {resource.columns.map(([label, value, kind]) => {
                    const text = value(row) || (value(row) === 0 ? 0 : '—');
                    return (
                      <td key={label} className={`px-4 py-3 ${kind === 'wrap' ? 'min-w-48' : 'whitespace-nowrap'} ${kind === 'money' ? 'text-right font-medium tabular-nums' : ''}`}>
                        {kind === 'status' && text !== '—' ? <StatusBadge value={String(text)} /> : text}
                      </td>
                    );
                  })}
                  <td className="whitespace-nowrap px-4 py-3 text-right">
                    <div className="flex items-center justify-end gap-1">
                      {writable && resource.actions?.filter((a) => a.when(row)).map((a) => (
                        <button key={a.path} disabled={busy} onClick={() => act(a, row)} className="rounded-lg bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-700 transition hover:bg-indigo-100 disabled:opacity-50">{a.label}</button>
                      ))}
                      {writable && !resource.locked?.(row) && (
                        <>
                          {resource.edit && (
                            <button aria-label="កែ Edit" title="កែ Edit" onClick={() => setDialog({ title: `កែប្រែ: ${resource.title}`, url: `/${resource.endpoint}/${row.uuid}`, method: 'patch', fields: resource.fields!.filter((f) => !f.createOnly), record: row })} className="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"><Pencil size={15} /></button>
                          )}
                          {resource.remove && (
                            <button aria-label="លុប Delete" title="លុប Delete" disabled={busy} onClick={() => window.confirm('លុបទិន្នន័យនេះ?') && run(() => api.delete(`/${resource.endpoint}/${row.uuid}`))} className="rounded-lg p-1.5 text-slate-400 transition hover:bg-red-50 hover:text-red-600"><Trash2 size={15} /></button>
                          )}
                        </>
                      )}
                    </div>
                  </td>
                </tr>
              ))}
              {!rows && !error && [0, 1, 2, 3, 4].map((i) => (
                <tr key={i}><td colSpan={resource.columns.length + 1} className="px-4 py-3"><div className="skeleton h-5" /></td></tr>
              ))}
              {rows && !shown?.length && (
                <tr><td colSpan={resource.columns.length + 1} className="px-4 py-12 text-center text-slate-400"><Icon size={32} className="mx-auto mb-2 opacity-40" />មិនមានទិន្នន័យ</td></tr>
              )}
            </tbody>
          </table>
        </div>

        {pages > 1 && (
          <div className="flex items-center justify-between gap-3 border-t border-slate-100 px-4 py-3 text-xs text-slate-500">
            <span className="tabular-nums">{current * PAGE_SIZE + 1}–{current * PAGE_SIZE + (visible?.length ?? 0)} / {shown?.length}</span>
            <div className="flex items-center gap-2">
              <button aria-label="Previous page" disabled={current === 0} onClick={() => setPage(current - 1)} className="btn-secondary p-1.5"><ChevronLeft size={16} /></button>
              <span className="tabular-nums">{current + 1} / {pages}</span>
              <button aria-label="Next page" disabled={current === pages - 1} onClick={() => setPage(current + 1)} className="btn-secondary p-1.5"><ChevronRight size={16} /></button>
            </div>
          </div>
        )}
      </div>

      {dialog && <FormDialog dialog={dialog} onClose={() => setDialog(null)} onSaved={() => { setDialog(null); setError(''); load(); }} />}
    </div>
  );
}

const initialValue = (field: Field, record?: Row) => {
  const v = record?.[field.name];
  if (typeof v === 'boolean') return v ? '1' : '0';
  if (v !== undefined && v !== null) return field.type === 'date' ? String(v).slice(0, 10) : String(v);
  return field.initial ?? (field.type === 'select' && !field.source ? field.options![0][0] : '');
};

const inputClass = 'input';

function FormDialog({ dialog, onClose, onSaved }: { dialog: Dialog; onClose: () => void; onSaved: () => void }) {
  const [values, setValues] = useState<Record<string, string>>(() =>
    Object.fromEntries(dialog.fields.map((f) => [f.name, initialValue(f, dialog.record)])),
  );
  const [items, setItems] = useState([{ product_id: '', qty: '1', price: '' }]);
  const [lists, setLists] = useState<Record<string, Row[]>>({});
  const [error, setError] = useState('');
  const [saving, setSaving] = useState(false);

  useEffect(() => {
    const sources = dialog.fields.flatMap((f) => (f.source ? [f.source] : []));
    if (dialog.items) sources.push('products');
    sources.forEach((source) =>
      api.get(`/${source}`)
        .then(({ data }) => setLists((l) => ({ ...l, [source]: data })))
        .catch((e) => setError(errorMessage(e))),
    );
  }, [dialog]);

  useEffect(() => {
    const onKey = (e: KeyboardEvent) => e.key === 'Escape' && onClose();
    window.addEventListener('keydown', onKey);
    return () => window.removeEventListener('keydown', onKey);
  }, [onClose]);

  const setItem = (index: number, patch: Partial<(typeof items)[number]>) =>
    setItems(items.map((item, i) => (i === index ? { ...item, ...patch } : item)));

  const submit = async (e: FormEvent) => {
    e.preventDefault();
    setSaving(true);
    setError('');
    try {
      await api[dialog.method](dialog.url, dialog.items ? { ...values, items } : values);
      onSaved();
    } catch (err) {
      setError(errorMessage(err));
      setSaving(false);
    }
  };

  return (
    <div className="fixed inset-0 z-40 flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm">
      <form onSubmit={submit} className="max-h-[90vh] w-full max-w-lg animate-scale-in space-y-4 overflow-y-auto rounded-3xl bg-white p-6 shadow-2xl">
        <div className="flex items-start justify-between gap-3">
          <h3 className="text-lg font-bold">{dialog.title}</h3>
          <button type="button" onClick={onClose} aria-label="បិទ Close" className="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700"><X size={18} /></button>
        </div>
        {error && <div className="alert-error">{error}</div>}

        {dialog.fields.map((f) => (
          <label key={f.name} className="block text-sm font-medium">
            <span className="block mb-1">{f.label}</span>
            {f.type === 'select' ? (
              <select required value={values[f.name]} onChange={(e) => setValues({ ...values, [f.name]: e.target.value })} className={inputClass}>
                {f.source && <option value="">— ជ្រើសរើស —</option>}
                {f.source
                  ? lists[f.source]?.map((o) => <option key={o.id} value={o.id}>{o.name}</option>)
                  : f.options!.map(([value, label]) => <option key={value} value={value}>{label}</option>)}
              </select>
            ) : (
              <input type={f.type ?? 'text'} step={f.type === 'number' ? 'any' : undefined} required={!f.optional} value={values[f.name]} onChange={(e) => setValues({ ...values, [f.name]: e.target.value })} className={inputClass} />
            )}
          </label>
        ))}

        {dialog.items && (
          <div className="space-y-2">
            <p className="text-sm font-medium">ទំនិញ · ចំនួន · តម្លៃ</p>
            {items.map((item, i) => (
              <div key={i} className="flex flex-wrap gap-2 sm:flex-nowrap">
                <select
                  required
                  value={item.product_id}
                  onChange={(e) => setItem(i, { product_id: e.target.value, price: String(lists.products.find((p) => String(p.id) === e.target.value)?.[dialog.items!] ?? '') })}
                  className={inputClass}
                >
                  <option value="">— ទំនិញ —</option>
                  {lists.products?.map((p) => <option key={p.id} value={p.id}>{p.name} (ស្តុក {p.stock_qty})</option>)}
                </select>
                <input type="number" min="1" step="1" required aria-label="ចំនួន" placeholder="ចំនួន" value={item.qty} onChange={(e) => setItem(i, { qty: e.target.value })} className="input w-20 px-2" />
                <input type="number" min="0" step="any" required aria-label="តម្លៃ" placeholder="តម្លៃ" value={item.price} onChange={(e) => setItem(i, { price: e.target.value })} className="input w-24 px-2" />
                {items.length > 1 && <button type="button" onClick={() => setItems(items.filter((_, x) => x !== i))} className="text-red-500">✕</button>}
              </div>
            ))}
            <button type="button" onClick={() => setItems([...items, { product_id: '', qty: '1', price: '' }])} className="text-sm font-medium text-indigo-600 hover:underline">+ បន្ថែមទំនិញ</button>
            <p className="text-right font-semibold">សរុប {money(items.reduce((sum, i) => sum + Number(i.qty) * Number(i.price), 0))}</p>
          </div>
        )}

        <div className="flex justify-end gap-2">
          <button type="button" onClick={onClose} className="btn-secondary">បិទ</button>
          <button disabled={saving} className="btn-primary">{saving ? 'កំពុងរក្សាទុក…' : 'រក្សាទុក'}</button>
        </div>
      </form>
    </div>
  );
}
