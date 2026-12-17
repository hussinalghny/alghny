# Club Iraqi — iOS & Android app (Flutter)

Native app for the Club Iraqi platform. Talks to the PHP API in `../web`.

## Build

```bash
cd app
bash tool/setup_platforms.sh          # creates ios/ + android/ and applies store settings
flutter run --dart-define=API_URL=https://YOUR-DOMAIN/api
flutter build ipa --dart-define=API_URL=https://YOUR-DOMAIN/api      # App Store (needs Xcode signing)
flutter build appbundle --dart-define=API_URL=https://YOUR-DOMAIN/api # Google Play
```

The server must use HTTPS (App Transport Security / Android cleartext is off).
