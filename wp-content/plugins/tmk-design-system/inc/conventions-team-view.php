<?php
defined( 'ABSPATH' ) || exit;

// Il registro e' un documento a se' (niente tema, niente Elementor): carica da solo gli stessi token e
// componenti del sito, nello stesso ordine della catena di enqueue.php, cosi' resta la stessa famiglia.
$tmk_ds_url = trailingslashit( plugins_url( '', dirname( __DIR__ ) . '/tmk-design-system.php' ) );
$tmk_ds_ver = defined( 'TMK_DS_VERSION' ) ? TMK_DS_VERSION : '1';
$tmk_sheets = array(
	'css/tokens/fonts.css', 'css/tokens/colors.css', 'css/tokens/typography.css', 'css/tokens/spacing.css',
	'css/tokens/layout.css', 'css/tokens/elevation.css', 'css/tokens/motion.css',
	'css/base/base.css', 'css/components/cta.css', 'css/components/form.css', 'css/pages/team-registry.css',
);
$tmk_decide = tmk_conv_can_decide();
$tmk_pending = $tmk_decide ? (int) tmk_conv_decisions_pending_count() : 0;
$tmk_link_mode = ! empty( $GLOBALS['tmk_conv_link_view'] ); // consultazione dal link riservato: niente account, niente uscita
// Quante voci ha ogni stato (con gli altri filtri applicati), cosi' si vede subito che il registro non e' una riga sola.
$tmk_counts = tmk_conv_team_counts( $filters );
$tmk_logo = function_exists( 'tmk_get_logo_svg_markup' ) ? tmk_get_logo_svg_markup() : '';
?>
<!doctype html><html lang="it"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Registro convenzioni · Temakinho</title>
<link rel="preload" href="<?php echo esc_url( $tmk_ds_url . 'assets/fonts/LondrinaSolid-Black.woff2' ); ?>" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?php echo esc_url( $tmk_ds_url . 'assets/fonts/BasisGrotesqueArabicPro-Regular.woff2' ); ?>" as="font" type="font/woff2" crossorigin>
<?php foreach ( $tmk_sheets as $tmk_sheet ) : ?><link rel="stylesheet" href="<?php echo esc_url( $tmk_ds_url . $tmk_sheet . '?ver=' . rawurlencode( $tmk_ds_ver ) ); ?>">
<?php endforeach; ?>
</head><body class="tmk-team">
<a class="tmk-team-skip" href="#contenuto">Vai al contenuto</a>
<header class="tmk-team-bar"><div class="tmk-team-wrap">
	<div class="tmk-team-brand">
		<span class="tmk-team-logo"><?php
		if ( $tmk_logo ) {
			echo $tmk_logo; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG del logo, file della libreria media del sito.
		} else {
			echo '<span class="tmk-team-wordmark">Temakinho</span>'; // se il logo del sito non e' disponibile: la scritta nel carattere della voce
		}
		?></span>
		<span class="tmk-team-area">Area team</span>
	</div>
	<?php if ( ! $tmk_link_mode ) : ?><a class="tmk-cta tmk-cta--secondary tmk-cta--sm" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>">Esci</a><?php endif; ?>
</div></header>

<main id="contenuto" class="tmk-team-main"><div class="tmk-team-wrap">
<div class="tmk-team-head">
	<div class="tmk-team-head__text">
		<h1>Registro convenzioni</h1>
		<p class="tmk-team-lead"><?php echo $tmk_decide
			? 'Accetta o rifiuta le richieste arrivate dal modulo. All’azienda parte subito l’email con l’esito.'
			: 'Le aziende con la convenzione attiva. Cerca per nome o scegli la città per verificarne una.'; ?></p>
	</div>
	<?php if ( $tmk_decide ) : ?><p class="tmk-team-count"><span class="tmk-team-count__n"><?php echo esc_html( $tmk_pending ); ?></span><span class="tmk-team-count__l"><?php echo 1 === $tmk_pending ? 'richiesta in attesa di decisione' : 'richieste in attesa di decisione'; ?></span></p><?php endif; ?>
