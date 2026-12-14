# Convenzioni aziendali — come funziona

Guida per chi usa il registro delle convenzioni: chi decide, chi consulta e chi lo mette online.
Non contiene password né indirizzi riservati: quelli si ricevono a parte.

---

## 1. In breve

1. Un'azienda compila il modulo «Convenzioni aziendali» sul sito (si arriva dal link **«Vuoi convenzionare la tua azienda con noi?»** nel footer, colonna «Il mondo TMK»).
2. La richiesta compare nel **registro** (`/area-team/convenzioni/`) come **In attesa**.
3. Chi ha il permesso di decidere preme **Accetta** o **Rifiuta**.
4. All'azienda parte **subito** l'email di esito. Non c'è altro da fare a mano.
5. Le convenzioni accettate restano nel registro come **Attive**. I ristoranti le consultano con un **link riservato**, senza password.

Nel registro non c'è nessun file Excel da scaricare: l'elenco è sempre quello che si vede a schermo, aggiornato al momento.

---

## 2. Chi può fare cosa

| | Decide (accetta / rifiuta) | Consulta con account | Consulta con il link riservato |
|---|---|---|---|
| Come entra | Con utente e password | Con utente e password | Aprendo il link, **senza password** |
| Vede le richieste in attesa | Sì | No | No |
| Vede rifiutate e precedenti | Sì | No | No |
| Vede le convenzioni attive | Sì | Sì | Sì |
| Colonne che vede | Tutte | Azienda, stato, città | Azienda, stato, città |
| Vede email, date, dipendenti, ID | Sì | **No** | **No** |
| Può accettare / rifiutare | Sì | No | No |
| Può creare o spegnere il link | Sì | No | No |

Chi deve decidere: **soltanto l'account di `info@temakinho.com`** (concordato con il cliente). Gli amministratori del sito tecnicamente possono, ma non devono usarlo per questo.

---

## 3. Per chi decide

### Entrare

1. Vai su `temakinho.com/area-team/convenzioni/` (anche `temakinho.com/area-team/` porta qui).
2. Se non sei già dentro, ti chiede utente e password del sito.
3. Dopo il login arrivi direttamente nel registro.

### Cosa si vede

- In alto: quante richieste sono **in attesa di decisione**.
- Il riquadro **«Link per i ristoranti, senza password»** (vedi sezione 5).
- I filtri: ricerca, città, stato. La ricerca funziona **mentre scrivi**, non c'è un pulsante da premere. Puoi cercare per nome azienda, email o ID.
- L'elenco si apre su **Tutte**. I pulsanti di stato mostrano quante voci ci sono: **In attesa**, **Attive**, **Rifiutate**, **Precedenti al nuovo flusso**.
- La tabella ha le colonne di tutti i giorni (azienda, stato, città, date, email, dipendenti) e le azioni. Settore, sito web, origine, ID e consenso privacy sono sotto il nome dell'azienda, in **«Altri dati»**.
- Su schermi piccoli ogni riga diventa una scheda.
- La pagina si aggiorna da sola ogni 30 secondi: una richiesta nuova compare senza ricaricare.

### Accettare una richiesta

1. Filtra su **In attesa**.
2. Controlla azienda, città scelte e dipendenti. Se serve, apri «Altri dati».
3. Premi **Accetta** e conferma nella finestra.
4. All'azienda parte subito l'email **«Temakinho | La tua convenzione aziendale è attiva»**, uguale alla pagina `/offerta-15/`, con la **data di accettazione** e **solo le città scelte nel modulo**.
5. La riga passa a **Attiva** e compare nell'elenco di chi consulta.

### Rifiutare una richiesta

1. Premi **Rifiuta** e conferma.
2. All'azienda parte subito l'email **«Temakinho | La tua richiesta di convenzione aziendale»** con il testo concordato: ringraziamento, nessuna convenzione attivabile al momento, augurio di rivedersi nei ristoranti.
3. La riga passa a **Rifiutata**. Resta visibile nel registro (filtro **Rifiutate**), ma chi consulta non la vede mai.

### Cose da sapere prima di premere

- **La decisione è definitiva.** Non c'è «annulla»: dopo il clic la richiesta non torna in attesa e non si può passare da rifiutata ad accettata dal registro.
- **Un solo clic, una sola email.** Se due persone premono insieme o si fa doppio clic, la seconda azione viene fermata («Questa richiesta era già stata decisa»): all'azienda non arrivano due email.
- **Se l'email non parte** compare un avviso giallo e sulla riga il pulsante **Reinvia email**. La decisione resta presa: si rimanda solo il messaggio.
- Le richieste arrivate **prima** dell'attivazione del nuovo flusso sono **«Precedenti al nuovo flusso»**: non sono mai «in attesa» e non partono email automatiche. Possono comunque essere accettate o rifiutate a mano dal registro, se serve.
- Le voci dello **storico** (le convenzioni già attive prima del nuovo sistema) sono **Attive** e non hanno pulsanti: sono importate dal vecchio elenco e non vanno decise.

---

## 4. Per chi consulta con un account (utente e password)

1. Entra da `temakinho.com/area-team/convenzioni/` con utente e password ricevuti.
2. Vede solo le **convenzioni attive**, con tre colonne: **azienda, stato, città**.
3. Può cercare per **nome dell'azienda** e scegliere una o più città.
4. Non vede email, date, dipendenti né richieste in attesa o rifiutate, e non ha pulsanti per cambiare nulla.

---

## 5. Il link riservato per i ristoranti (consultazione senza password)

Pensato per i ristoranti: chi deve solo controllare se un'azienda ha la convenzione non ha bisogno di un account.

### Come funziona

