import 'package:flutter/material.dart';

import '../api.dart';
import '../models.dart';
import '../widgets.dart';

class DashboardScreen extends StatelessWidget {
  const DashboardScreen({super.key, required this.api});

  final Api api;

  @override
  Widget build(BuildContext context) => Loader<Json>(
        load: () async => await api.get('dashboard') as Json,
        builder: (context, data, _) {
          // The API leaves money and staff figures out for roles that may not see them.
          final figures = [
            ('income', 'ចំណូល Income', Icons.trending_up, Colors.indigo, true),
            ('expense', 'ចំណាយ Expense', Icons.trending_down, Colors.deepOrange, true),
            ('profit', 'ចំណេញ Profit', Icons.savings_outlined, Colors.green, true),
            ('unpaid_invoices', 'មិនទាន់ទូទាត់ Unpaid', Icons.receipt_long_outlined, Colors.amber, true),
            ('products', 'ទំនិញ Products', Icons.inventory_2_outlined, Colors.orange, false),
            ('customers', 'អតិថិជន Customers', Icons.people_outline, Colors.blue, false),
            ('draft_orders', 'Draft orders', Icons.shopping_cart_outlined, Colors.purple, false),
            ('pending_shipments', 'ការដឹកជញ្ជូន Shipments', Icons.local_shipping_outlined, Colors.teal, false),
          ].where((figure) => data[figure.$1] != null).toList();
          final low = [for (final item in data['low_stock'] as List? ?? const []) item as Json];

          return ListView(
            padding: const EdgeInsets.only(bottom: 24),
            children: [
              Container(
                margin: const EdgeInsets.all(12),
                padding: const EdgeInsets.all(20),
                decoration: BoxDecoration(
                  borderRadius: BorderRadius.circular(20),
                  gradient: const LinearGradient(colors: [Color(0xFF4F46E5), Color(0xFFA21CAF)]),
                ),
                child: Text(
                  'សួស្តី, ${api.user!.name} 👋',
                  style: Theme.of(context).textTheme.titleLarge?.copyWith(color: Colors.white),
                ),
              ),
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 12),
                child: LayoutBuilder(
                  builder: (context, box) => Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: [
                      for (final (key, label, icon, color, isMoney) in figures)
                        SizedBox(
                          width: (box.maxWidth - 8) / 2,
                          child: Card(
                            margin: EdgeInsets.zero,
                            child: Padding(
                              padding: const EdgeInsets.all(14),
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Icon(icon, color: color),
                                  const SizedBox(height: 8),
                                  Text(label, maxLines: 1, overflow: TextOverflow.ellipsis, style: Theme.of(context).textTheme.bodySmall),
                                  FittedBox(
                                    child: Text(
                                      isMoney ? money(data[key] as num) : '${data[key]}',
                                      style: const TextStyle(fontSize: 22, fontWeight: FontWeight.bold),
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ),
                        ),
                    ],
                  ),
                ),
              ),
              if (low.isNotEmpty) ...[
                Padding(
                  padding: const EdgeInsets.fromLTRB(16, 20, 16, 6),
                  child: Text('ស្តុកជិតអស់ Low stock', style: Theme.of(context).textTheme.titleMedium),
                ),
                for (final product in low)
                  Card(
                    child: ListTile(
                      leading: const Icon(Icons.warning_amber_rounded, color: Colors.amber),
                      title: Text(product['name'] as String),
                      subtitle: Text(product['sku'] as String),
                      trailing: Text('${product['stock_qty']} left', style: const TextStyle(color: Colors.red, fontWeight: FontWeight.bold)),
                    ),
                  ),
              ],
            ],
          );
        },
      );
}
