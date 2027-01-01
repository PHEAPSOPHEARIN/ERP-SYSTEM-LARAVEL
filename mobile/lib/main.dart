import 'package:flutter/material.dart';

import 'api.dart';
import 'screens/home.dart';
import 'screens/login.dart';

void main() {
  runApp(ErpApp(api: Api(vault: const SecureVault())));
}

class ErpApp extends StatefulWidget {
  const ErpApp({super.key, required this.api});

  final Api api;

  @override
  State<ErpApp> createState() => _ErpAppState();
}

class _ErpAppState extends State<ErpApp> {
  final _navigator = GlobalKey<NavigatorState>();
  late final Future<void> _restored = widget.api.restore();

  @override
  void initState() {
    super.initState();
    widget.api.addListener(_closeScreensAfterSignOut);
  }

  @override
  void dispose() {
    widget.api.removeListener(_closeScreensAfterSignOut);
    super.dispose();
  }

  /// An expired session can end while a detail screen is open on top.
  void _closeScreensAfterSignOut() {
    if (widget.api.user == null) _navigator.currentState?.popUntil((route) => route.isFirst);
  }

  @override
  Widget build(BuildContext context) => MaterialApp(
        title: 'ERP System',
        navigatorKey: _navigator,
        debugShowCheckedModeBanner: false,
        theme: ThemeData(
          colorScheme: ColorScheme.fromSeed(seedColor: const Color(0xFF4F46E5), primary: const Color(0xFF4F46E5)),
          scaffoldBackgroundColor: const Color(0xFFF8FAFC),
          cardTheme: const CardThemeData(color: Colors.white, margin: EdgeInsets.symmetric(horizontal: 12, vertical: 5)),
          inputDecorationTheme: const InputDecorationTheme(border: OutlineInputBorder()),
        ),
        home: FutureBuilder(
          future: _restored,
          builder: (context, snapshot) {
            if (snapshot.connectionState != ConnectionState.done) {
              return const Scaffold(body: Center(child: CircularProgressIndicator()));
            }

            return ListenableBuilder(
              listenable: widget.api,
              builder: (context, _) => widget.api.user == null ? LoginScreen(api: widget.api) : HomeScreen(api: widget.api),
            );
          },
        ),
      );
}