- È un indirizzo **unico e segreto** che termina con una lunga sequenza casuale di lettere e numeri, per esempio `…/area-team/consultazione/<codice lungo>/`.
- **Chi ha il link entra; chi non lo ha no.** Non c'è login: il codice nel link è la chiave. Un indirizzo sbagliato o senza codice mostra la pagina «non trovata».
- Il codice non si può indovinare: è casuale e lungo 40 caratteri.
- Il link **non è nei menu del sito**, non è indicizzato da Google e le pagine non vengono salvate in cache.

### Cosa si vede dal link

- Solo le **convenzioni attive**, con **azienda, stato e città**.
- Si può cercare per nome azienda e filtrare per città.
- **Non** si vede: email, date, numero di dipendenti, ID, richieste in attesa, rifiutate, precedenti. **Non** ci sono pulsanti per accettare, rifiutare o cambiare qualcosa, e nemmeno dopo aver fatto login come amministratore: dal link la pagina è sempre di sola lettura.

### ⚠ Attenzione: sono i dati reali dei clienti

Sul sito online **i dati sono quelli veri** delle aziende convenzionate. Per questo:

- **Il link è una password.** Chi lo riceve vede l'elenco vero delle aziende convenzionate. Mandalo solo ai ristoranti, per email o messaggio interno.
- **Non pubblicarlo** su pagine del sito, social, gruppi aperti, volantini o documenti condivisi con persone esterne.
- **Non ci sono altri accessi senza password.** Chi apre il sito o il registro senza link e senza account non vede nessun dato dei clienti.
- Se il link finisce a chi non deve averlo, **rigeneralo subito** (vedi sotto): il vecchio smette di funzionare in quel momento.

### Gestire il link (solo chi decide)

Nel registro, riquadro **«Link per i ristoranti, senza password»**:

| Azione | Cosa fa |
|---|---|
| **Crea il link** | Prima volta: genera il codice e mostra l'indirizzo. Finché nessuno lo crea, il link **non esiste**. |
| **Copia il link** | Copia l'indirizzo negli appunti, pronto da incollare in un messaggio. |
| **Rigenera** | Crea un nuovo codice. **Il vecchio non funziona più**: tutti i ristoranti devono ricevere il nuovo. Si usa se il link è stato condiviso per errore o ogni tanto per sicurezza. |
| **Disattiva** | Spegne il link. Chi lo aveva salvato non riesce più ad aprirlo. Per riattivarlo basta crearne uno nuovo. |

Per i ristoranti: salvare il link tra i **preferiti** del browser (telefono o computer) e riaprirlo da lì, così non va cercato ogni volta.

---

## 6. Per chi mette online (prima del lancio)

Controlli tecnici, da fare in quest'ordine. **Nulla va online senza conferma esplicita.**

1. **Backup del database** di produzione prima di qualsiasi cambio, con copia di sicurezza fuori dal server.
2. **Merge sul ramo di produzione** solo dopo via libera: il deploy parte da solo e il plugin si aggiorna.
3. **Account**:
   - creare l'utente per `info@temakinho.com` con ruolo **«Gestione convenzioni»**;
   - eventuali utenti di consultazione con ruolo **«Consultazione convenzioni»**;
   - nessun account di prova rimasto sul sito.
4. **Invio delle email di esito**: in produzione serve un invio vero configurato (SMTP o Brevo) con un mittente autorizzato. **Senza non parte nessuna email di esito** e le azioni segnalano «email non inviata». Prova obbligatoria con un indirizzo interno prima del lancio.
5. **Testi da confermare con il cliente**: oggetto dell'email di accettazione, testo privacy del modulo.
6. **Prova completa su produzione** con una richiesta di prova: invio dal modulo vero, comparsa in «In attesa», accettazione, arrivo dell'email (Gmail e Apple Mail), poi pulizia della richiesta di prova.
7. **Creare il link riservato** dal registro (non esiste finché qualcuno non lo crea) e inviarlo ai ristoranti.
8. **Footer**: verificare la voce «Vuoi convenzionare la tua azienda con noi?» e che porti al modulo.
9. Le richieste del modulo restano sempre salvate in Elementor (menu «Invii»): il registro le legge ma non le modifica, quindi niente va perso se qualcosa non risponde.

### Dove si trova ogni cosa

| Cosa | Dove |
|---|---|
| Registro | `/area-team/convenzioni/` |
| Link riservato | `/area-team/consultazione/<codice>/` |
| Modulo per le aziende | `/convenzioni-aziendali/` |
| Offerta (modello dell'email di accettazione) | `/offerta-15/` |
| Richieste originali | Elementor → Invii |
| Codice | plugin `tmk-design-system`, file `inc/conventions-*.php` |

---

## 7. Problemi frequenti

| Problema | Cosa fare |
|---|---|
| «Convenzione accettata, ma l'email non risulta inviata» | Premi **Reinvia email** sulla riga. Se fallisce di nuovo, avvisa chi gestisce il sito: l'invio email va controllato. |
| «Questa richiesta era già stata decisa» | Un'altra persona (o un doppio clic) l'ha già gestita. Non serve fare altro: l'email è partita una volta sola. |
| Il registro non mostra una richiesta appena inviata | Aspetta 30 secondi (si aggiorna da sola) o ricarica. Controlla anche il filtro di stato: **Tutte** le mostra sempre. |
| Un ristorante dice che il link non funziona | Probabile che il link sia stato rigenerato o disattivato: manda quello attuale (**Copia il link** nel registro). |
| Il link è finito a una persona sbagliata | **Rigenera** il link e mandalo di nuovo ai soli ristoranti. |
| Sessione scaduta | Riapri il registro e rifai l'azione. |
