#!/usr/bin/env bash
# ------------------------------------------------------------------
# Club Iraqi — update the live website from GitHub in one command.
#
#   bash <(curl -fsSL https://raw.githubusercontent.com/hussinalghny/alghny/main/deploy/update.sh)
#
# Optional: pass the site folder if it is not auto-detected:
#   bash <(curl -fsSL .../deploy/update.sh) ~/domains/clubiraqi.online/public_html
#
# Keeps: config/config.php, uploads (videos, images, avatars), storage, and never re-adds /install.
# ------------------------------------------------------------------
set -euo pipefail

REPO="${CLUBIRAQI_REPO:-https://github.com/hussinalghny/alghny}"
BRANCH="${CLUBIRAQI_BRANCH:-main}"
TARGET="${1:-}"

if [ -z "$TARGET" ]; then
  for d in "$HOME/domains/clubiraqi.online/public_html" "$HOME/public_html" "$PWD"; do
    if [ -f "$d/config/config.php" ]; then TARGET="$d"; break; fi
  done
fi
if [ -z "$TARGET" ] || [ ! -d "$TARGET" ]; then
  echo "✗ لم أجد مجلد الموقع. شغّل الأمر مع المسار، مثال:"
  echo "  bash <(curl -fsSL $REPO/raw/$BRANCH/deploy/update.sh) ~/domains/clubiraqi.online/public_html"
  exit 1
fi
TARGET="$(cd "$TARGET" && pwd)"
echo "→ الموقع: $TARGET"

SRC="$HOME/.clubiraqi-src"
if command -v git >/dev/null 2>&1; then
  if [ -d "$SRC/.git" ]; then
    git -C "$SRC" fetch -q --depth 1 origin "$BRANCH"
    git -C "$SRC" reset -q --hard "origin/$BRANCH"
  else
    rm -rf "$SRC"
    git clone -q --depth 1 -b "$BRANCH" "$REPO.git" "$SRC"
  fi
  VERSION="$(git -C "$SRC" rev-parse --short HEAD) $(git -C "$SRC" log -1 --format=%cd --date=format:'%Y-%m-%d %H:%M')"
else
  rm -rf "$SRC" && mkdir -p "$SRC"
  curl -fsSL "https://codeload.github.com/${REPO#https://github.com/}/tar.gz/refs/heads/$BRANCH" | tar xz -C "$SRC" --strip-components=1
  VERSION="$BRANCH $(date '+%Y-%m-%d %H:%M')"
fi
echo "→ النسخة: $VERSION"

# Keep ~/update.sh itself up to date, then continue with the newest version of this script.
if [ -z "${CLUBIRAQI_SELF:-}" ] && [ -f "$SRC/deploy/update.sh" ] && ! cmp -s "$SRC/deploy/update.sh" "$0" 2>/dev/null; then
  [ -f "$HOME/update.sh" ] && cp -f "$SRC/deploy/update.sh" "$HOME/update.sh" 2>/dev/null || true
  CLUBIRAQI_SELF=1 exec bash "$SRC/deploy/update.sh" "$TARGET"
fi

# Back up the code (not uploads) so a bad update can be rolled back.
BACKUP="$HOME/.clubiraqi-backup.tar.gz"
tar czf "$BACKUP" -C "$TARGET" --exclude=./uploads --exclude=./downloads --exclude=./storage/logs --exclude=./storage/bin --exclude=./storage/imports . 2>/dev/null || true

EXCLUDES=(--exclude=./config/config.php --exclude=./storage/installed.lock --exclude='./storage/logs/*.log')
[ -f "$TARGET/config/config.php" ] && EXCLUDES+=(--exclude=./install)

(cd "$SRC/web" && tar cf - "${EXCLUDES[@]}" .) | (cd "$TARGET" && tar xf - --no-same-owner)
# Security: once installed, the installer folder is removed; files and folders get safe permissions.
if [ -f "$TARGET/config/config.php" ] && [ -d "$TARGET/install" ]; then rm -rf "$TARGET/install"; echo "→ حُذف مجلد install (لم يعد مطلوباً)"; fi
chmod 600 "$TARGET/config/config.php" 2>/dev/null || true
find "$TARGET" \( -path "$TARGET/uploads" -o -path "$TARGET/storage/bin" -o -path "$TARGET/storage/imports" \) -prune -o -type d -exec chmod 755 {} + 2>/dev/null || true
find "$TARGET" \( -path "$TARGET/uploads" -o -path "$TARGET/storage/bin" -o -path "$TARGET/storage/imports" \) -prune -o -type f -exec chmod 644 {} + 2>/dev/null || true
chmod 600 "$TARGET/config/config.php" 2>/dev/null || true
mkdir -p "$TARGET/uploads/videos" "$TARGET/uploads/images" "$TARGET/uploads/avatars" "$TARGET/storage/logs"
echo "$VERSION" > "$TARGET/storage/version.txt"

# Latest Android app, hosted on the site itself: /downloads/ClubIraqi.apk
mkdir -p "$TARGET/downloads"
APK_URL="${CLUBIRAQI_APK_URL:-$REPO/releases/latest/download/ClubIraqi.apk}"
if curl -fsSL --retry 2 -o "$TARGET/downloads/ClubIraqi.apk.part" "$APK_URL" && [ "$(head -c 2 "$TARGET/downloads/ClubIraqi.apk.part")" = "PK" ]; then
  mv -f "$TARGET/downloads/ClubIraqi.apk.part" "$TARGET/downloads/ClubIraqi.apk"
  chmod 644 "$TARGET/downloads/ClubIraqi.apk"
  echo "→ نُزّل آخر APK إلى /downloads/ClubIraqi.apk ($(du -h "$TARGET/downloads/ClubIraqi.apk" | cut -f1))"
else
  rm -f "$TARGET/downloads/ClubIraqi.apk.part"
  echo "! تعذّر تنزيل APK — بقيت النسخة السابقة (إن وُجدت)."
fi

if [ -f "$TARGET/config/config.php" ]; then
  PHP_BIN="$(command -v php || true)"
  if [ -n "$PHP_BIN" ]; then "$PHP_BIN" "$TARGET/app/cli/migrate.php"; else echo "! php غير متوفر في SSH — ستُطبّق تحديثات قاعدة البيانات تلقائياً عند فتح لوحة التحكم."; fi
fi

echo "✓ تم التحديث. نسخة احتياطية من الكود السابق: $BACKUP"
