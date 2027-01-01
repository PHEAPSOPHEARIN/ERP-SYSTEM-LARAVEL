export type Row = Record<string, any>;

export type Field = {
  name: string;
  label: string;
  type?: 'text' | 'email' | 'number' | 'date' | 'month' | 'select';
  options?: [string, string][];
  source?: string; // load select options from this endpoint
  optional?: boolean;
  initial?: string;
  createOnly?: boolean;
};

export type Action = {
  label: string;
  path: string; // posted to /{endpoint}/{id}/{path}
  when: (row: Row) => boolean;
  confirm?: string;
  fields?: Field[];
};

export type Level = 'readers' | 'writers' | 'managers' | 'admins';

export type Resource = {
  title: string;
  endpoint: string;
  read: Level;
  write: Level;
  /** Label, value, and how to show it: money is right-aligned, status is a badge, wrap may break onto lines. */
  columns: [string, (row: Row) => string | number | null | undefined, ('money' | 'status' | 'wrap')?][];
  fields?: Field[];
  /** Orders have product lines; this is the product price used as the default. */
  itemPrice?: 'sale_price' | 'cost_price';
  create?: boolean;
  edit?: boolean;
  remove?: boolean;
  locked?: (row: Row) => boolean;
  actions?: Action[];
};

export const ROLES = ['super-admin', 'admin', 'manager', 'editor', 'viewer', 'user'];

const LEVELS: Record<Level, string[]> = {
  readers: ROLES.slice(0, 5),
  writers: ROLES.slice(0, 4),
  managers: ROLES.slice(0, 3),
  admins: ROLES.slice(0, 2),
};

export const can = (role: string | undefined, level: Level) => !!role && LEVELS[level].includes(role);

export const money = (n: unknown) => {
  const value = Number(n ?? 0);
  const digits = Math.abs(value).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  return `${value < 0 ? '-' : ''}$${digits}`;
};

const day = (v?: string | null) => (v ? v.slice(0, 10) : '');
const today = () => new Date().toLocaleDateString('en-CA'); // YYYY-MM-DD in local time
const lines = (row: Row) => row.items?.map((i: Row) => `${i.product?.name} × ${i.qty}`).join(', ');

const contactFields: Field[] = [
  { name: 'name', label: 'ឈ្មោះ Name' },
  { name: 'phone', label: 'ទូរស័ព្ទ Phone', optional: true },
  { name: 'email', label: 'Email', type: 'email', optional: true },
  { name: 'address', label: 'អាសយដ្ឋាន Address', optional: true },
];
const contactColumns: Resource['columns'] = [
  ['ឈ្មោះ', (r) => r.name],
  ['ទូរស័ព្ទ', (r) => r.phone],
  ['Email', (r) => r.email],
  ['អាសយដ្ឋាន', (r) => r.address, 'wrap'],
];

