import 'dart:async';
import 'dart:io';
import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart' show kIsWeb;
import 'package:flutter/material.dart';
import 'package:shared_preferences/shared_preferences.dart';
import '../data/api.dart';

/// Push notifications via Firebase Cloud Messaging (APNs on iOS).
/// Firebase is configured with --dart-define values, so no GoogleService files are needed:
///   FIREBASE_API_KEY, FIREBASE_PROJECT_ID, FIREBASE_SENDER_ID, FIREBASE_IOS_APP_ID, FIREBASE_ANDROID_APP_ID
class Push {
  // Firebase project "club-iraqi". These client identifiers ship inside every app build
  // (they are not secrets); --dart-define values override them.
  static const _iosApiKey = String.fromEnvironment('FIREBASE_IOS_API_KEY', defaultValue: 'AIzaSyCQF-taWndSlD0jrkwD5XLUNCCxHE1Nl1A');
  static const _androidApiKey = String.fromEnvironment('FIREBASE_ANDROID_API_KEY', defaultValue: 'AIzaSyDazql46gaAn84YvNch86Q4J_Oxf-ZVrD4');
  static const _apiKeyOverride = String.fromEnvironment('FIREBASE_API_KEY');
  static String get _apiKey => _apiKeyOverride.isNotEmpty ? _apiKeyOverride : (Platform.isIOS ? _iosApiKey : _androidApiKey);
  static const _projectId = String.fromEnvironment('FIREBASE_PROJECT_ID', defaultValue: 'club-iraqi');
  static const _senderId = String.fromEnvironment('FIREBASE_SENDER_ID', defaultValue: '533475728485');
  static const _iosAppId = String.fromEnvironment('FIREBASE_IOS_APP_ID', defaultValue: '1:533475728485:ios:a47b6c7c236f5e2280ba8c');
  static const _androidAppId = String.fromEnvironment('FIREBASE_ANDROID_APP_ID', defaultValue: '1:533475728485:android:22c0742c50470ee080ba8c');
  static const topic = 'all';
  static const _kEnabled = 'push_enabled';
  static const _kAsked = 'push_asked';

  static bool _ready = false;
  static late SharedPreferences _prefs;
  static late Api _api;
  static void Function(String link)? _open;
  static final messengerKey = GlobalKey<ScaffoldMessengerState>();

  static String get _appId => Platform.isIOS ? _iosAppId : _androidAppId;
  static bool get configured => !kIsWeb && _apiKey.isNotEmpty && _projectId.isNotEmpty && _senderId.isNotEmpty && _appId.isNotEmpty;
  static bool get available => _ready;
  static bool get enabled => _ready && (_prefs.getBool(_kEnabled) ?? false);
  static bool get askedBefore => _prefs.getBool(_kAsked) ?? false;

  static Future<void> init({required SharedPreferences prefs, required Api api, required void Function(String link) open}) async {
    _prefs = prefs;
    _api = api;
    _open = open;
    if (!configured) return;
    try {
      await Firebase.initializeApp(
        options: FirebaseOptions(apiKey: _apiKey, appId: _appId, messagingSenderId: _senderId, projectId: _projectId, iosBundleId: 'iq.clubiraqi.app'),
      );
      final m = FirebaseMessaging.instance;
      await m.setForegroundNotificationPresentationOptions(alert: true, badge: true, sound: true);
      FirebaseMessaging.onMessageOpenedApp.listen(_handleOpen);
      FirebaseMessaging.onMessage.listen(_foreground);
      m.onTokenRefresh.listen((t) {
        if (enabled) _api.registerDevice(t, Platform.isIOS ? 'ios' : 'android', _prefs.getString('lang') ?? 'ar').catchError((_) {});
      });
      _ready = true;
      final initial = await m.getInitialMessage();
      if (initial != null) {
        WidgetsBinding.instance.addPostFrameCallback((_) => Future.delayed(const Duration(milliseconds: 600), () => _handleOpen(initial)));
      }
      if (enabled) unawaited(_register());
    } catch (e) {
      debugPrint('Push init failed: $e');
    }
  }

  static void _handleOpen(RemoteMessage m) {
    final link = m.data['link']?.toString() ?? '';
    if (link.startsWith('/') && link.length > 1) _open?.call(link);
  }

  static void _foreground(RemoteMessage m) {
    // iOS shows the banner itself (presentation options). On Android show an in-app banner.
    if (Platform.isIOS) return;
    final n = m.notification;
    if (n == null) return;
    final link = m.data['link']?.toString() ?? '';
    messengerKey.currentState?.showSnackBar(SnackBar(
      content: Text('${n.title ?? ''}\n${n.body ?? ''}'.trim()),
      action: link.length > 1 ? SnackBarAction(label: '›', onPressed: () => _open?.call(link)) : null,
      duration: const Duration(seconds: 5),
    ));
  }

  static Future<String?> _token() async {
    final m = FirebaseMessaging.instance;
    if (Platform.isIOS) {
      // The APNs token can take a moment after permission is granted.
      for (var i = 0; i < 10 && await m.getAPNSToken() == null; i++) {
        await Future.delayed(const Duration(milliseconds: 500));
      }
    }
    return m.getToken();
  }

  static Future<void> _register() async {
    final t = await _token();
    if (t == null) return;
    await FirebaseMessaging.instance.subscribeToTopic(topic);
    await _api.registerDevice(t, Platform.isIOS ? 'ios' : 'android', _prefs.getString('lang') ?? 'ar');
  }

  /// Asks the system permission (only after the user chose to enable). Returns true when enabled.
  static Future<bool> enable() async {
    await _prefs.setBool(_kAsked, true);
    if (!_ready) return false;
    final s = await FirebaseMessaging.instance.requestPermission(alert: true, badge: true, sound: true);
    final ok = s.authorizationStatus == AuthorizationStatus.authorized || s.authorizationStatus == AuthorizationStatus.provisional;
    await _prefs.setBool(_kEnabled, ok);
    if (ok) {
      try {
        await _register();
      } catch (e) {
        debugPrint('Push register failed: $e');
      }
    }
    return ok;
  }

  static Future<void> disable() async {
    await _prefs.setBool(_kEnabled, false);
    if (!_ready) return;
    try {
      await FirebaseMessaging.instance.unsubscribeFromTopic(topic);
      final t = await FirebaseMessaging.instance.getToken();
      if (t != null) await _api.removeDevice(t);
    } catch (_) {}
  }

  static Future<void> markAsked() => _prefs.setBool(_kAsked, true);

  /// Re-links the device to the signed-in user.
  static Future<void> resync() async {
    if (enabled) {
      try {
        await _register();
      } catch (_) {}
    }
  }
}
