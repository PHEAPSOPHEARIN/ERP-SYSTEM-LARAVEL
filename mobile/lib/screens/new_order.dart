import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../api.dart';
import '../models.dart';
import '../widgets.dart';

class _Line {
  Product? product;
  final qty = TextEditingController(text: '1');
  final price = TextEditingController();

  double get amount => (int.tryParse(qty.text) ?? 0) * (double.tryParse(price.text) ?? 0);

  void dispose() {
    qty.dispose();
    price.dispose();
  }
}

class NewOrderScreen extends StatefulWidget {
  const NewOrderScreen({super.key, required this.api});

  final Api api;

  @override
  State<NewOrderScreen> createState() => _NewOrderScreenState();
}

class _NewOrderScreenState extends State<NewOrderScreen> {
  final _form = GlobalKey<FormState>();
  final _lines = [_Line()];
  int? _customerId;
  bool _busy = false;

  @override
  void dispose() {
    for (final line in _lines) {
      line.dispose();
    }
    super.dispose();
  }

  Future<(List<Customer>, List<Product>)> _load() =>
      (widget.api.list('customers', Customer.fromJson), widget.api.list('products', Product.fromJson)).wait;

  Future<void> _save() async {
    if (_busy || !_form.currentState!.validate()) return;
    setState(() => _busy = true);
    try {
      await widget.api.post('sales-orders', {
        'customer_id': _customerId,
        'items': [
          for (final line in _lines)
            {'product_id': line.product!.id, 'qty': int.parse(line.qty.text), 'price': double.parse(line.price.text)},
        ],
      });
      if (mounted) Navigator.pop(context, true);
    } catch (e) {
      if (!mounted) return;
      showMessage(context, '$e', error: true);
      setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(title: const Text('ការបញ្ជាទិញថ្មី New order')),
        body: Loader<(List<Customer>, List<Product>)>(
          load: _load,
          builder: (context, data, _) {
            final (customers, products) = data;

            return Form(
              key: _form,
              // A Column, not a lazy list: every field must exist to be validated.
              child: SingleChildScrollView(
                physics: const AlwaysScrollableScrollPhysics(),
                padding: const EdgeInsets.all(16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    DropdownButtonFormField<int>(
                      key: const Key('customer'),
                      initialValue: _customerId,
                      isExpanded: true,
                      decoration: const InputDecoration(labelText: 'អតិថិជន Customer'),
                      items: [for (final c in customers) DropdownMenuItem(value: c.id, child: Text(c.name, overflow: TextOverflow.ellipsis))],
                      onChanged: (id) => _customerId = id,
                      validator: (id) => id == null ? 'ត្រូវការ Required' : null,
                    ),
                    const SizedBox(height: 12),
                    for (final (index, line) in _lines.indexed) _lineCard(index, line, products),
                    TextButton.icon(
                      onPressed: () => setState(() => _lines.add(_Line())),
                      icon: const Icon(Icons.add),
                      label: const Text('បន្ថែមទំនិញ Add item'),
                    ),
                    Padding(
                      padding: const EdgeInsets.symmetric(vertical: 12),
                      child: Text(
                        'សរុប Total ${money(_lines.fold<double>(0, (sum, line) => sum + line.amount))}',
                        textAlign: TextAlign.end,
                        style: Theme.of(context).textTheme.titleLarge,
                      ),
                    ),
                    FilledButton(
                      onPressed: _busy ? null : _save,
                      style: FilledButton.styleFrom(padding: const EdgeInsets.all(16)),
                      child: Text(_busy ? 'កំពុងរក្សាទុក…' : 'រក្សាទុក Save'),
                    ),
                  ],
                ),
              ),
            );
          },
        ),
      );

  Widget _lineCard(int index, _Line line, List<Product> products) => Card(
        key: ObjectKey(line),
        margin: const EdgeInsets.only(bottom: 10),
        child: Padding(
          padding: const EdgeInsets.all(12),
          child: Column(
            children: [
              DropdownButtonFormField<int>(
                key: Key('product$index'),
                initialValue: line.product?.id,
                isExpanded: true,
                decoration: const InputDecoration(labelText: 'ទំនិញ Product'),
                items: [
                  for (final p in products)
                    DropdownMenuItem(value: p.id, child: Text('${p.name} (${p.stock})', overflow: TextOverflow.ellipsis)),
                ],
                onChanged: (id) => setState(() {
                  line.product = products.firstWhere((p) => p.id == id);
                  line.price.text = line.product!.salePrice.toStringAsFixed(2);
                }),
                validator: (id) => id == null ? 'ត្រូវការ Required' : null,
              ),
              const SizedBox(height: 10),
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Expanded(
                    child: TextFormField(
                      controller: line.qty,
                      keyboardType: TextInputType.number,
                      inputFormatters: [FilteringTextInputFormatter.digitsOnly],
                      decoration: const InputDecoration(labelText: 'ចំនួន Qty'),
                      onChanged: (_) => setState(() {}),
                      validator: (value) => (int.tryParse(value ?? '') ?? 0) > 0 ? null : 'Min 1',
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: TextFormField(
                      controller: line.price,
                      keyboardType: const TextInputType.numberWithOptions(decimal: true),
                      decoration: const InputDecoration(labelText: 'តម្លៃ Price'),
                      onChanged: (_) => setState(() {}),
                      validator: (value) => (double.tryParse(value ?? '') ?? -1) >= 0 ? null : 'Invalid',
                    ),
                  ),
                  if (_lines.length > 1)
                    IconButton(
                      onPressed: () => setState(() => _lines.removeAt(index).dispose()),
                      icon: const Icon(Icons.close),
                    ),
                ],
              ),
            ],
          ),
        ),
      );
}
