import 'package:flutter/material.dart';

import '../api.dart';
import '../models.dart';
import '../widgets.dart';

class ShipmentsScreen extends StatefulWidget {
  const ShipmentsScreen({super.key, required this.api});

  final Api api;

  @override
  State<ShipmentsScreen> createState() => _ShipmentsScreenState();
}

class _ShipmentsScreenState extends State<ShipmentsScreen> {
  String? _status = 'pending';
  bool _busy = false;

  Future<void> _advance(Shipment shipment, String action, String question, Future<void> Function() reload) async {
    if (!await confirm(context, shipment.orderNumber, question) || !mounted) return;
    setState(() => _busy = true);
    try {
      await widget.api.post('shipments/${shipment.uuid}/$action');
      if (mounted) showMessage(context, 'បានធ្វើបច្ចុប្បន្នភាព Updated');
    } catch (e) {
      if (mounted) showMessage(context, '$e', error: true);
    }
    await reload();
    if (mounted) setState(() => _busy = false);
  }

  @override
  Widget build(BuildContext context) => Column(
        children: [
          FilterBar(
            options: const ['pending', 'shipped', 'delivered'],
            selected: _status,
            onSelected: (status) => setState(() => _status = status),
          ),
          Expanded(
            child: Loader<List<Shipment>>(
              load: () => widget.api.list('shipments', Shipment.fromJson),
              builder: (context, shipments, reload) {
                final shown = shipments.where((s) => _status == null || s.status == _status).toList();

                return ListView.builder(
                  physics: const AlwaysScrollableScrollPhysics(),
                  itemCount: shown.isEmpty ? 1 : shown.length,
                  itemBuilder: (context, index) => shown.isEmpty ? const EmptyNote() : _card(shown[index], reload),
                );
              },
            ),
          ),
        ],
      );

  Widget _card(Shipment shipment, Future<void> Function() reload) {
    final next = switch (shipment.status) {
      'pending' => (path: 'ship', label: 'ដឹកចេញ Ship', question: 'ដឹកចេញ? Mark as shipped?'),
      'shipped' => (path: 'deliver', label: 'បានដល់ Delivered', question: 'បានដល់? Mark as delivered?'),
      _ => null,
    };

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Expanded(child: Text(shipment.customer, style: Theme.of(context).textTheme.titleMedium)),
                StatusChip(shipment.status),
              ],
            ),
            Text(shipment.orderNumber, style: Theme.of(context).textTheme.bodySmall),
            if (shipment.address.isNotEmpty) ...[
              const SizedBox(height: 6),
              Row(children: [const Icon(Icons.place_outlined, size: 16), const SizedBox(width: 4), Expanded(child: Text(shipment.address))]),
            ],
            const SizedBox(height: 6),
            Text(shipment.lines.map((line) => '${line.product} × ${line.qty}').join('\n')),
            if (next != null && widget.api.user!.canWrite)
              Align(
                alignment: Alignment.centerRight,
                child: FilledButton.tonal(
                  onPressed: _busy ? null : () => _advance(shipment, next.path, next.question, reload),
                  child: Text(next.label),
                ),
              ),
          ],
        ),
      ),
    );
  }
}
