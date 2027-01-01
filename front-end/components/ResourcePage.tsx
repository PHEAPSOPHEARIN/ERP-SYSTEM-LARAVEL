'use client';

import { FormEvent, useCallback, useEffect, useState } from 'react';
import api, { errorMessage } from '@/lib/api';
import { Action, Field, Resource, Row, can, money } from '@/lib/modules';
import { useAuthStore } from '@/store/auth';

type Dialog = { title: string; url: string; method: 'post' | 'patch'; fields: Field[]; record?: Row; items?: Resource['itemPrice'] };

export default function ResourcePage({ resource }: { resource: Resource }) {
  const role = useAuthStore((s) => s.user?.role);
  const [rows, setRows] = useState<Row[] | null>(null);
  const [error, setError] = useState('');
  const [search, setSearch] = useState('');
  const [dialog, setDialog] = useState<Dialog | null>(null);
  const [busy, setBusy] = useState(false);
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

  return (
    <div>
      <div className="flex flex-wrap items-center justify-between gap-3 mb-4">
        <h2 className="text-2xl font-semibold">{resource.title}</h2>
        <div className="flex gap-2">
          <input value={search} onChange={(e) => setSearch(e.target.value)} placeholder="ស្វែងរក Search…" className="border rounded-lg px-3 py-2 text-sm" />
          {writable && resource.create && (
            <button
              onClick={() => setDialog({ title: `បន្ថែម: ${resource.title}`, url: `/${resource.endpoint}`, method: 'post', fields: resource.fields ?? [], items: resource.itemPrice })}
              className="bg-blue-600 text-white rounded-lg px-4 py-2 text-sm hover:bg-blue-700"
            >
              + បន្ថែម
            </button>
          )}
        </div>
      </div>

      {error && <div className="mb-4 p-3 bg-red-50 text-red-600 rounded-lg text-sm">{error}</div>}

      <div className="bg-white rounded-xl shadow-sm overflow-x-auto">
        <table className="w-full text-sm">
          <thead className="bg-gray-50 text-gray-500 text-left">
            <tr>
              {resource.columns.map(([label]) => <th key={label} className="px-4 py-3 font-medium">{label}</th>)}
              <th />
            </tr>
          </thead>
          <tbody>
            {shown?.map((row) => (
              <tr key={row.id} className="border-t">
                {resource.columns.map(([label, value]) => <td key={label} className="px-4 py-3">{value(row) || (value(row) === 0 ? 0 : '—')}</td>)}
                <td className="px-4 py-3 text-right whitespace-nowrap space-x-3">
                  {writable && resource.actions?.filter((a) => a.when(row)).map((a) => (
                    <button key={a.path} disabled={busy} onClick={() => act(a, row)} className="text-blue-600 hover:underline disabled:opacity-50">{a.label}</button>
                  ))}
                  {writable && !resource.locked?.(row) && (
                    <>
                      {resource.edit && (
                        <button onClick={() => setDialog({ title: `កែប្រែ: ${resource.title}`, url: `/${resource.endpoint}/${row.uuid}`, method: 'patch', fields: resource.fields!.filter((f) => !f.createOnly), record: row })} className="text-gray-600 hover:underline">កែ</button>
                      )}
                      {resource.remove && (
                        <button disabled={busy} onClick={() => window.confirm('លុបទិន្នន័យនេះ?') && run(() => api.delete(`/${resource.endpoint}/${row.uuid}`))} className="text-red-500 hover:underline">លុប</button>
                      )}
                    </>
                  )}
                </td>
              </tr>
            ))}
            {!shown?.length && (
              <tr><td colSpan={resource.columns.length + 1} className="px-4 py-8 text-center text-gray-400">{rows ? 'មិនមានទិន្នន័យ' : 'កំពុងផ្ទុក…'}</td></tr>
            )}
          </tbody>
        </table>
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

const inputClass = 'w-full border rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500';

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
    <div className="fixed inset-0 bg-black/40 flex items-center justify-center p-4 z-10">
      <form onSubmit={submit} className="bg-white rounded-2xl shadow-lg p-6 w-full max-w-lg max-h-[90vh] overflow-y-auto space-y-4">
        <h3 className="text-lg font-semibold">{dialog.title}</h3>
        {error && <div className="p-3 bg-red-50 text-red-600 rounded-lg text-sm">{error}</div>}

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
              <div key={i} className="flex gap-2">
                <select
                  required
                  value={item.product_id}
                  onChange={(e) => setItem(i, { product_id: e.target.value, price: String(lists.products.find((p) => String(p.id) === e.target.value)?.[dialog.items!] ?? '') })}
                  className={inputClass}
                >
                  <option value="">— ទំនិញ —</option>
                  {lists.products?.map((p) => <option key={p.id} value={p.id}>{p.name} (ស្តុក {p.stock_qty})</option>)}
                </select>
                <input type="number" min="1" step="1" required value={item.qty} onChange={(e) => setItem(i, { qty: e.target.value })} className="border rounded-lg px-2 w-20" />
                <input type="number" min="0" step="any" required value={item.price} onChange={(e) => setItem(i, { price: e.target.value })} className="border rounded-lg px-2 w-24" />
                {items.length > 1 && <button type="button" onClick={() => setItems(items.filter((_, x) => x !== i))} className="text-red-500">✕</button>}
              </div>
            ))}
            <button type="button" onClick={() => setItems([...items, { product_id: '', qty: '1', price: '' }])} className="text-sm text-blue-600 hover:underline">+ បន្ថែមទំនិញ</button>
            <p className="text-right font-semibold">សរុប {money(items.reduce((sum, i) => sum + Number(i.qty) * Number(i.price), 0))}</p>
          </div>
        )}

        <div className="flex justify-end gap-2">
          <button type="button" onClick={onClose} className="px-4 py-2 rounded-lg border">បិទ</button>
          <button disabled={saving} className="px-4 py-2 rounded-lg bg-blue-600 text-white disabled:opacity-50">{saving ? 'កំពុងរក្សាទុក…' : 'រក្សាទុក'}</button>
        </div>
      </form>
    </div>
  );
}
