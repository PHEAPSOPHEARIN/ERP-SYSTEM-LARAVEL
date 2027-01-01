import 'package:flutter/material.dart';

String money(num value) {
  final parts = value.abs().toStringAsFixed(2).split('.');
  final whole = parts[0].replaceAllMapped(RegExp(r'\B(?=(\d{3})+$)'), (_) => ',');
  return '${value < 0 ? '-' : ''}\$$whole.${parts[1]}';
}

void showMessage(BuildContext context, String message, {bool error = false}) {
  ScaffoldMessenger.of(context)
    ..hideCurrentSnackBar()
    ..showSnackBar(SnackBar(
      content: Text(message),
      backgroundColor: error ? Theme.of(context).colorScheme.error : null,
    ));
}

Future<bool> confirm(BuildContext context, String title, String message) async =>
    await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(title),
        content: Text(message),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context, false), child: const Text('ទេ No')),
          FilledButton(onPressed: () => Navigator.pop(context, true), child: const Text('បាទ/ចាស Yes')),
        ],
      ),
    ) ??
    false;

/// Loads data, shows a spinner or a retry button, and supports pull to refresh.
/// [builder] must return something scrollable so the pull gesture works.
class Loader<T extends Object> extends StatefulWidget {
  const Loader({super.key, required this.load, required this.builder});

  final Future<T> Function() load;
  final Widget Function(BuildContext context, T data, Future<void> Function() reload) builder;

  @override
  State<Loader<T>> createState() => _LoaderState<T>();
}

class _LoaderState<T extends Object> extends State<Loader<T>> {
  T? _data;
  String? _error;

  @override
  void initState() {
    super.initState();
    _reload();
  }

  Future<void> _reload() async {
    try {
      final data = await widget.load();
      if (!mounted) return;
      setState(() {
        _data = data;
        _error = null;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() => _error = '$e');
      if (_data != null) showMessage(context, '$e', error: true);
    }
  }

  @override
  Widget build(BuildContext context) {
    final data = _data;
    if (data != null) {
      return RefreshIndicator(onRefresh: _reload, child: widget.builder(context, data, _reload));
    }
    if (_error == null) return const Center(child: CircularProgressIndicator());

    return Center(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Icon(Icons.cloud_off, size: 48),
            const SizedBox(height: 12),
            Text(_error!, textAlign: TextAlign.center),
            const SizedBox(height: 12),
            FilledButton(
              onPressed: () {
                setState(() => _error = null);
                _reload();
              },
              child: const Text('ព្យាយាមម្ដងទៀត Retry'),
            ),
          ],
        ),
      ),
    );
  }
}

class StatusChip extends StatelessWidget {
  const StatusChip(this.status, {super.key});

  final String status;

  static const _colors = {
    'confirmed': Colors.green,
    'delivered': Colors.green,
    'shipped': Colors.blue,
    'draft': Colors.orange,
    'pending': Colors.orange,
    'cancelled': Colors.red,
  };

  @override
  Widget build(BuildContext context) {
    final color = _colors[status] ?? Colors.blueGrey;

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 3),
      decoration: BoxDecoration(color: color.withValues(alpha: 0.12), borderRadius: BorderRadius.circular(20)),
      child: Text(status, style: TextStyle(color: color.shade800, fontSize: 12, fontWeight: FontWeight.w600)),
    );
  }
}

/// A row of single-choice filters; `null` means all.
class FilterBar extends StatelessWidget {
  const FilterBar({super.key, required this.options, required this.selected, required this.onSelected});

  final List<String> options;
  final String? selected;
  final ValueChanged<String?> onSelected;

  @override
  Widget build(BuildContext context) => SingleChildScrollView(
        scrollDirection: Axis.horizontal,
        padding: const EdgeInsets.fromLTRB(12, 8, 12, 4),
        child: Row(
          children: [
            for (final option in [null, ...options])
              Padding(
                padding: const EdgeInsets.only(right: 8),
                child: ChoiceChip(
                  label: Text(option ?? 'ទាំងអស់ All'),
                  selected: selected == option,
                  onSelected: (_) => onSelected(option),
                ),
              ),
          ],
        ),
      );
}

class EmptyNote extends StatelessWidget {
  const EmptyNote({super.key});

  @override
  Widget build(BuildContext context) => const Padding(
        padding: EdgeInsets.all(48),
        child: Center(child: Text('មិនមានទិន្នន័យ Nothing here')),
      );
}
