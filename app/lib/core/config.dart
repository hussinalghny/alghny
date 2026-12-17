/// Build-time configuration. Pass your server with:
///   flutter build ipa --dart-define=API_URL=https://your-domain.com/api
class AppConfig {
  static const String apiUrl = String.fromEnvironment(
    'API_URL',
    defaultValue: 'https://clubiraqi.online/api',
  );

  static const String appName = 'Club Iraqi';

  /// Website root (API URL without the trailing /api).
  static String get siteUrl => apiUrl.replaceFirst(RegExp(r'/api/?$'), '');
}
