#!/usr/bin/env bash
# Club Iraqi — second video check: behaves like Safari / the iPhone app. Read-only: changes nothing.
set -uo pipefail
T=""
for d in "$HOME/domains/clubiraqi.online/public_html" "$HOME/public_html" "$PWD"; do
  [ -z "$T" ] && [ -f "$d/config/config.php" ] && T="$d"
done
[ -d "$T" ] || { echo "site folder not found"; exit 1; }
URL=$(grep -oE "'app_url' => '[^']+'" "$T/config/config.php" | sed -E "s/.*=> '([^']+)'/\1/")
UA_S="Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Mobile/15E148 Safari/604.1"
UA_A="AppleCoreMedia/1.0.0.22A3354 (iPhone; U; CPU OS 18_0 like Mac OS X; ar_iq)"
H='^HTTP|content-type|content-range|content-length|content-encoding|accept-ranges|location|server|x-litespeed|x-hcdn|x-cache|cf-|platform|transfer-encoding|vary'

echo "== 1) API (what the app gets)"
API=$(curl -sS -m 30 -A "$UA_A" "$URL/api/videos?limit=3" 2>&1)
echo "$API" | head -c 300; echo
VID=$(echo "$API" | grep -oE '"video_url":"[^"]+"' | head -1 | sed -E 's/"video_url":"//;s/"$//;s#\\/#/#g')
echo "first video_url: $VID"

echo
echo "== 2) Website page (what Safari gets)"
SLUG=$(echo "$API" | grep -oE '"slug":"[^"]+"' | head -1 | sed -E 's/"slug":"//;s/"$//')
PAGE=$(curl -sS -m 30 -A "$UA_S" "$URL/v/$SLUG")
echo "$PAGE" | grep -oE '<video[^>]{0,200}' | head -2
echo "$PAGE" | grep -oiE 'content-security-policy[^>]{0,80}' | head -1

[ -n "$VID" ] || { echo "no video url"; exit 0; }
for UA in "$UA_S" "$UA_A"; do
  echo
  echo "== 3) Video as ${UA:0:20}… (browser headers: gzip/br, referer)"
  for R in "bytes=0-1" "bytes=0-" "bytes=1000000-1000099"; do
    echo "--- Range: $R"
    curl -sS -m 40 -o /dev/null -D - -H "Range: $R" -H "Accept-Encoding: gzip, deflate, br" -H "Accept: */*" -e "$URL/" -A "$UA" "$VID" --max-filesize 3000000 2>&1 | grep -iE "$H"
  done
done
echo
echo "== 4) Without Range, HTTP/1.1"
curl -sS -m 40 --http1.1 -o /dev/null -D - -A "$UA_A" "$VID" -r 0-0 2>&1 | grep -iE "$H"
echo
echo "== 5) Root .htaccess (top)"; head -25 "$T/.htaccess" 2>/dev/null
echo "--- version: $(cat "$T/storage/version.txt" 2>/dev/null)"
