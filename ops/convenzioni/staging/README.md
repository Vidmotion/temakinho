# Staging convenzioni (Dokploy)

Branch: `staging-convenzioni` (parte da `feature/convenzioni-approvazione`). **Non va mai in `main`**:
contiene il Dockerfile e il compose con le aggiunte di staging.

È un WordPress nuovo con dati inventati: niente Elementor Pro, niente dati dei clienti. Prova il registro
(accetta/rifiuta, filtri, email di esito, Excel). **Non prova** il modulo Elementor vero né il flusso di
invio dal sito pubblico.

## Cosa fa `tmk-conv-staging.php`
Si accende solo con `TMK_STAGING=1`. Attiva il plugin, crea le tabelle `e_submissions` con le sole colonne
che il registro legge, inserisce 6 richieste finte + 1 attivazione storica, crea gli utenti `gestore` e
`lettore` (password in `TMK_STAGING_USERS_PASSWORD`), mette tutto in noindex e dirotta mittente e
destinatario delle email di esito su `TMK_TEST_MAILBOX`. L'invio passa dall'SMTP in `TMK_SMTP_*`.

## Messa in piedi
1. `ops/convenzioni/staging/make-env.sh` crea `.env.staging.local` (fuori da Git, segreti casuali).
2. Compilare `TMK_SMTP_USER` e `TMK_SMTP_PASS` (Brevo > SMTP e API). Il mittente (`TMK_TEST_MAILBOX`)
   deve essere verificato in Brevo, altrimenti l'invio viene rifiutato.
3. Dokploy: nuovo servizio Compose dal branch `staging-convenzioni`, percorso `./docker-compose.yml`,
   *Environment* = contenuto del file, *Advanced* > Isolated Deployment attivo.
4. Dominio `staging.temakinho.com`, servizio `wordpress`, porta 80, HTTPS Let's Encrypt, e record DNS A
   verso l'IP del server.
5. Aprire il sito: il programma di installazione di WordPress crea l'amministratore. Poi il registro è su
   `/area-team/convenzioni/`.

Prova locale su WordPress pulito: `ops/convenzioni/staging/try-local.sh`.