</div>

<?php $flash = tmk_conv_team_flash(); ?>
<?php if ( $flash ) : ?><p class="flash <?php echo esc_attr( $flash[0] ); ?>" role="status"><?php echo esc_html( $flash[1] ); ?></p><?php endif; ?>

<?php if ( $tmk_decide ) : $tmk_share = tmk_conv_view_link(); $tmk_esito = isset( $_GET['esito'] ) && is_string( $_GET['esito'] ) ? sanitize_key( wp_unslash( $_GET['esito'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification ?>
<details class="tmk-team-share" id="link"<?php echo 0 === strpos( $tmk_esito, 'link_' ) ? ' open' : ''; ?>>
	<summary>Link per i ristoranti, senza password</summary>
	<div class="tmk-team-share__body">
		<p>Chi ha questo link vede soltanto azienda, stato e città delle convenzioni attive e non può cambiare nulla. Mandalo ai ristoranti e chiedi di salvarlo nei preferiti. Chi lo riceve può passarlo ad altri: se finisce in mani sbagliate, rigeneralo e quello vecchio smette subito di funzionare.</p>
		<?php if ( $tmk_share ) : ?>
		<label class="tmk-form__field"><span class="tmk-form__label">Il link</span><input class="tmk-form__input" id="share-url" type="text" readonly value="<?php echo esc_attr( $tmk_share ); ?>"></label>
		<div class="tmk-team-share__actions">
			<button class="tmk-cta tmk-cta--primary tmk-cta--sm" type="button" id="share-copy">Copia il link</button>
			<form method="post" action="<?php echo esc_url( tmk_conv_team_url() ); ?>"><?php wp_nonce_field( 'tmk_team_read', '_wpnonce', false ); ?><input type="hidden" name="azione" value="link_rigenera"><button class="tmk-cta tmk-cta--secondary tmk-cta--sm" data-confirm="Creare un nuovo link? Quello attuale smette subito di funzionare e va rimandato ai ristoranti.">Rigenera</button></form>
			<form method="post" action="<?php echo esc_url( tmk_conv_team_url() ); ?>"><?php wp_nonce_field( 'tmk_team_read', '_wpnonce', false ); ?><input type="hidden" name="azione" value="link_disattiva"><button class="tmk-cta tmk-cta--secondary tmk-cta--sm" data-confirm="Disattivare il link? Chi lo ha salvato non potrà più aprirlo.">Disattiva</button></form>
		</div>
		<?php else : ?>
		<p class="tmk-team-hint">Il link non è ancora attivo: finché non lo crei, nessuno può consultare il registro senza account.</p>
		<form method="post" action="<?php echo esc_url( tmk_conv_team_url() ); ?>"><?php wp_nonce_field( 'tmk_team_read', '_wpnonce', false ); ?><input type="hidden" name="azione" value="link_crea"><button class="tmk-cta tmk-cta--primary tmk-cta--sm">Crea il link</button></form>
		<?php endif; ?>
	</div>
</details>
<?php endif; ?>
<form method="post" id="filters" class="tmk-team-filters" action="<?php echo esc_url( tmk_conv_team_url() ); ?>">
<?php wp_nonce_field( 'tmk_team_read', '_wpnonce', false ); ?>
<label class="tmk-form__field is-wide"><span class="tmk-form__label"><?php echo $tmk_decide ? 'Cerca per azienda, email o ID' : 'Cerca per azienda'; ?></span><input class="tmk-form__input" name="q" type="search" value="<?php echo esc_attr( $filters['q'] ); ?>"></label>
<?php if ( $tmk_decide ) : ?><label class="tmk-form__field"><span class="tmk-form__label">Dal</span><input class="tmk-form__input" name="dal" type="date" value="<?php echo esc_attr( $filters['dal'] ); ?>"></label>
<label class="tmk-form__field"><span class="tmk-form__label">Al</span><input class="tmk-form__input" name="al" type="date" value="<?php echo esc_attr( $filters['al'] ); ?>"></label><?php endif; ?>
<fieldset class="tmk-team-group">
	<legend class="tmk-form__label">Città <span class="tmk-team-hint">Puoi sceglierne più di una. Senza scelta le vedi tutte.</span></legend>
	<div class="tmk-team-chips">
	<?php foreach ( tmk_conv_team_cities() as $tmk_city ) : ?><label class="tmk-team-chip"><input type="checkbox" name="citta[]" value="<?php echo esc_attr( $tmk_city ); ?>"<?php checked( in_array( $tmk_city, (array) $filters['citta'], true ) ); ?>><span><?php echo esc_html( $tmk_city ); ?></span></label><?php endforeach; ?>
	</div>
</fieldset>
<?php if ( $tmk_decide ) : ?><fieldset class="tmk-team-group">
	<legend class="tmk-form__label">Stato</legend>
	<div class="tmk-team-chips">
	<?php foreach ( array( 'tutte' => 'Tutte', 'in_attesa' => 'In attesa', 'attive' => 'Attive', 'rifiutate' => 'Rifiutate', 'precedenti' => 'Precedenti al nuovo flusso' ) as $value => $label ) : ?><label class="tmk-team-chip"><input type="radio" name="stato" value="<?php echo esc_attr( $value ); ?>"<?php checked( $filters['stato'], $value ); ?>><span><?php echo esc_html( $label ); ?> <b class="tmk-team-chip__n"><?php echo esc_html( $tmk_counts[ $value ] ?? 0 ); ?></b></span></label><?php endforeach; ?>
	</div>
</fieldset><?php endif; ?>
<div class="tmk-team-filters__actions">
	<button class="tmk-cta tmk-cta--secondary tmk-team-search-btn">Cerca</button>
	<a class="tmk-team-reset" href="<?php echo esc_url( tmk_conv_team_url() ); ?>">Azzera i filtri</a>
	<button class="tmk-cta tmk-cta--secondary tmk-team-filters__export" type="submit" name="azione" value="xlsx">Scarica Excel</button>
</div>
<?php if ( $tmk_decide ) : ?><p class="tmk-team-hint tmk-team-export-note">L’Excel contiene le convenzioni attive nel foglio «Convenzioni». Le rifiutate sono nel secondo foglio, «Rifiutate».</p><?php else : ?><p class="tmk-team-hint tmk-team-export-note">L’Excel contiene azienda, stato e città delle convenzioni attive.</p><?php endif; ?>
</form>

<div id="results"><?php tmk_conv_team_table( $rows, $total, $page ); ?></div>
<p id="state" role="status">Aggiornato alle <?php echo esc_html( wp_date( 'H:i' ) ); ?>.</p>
</div></main>
<script>
(() => {
 const form = document.querySelector('#filters'), results = document.querySelector('#results'), state = document.querySelector('#state');
 let page = <?php echo (int) $page; ?>, seq = 0, ctrl = null, timer = null;
 form.classList.add('is-live'); // la ricerca parte da sola: il pulsante «Cerca» resta solo come ripiego senza JavaScript
 const stamp = () => new Date().toLocaleTimeString('it-IT',{hour:'2-digit',minute:'2-digit',timeZone:'Europe/Rome'});
 function paint(html) {
   const left = results.querySelector('.scroll')?.scrollLeft || 0;
   results.innerHTML = html;
   const table = results.querySelector('.scroll');
   if (table) table.scrollLeft = left;
   const box = results.querySelector('[data-tmk-counts]');
   if (box) {
     try {
       const counts = JSON.parse(box.dataset.tmkCounts);
       form.querySelectorAll('input[name=stato]').forEach(r => {
         const n = r.parentElement.querySelector('.tmk-team-chip__n');
         if (n && r.value in counts) n.textContent = counts[r.value];
       });
     } catch {}
     box.remove();
   }
   const nav = results.querySelector('.tmk-team-pages span');
   page = nav ? parseInt((nav.textContent.match(/Pagina (\d+)/) || [])[1], 10) || 1 : 1;
 }
 async function refresh({ reset = false, quiet = false } = {}) {
   if (reset) page = 1;
   if (quiet && (document.hidden || results.contains(document.activeElement))) return;
   const data = new FormData(form);
   data.set('azione','lista');
   data.set('pagina',page);
   if (ctrl) ctrl.abort(); // vale sempre l'ultima richiesta: scrivendo in fretta non arrivano risposte vecchie
   ctrl = new AbortController();
   const mine = ++seq;
   results.setAttribute('aria-busy','true');
   try {
     const response = await fetch(form.action,{method:'POST',body:data,cache:'no-store',redirect:'error',signal:ctrl.signal});
     if (!response.ok) throw Error();
     const html = await response.text();
     if (mine !== seq) return;
     paint(html);
     const found = results.querySelector('.tmk-team-meta')?.textContent.replace(/\s+·.*$/,'').trim();
     state.textContent = (found ? found + ' · ' : '') + 'aggiornato alle ' + stamp() + '.';
   } catch (e) {
     if (e.name !== 'AbortError') state.textContent = 'Aggiornamento sospeso. Riapri il registro per riconnetterti.';
   } finally {
     if (mine === seq) results.removeAttribute('aria-busy');
   }
 }
 // Scrivendo: aggiorna dopo una breve pausa. Scegliendo città, stato o date: subito.
 form.addEventListener('input', e => {
   if (!e.target.matches('input[type=search]')) return;
   clearTimeout(timer);
   timer = setTimeout(() => refresh({reset:true}), 250);
 });
 form.addEventListener('change', e => {
   if (e.target.matches('input[type=search]')) return;
   clearTimeout(timer);
   refresh({reset:true});
 });
 // Invio nel campo di ricerca e pulsanti «Precedente / Successiva»: restano nella pagina. L'Excel e' un vero scaricamento.
 form.addEventListener('submit', e => {
   const s = e.submitter;
   if (s && s.name === 'azione' && s.value === 'xlsx') return;
   e.preventDefault();
   page = s && s.name === 'pagina' ? parseInt(s.value,10) || 1 : 1;
   clearTimeout(timer);
   refresh();
 });
 document.querySelector('.tmk-team-reset')?.addEventListener('click', e => {
   e.preventDefault();
   form.querySelectorAll('input[type=search],input[type=date]').forEach(i => { i.value = ''; });
   form.querySelectorAll('input[type=checkbox]').forEach(i => { i.checked = false; });
   const all = form.querySelector('input[name=stato][value=tutte]');
   if (all) all.checked = true;
   clearTimeout(timer);
   refresh({reset:true});
 });
 const copy = document.querySelector('#share-copy'), url = document.querySelector('#share-url');
 if (copy && url) {
   url.addEventListener('focus', () => url.select());
   copy.addEventListener('click', async () => {
     try { await navigator.clipboard.writeText(url.value); copy.textContent = 'Copiato'; }
     catch { url.focus(); url.select(); copy.textContent = 'Selezionato: premi Cmd/Ctrl+C'; }
     setTimeout(() => { copy.textContent = 'Copia il link'; }, 2500);
   });
 }
 document.querySelectorAll('.tmk-team-share form').forEach(f => f.addEventListener('submit', e => {
   const msg = e.submitter && e.submitter.dataset.confirm;
   if (msg && !window.confirm(msg)) e.preventDefault();
 }));
 results.addEventListener('submit', e => {
   const msg = e.submitter && e.submitter.dataset.confirm;
   if (msg && !window.confirm(msg)) e.preventDefault();
 });
 setInterval(() => refresh({quiet:true}),30000);
 document.addEventListener('visibilitychange',() => refresh({quiet:true}));
})();
</script></body></html>
