import 'package:flutter/material.dart';

import '../api.dart';
import 'dashboard.dart';
import 'orders.dart';
import 'products.dart';
import 'shipments.dart';

class HomeScreen extends StatefulWidget {
  const HomeScreen({super.key, required this.api});

  final Api api;

  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> {
  int _tab = 0;

  static const _tabs = [
    (title: 'ផ្ទាំងសង្ខេប', label: 'Home', icon: Icons.dashboard_outlined, selected: Icons.dashboard),
    (title: 'ទំនិញ & ស្តុក', label: 'Products', icon: Icons.inventory_2_outlined, selected: Icons.inventory_2),
    (title: 'ការបញ្ជាទិញ', label: 'Orders', icon: Icons.shopping_cart_outlined, selected: Icons.shopping_cart),
    (title: 'ដឹកជញ្ជូន', label: 'Shipments', icon: Icons.local_shipping_outlined, selected: Icons.local_shipping),
  ];

  @override
  Widget build(BuildContext context) {
    final api = widget.api;
    final user = api.user!;
    final signOut = IconButton(onPressed: api.logout, tooltip: 'ចាកចេញ Logout', icon: const Icon(Icons.logout));

    if (!user.canRead) {
      return Scaffold(
        appBar: AppBar(title: Text(user.name), actions: [signOut]),
        body: const Center(
          child: Padding(
            padding: EdgeInsets.all(32),
            child: Text(
              'គណនីរបស់អ្នកកំពុងរង់ចាំ Admin ផ្ដល់ role។\n\nYour account is waiting for an admin to assign a role.',
              textAlign: TextAlign.center,
            ),
          ),
        ),
      );
    }

    // Only the open tab is built, so each visit shows fresh figures.
    final page = switch (_tab) {
      0 => DashboardScreen(api: api),
      1 => ProductsScreen(api: api),
      2 => OrdersScreen(api: api),
      _ => ShipmentsScreen(api: api),
    };

    return Scaffold(
      appBar: AppBar(title: Text(_tabs[_tab].title), actions: [signOut]),
      body: page,
      bottomNavigationBar: NavigationBar(
        selectedIndex: _tab,
        onDestinationSelected: (tab) => setState(() => _tab = tab),
        destinations: [
          for (final tab in _tabs) NavigationDestination(icon: Icon(tab.icon), selectedIcon: Icon(tab.selected), label: tab.label),
        ],
      ),
    );
  }
}