export const RESOURCES: Record<string, Resource> = {
  transactions: {
    title: 'ចំណូល/ចំណាយ Ledger', endpoint: 'transactions', read: 'managers', write: 'managers',
    columns: [
      ['កាលបរិច្ឆេទ', (r) => day(r.date)], ['ប្រភេទ', (r) => r.type, 'status'], ['ចំណាត់ថ្នាក់', (r) => r.category],
      ['ចំនួនទឹកប្រាក់', (r) => money(r.amount), 'money'], ['ពិពណ៌នា', (r) => r.description, 'wrap'],
    ],
    fields: [
      { name: 'date', label: 'កាលបរិច្ឆេទ Date', type: 'date', initial: today() },
      { name: 'type', label: 'ប្រភេទ Type', type: 'select', options: [['expense', 'ចំណាយ Expense'], ['income', 'ចំណូល Income']] },
      { name: 'category', label: 'ចំណាត់ថ្នាក់ Category' },
      { name: 'amount', label: 'ចំនួនទឹកប្រាក់ Amount', type: 'number' },
      { name: 'description', label: 'ពិពណ៌នា Description', optional: true },
    ],
    create: true, edit: true, remove: true, locked: (r) => !!r.source,
  },
  invoices: {
    title: 'វិក្កយបត្រ Invoices', endpoint: 'invoices', read: 'managers', write: 'managers',
    columns: [
      ['លេខ', (r) => r.number], ['អតិថិជន', (r) => r.customer?.name], ['ការបញ្ជាទិញ', (r) => r.sales_order?.number],
      ['ចំនួនទឹកប្រាក់', (r) => money(r.amount), 'money'], ['ស្ថានភាព', (r) => r.status, 'status'], ['ថ្ងៃចេញ', (r) => day(r.created_at)],
    ],
    actions: [{ label: 'បានទូទាត់ Paid', path: 'pay', when: (r) => r.status === 'unpaid', confirm: 'កត់ត្រាថាបានទូទាត់?' }],
  },
  products: {
    title: 'ទំនិញ & ស្តុក Products', endpoint: 'products', read: 'readers', write: 'writers',
    columns: [
      ['SKU', (r) => r.sku], ['ឈ្មោះ', (r) => r.name],
      ['ស្តុក', (r) => `${r.stock_qty} ${r.unit}${r.stock_qty <= r.reorder_level ? ' ⚠️' : ''}`],
      ['ថ្លៃដើម', (r) => money(r.cost_price), 'money'], ['ថ្លៃលក់', (r) => money(r.sale_price), 'money'],
    ],
    fields: [
      { name: 'sku', label: 'SKU' },
      { name: 'name', label: 'ឈ្មោះ Name' },
      { name: 'unit', label: 'ឯកតា Unit', initial: 'pcs' },
      { name: 'cost_price', label: 'ថ្លៃដើម Cost', type: 'number' },
      { name: 'sale_price', label: 'ថ្លៃលក់ Price', type: 'number' },
      { name: 'reorder_level', label: 'កម្រិតបញ្ជាទិញឡើងវិញ Reorder level', type: 'number', initial: '0' },
      { name: 'opening_stock', label: 'ស្តុកដើមគ្រា Opening stock', type: 'number', optional: true, createOnly: true },
    ],
    create: true, edit: true, remove: true,
    actions: [{
      label: 'កែស្តុក Adjust', path: 'adjust', when: () => true,
      fields: [
        { name: 'qty', label: 'ចំនួន (+ ចូល / − ចេញ)', type: 'number' },
        { name: 'note', label: 'មូលហេតុ Reason' },
      ],
    }],
  },
  customers: {
    title: 'អតិថិជន Customers', endpoint: 'customers', read: 'readers', write: 'writers',
    columns: contactColumns, fields: contactFields, create: true, edit: true, remove: true,
  },
  'sales-orders': {
    title: 'ការបញ្ជាទិញ Sales Orders', endpoint: 'sales-orders', read: 'readers', write: 'writers',
    columns: [
      ['លេខ', (r) => r.number], ['អតិថិជន', (r) => r.customer?.name], ['ទំនិញ', lines, 'wrap'],
      ['សរុប', (r) => money(r.total), 'money'], ['ស្ថានភាព', (r) => r.status, 'status'],
    ],
    fields: [{ name: 'customer_id', label: 'អតិថិជន Customer', type: 'select', source: 'customers' }],
    itemPrice: 'sale_price', create: true,
    actions: [
      { label: 'បញ្ជាក់ Confirm', path: 'confirm', when: (r) => r.status === 'draft', confirm: 'បញ្ជាក់? ស្តុកនឹងត្រូវកាត់ ហើយចេញវិក្កយបត្រ។' },
      { label: 'បោះបង់ Cancel', path: 'cancel', when: (r) => r.status === 'draft', confirm: 'បោះបង់ការបញ្ជាទិញនេះ?' },
    ],
  },
  employees: {
    title: 'បុគ្គលិក Employees', endpoint: 'employees', read: 'managers', write: 'managers',
    columns: [
      ['ឈ្មោះ', (r) => r.name], ['តួនាទី', (r) => r.position], ['ផ្នែក', (r) => r.department],
      ['ប្រាក់ខែ', (r) => money(r.salary), 'money'], ['ចូលធ្វើការ', (r) => day(r.hired_at)], ['ស្ថានភាព', (r) => r.status, 'status'],
    ],
    fields: [
      { name: 'name', label: 'ឈ្មោះ Name' },
      { name: 'position', label: 'តួនាទី Position', optional: true },
      { name: 'department', label: 'ផ្នែក Department', optional: true },
      { name: 'phone', label: 'ទូរស័ព្ទ Phone', optional: true },
      { name: 'salary', label: 'ប្រាក់ខែ Salary', type: 'number' },
      { name: 'hired_at', label: 'ថ្ងៃចូលធ្វើការ Hired', type: 'date', optional: true },
      { name: 'status', label: 'ស្ថានភាព Status', type: 'select', options: [['active', 'active'], ['inactive', 'inactive']] },
    ],
    create: true, edit: true, remove: true,
  },
  payrolls: {
    title: 'ប្រាក់ខែ Payroll', endpoint: 'payrolls', read: 'managers', write: 'managers',
    columns: [
      ['ខែ', (r) => r.period], ['បុគ្គលិក', (r) => r.employee?.name], ['មូលដ្ឋាន', (r) => money(r.basic), 'money'],
      ['រង្វាន់', (r) => money(r.bonus), 'money'], ['កាត់', (r) => money(r.deduction), 'money'], ['សុទ្ធ', (r) => money(r.net), 'money'],
      ['ស្ថានភាព', (r) => r.status, 'status'],
    ],
    fields: [
      { name: 'employee_id', label: 'បុគ្គលិក Employee', type: 'select', source: 'employees' },
      { name: 'period', label: 'ខែ Period', type: 'month', initial: today().slice(0, 7) },
      { name: 'bonus', label: 'រង្វាន់ Bonus', type: 'number', optional: true },
      { name: 'deduction', label: 'ប្រាក់កាត់ Deduction', type: 'number', optional: true },
    ],
    create: true, edit: true, remove: true, locked: (r) => r.status === 'paid',
    actions: [{ label: 'បើកប្រាក់ Pay', path: 'pay', when: (r) => r.status === 'pending', confirm: 'បើកប្រាក់ខែនេះ?' }],
  },
  suppliers: {
    title: 'អ្នកផ្គត់ផ្គង់ Suppliers', endpoint: 'suppliers', read: 'readers', write: 'writers',
    columns: contactColumns, fields: contactFields, create: true, edit: true, remove: true,
  },
  'purchase-orders': {
    title: 'ការទិញចូល Purchase Orders', endpoint: 'purchase-orders', read: 'readers', write: 'writers',
    columns: [
      ['លេខ', (r) => r.number], ['អ្នកផ្គត់ផ្គង់', (r) => r.supplier?.name], ['ទំនិញ', lines, 'wrap'],
      ['សរុប', (r) => money(r.total), 'money'], ['ស្ថានភាព', (r) => r.status, 'status'],
    ],
    fields: [{ name: 'supplier_id', label: 'អ្នកផ្គត់ផ្គង់ Supplier', type: 'select', source: 'suppliers' }],
    itemPrice: 'cost_price', create: true,
    actions: [
      { label: 'ទទួលទំនិញ Receive', path: 'receive', when: (r) => r.status === 'ordered', confirm: 'បានទទួលទំនិញ? ស្តុកនឹងកើនឡើង។' },
      { label: 'បោះបង់ Cancel', path: 'cancel', when: (r) => r.status === 'ordered', confirm: 'បោះបង់ការទិញនេះ?' },
    ],
  },
  shipments: {
    title: 'ដឹកជញ្ជូន Shipments', endpoint: 'shipments', read: 'readers', write: 'writers',
    columns: [
      ['ការបញ្ជាទិញ', (r) => r.sales_order?.number], ['អតិថិជន', (r) => r.sales_order?.customer?.name],
      ['បញ្ជីវេចខ្ចប់', (r) => r.sales_order && lines(r.sales_order), 'wrap'], ['អាសយដ្ឋាន', (r) => r.address, 'wrap'],
      ['ស្ថានភាព', (r) => r.status, 'status'],
    ],
    actions: [
      { label: 'ដឹកចេញ Ship', path: 'ship', when: (r) => r.status === 'pending' },
      { label: 'បានដល់ Delivered', path: 'deliver', when: (r) => r.status === 'shipped' },
    ],
  },
  users: {
    title: 'អ្នកប្រើប្រាស់ Users', endpoint: 'users', read: 'managers', write: 'admins',
    columns: [
      ['ឈ្មោះ', (r) => r.name], ['Email', (r) => r.email], ['Role', (r) => r.role],
      ['សកម្ម', (r) => (r.is_active ? 'yes' : 'no'), 'status'],
    ],
    fields: [
      { name: 'name', label: 'ឈ្មោះ Name' },
      { name: 'role', label: 'Role', type: 'select', options: ROLES.map((r) => [r, r]) },
      { name: 'is_active', label: 'សកម្ម Active', type: 'select', options: [['1', 'yes'], ['0', 'no']] },
    ],
    edit: true, remove: true,
  },
};

export const MODULES = [
  { name: 'ហិរញ្ញវត្ថុ & គណនេយ្យ', en: 'Finance', color: 'bg-green-50 border-green-300 text-green-800', dot: 'bg-green-500', items: ['transactions', 'invoices'] },
  { name: 'ស្តុក & ឃ្លាំងទំនិញ', en: 'Inventory', color: 'bg-amber-50 border-amber-300 text-amber-800', dot: 'bg-amber-500', items: ['products'] },
  { name: 'ការលក់ & CRM', en: 'Sales & CRM', color: 'bg-blue-50 border-blue-300 text-blue-800', dot: 'bg-blue-500', items: ['customers', 'sales-orders'] },
  { name: 'ធនធានមនុស្ស & ប្រាក់ខែ', en: 'HR & Payroll', color: 'bg-purple-50 border-purple-300 text-purple-800', dot: 'bg-purple-500', items: ['employees', 'payrolls'] },
  { name: 'ការបញ្ជាទិញ & ដឹកជញ្ជូន', en: 'Supply Chain', color: 'bg-teal-50 border-teal-300 text-teal-800', dot: 'bg-teal-500', items: ['suppliers', 'purchase-orders', 'shipments'] },
];
