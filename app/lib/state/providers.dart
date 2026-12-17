import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:shared_preferences/shared_preferences.dart';
import '../core/push.dart';
import '../data/api.dart';
import '../data/models.dart';

final apiProvider = Provider<Api>((ref) => Api());

final prefsProvider = Provider<SharedPreferences>((ref) => throw UnimplementedError('overridden in main'));

/// ---------- auth ----------
class AuthState {
  final AppUser? user;
  final bool ready;
  const AuthState({this.user, this.ready = false});
  bool get signedIn => user != null;
}

class AuthNotifier extends StateNotifier<AuthState> {
  AuthNotifier(this.ref) : super(const AuthState()) {
    _restore();
  }
  final Ref ref;
  static const _storage = FlutterSecureStorage(iOptions: IOSOptions(accessibility: KeychainAccessibility.first_unlock));
  static const _key = 'ci_token';

  Api get _api => ref.read(apiProvider);

  Future<void> _restore() async {
    try {
      final t = await _storage.read(key: _key);
      if (t != null && t.isNotEmpty) {
        _api.token = t;
        final u = await _api.me();
        state = AuthState(user: u, ready: true);
        return;
      }
    } on ApiException catch (e) {
      if (e.status == 401) await _clear();
    } catch (_) {}
    state = AuthState(user: state.user, ready: true);
  }

  Future<void> _save(String token, AppUser u) async {
    _api.token = token;
    await _storage.write(key: _key, value: token);
    state = AuthState(user: u, ready: true);
    Push.resync();
  }

  Future<void> _clear() async {
    _api.token = null;
    await _storage.delete(key: _key);
    state = const AuthState(ready: true);
  }

  Future<void> login(String login, String password) async {
    final (t, u) = await _api.login(login, password);
    await _save(t, u);
  }

  Future<void> register({required String name, required String username, required String email, required String password, required bool acceptTerms}) async {
    final (t, u) = await _api.register(name: name, username: username, email: email, password: password, acceptTerms: acceptTerms);
    await _save(t, u);
  }

  Future<void> logout() async {
    try {
      await _api.logout();
    } catch (_) {}
    await _clear();
  }

  Future<void> deleteAccount(String password) async {
    await _api.deleteAccount(password);
    await _clear();
  }

  void setUser(AppUser u) => state = AuthState(user: u, ready: true);
}

final authProvider = StateNotifierProvider<AuthNotifier, AuthState>((ref) => AuthNotifier(ref));

/// ---------- settings ----------
class SettingsState {
  final Locale locale;
  final ThemeMode themeMode;
  const SettingsState(this.locale, this.themeMode);
}

class SettingsNotifier extends StateNotifier<SettingsState> {
  SettingsNotifier(this.prefs)
      : super(SettingsState(
          Locale(prefs.getString('lang') ?? 'ar'),
          ThemeMode.values[(prefs.getInt('theme') ?? 0).clamp(0, 2).toInt()],
        ));
  final SharedPreferences prefs;

  void setLang(String code) {
    prefs.setString('lang', code);
    state = SettingsState(Locale(code), state.themeMode);
  }

  void setTheme(ThemeMode m) {
    prefs.setInt('theme', m.index);
    state = SettingsState(state.locale, m);
  }
}

final settingsProvider = StateNotifierProvider<SettingsNotifier, SettingsState>((ref) => SettingsNotifier(ref.watch(prefsProvider)));

/// ---------- data ----------
final homeProvider = FutureProvider.autoDispose<HomeData>((ref) => ref.watch(apiProvider).home());
final programsProvider = FutureProvider.autoDispose<List<Program>>((ref) => ref.watch(apiProvider).programs());
final reportReasonsProvider = FutureProvider<List<ReportReason>>((ref) => ref.watch(apiProvider).reportReasons());
