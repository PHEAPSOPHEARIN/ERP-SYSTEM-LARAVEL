const TONES: Record<string, string> = {
  green: 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
  amber: 'bg-amber-50 text-amber-800 ring-amber-600/20',
  blue: 'bg-blue-50 text-blue-700 ring-blue-600/20',
  red: 'bg-red-50 text-red-700 ring-red-600/20',
  gray: 'bg-slate-100 text-slate-600 ring-slate-500/20',
};

const STATUS: Record<string, keyof typeof TONES> = {
  paid: 'green', confirmed: 'green', received: 'green', delivered: 'green', active: 'green', income: 'green', yes: 'green',
  unpaid: 'amber', pending: 'amber', ordered: 'amber', draft: 'amber',
  shipped: 'blue',
  cancelled: 'red', expense: 'red',
};

export default function StatusBadge({ value }: { value: string }) {
  return (
    <span className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset ${TONES[STATUS[value] ?? 'gray']}`}>
      <span className="h-1.5 w-1.5 rounded-full bg-current" />
      {value}
    </span>
  );
}
