import 'package:flutter/gestures.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../core/i18n.dart';
import '../data/api.dart';
import '../state/providers.dart';
import '../widgets/common.dart';

class _AuthScaffold extends StatelessWidget {
  const _AuthScaffold({required this.title, required this.children});
  final String title;
  final List<Widget> children;
  @override
  Widget build(BuildContext context) {
    final dark = Theme.of(context).brightness == Brightness.dark;
    return Scaffold(
      appBar: AppBar(),
      body: SafeArea(
        child: ListView(padding: const EdgeInsets.fromLTRB(24, 0, 24, 30), children: [
          Center(child: Image.asset('assets/images/logo.png', height: 44, color: dark ? Colors.white : Colors.black)),
          const SizedBox(height: 18),
          Text(title, textAlign: TextAlign.center, style: Theme.of(context).textTheme.headlineLarge),
          const SizedBox(height: 24),
          ...children,
        ]),
      ),
    );
  }
}

class LoginScreen extends ConsumerStatefulWidget {
  const LoginScreen({super.key});
  @override
  ConsumerState<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends ConsumerState<LoginScreen> {
  final _login = TextEditingController();
  final _pass = TextEditingController();
  bool _busy = false;
  String? _error;

  Future<void> _submit() async {
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await ref.read(authProvider.notifier).login(_login.text.trim(), _pass.text);
      if (mounted) context.pop();
    } catch (e) {
      setState(() => _error = errText(context, e));
    }
    if (mounted) setState(() => _busy = false);
  }

  @override
  Widget build(BuildContext context) {
    return _AuthScaffold(title: context.t('login'), children: [
      TextField(controller: _login, keyboardType: TextInputType.emailAddress, autocorrect: false, textDirection: TextDirection.ltr, autofillHints: const [AutofillHints.username, AutofillHints.email], decoration: InputDecoration(labelText: context.t('email_or_username'))),
      const SizedBox(height: 12),
      TextField(controller: _pass, obscureText: true, textDirection: TextDirection.ltr, autofillHints: const [AutofillHints.password], onSubmitted: (_) => _submit(), decoration: InputDecoration(labelText: context.t('password'))),
      if (_error != null) Padding(padding: const EdgeInsets.only(top: 12), child: Text(_error!, style: const TextStyle(fontWeight: FontWeight.w600))),
      const SizedBox(height: 20),
      FilledButton(onPressed: _busy ? null : _submit, child: _busy ? const SizedBox(width: 20, height: 20, child: CircularProgressIndicator(strokeWidth: 2)) : Text(context.t('login'))),
      TextButton(onPressed: () => context.push('/forgot'), child: Text(context.t('forgot'))),
      const SizedBox(height: 8),
      Row(mainAxisAlignment: MainAxisAlignment.center, children: [Text(context.t('no_account')), TextButton(onPressed: () => context.pushReplacement('/register'), child: Text(context.t('register')))]),
    ]);
  }
}

class RegisterScreen extends ConsumerStatefulWidget {
  const RegisterScreen({super.key});
  @override
  ConsumerState<RegisterScreen> createState() => _RegisterScreenState();
}

class _RegisterScreenState extends ConsumerState<RegisterScreen> {
  final _name = TextEditingController();
  final _user = TextEditingController();
  final _email = TextEditingController();
  final _pass = TextEditingController();
  bool _accept = false;
  bool _busy = false;
  Map<String, String> _fields = {};
  String? _error;

  Future<void> _submit() async {
    if (!_accept) {
      setState(() => _fields = {'accept_terms': context.t('must_accept')});
      return;
    }
    setState(() {
      _busy = true;
      _fields = {};
      _error = null;
    });
    try {
      await ref.read(authProvider.notifier).register(name: _name.text.trim(), username: _user.text.trim(), email: _email.text.trim(), password: _pass.text, acceptTerms: _accept);
      if (mounted) {
        snack(context, '${context.t('welcome')} ${_name.text.trim()}');
        context.pop();
      }
    } on ApiException catch (e) {
      setState(() {
        _fields = e.fields;
        if (e.fields.isEmpty) _error = errText(context, e);
      });
    } catch (e) {
      setState(() => _error = errText(context, e));
    }
    if (mounted) setState(() => _busy = false);
  }

