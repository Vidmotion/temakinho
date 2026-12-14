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
	<a class="tmk-cta tmk-cta--secondary tmk-cta--sm" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>">Esci</a>
</div></header>

<main id="contenuto" class="tmk-team-main"><div class="tmk-team-wrap">
<div class="tmk-team-head">
	<div class="tmk-team-head__text">
		<h1>Registro convenzioni</h1>
		<p class="tmk-team-lead"><?php echo $tmk_decide
			? 'Accetta o rifiuta le richieste arrivate dal modulo. All’azienda parte subito l’email con l’esito.'
			: 'Le aziende con la convenzione attiva. Cerca per nome, città o data per verificarne una.'; ?></p>
	</div>
	<?php if ( $tmk_decide ) : ?><p class="tmk-team-count"><span class="tmk-team-count__n"><?php echo esc_html( $tmk_pending ); ?></span><span class="tmk-team-count__l"><?php echo 1 === $tmk_pending ? 'richiesta in attesa di decisione' : 'richieste in attesa di decisione'; ?></span></p><?php endif; ?>
</div>

<?php $flash = tmk_conv_team_flash(); ?>
<?php if ( $flash ) : ?><p class="flash <?php echo esc_attr( $flash[0] ); ?>" role="status"><?php echo esc_html( $flash[1] ); ?></p><?php endif; ?>

<form method="post" id="filters" class="tmk-team-filters" action="<?php echo esc_url( tmk_conv_team_url() ); ?>">
<?php wp_nonce_field( 'tmk_team_read', '_wpnonce', false ); ?>
<label class="tmk-form__field is-wide"><span class="tmk-form__label">Cerca per azienda, email o ID</span><input class="tmk-form__input" name="q" type="search" value="<?php echo esc_attr( $filters['q'] ); ?>"></label>
<label class="tmk-form__field"><span class="tmk-form__label">Dal</span><input class="tmk-form__input" name="dal" type="date" value="<?php echo esc_attr( $filters['dal'] ); ?>"></label>
<label class="tmk-form__field"><span class="tmk-form__label">Al</span><input class="tmk-form__input" name="al" type="date" value="<?php echo esc_attr( $filters['al'] ); ?>"></label>
<fieldset class="tmk-team-group">
	<legend class="tmk-form__label">Città <span class="tmk-team-hint">Puoi sceglierne più di una. Senza scelta le vedi tutte.</span></legend>
	<div class="tmk-team-chips">
	<?php foreach ( tmk_conv_team_cities() as $tmk_city ) : ?><label class="tmk-team-chip"><input type="checkbox" name="citta[]" value="<?php echo esc_attr( $tmk_city ); ?>"<?php checked( in_array( $tmk_city, (array) $filters['citta'], true ) ); ?>><span><?php echo esc_html( $tmk_city ); ?></span></label><?php endforeach; ?>
	</div>
</fieldset>
<?php if ( $tmk_decide ) : ?><fieldset class="tmk-team-group">
	<legend class="tmk-form__label">Stato</legend>
	<div class="tmk-team-chips">
	<?php foreach ( array( 'in_attesa' => 'In attesa', 'attive' => 'Attive', 'rifiutate' => 'Rifiutate', 'precedenti' => 'Precedenti al nuovo flusso', 'tutte' => 'Tutte' ) as $value => $label ) : ?><label class="tmk-team-chip"><input type="radio" name="stato" value="<?php echo esc_attr( $value ); ?>"<?php checked( $filters['stato'], $value ); ?>><span><?php echo esc_html( $label ); ?></span></label><?php endforeach; ?>
	</div>
</fieldset><?php endif; ?>
<div class="tmk-team-filters__actions">
	<button class="tmk-cta tmk-cta--secondary">Cerca</button>
	<a class="tmk-team-reset" href="<?php echo esc_url( tmk_conv_team_url() ); ?>">Azzera i filtri</a>
	<button class="tmk-cta tmk-cta--secondary tmk-team-filters__export" type="submit" name="azione" value="xlsx">Scarica Excel</button>
</div>
<?php if ( $tmk_decide ) : ?><p class="tmk-team-hint tmk-team-export-note">L’Excel contiene le convenzioni attive nel foglio «Convenzioni». Lo storico delle rifiutate è nel foglio nascosto «Rifiutate» (in Excel: tasto destro su una scheda, «Scopri»).</p><?php endif; ?>
</form>

<div id="results"><?php tmk_conv_team_table( $rows, $total, $page ); ?></div>
<p id="state" role="status">Aggiornato alle <?php echo esc_html( wp_date( 'H:i' ) ); ?>.</p>
</div></main>
<script>
(() => {
 const form = document.querySelector('#filters'), results = document.querySelector('#results'), state = document.querySelector('#state');
 const applied = new FormData(form);
 applied.set('pagina',<?php echo (int) $page; ?>);
 applied.set('azione','lista');
 let pending = false;
 async function refresh() {
   if (pending || document.hidden || results.contains(document.activeElement)) return;
   pending = true;
   try {
     const response = await fetch(form.action,{method:'POST',body:applied,cache:'no-store',redirect:'error'});
     if (!response.ok) throw Error();
     const html = await response.text();
     if (!results.contains(document.activeElement)) {
       const left = results.querySelector('.scroll')?.scrollLeft || 0;
       results.innerHTML = html;
       const table = results.querySelector('.scroll');
       if (table) table.scrollLeft = left;
     }
     state.textContent = 'Aggiornato alle ' + new Date().toLocaleTimeString('it-IT',{hour:'2-digit',minute:'2-digit',timeZone:'Europe/Rome'}) + '.';
   } catch { state.textContent = 'Aggiornamento sospeso. Riapri il registro per riconnetterti.'; }
   finally { pending = false; }
 }
 results.addEventListener('submit', e => {
   const msg = e.submitter && e.submitter.dataset.confirm;
   if (msg && !window.confirm(msg)) e.preventDefault();
 });
 setInterval(refresh,30000);
 document.addEventListener('visibilitychange',refresh);
})();
</script></body></html>
