# Stato lavori — CV riservati e convenzioni (nota di ripresa)

Nota breve per riprendere il lavoro dopo una pausa. Niente segreti, niente dati personali.
Procedure: `ops/cv-access/RUNBOOK.md`. Prove: `ops/cv-access/tests/` (staging) e
`ops/cv-access/prod-viewer-session-test.sh` (produzione, senza toccare la password dell'account).

## 14/12/2026 — 1.25.0 in lavorazione (branch `feature/convenzioni-approvazione`, non in produzione)

| Voce | Stato |
|---|---|
| Fasi fatte (solo codice, non ancora provate su staging) | A: stato e Accetta/Rifiuta nel registro (`inc/conventions-decisions.php`, tabella `tmk_conv_decisions`, ruolo «Gestione convenzioni», capability `tmk_decide_conventions`). B: email di esito (`inc/conventions-mail.php`): accettazione identica a `/offerta-15/` con data di accettazione e SOLO le città scelte nel modulo; rifiuto con il testo del cliente |
| Richieste precedenti | quelle arrivate prima dell'attivazione (opzione `tmk_conv_decisions_since`) risultano «Precedenti al nuovo flusso»: mai «in attesa», nessuna email automatica |
| Visibilità | chi consulta vede solo le convenzioni attive; richieste in attesa, rifiutate e precedenti solo a chi decide |
| Prove | `php ops/convenzioni/tests/test_mail.php [cartella]` (49 prove, anteprime HTML); sintassi controllata con `php -l`. **Mancano:** prova su staging con WordPress reale, invio reale via Brevo, oggetto dell'email di accettazione da confermare col cliente |
| Da fare | C: Excel con foglio «Rifiutate» (storico non visibile) e, se confermato Microsoft 365, collegamento automatico; D: vista di consultazione per i ristoranti; E: link nel footer (template Elementor #27, non PHP) |
| Regola | mai push su `main`: prove su staging/backup prima di ogni merge |

### 14/12/2026 — Excel generato dal codice, email con immagini incorporate, accesso breve
- **Excel** (`inc/conventions-team-xlsx.php`, `tmk_conv_team_export_sheets()`): il pulsante «Scarica Excel» del registro genera il file al momento. Foglio **Convenzioni** = attive, stesse colonne e ordine del registro. Per chi decide c'è anche il secondo foglio **Rifiutate**, *visibile* (confermato dal cliente il 14/12/2026: non nascosto). Chi consulta riceve un file senza quel foglio: non esiste nel file. Ricerca, date e città dei filtri valgono su entrambi i fogli. Valori sempre testo (mai formule), nomi foglio ripuliti.
- **Indirizzo breve**: `/area-team/` porta al registro (login se serve). Dopo il login i due ruoli del registro arrivano già lì.
- **Email di esito**: logo, foto e titoli sono allegati al messaggio (`cid:`), i titoli sono PNG in Londrina (`assets/mail/`). ⚠ L'indirizzo `cid:` va stampato con `esc_attr()`, mai `esc_url()` (WordPress toglie il protocollo `cid:`).
- Prove: `test_mail.php` 59/59 (il suo `esc_url` simula WordPress); suite Playground completa; file scaricato da staging aperto e controllato (due fogli, secondo nascosto). Staging `staging.temakinho.com`: branch `staging-convenzioni`, deploy manuale su Dokploy, dati finti.
- **Voce nel footer** (`inc/footer-convention-link.php`): «Vuoi convenzionare la tua azienda con noi?» → `/convenzioni-aziendali/`. Il footer Elementor (#27) sta nel database, quindi la voce è generata dal plugin (filtro `elementor/widget/render_content` sul widget `tmkft050l`, colonna «Il mondo TMK»), come ultima voce dell'elenco: stessa struttura delle altre, quindi stesso carattere, colore e allineamento, nessuno stile proprio (la prima versione, un pulsante con bordo, è stata scartata: non seguiva niente). Il codice svuota una volta la cache degli elementi di Elementor, perché il footer in cache salterebbe il filtro. Spegnerla: `add_filter( 'tmk_footer_convention_link', '__return_false' )`. Prova: `ops/convenzioni/tests/footer/run.sh`. Se nel template #27 cambia l'id `tmkft050l`, la voce non esce (nessun errore).
- **Ricerca dal vivo** (14/12/2026): nessun «Cerca» da premere. Scrivendo nel campo l'elenco si aggiorna dopo 250 ms; scegliendo città, stato o date subito; «Precedente/Successiva», «Azzera i filtri» e i numeri accanto agli stati restano nella pagina (fetch `azione=lista`, vale solo l'ultima richiesta). L'Excel resta un vero scaricamento. Senza JavaScript il pulsante «Cerca» torna visibile.
- **Registro a schermo (chi decide)**: si apre su «Tutte» e ogni filtro di stato mostra il suo numero (In attesa, Attive, Rifiutate, Precedenti). Sette colonne di uso quotidiano + Azioni; settore, sito, origine, ID, privacy ecc. sono in «Altri dati» sotto il nome dell'azienda (l'Excel le ha tutte). Nessuno scorrimento laterale da 1100 px in su.
- **Consultazione senza password** (richiesta del 14/12/2026): chi decide crea dal registro il riquadro «Link per i ristoranti, senza password» → indirizzo `/area-team/consultazione/{codice}/` (codice casuale di 40 caratteri, opzione `tmk_conv_view_token`, spento finché nessuno lo crea). Da lì si vedono soltanto azienda, stato e città delle convenzioni attive: niente email, date, ID, azioni, né ricerca per email. Anche l'Excel scaricato dal link ha solo quelle tre colonne. Codice sbagliato o link spento = 404. «Rigenera» invalida subito il vecchio link, «Disattiva» lo spegne. Chi ha un account di sola lettura (`tmk_conv_reader`) vede le stesse tre colonne. Sullo staging con dati veri la guardia lascia passare solo questo percorso agli anonimi.
- **Ancora da fare**: prova con modulo Elementor vero; conferme del cliente (chi decide, città o ristoranti, visibilità delle richieste in attesa).

## 22/10/2026 pomeriggio — 1.23.0 / 1.23.1 (convenzioni, email, registro, Brevo)

| Voce | Stato |
|---|---|
| Codice | 1.23.0: PR #3, merge `0b91d96` (deploy 15:09 UTC). 1.23.1: registro manuale silenzioso (nessuna coda e nessun avviso finché non è configurato) |
| Prove staging | 1.23.1: 87/87 sul commit `7e7114c`; 1.23.0: 84/84 sul commit `b27d331`, da zero (backup `20261022T143813Z-pre-convenzioni` → 1.22.0 → 1.23.0); browser reale desktop 1440 + iPhone 13: 14/14 |
| Backup | `20261022T143813Z-pre-convenzioni` (cifrato age, copia sul Mac, decifratura verificata) |
| Login → Brevo | `inc/brevo-login-tracking.php`: tolta l'identificazione (email + username) al login e l'email degli utenti collegati nello script di tracciamento; file del plugin Brevo non modificati |
| Convenzioni — codice | ID richiesta generato dal server; Submission ID e link diretto `e-form-submissions#/<ID>` nel riepilogo; mittente `info@temakinho.it` solo per le due email del modulo (le altre email restano `info@temakinho.com`); limiti anti-abuso (3/24 h per indirizzo, 10/h per IP, 50/h in tutto) |
| Convenzioni — notifiche | script `ops/convenzioni/attiva-notifiche.php` pronto (interno e mittente `info@temakinho.it`, Reply-To conferma `info@temakinho.it`, Reply-To interno = email del referente). **Non attivate in produzione**: Brevo rifiuta il mittente `info@temakinho.it` finché il dominio `.it` non è autenticato (prova del 22/10: «sender … is not valid»). Dominio aggiunto in Brevo; mancano i 4 record DNS su register.it |
| Pagina 21226 | **pubblicata** il 22/10 alle 13:56 UTC da un amministratore dall'editor; Carlo ha deciso di lasciarla online. Testo privacy non ancora approvato |
| Privacy | testo v1.0 da approvare: `Privacy_convenzioni_testo_da_approvare_v1.0.md` (cartella outputs Codex) |
| Registro automatico | `inc/conventions-registry.php`: coda `wp_tmk_conv_sync` (chiave Submission ID), invio asincrono, tentativi crescenti, recupero orario, nessun duplicato, Stato/Note mai toccati; driver Microsoft Graph (Excel Online, tabella `tblRichieste`) provato con Graph simulato. **Non configurato: per scelta di Carlo il registro resta manuale per ora.** Nessuna coda finché non si configura; alla configurazione il primo passaggio recupera tutto l'archivio senza duplicati (`wp tmk-conv-registry configure|test|run|status|retry`) |
| Pulizia | rimossi allegati 21236/21237/21250, candidature di prova 21238/21251, 14 invii di prova del modulo convenzioni (script `ops/convenzioni/pulizia-dati-prova.php`, elenco chiuso di ID); nessun contatto Brevo creato dalle prove |
| Chiave Brevo esposta | identificata (impronta `cf585de0…`, chiave API v3 usata da WP Mail SMTP e plugin Brevo, copiata anche nel sito Local e nei dump locali); nessun altro progetto del server la usa. Sostituzione da fare dall'interfaccia Brevo (l'API non crea né revoca chiavi) |

