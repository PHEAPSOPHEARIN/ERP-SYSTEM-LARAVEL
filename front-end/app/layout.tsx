import type { Metadata } from 'next';
import './globals.css';

export const metadata: Metadata = {
  title: 'ERP System',
  description: 'ERP system built with Next.js + Laravel',
};

export default function RootLayout({ children }: { children: React.ReactNode }) {
  return (
    <html lang="en">
      {/* Browser extensions such as Grammarly add attributes to <body> before React loads. This ignores that one tag only. */}
      <body className="bg-slate-50 text-slate-900 antialiased" suppressHydrationWarning>
        {children}
      </body>
    </html>
  );
}