  @override
  Widget build(BuildContext context) {
    final link = TextStyle(fontWeight: FontWeight.w700, decoration: TextDecoration.underline, color: Theme.of(context).colorScheme.onSurface);
    return _AuthScaffold(title: context.t('register'), children: [
      TextField(controller: _name, textCapitalization: TextCapitalization.words, autofillHints: const [AutofillHints.name], decoration: InputDecoration(labelText: context.t('name'), errorText: _fields['name'])),
      const SizedBox(height: 12),
      TextField(controller: _user, autocorrect: false, textDirection: TextDirection.ltr, autofillHints: const [AutofillHints.newUsername], decoration: InputDecoration(labelText: context.t('username'), errorText: _fields['username'])),
      const SizedBox(height: 12),
      TextField(controller: _email, keyboardType: TextInputType.emailAddress, autocorrect: false, textDirection: TextDirection.ltr, autofillHints: const [AutofillHints.email], decoration: InputDecoration(labelText: context.t('email'), errorText: _fields['email'])),
      const SizedBox(height: 12),
      TextField(controller: _pass, obscureText: true, textDirection: TextDirection.ltr, autofillHints: const [AutofillHints.newPassword], decoration: InputDecoration(labelText: context.t('password_hint'), errorText: _fields['password'])),
      const SizedBox(height: 14),
      Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Checkbox(value: _accept, onChanged: (v) => setState(() => _accept = v ?? false)),
        Expanded(
          child: Padding(
            padding: const EdgeInsets.only(top: 12),
            child: Text.rich(TextSpan(style: Theme.of(context).textTheme.bodyMedium, children: [
              TextSpan(text: context.t('accept_terms_1')),
              TextSpan(text: context.t('terms'), style: link, recognizer: TapGestureRecognizer()..onTap = () => context.push('/page/terms')),
              TextSpan(text: context.t('and')),
              TextSpan(text: context.t('guidelines'), style: link, recognizer: TapGestureRecognizer()..onTap = () => context.push('/page/guidelines')),
              TextSpan(text: context.t('accept_terms_2')),
            ])),
          ),
        ),
      ]),
      if (_fields['accept_terms'] != null) Text(_fields['accept_terms']!, style: const TextStyle(fontWeight: FontWeight.w600, decoration: TextDecoration.underline)),
      if (_error != null) Padding(padding: const EdgeInsets.only(top: 10), child: Text(_error!, style: const TextStyle(fontWeight: FontWeight.w600))),
      const SizedBox(height: 18),
      FilledButton(onPressed: _busy ? null : _submit, child: _busy ? const SizedBox(width: 20, height: 20, child: CircularProgressIndicator(strokeWidth: 2)) : Text(context.t('register'))),
      const SizedBox(height: 8),
      Row(mainAxisAlignment: MainAxisAlignment.center, children: [Text(context.t('have_account')), TextButton(onPressed: () => context.pushReplacement('/login'), child: Text(context.t('login')))]),
      TextButton(onPressed: () => context.push('/page/privacy'), child: Text(context.t('privacy'))),
    ]);
  }
}

class ForgotScreen extends ConsumerStatefulWidget {
  const ForgotScreen({super.key});
  @override
  ConsumerState<ForgotScreen> createState() => _ForgotScreenState();
}

class _ForgotScreenState extends ConsumerState<ForgotScreen> {
  final _email = TextEditingController();
  bool _sent = false;
  @override
  Widget build(BuildContext context) {
    return _AuthScaffold(title: context.t('forgot'), children: [
      if (_sent) Text(context.t('forgot_sent'), textAlign: TextAlign.center),
      if (!_sent) ...[
        TextField(controller: _email, keyboardType: TextInputType.emailAddress, textDirection: TextDirection.ltr, decoration: InputDecoration(labelText: context.t('email'))),
        const SizedBox(height: 16),
        FilledButton(
          onPressed: () async {
            try {
              await ref.read(apiProvider).forgot(_email.text.trim());
              setState(() => _sent = true);
            } catch (e) {
              if (context.mounted) snack(context, errText(context, e));
            }
          },
          child: Text(context.t('send')),
        ),
      ],
    ]);
  }
}
