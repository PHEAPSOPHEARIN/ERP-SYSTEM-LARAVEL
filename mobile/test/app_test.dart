import 'dart:convert';

import 'package:erp_mobile/api.dart';
import 'package:erp_mobile/main.dart';
import 'package:erp_mobile/widgets.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';

class MemoryVault implements Vault {
  MemoryVault([Map<String, String>? values]) : values = values ?? {};

  final Map<String, String> values;

  @override
  Future<String?> read(String key) async => values[key];

  @override
  Future<void> write(String key, String? value) async => value == null ? values.remove(key) : values[key] = value;
}

/// Answers like the Laravel API and records what the app sent.
class FakeServer {
  FakeServer({this.role = 'editor'});

  final String role;
  final requests = <http.Request>[];
  bool expired = false;
  String orderStatus = 'draft';

  Map<String, dynamic> get user => {'name': 'Dara', 'role': role};

  List<String> get posts => [for (final r in requests) if (r.method == 'POST') r.url.path];

  Future<http.Response> handle(http.Request request) async {
    requests.add(request);
    final path = request.url.path.replaceFirst('/api/v1/', '');
    if (path == 'auth/login') {
      final password = (jsonDecode(request.body) as Map)['password'];
      return password == 'secret'
          ? _json({'user': user, 'access_token': 'token-1'})
          : _json({'message': 'Invalid credentials'}, 422);
    }
    if (expired) return _json({'message': 'Unauthenticated.'}, 401);
    if (path == 'sales-orders/o-1/confirm') orderStatus = 'confirmed';

    return _json(switch (path) {
      'auth/me' => user,
      'dashboard' => {'products': 15, 'customers': 10, 'low_stock': [], if (role == 'manager') 'income': 175014},
      'products' => [
          {'id': 1, 'uuid': 'p-1', 'sku': 'LAP-001', 'name': 'Laptop', 'unit': 'pcs', 'sale_price': 640, 'stock_qty': 9, 'reorder_level': 6},
        ],
      'customers' => [
          {'id': 7, 'name': 'Green Leaf Cafe'},
        ],
      'sales-orders' => [
          {'uuid': 'o-1', 'number': 'SO-000001', 'status': orderStatus, 'total': 1280, 'customer': {'name': 'Green Leaf Cafe'}, 'items': []},
        ],
      _ => <String, dynamic>{},
    });
  }

  http.Response _json(Object body, [int status = 200]) =>
      http.Response.bytes(utf8.encode(jsonEncode(body)), status, headers: {'content-type': 'application/json'});
}

/// Starts the app already signed in.
Future<MemoryVault> open(WidgetTester tester, FakeServer server) async {
  tester.view.physicalSize = const Size(1080, 2340);
  tester.view.devicePixelRatio = 3;
  addTearDown(tester.view.reset);

  final vault = MemoryVault({'token': 'token-1', 'server': 'http://test'});
  await tester.pumpWidget(ErpApp(api: Api(vault: vault, client: MockClient(server.handle))));
  await tester.pumpAndSettle();

  return vault;
}

Future<void> tap(WidgetTester tester, Finder finder) async {
  await tester.ensureVisible(finder);
  await tester.pumpAndSettle();
  await tester.tap(finder);
  await tester.pumpAndSettle();
}

void main() {
  test('money is grouped and signed', () {
    expect(money(175014), r'$175,014.00');
    expect(money(-1234.5), r'-$1,234.50');
    expect(money(9), r'$9.00');
  });

  testWidgets('wrong password shows the message; the right one signs in and keeps the token', (tester) async {
    final server = FakeServer();
    final vault = MemoryVault();
    await tester.pumpWidget(ErpApp(api: Api(vault: vault, client: MockClient(server.handle))));
    await tester.pumpAndSettle();

    await tester.enterText(find.byKey(const Key('email')), 'dara@example.com');
    await tester.enterText(find.byKey(const Key('password')), 'wrong');
    await tap(tester, find.byType(FilledButton));
    expect(find.text('Invalid credentials'), findsOneWidget);

    await tester.enterText(find.byKey(const Key('password')), 'secret');
    await tap(tester, find.byType(FilledButton));
    expect(find.byType(NavigationBar), findsOneWidget);
    expect(vault.values['token'], 'token-1');
  });

  testWidgets('money figures appear only when the API sends them', (tester) async {
    await open(tester, FakeServer(role: 'editor'));
    expect(find.text('15'), findsOneWidget);
    expect(find.text(r'$175,014.00'), findsNothing);
  });

  testWidgets('an expired session returns to the login screen and drops the token', (tester) async {
    final server = FakeServer();
    final vault = await open(tester, server);

    server.expired = true;
    await tap(tester, find.text('Products'));

    expect(find.byKey(const Key('email')), findsOneWidget);
    expect(vault.values.containsKey('token'), isFalse);
  });

  testWidgets('stock out sends a negative quantity and needs a reason', (tester) async {
    final server = FakeServer();
    await open(tester, server);
    await tap(tester, find.text('Products'));
    await tap(tester, find.text('Laptop'));

    await tap(tester, find.text('ចេញ Stock out'));
    await tester.enterText(find.byKey(const Key('qty')), '2');
    await tap(tester, find.text('រក្សាទុក Save'));
    expect(server.posts, isEmpty);

    await tester.enterText(find.byKey(const Key('note')), 'Damaged');
    await tap(tester, find.text('រក្សាទុក Save'));

    final sent = server.requests.singleWhere((r) => r.method == 'POST');
    expect(sent.url.path, '/api/v1/products/p-1/adjust');
    expect(jsonDecode(sent.body), {'qty': -2, 'note': 'Damaged'});
    expect(sent.headers['Authorization'], 'Bearer token-1');
  });

  testWidgets('confirming a draft order asks first, then posts', (tester) async {
    final server = FakeServer();
    await open(tester, server);
    await tap(tester, find.text('Orders'));
    await tap(tester, find.text('Green Leaf Cafe'));

    await tap(tester, find.text('បញ្ជាក់ Confirm'));
    await tap(tester, find.text('ទេ No'));
    expect(server.posts, isEmpty);

    await tap(tester, find.text('បញ្ជាក់ Confirm'));
    await tap(tester, find.text('បាទ/ចាស Yes'));

    expect(server.posts, ['/api/v1/sales-orders/o-1/confirm']);
    expect(find.text('confirmed'), findsWidgets);
  });

  testWidgets('a new order sends the chosen customer, product and default price', (tester) async {
    final server = FakeServer();
    await open(tester, server);
    await tap(tester, find.text('Orders'));
    await tap(tester, find.text('បន្ថែម New'));

    await tap(tester, find.byKey(const Key('customer')));
    await tap(tester, find.text('Green Leaf Cafe').last);
    await tap(tester, find.byKey(const Key('product0')));
    await tap(tester, find.text('Laptop (9)').last);
    await tap(tester, find.text('រក្សាទុក Save'));

    final sent = server.requests.singleWhere((r) => r.method == 'POST');
    expect(jsonDecode(sent.body), {
      'customer_id': 7,
      'items': [
        {'product_id': 1, 'qty': 1, 'price': 640.0},
      ],
    });
  });

  testWidgets('a viewer can read but is offered no actions', (tester) async {
    await open(tester, FakeServer(role: 'viewer'));
    await tap(tester, find.text('Orders'));
    expect(find.text('បន្ថែម New'), findsNothing);

    await tap(tester, find.text('Green Leaf Cafe'));
    expect(find.text('បញ្ជាក់ Confirm'), findsNothing);
  });
}
