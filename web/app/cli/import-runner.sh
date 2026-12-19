#!/bin/sh
# Club Iraqi — starts queued video-import jobs. Run every minute from a cron job:
#   sh /path/to/public_html/app/cli/import-runner.sh
# Needed on hosts where PHP may not run programs (exec disabled). Plain shell, safe to run often.
D="$(cd "$(dirname "$0")/../.." && pwd)/storage/imports"
[ -d "$D" ] || exit 0
date +%s > "$D/runner.beat"
for q in "$D"/*.queued "$D"/*/*.queued; do
  [ -f "$q" ] || continue
  s="${q%.queued}"
  mv "$q" "$s.started" 2>/dev/null || continue
  nohup sh "$s" > /dev/null 2>&1 &
done
