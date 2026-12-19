#!/usr/bin/env bash
# Club Iraqi — diagnose why videos don't play. Read-only: changes nothing.
#   bash <(curl -fsSL https://raw.githubusercontent.com/hussinalghny/alghny/main/deploy/videocheck.sh)
set -uo pipefail
T="${1:-}"
for d in "$HOME/domains/clubiraqi.online/public_html" "$HOME/public_html" "$PWD"; do
  [ -z "$T" ] && [ -f "$d/config/config.php" ] && T="$d"
done
[ -d "$T" ] || { echo "site folder not found"; exit 1; }
URL=$(grep -oE "'app_url' => '[^']+'" "$T/config/config.php" | sed -E "s/.*=> '([^']+)'/\1/")
echo "site: $T"
echo "app_url: $URL"
F=$(ls -t "$T"/uploads/videos/*/*.* 2>/dev/null | head -3)
[ -n "$F" ] || { echo "no uploaded videos found"; exit 0; }
for f in $F; do
  rel="${f#$T/}"
  echo
  echo "=== $rel ($(du -h "$f" | cut -f1))"
  php -r '
    $f = $argv[1]; $h = fopen($f, "rb"); $size = filesize($f); $pos = 0; $order = [];
    while ($pos < $size && count($order) < 12) {
      fseek($h, $pos); $hd = fread($h, 16); if (strlen($hd) < 8) break;
      $n = unpack("N", substr($hd, 0, 4))[1]; $t = substr($hd, 4, 4);
      if ($n === 1) { $n = unpack("J", substr($hd, 8, 8))[1]; } elseif ($n === 0) { $n = $size - $pos; }
      $order[] = $t; if ($n < 8) break; $pos += $n;
    }
    echo "boxes: " . implode(" ", $order) . "\n";
    $m = array_search("moov", $order); $d = array_search("mdat", $order);
    echo ($m !== false && $d !== false && $m > $d) ? "moov: AFTER mdat (not fast-start)\n" : "moov: before mdat (fast-start OK)\n";
    $buf = file_get_contents($f, false, null, 0, 4 * 1024 * 1024) . file_get_contents($f, false, null, max(0, $size - 8 * 1024 * 1024));
    foreach (["avc1" => "H.264", "hvc1" => "HEVC/H.265", "hev1" => "HEVC/H.265 (hev1)", "av01" => "AV1", "vp09" => "VP9", "apcn" => "ProRes", "apch" => "ProRes"] as $k => $v) if (strpos($buf, $k) !== false) echo "codec: $v\n";
  ' "$f"
  echo "--- HTTP (Range 0-1):"
  curl -sS -k -o /dev/null -D - -H "Range: bytes=0-1" -A "AppleCoreMedia/1.0.0 (iPhone; U; CPU OS 18_0 like Mac OS X)" "$URL/$rel" | grep -iE "^HTTP|content-type|content-range|accept-ranges|content-length|content-security|location"
done
echo
echo "--- .htaccess in uploads:"; head -3 "$T/uploads/.htaccess" 2>/dev/null
echo "--- version: $(cat "$T/storage/version.txt" 2>/dev/null)"
