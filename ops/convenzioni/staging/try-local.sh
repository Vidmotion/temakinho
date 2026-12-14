#!/usr/bin/env bash
# Prova locale dello staging su un WordPress Playground NUOVO (SQLite), senza i file di test delle
# convenzioni: e' quello che succede a un'installazione pulita come quella di Dokploy.
#   ops/convenzioni/staging/try-local.sh [porta]
# Le variabili d'ambiente dello staging si simulano con un file temporaneo caricato per primo.
set -euo pipefail
HERE="$(cd "$(dirname "$0")" && pwd)"
ROOT="$(cd "$HERE/../../.." && pwd)"
PORT="${1:-9444}"
MU="$(mktemp -d -t tmk-stg-mu.XXXXXX)"
cp "$HERE/tmk-conv-staging.php" "$MU/tmk-conv-staging.php"
BOX="$(cat "$ROOT/ops/convenzioni/tests/playground/mu-plugins/mailbox.local" 2>/dev/null || true)"
cat > "$MU/00-env.php" <<PHP
<?php
putenv( 'TMK_STAGING=1' ); putenv( 'TMK_STAGING_SEED=1' ); putenv( 'TMK_STAGING_USERS_PASSWORD=prova-locale-staging' );
putenv( 'TMK_TEST_MAILBOX=${BOX}' );
PHP
echo "Avvio su http://127.0.0.1:$PORT (Ctrl-C per fermare)"
exec npx --yes @wp-playground/cli@latest server --port="$PORT" --php=8.2 \
  --mount="$ROOT/wp-content/plugins/tmk-design-system:/wordpress/wp-content/plugins/tmk-design-system" \
  --mount="$MU:/wordpress/wp-content/mu-plugins"
