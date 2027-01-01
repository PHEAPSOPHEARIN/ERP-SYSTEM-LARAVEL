/// The records the API returns, limited to the fields the app shows.
library;

typedef Json = Map<String, dynamic>;

double _number(Object? value) => (value as num?)?.toDouble() ?? 0;

class User {
  User.fromJson(Json json)
      : name = json['name'] as String,
        role = json['role'] as String;

  final String name;
  final String role;

  static const _writers = ['super-admin', 'admin', 'manager', 'editor'];

  /// The API enforces these; the app uses them to hide what would be refused.
  bool get canWrite => _writers.contains(role);
  bool get canRead => canWrite || role == 'viewer';
}

class Product {
  Product.fromJson(Json json)
      : id = json['id'] as int,
        uuid = json['uuid'] as String,
        sku = json['sku'] as String,
        name = json['name'] as String,
        unit = json['unit'] as String? ?? '',
        salePrice = _number(json['sale_price']),
        stock = json['stock_qty'] as int,
        reorderLevel = json['reorder_level'] as int? ?? 0;

  final int id;
  final String uuid;
  final String sku;
  final String name;
  final String unit;
  final double salePrice;
  final int stock;
  final int reorderLevel;

  bool get isLow => stock <= reorderLevel;
}

class Customer {
  Customer.fromJson(Json json)
      : id = json['id'] as int,
        name = json['name'] as String;

  final int id;
  final String name;
}

class OrderLine {
  OrderLine.fromJson(Json json)
      : product = (json['product'] as Json?)?['name'] as String? ?? '—',
        qty = json['qty'] as int,
        price = _number(json['price']);

  final String product;
  final int qty;
  final double price;
}

List<OrderLine> _lines(Object? items) => [for (final item in items as List? ?? const []) OrderLine.fromJson(item as Json)];

class SalesOrder {
  SalesOrder.fromJson(Json json)
      : uuid = json['uuid'] as String,
        number = json['number'] as String? ?? '—',
        status = json['status'] as String,
        total = _number(json['total']),
        customer = (json['customer'] as Json?)?['name'] as String? ?? '—',
        lines = _lines(json['items']);

  final String uuid;
  final String number;
  final String status;
  final double total;
  final String customer;
  final List<OrderLine> lines;
}

class Shipment {
  Shipment.fromJson(Json json)
      : uuid = json['uuid'] as String,
        status = json['status'] as String,
        address = json['address'] as String? ?? '',
        orderNumber = (json['sales_order'] as Json?)?['number'] as String? ?? '—',
        customer = ((json['sales_order'] as Json?)?['customer'] as Json?)?['name'] as String? ?? '—',
        lines = _lines((json['sales_order'] as Json?)?['items']);

  final String uuid;
  final String status;
  final String address;
  final String orderNumber;
  final String customer;
  final List<OrderLine> lines;
}
