import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../api.dart';
import '../models.dart';
import '../widgets.dart';

class ProductsScreen extends StatefulWidget {
  const ProductsScreen({super.key, required this.api});

  final Api api;

  @override
  State<ProductsScreen> createState() => _ProductsScreenState();
}

class _ProductsScreenState extends State<ProductsScreen> {
  String _search = '';

  Future<void> _adjust(Product product, Future<void> Function() reload) async {
    final saved = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      showDragHandle: true,
      builder: (_) => _AdjustSheet(api: widget.api, product: product),
    );
    if (saved != true || !mounted) return;
    showMessage(context, 'បានកែស្តុក Stock updated');
    await reload();
  }

  @override
  Widget build(BuildContext context) {
    final canWrite = widget.api.user!.canWrite;

    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(12, 8, 12, 4),
          child: TextField(
            onChanged: (value) => setState(() => _search = value.toLowerCase()),
            decoration: const InputDecoration(prefixIcon: Icon(Icons.search), hintText: 'ស្វែងរក Search name or SKU', isDense: true),
          ),
        ),
        Expanded(
          child: Loader<List<Product>>(
            load: () => widget.api.list('products', Product.fromJson),
            builder: (context, products, reload) {
              final shown = products.where((p) => '${p.name} ${p.sku}'.toLowerCase().contains(_search)).toList();

              return ListView.builder(
                physics: const AlwaysScrollableScrollPhysics(),
                itemCount: shown.isEmpty ? 1 : shown.length,
                itemBuilder: (context, index) {
                  if (shown.isEmpty) return const EmptyNote();
                  final product = shown[index];

                  return Card(
                    child: ListTile(
                      title: Text(product.name),
                      subtitle: Text('${product.sku} · ${money(product.salePrice)}'),
                      trailing: Text(
                        '${product.stock} ${product.unit}',
                        style: TextStyle(fontWeight: FontWeight.bold, fontSize: 15, color: product.isLow ? Colors.red : null),
                      ),
                      onTap: canWrite ? () => _adjust(product, reload) : null,
                    ),
                  );
                },
              );
            },
          ),
        ),
      ],
    );
  }
}

class _AdjustSheet extends StatefulWidget {
  const _AdjustSheet({required this.api, required this.product});

  final Api api;
  final Product product;

  @override
  State<_AdjustSheet> createState() => _AdjustSheetState();
}

class _AdjustSheetState extends State<_AdjustSheet> {
  final _form = GlobalKey<FormState>();
  final _qty = TextEditingController();
  final _note = TextEditingController();
  bool _out = false;
  bool _busy = false;
  String? _error;

  @override
  void dispose() {
    _qty.dispose();
    _note.dispose();
    super.dispose();
  }

  Future<void> _save() async {
    if (_busy || !_form.currentState!.validate()) return;
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      final qty = int.parse(_qty.text);
      await widget.api.post('products/${widget.product.uuid}/adjust', {'qty': _out ? -qty : qty, 'note': _note.text.trim()});
      if (mounted) Navigator.pop(context, true);
    } catch (e) {
      if (mounted) {
        setState(() {
          _error = '$e';
          _busy = false;
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) => Padding(
        // Keeps the form above the on-screen keyboard.
        padding: EdgeInsets.fromLTRB(20, 0, 20, 20 + MediaQuery.viewInsetsOf(context).bottom),
        child: SingleChildScrollView(
          child: Form(
            key: _form,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Text('កែស្តុក Adjust: ${widget.product.name}', style: Theme.of(context).textTheme.titleMedium),
                Text('ស្តុកបច្ចុប្បន្ន In stock: ${widget.product.stock} ${widget.product.unit}'),
                const SizedBox(height: 14),
                if (_error != null) ...[
                  Text(_error!, style: TextStyle(color: Theme.of(context).colorScheme.error)),
                  const SizedBox(height: 10),
                ],
                SegmentedButton<bool>(
                  segments: const [
                    ButtonSegment(value: false, label: Text('ចូល Stock in'), icon: Icon(Icons.add)),
                    ButtonSegment(value: true, label: Text('ចេញ Stock out'), icon: Icon(Icons.remove)),
                  ],
                  selected: {_out},
                  onSelectionChanged: (value) => setState(() => _out = value.first),
                ),
                const SizedBox(height: 12),
                TextFormField(
                  key: const Key('qty'),
                  controller: _qty,
                  keyboardType: TextInputType.number,
                  inputFormatters: [FilteringTextInputFormatter.digitsOnly],
                  decoration: const InputDecoration(labelText: 'ចំនួន Quantity'),
                  validator: (value) => (int.tryParse(value ?? '') ?? 0) > 0 ? null : 'Enter 1 or more',
                ),
                const SizedBox(height: 12),
                TextFormField(
                  key: const Key('note'),
                  controller: _note,
                  maxLength: 255,
                  decoration: const InputDecoration(labelText: 'មូលហេតុ Reason'),
                  validator: (value) => value == null || value.trim().isEmpty ? 'ត្រូវការ Required' : null,
                ),
                FilledButton(onPressed: _busy ? null : _save, child: Text(_busy ? 'កំពុងរក្សាទុក…' : 'រក្សាទុក Save')),
              ],
            ),
          ),
        ),
      );
}