## 22/10/2026 mattina — 1.22.0 rilasciato

| Voce | Stato |
|---|---|
| Codice in produzione | `main` @ merge `16c9b11` (contenuto = `86f555d`), PR #1, plugin **1.22.0** |
| Deploy | Dokploy automatico 12:28 UTC; webroot anonima riusata; volume `temakinho_private` creato e montato; sentinella presente |
| Prove staging | 324/324 sul commit `86f555d`, da zero (ripristino backup → 1.21.3 → 1.22.0 → rollback → 1.22.0) |
| Migrazione CV | 10 CV + 40 anteprime copiati e verificati (manifesti in `/var/www/tmk-private/manifest/`), riferimenti aggiornati, poi 50 copie pubbliche rimosse; 50 vecchi URL → 404 |
| Nuovi CV | vanno direttamente nell'archivio riservato, senza anteprime |
| Account | `consultazione-cv` / info@temakinho.com, ruolo `tmk_cv_viewer`, Basic Auth dedicata. Password WordPress: la imposta l'amministratore |
| Registro | rev. 2 manuale (chiave Submission ID, 2000 righe, controlli espliciti), 60/60 prove con LibreOffice |

## Aperti (fuori da questi rilasci)

- Modulo Contattaci in produzione: campi senza ID, nessun invio mai salvato.
- Limite upload PHP 2 MB contro i 5 MB dichiarati dal form candidature.
- Repository GitHub pubblico (DEPLOYMENT.md lo dava per privato).
- Export CSV di Elementor: le virgolette dentro un valore arrivano come `\"` nel registro (solo LibreOffice provato; Excel non disponibile).

