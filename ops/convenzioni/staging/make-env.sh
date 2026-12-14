#!/usr/bin/env bash
# Genera il file con le variabili d'ambiente dello staging, da incollare in Dokploy (Environment).
#   ops/convenzioni/staging/make-env.sh
# Scrive .env.staging.local nella root del repository: il file e' ESCLUSO da Git (.env.*) e ha permessi
# 600. I segreti (password database, salt, password degli utenti di prova) sono casuali e NON vengono
# stampati. Restano da compilare a mano solo le credenziali SMTP di Brevo (TMK_SMTP_USER, TMK_SMTP_PASS).
# Non sovrascrive un file esistente.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/../../.." && pwd)"
OUT="$ROOT/.env.staging.local"
[ -e "$OUT" ] && { echo "Esiste gia': $OUT (non lo sovrascrivo)"; exit 1; }
rnd() { openssl rand -hex "${1:-24}"; }
BOX="$(tr -d '[:space:]' < "$ROOT/ops/convenzioni/tests/playground/mu-plugins/mailbox.local" 2>/dev/null || true)"
DOMAIN="${1:-staging.temakinho.com}"
umask 077
{
  echo "# Staging convenzioni - generato il $(date +%F). NON metterlo in Git."
  echo "MYSQL_DATABASE=wordpress"
  echo "MYSQL_USER=wordpress"
  DBP="$(rnd)"; echo "MYSQL_PASSWORD=$DBP"
  echo "MYSQL_ROOT_PASSWORD=$(rnd)"
  echo "WORDPRESS_DB_HOST=db:3306"
  echo "WORDPRESS_DB_NAME=wordpress"
  echo "WORDPRESS_DB_USER=wordpress"
  echo "WORDPRESS_DB_PASSWORD=$DBP"
  echo "WORDPRESS_TABLE_PREFIX=wp_"
  echo "WORDPRESS_DEBUG="
  echo "WORDPRESS_HOME=https://$DOMAIN"
  echo "WORDPRESS_SITEURL=https://$DOMAIN"
  for k in AUTH_KEY SECURE_AUTH_KEY LOGGED_IN_KEY NONCE_KEY AUTH_SALT SECURE_AUTH_SALT LOGGED_IN_SALT NONCE_SALT; do
    echo "WORDPRESS_$k=$(rnd 32)"
  done
  echo
  echo "# --- Staging convenzioni (vedi ops/convenzioni/staging/tmk-conv-staging.php) ---"
  echo "TMK_STAGING=1"
  echo "TMK_STAGING_SEED=1"
  echo "TMK_STAGING_USERS_PASSWORD=$(rnd 12)"
  echo "TMK_TEST_MAILBOX=$BOX"
  echo "TMK_SMTP_HOST=smtp-relay.brevo.com"
  echo "TMK_SMTP_PORT=587"
  echo "# Da compilare a mano con le credenziali SMTP di Brevo (Impostazioni > SMTP e API):"
  echo "TMK_SMTP_USER="
  echo "TMK_SMTP_PASS="
} > "$OUT"
chmod 600 "$OUT"
echo "Creato $OUT ($(grep -c '=' "$OUT") variabili). Segreti non mostrati."
