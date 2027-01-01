import {
  ArrowLeftRight, Banknote, Contact, FileText, LayoutDashboard, LucideIcon, Package,
  ShoppingCart, Truck, UserCog, Users, Warehouse, ClipboardList,
} from 'lucide-react';

export const DASHBOARD_ICON = LayoutDashboard;

export const ICONS: Record<string, LucideIcon> = {
  transactions: ArrowLeftRight,
  invoices: FileText,
  products: Package,
  customers: Contact,
  'sales-orders': ShoppingCart,
  employees: Users,
  payrolls: Banknote,
  suppliers: Warehouse,
  'purchase-orders': ClipboardList,
  shipments: Truck,
  users: UserCog,
};