### 14/12/2026 — grafica del registro allineata al sito
- Il registro (`/area-team/convenzioni/`) usa ora gli stessi token e componenti del sito: `css/tokens/*`, `css/base/base.css`, `components/cta.css`, `components/form.css` più il nuovo `css/pages/team-registry.css`. Nessun colore, font o raggio scritto a mano.
- Testata col logo del sito (se la libreria media non lo trova, mostra la scritta Temakinho in Londrina), titolo in Londrina 900, numero delle richieste in attesa in evidenza, filtri in un pannello, etichette di stato con testo e puntino.
- Tabella: l'azienda è la prima colonna, le azioni chiudono la riga e restano visibili anche scorrendo di lato. Sotto i 760px ogni riga è una scheda.
- Verificato: contrasti ≥ 4,5:1 su tutti i testi (etichette di stato ≥ 6,8:1), focus da tastiera, salto al contenuto, nessuno scorrimento orizzontale a 375/768/1440; test mail 49/49 e Playground superati.
- Non verificato: il logo vero del sito (nel sito di prova manca l'allegato) e Elementor/MySQL reali.

### 14/12/2026 — filtri a scelta e casella di prova
- Filtri del registro: le città sono caselle a scelta multipla (Milano, Roma, Bologna, Rimini, Reggio Calabria; più città = una o l'altra) e lo stato è una scelta a pulsanti. Le caselle selezionate sono scure con la spunta: l'arancio resta riservato ad Accetta. Il filtro accetta solo città note.
- Nuovo punto di aggancio `tmk_conv_outcome_recipient` (1.25.0): permette di dirottare le email di esito su una casella di prova. Il mittente si cambia già con `tmk_conv_sender_email`.
- Prove locali: se esiste `ops/convenzioni/tests/playground/mu-plugins/mailbox.local` (una riga con un indirizzo, ignorato da Git perché il repository è pubblico) le email di esito partono e arrivano a quell'indirizzo. Non è un invio reale: in locale le email sono catturate e si leggono su `/?tmk_test=mails`. Per una consegna vera serve un invio configurato (SMTP/Brevo) su staging e un mittente verificato in Brevo.
