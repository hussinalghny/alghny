#!/bin/sh
# Club Iraqi — starts queued video-import jobs. Run every minute from a cron job:
#   sh /path/to/public_html/app/cli/import-runner.sh
# Needed on hosts where PHP may not run programs (exec disabled). Each run watches the queue
# for ~55 seconds (checking every 2 seconds), so a new import starts almost immediately.
D="$(cd "$(dirname "$0")/../.." && pwd)/storage/imports"
mkdir -p "$D" 2>/dev/null || exit 0
L="$D/runner.lock"
# one watcher at a time; a lock older than 2 minutes is left over from a killed run
if ! mkdir "$L" 2>/dev/null; then
  [ -n "$(find "$L" -maxdepth 0 -mmin +2 2>/dev/null)" ] || exit 0
  rmdir "$L" 2>/dev/null; mkdir "$L" 2>/dev/null || exit 0
fi
trap 'rmdir "$L" 2>/dev/null' EXIT INT TERM
i=0
while [ $i -lt 28 ]; do
  date +%s > "$D/runner.beat"
  for q in "$D"/*.queued "$D"/*/*.queued; do
    [ -f "$q" ] || continue
    s="${q%.queued}"
    mv "$q" "$s.started" 2>/dev/null || continue
    nohup sh "$s" > /dev/null 2>&1 &
  done
  i=$((i + 1))
  sleep 2
done
