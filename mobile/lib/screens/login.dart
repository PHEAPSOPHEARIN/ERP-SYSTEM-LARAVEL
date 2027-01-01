import 'package:flutter/material.dart';

import '../api.dart';

class LoginScreen extends StatefulWidget {
  const LoginScreen({super.key, required this.api});

  final Api api;

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  final _form = GlobalKey<FormState>();
  late final _server = TextEditingController(text: widget.api.serverUrl);
  final _email = TextEditingController();
  final _password = TextEditingController();
  bool _busy = false;
  bool _hidden = true;
  String? _error;

  @override
  void dispose() {
    _server.dispose();
    _email.dispose();
    _password.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (_busy || !_form.currentState!.validate()) return;
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await widget.api.login(_server.text, _email.text, _password.text);
    } catch (e) {
      if (mounted) setState(() => _error = '$e');
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  String? _required(String? value) => value == null || value.trim().isEmpty ? 'ត្រូវការ Required' : null;

  @override
  Widget build(BuildContext context) {
    final colors = Theme.of(context).colorScheme;

    return Scaffold(
      body: DecoratedBox(
        decoration: const BoxDecoration(
          gradient: LinearGradient(begin: Alignment.topLeft, end: Alignment.bottomRight, colors: [Color(0xFF0F172A), Color(0xFF312E81)]),
        ),
        child: SafeArea(
          child: Center(
            child: SingleChildScrollView(
              padding: const EdgeInsets.all(20),
              child: ConstrainedBox(
                constraints: const BoxConstraints(maxWidth: 420),
                child: Card(
                  child: Padding(
                    padding: const EdgeInsets.all(24),
                    child: Form(
                      key: _form,
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.stretch,
                        children: [
                          Icon(Icons.inventory_2_rounded, size: 48, color: colors.primary),
                          const SizedBox(height: 8),
                          Text('ERP System', textAlign: TextAlign.center, style: Theme.of(context).textTheme.headlineSmall),
                          const Text('សូមស្វាគមន៍ Welcome back', textAlign: TextAlign.center),
                          const SizedBox(height: 20),
                          if (_error != null) ...[
                            Text(_error!, style: TextStyle(color: colors.error)),
                            const SizedBox(height: 12),
                          ],
                          TextFormField(
                            key: const Key('email'),
                            controller: _email,
                            keyboardType: TextInputType.emailAddress,
                            autofillHints: const [AutofillHints.email],
                            textInputAction: TextInputAction.next,
                            decoration: const InputDecoration(labelText: 'Email'),
                            validator: _required,
                          ),
                          const SizedBox(height: 12),
                          TextFormField(
                            key: const Key('password'),
                            controller: _password,
                            obscureText: _hidden,
                            autofillHints: const [AutofillHints.password],
                            onFieldSubmitted: (_) => _submit(),
                            decoration: InputDecoration(
                              labelText: 'Password',
                              suffixIcon: IconButton(
                                onPressed: () => setState(() => _hidden = !_hidden),
                                icon: Icon(_hidden ? Icons.visibility : Icons.visibility_off),
                              ),
                            ),
                            validator: _required,
                          ),
                          ExpansionTile(
                            title: const Text('ម៉ាស៊ីនមេ Server'),
                            tilePadding: EdgeInsets.zero,
                            shape: const Border(),
                            maintainState: true,
                            childrenPadding: const EdgeInsets.only(top: 6, bottom: 12),
                            children: [
                              TextFormField(
                                controller: _server,
                                keyboardType: TextInputType.url,
                                autocorrect: false,
                                decoration: const InputDecoration(labelText: 'API address', hintText: 'http://192.168.1.10:8000'),
                              ),
                            ],
                          ),
                          const SizedBox(height: 8),
                          FilledButton(
                            onPressed: _busy ? null : _submit,
                            style: FilledButton.styleFrom(padding: const EdgeInsets.all(16)),
                            child: Text(_busy ? 'កំពុងចូល…' : 'ចូល Sign In'),
                          ),
                        ],
                      ),
                    ),
                  ),
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}
