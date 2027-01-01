import 'dart:async';
import 'dart:convert';

import 'package:flutter/foundation.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:http/http.dart' as http;

import 'models.dart';

class ApiException implements Exception {
  ApiException(this.message);

  final String message;

  @override
  String toString() => message;
}

/// Where the login is kept between launches. Tests swap in a memory version.
abstract class Vault {
  Future<String?> read(String key);
  Future<void> write(String key, String? value);
}

/// Android Keystore / iOS Keychain, so the token is not left in plain text.
class SecureVault implements Vault {
  const SecureVault();

  static const _storage = FlutterSecureStorage();

  @override
  Future<String?> read(String key) => _storage.read(key: key);

  @override
  Future<void> write(String key, String? value) => _storage.write(key: key, value: value);
}

const _definedUrl = String.fromEnvironment('API_URL');

/// The Android emulator reaches the computer it runs on through 10.0.2.2.
String defaultServerUrl() {
  if (_definedUrl.isNotEmpty) return _definedUrl;
  final android = !kIsWeb && defaultTargetPlatform == TargetPlatform.android;
  return 'http://${android ? '10.0.2.2' : 'localhost'}:8000';
}

/// Talks to the Laravel API and holds who is signed in.
class Api extends ChangeNotifier {
  Api({required this.vault, http.Client? client}) : _client = client ?? http.Client();

  final Vault vault;
  final http.Client _client;

  String serverUrl = defaultServerUrl();
  String? _token;
  User? user;

  /// Brings back the last login, if the server still accepts it.
  Future<void> restore() async {
    try {
      serverUrl = await vault.read('server') ?? serverUrl;
      _token = await vault.read('token');
      if (_token != null) user = User.fromJson(await get('auth/me') as Json);
    } catch (_) {
      // Offline or unreadable storage: fall back to the login screen.
    }
    notifyListeners();
  }

  Future<void> login(String server, String email, String password) async {
    serverUrl = server.trim().replaceAll(RegExp(r'/+$'), '');
    _token = null; // A token from another server must not be sent to this one.
    final session = await post('auth/login', {'email': email.trim(), 'password': password}) as Json;
    _token = session['access_token'] as String;
    user = User.fromJson(session['user'] as Json);
    await vault.write('server', serverUrl);
    await vault.write('token', _token);
    notifyListeners();
  }

  Future<void> logout() async {
    try {
      await post('auth/logout');
    } on ApiException {
      // Signing out on the phone must work even when the server is unreachable.
    }
    await _forget();
  }

  Future<dynamic> get(String path) => _send('GET', path);

  Future<dynamic> post(String path, [Json? body]) => _send('POST', path, body);

  Future<void> _forget() async {
    if (_token == null && user == null) return;
    _token = null;
    user = null;
    await vault.write('token', null);
    notifyListeners();
  }

  Future<dynamic> _send(String method, String path, [Json? body]) async {
    final http.Response response;
    try {
      final request = http.Request(method, Uri.parse('$serverUrl/api/v1/$path'));
      request.headers['Accept'] = 'application/json';
      if (_token != null) request.headers['Authorization'] = 'Bearer $_token';
      if (body != null) {
        request.headers['Content-Type'] = 'application/json';
        request.body = jsonEncode(body);
      }
      response = await _client.send(request).then(http.Response.fromStream).timeout(const Duration(seconds: 15));
    } catch (_) {
      throw ApiException('Cannot reach the server at $serverUrl.');
    }

    final status = response.statusCode;
    if (status == 204) return null;

    Object? data;
    try {
      data = jsonDecode(utf8.decode(response.bodyBytes));
    } on FormatException {
      throw ApiException('Unexpected reply from the server ($status).');
    }
    if (status >= 200 && status < 300) return data;

    if (status == 401) await _forget();
    throw ApiException((data is Map ? data['message'] as String? : null) ?? 'Request failed ($status).');
  }

  Future<List<T>> list<T>(String path, T Function(Json) parse) async =>
      [for (final item in await get(path) as List) parse(item as Json)];
}
