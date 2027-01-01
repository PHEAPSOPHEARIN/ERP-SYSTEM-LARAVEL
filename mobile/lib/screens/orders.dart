import 'package:flutter/material.dart';

import '../api.dart';
import '../models.dart';
import '../widgets.dart';
import 'new_order.dart';

class OrdersScreen extends StatefulWidget {
  const OrdersScreen({super.key, required this.api});

  final Api api;

  @override
  State<OrdersScreen> createState() => _OrdersScreenState();
}

class _OrdersScreenState extends State<OrdersScreen> {
  String? _status;
  int _version = 0; // Bumped to reload the list after a new order.

  Future<void> _create() async {
    final created = await Navigator.push<bool>(context, MaterialPageRoute(builder: (_) => NewOrderScreen(api: widget.api)));
    if (created != true || !mounted) return;
    showMessage(context, 'បានបង្កើត Order saved as draft');
    setState(() => _version++);
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        floatingActionButton: widget.api.user!.canWrite
            ? FloatingActionButton.extended(onPressed: _create, icon: const Icon(Icons.add), label: const Text('បន្ថែម New'))
            : null,
        body: Column(
          children: [
            FilterBar(
              options: const ['draft', 'confirmed', 'cancelled'],
              selected: _status,
              onSelected: (status) => setState(() => _status = status),
            ),
            Expanded(
              child: Loader<List<SalesOrder>>(
                key: ValueKey(_version),
                load: () => widget.api.list('sales-orders', SalesOrder.fromJson),
                builder: (context, orders, reload) {
                  final shown = orders.where((order) => _status == null || order.status == _status).toList();

                  return ListView.builder(
                    physics: const AlwaysScrollableScrollPhysics(),
                    padding: const EdgeInsets.only(bottom: 88),
                    itemCount: shown.isEmpty ? 1 : shown.length,
                    itemBuilder: (context, index) {
                      if (shown.isEmpty) return const EmptyNote();
                      final order = shown[index];

                      return Card(
                        child: ListTile(
                          title: Text(order.customer),
                          subtitle: Text('${order.number} · ${money(order.total)}'),
                          trailing: StatusChip(order.status),
                          onTap: () async {
                            await Navigator.push(context, MaterialPageRoute<void>(builder: (_) => OrderScreen(api: widget.api, order: order)));
                            await reload();
                          },
                        ),
                      );
                    },
                  );
                },
              ),
            ),
          ],
        ),
      );
}

class OrderScreen extends StatefulWidget {
  const OrderScreen({super.key, required this.api, required this.order});

  final Api api;
  final SalesOrder order;

  @override
  State<OrderScreen> createState() => _OrderScreenState();
}

class _OrderScreenState extends State<OrderScreen> {
  bool _busy = false;

  Future<void> _act(String action, String question, String done) async {
    if (!await confirm(context, widget.order.number, question) || !mounted) return;
    setState(() => _busy = true);
    try {
      await widget.api.post('sales-orders/${widget.order.uuid}/$action');
      if (!mounted) return;
      showMessage(context, done);
      Navigator.pop(context);
    } catch (e) {
      // For example: not enough stock to confirm.
      if (!mounted) return;
      showMessage(context, '$e', error: true);
      setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final order = widget.order;
    final actionable = order.status == 'draft' && widget.api.user!.canWrite;

    return Scaffold(
      appBar: AppBar(title: Text(order.number)),
      body: ListView(
        padding: const EdgeInsets.only(bottom: 16),
        children: [
          Card(child: ListTile(title: Text(order.customer), subtitle: const Text('អតិថិជន Customer'), trailing: StatusChip(order.status))),
          for (final line in order.lines)
            Card(
              child: ListTile(
                title: Text(line.product),
                subtitle: Text('${line.qty} × ${money(line.price)}'),
                trailing: Text(money(line.qty * line.price)),
              ),
            ),
          Padding(
            padding: const EdgeInsets.all(20),
            child: Text('សរុប Total ${money(order.total)}', textAlign: TextAlign.end, style: Theme.of(context).textTheme.titleLarge),
          ),
        ],
      ),
      bottomNavigationBar: actionable
          ? SafeArea(
              child: Padding(
                padding: const EdgeInsets.all(12),
                child: Row(
                  children: [
                    Expanded(
                      child: OutlinedButton(
                        onPressed: _busy ? null : () => _act('cancel', 'បោះបង់ការបញ្ជាទិញនេះ? Cancel this order?', 'Order cancelled'),
                        child: const Text('បោះបង់ Cancel'),
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: FilledButton(
                        onPressed: _busy
                            ? null
                            : () => _act('confirm', 'ស្តុកនឹងត្រូវកាត់ ហើយចេញវិក្កយបត្រ។ Stock is deducted and an invoice is issued.', 'Order confirmed'),
                        child: const Text('បញ្ជាក់ Confirm'),
                      ),
                    ),
                  ],
                ),
              ),
            )
          : null,
    );
  }
}
