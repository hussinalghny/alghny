#!/usr/bin/env bash
# Generates the iOS/Android projects (if missing) and applies Club Iraqi settings.
# Run from anywhere:  bash app/tool/setup_platforms.sh
set -euo pipefail
cd "$(dirname "$0")/.."

BUNDLE_ID="${BUNDLE_ID:-iq.clubiraqi.app}"

if [ ! -d ios ] || [ ! -d android ]; then
  flutter create --platforms=ios,android --org iq.clubiraqi --project-name club_iraqi --no-pub .
fi
rm -f test/widget_test.dart

python3 tool/patch_platforms.py "$BUNDLE_ID"

flutter pub get
dart run flutter_launcher_icons
dart run flutter_native_splash:create
echo "Platforms ready (bundle id: $BUNDLE_ID)."
