#!/usr/bin/env bash
# Prova del pulsante nel footer con un Elementor vero (WordPress Playground usa e getta, nessun dato reale).
#   ops/convenzioni/tests/footer/run.sh [porta]
# Installa Elementor da wordpress.org, replica le colonne del footer (stessi id) e controlla il markup.
set -euo pipefail
HERE="$(cd "$(dirname "$0")" && pwd)"
ROOT="$(cd "$HERE/../../../.." && pwd)"
PORT="${1:-9462}"
LOG="$(mktemp -t tmk-footer.XXXXXX)"
npx --yes @wp-playground/cli@latest server --port="$PORT" --blueprint="$HERE/blueprint.json" \
  --mount="$ROOT/wp-content/plugins/tmk-design-system:/wordpress/wp-content/plugins/tmk-design-system" >"$LOG" 2>&1 &
PID=$!
trap 'kill $PID 2>/dev/null || true' EXIT
for _ in $(seq 1 120); do curl -fs -o /dev/null "http://127.0.0.1:$PORT/" && break; sleep 3; done
# Il server risponde prima che il blueprint abbia installato Elementor e creato la pagina: si attende la pagina.
for _ in $(seq 1 120); do curl -fsL -o /dev/null "http://127.0.0.1:$PORT/footer-di-prova/" && break; sleep 3; done
HTML="$(curl -fsSL "http://127.0.0.1:$PORT/footer-di-prova/")"
fail=0
check() { if eval "$2"; then echo "ok   $1"; else echo "FAIL $1"; fail=1; fi; }
check "Elementor ha reso la pagina"                'grep -q "elementor-element" <<<"$HTML"'
check "pulsante presente una sola volta"           '[ "$(grep -o "class=\"tmk-footer-cta\"" <<<"$HTML" | wc -l | tr -d " ")" = 1 ]'
check "testo del pulsante"                         'grep -q "Vuoi convenzionare la tua azienda con noi?" <<<"$HTML"'
check "collegamento alla pagina del modulo"        'grep -q "href=\"http://127.0.0.1:$PORT/convenzioni-aziendali/\"" <<<"$HTML"'
check "dentro la colonna Il mondo TMK (dopo Lavora con Noi, prima di Supporto)" 'python3 -I -c "import sys;h=sys.stdin.read();sys.exit(0 if h.find(\"Lavora con Noi\")<h.find(\"tmk-footer-cta\")<h.find(\"data-id=\\\"tmkft060\\\"\") else 1)" <<<"$HTML"'
check "foglio di stile del footer caricato"        'grep -q "css/layout/footer.css" <<<"$HTML"'
exit $fail
