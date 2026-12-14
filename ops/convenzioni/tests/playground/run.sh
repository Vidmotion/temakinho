#!/usr/bin/env bash
# Prove delle convenzioni in un WordPress Playground usa e getta (SQLite), senza toccare nulla di reale.
#   ops/convenzioni/tests/playground/run.sh [porta]
# Richiede Node 20.18+. Avvia il server, esegue setup e prove, lo ferma.
set -euo pipefail
HERE="$(cd "$(dirname "$0")" && pwd)"
ROOT="$(cd "$HERE/../../../.." && pwd)"
PORT="${1:-9411}"
LOG="$(mktemp -t tmk-playground.XXXXXX)"
npx --yes @wp-playground/cli@latest server --port="$PORT" --php=8.2 \
  --mount="$ROOT/wp-content/plugins/tmk-design-system:/wordpress/wp-content/plugins/tmk-design-system" \
  --mount="$HERE/mu-plugins:/wordpress/wp-content/mu-plugins" >"$LOG" 2>&1 &
PID=$!
trap 'kill $PID 2>/dev/null || true' EXIT
for _ in $(seq 1 120); do curl -fs -o /dev/null "http://127.0.0.1:$PORT/" && break; sleep 2; done
curl -fsS "http://127.0.0.1:$PORT/?tmk_test=setup"
curl -fsS "http://127.0.0.1:$PORT/?tmk_test=run"
