<?php
/**
 * Prove delle email di esito delle convenzioni (inc/conventions-mail.php), senza WordPress.
 *
 *   php ops/convenzioni/tests/test_mail.php [cartella-per-le-anteprime]
 *
 * Con la cartella indicata scrive anche anteprime-accettata.html e anteprima-rifiutata.html
 * da aprire nel browser. Nessun segreto, nessun accesso al database o alla rete.
 */
define( 'ABSPATH', __DIR__ );
date_default_timezone_set( 'UTC' );

function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ); }
function esc_attr( $s ) { return esc_html( $s ); }
// Come WordPress: esc_url() ammette solo i protocolli noti e toglie gli altri (cid: compreso).
function esc_url( $s ) {
	$s = (string) $s;
	if ( preg_match( '/^([a-z][a-z0-9+.-]*):/i', $s, $m ) && ! in_array( strtolower( $m[1] ), array( 'http', 'https', 'mailto', 'tel' ), true ) ) {
		$s = substr( $s, strlen( $m[0] ) );
	}
	return esc_html( $s );
}
function wp_date( $format, $ts = null ) {
	return ( new DateTimeImmutable( '@' . ( $ts ?? time() ) ) )->setTimezone( new DateTimeZone( 'Europe/Rome' ) )->format( $format );
}

require dirname( __DIR__, 3 ) . '/wp-content/plugins/tmk-design-system/inc/conventions-mail.php';

$failed = 0;
function check( $name, $ok ) {
	global $failed;
	echo ( $ok ? "ok   " : "FAIL " ) . $name . "\n";
	if ( ! $ok ) {
		$failed++;
	}
}

// Elenco citta'
check( 'una citta', 'Milano' === tmk_conv_mail_cities_text( array( 'Milano' ) ) );
check( 'due citta', 'Milano e Roma' === tmk_conv_mail_cities_text( array( 'Milano', 'Roma' ) ) );
check( 'tre citta', 'Milano, Roma e Bologna' === tmk_conv_mail_cities_text( array( 'Milano', 'Roma', 'Bologna' ) ) );
check( 'cinque citta (come la pagina)', 'Milano, Roma, Bologna, Reggio Calabria e Rimini' === tmk_conv_mail_cities_text( array( 'Milano', 'Roma', 'Bologna', 'Reggio Calabria', 'Rimini' ) ) );
check( 'duplicati e vuoti ignorati', 'Milano e Roma' === tmk_conv_mail_cities_text( array( 'Milano', ' ', 'Roma', 'Milano' ) ) );
check( 'nessuna citta', '' === tmk_conv_mail_cities_text( array() ) );

// Lettura delle citta' salvate da Elementor
check( 'parse "Milano, Roma"', array( 'Milano', 'Roma' ) === tmk_conv_mail_parse_cities( 'Milano, Roma' ) );
check( 'parse con citta a due parole', array( 'Reggio Calabria', 'Rimini' ) === tmk_conv_mail_parse_cities( 'Reggio Calabria, Rimini' ) );
check( 'parse JSON', array( 'Milano', 'Roma' ) === tmk_conv_mail_parse_cities( '["Milano","Roma"]' ) );
check( 'parse vuoto', array() === tmk_conv_mail_parse_cities( '' ) );

// Data
check( 'data: giovedi 1 ottobre 2026', 'giovedì 1° ottobre' === tmk_conv_mail_date_text( strtotime( '2026-10-01 10:00:00 UTC' ) ) );
check( 'data: lunedi 14 dicembre 2026', 'lunedì 14 dicembre' === tmk_conv_mail_date_text( strtotime( '2026-12-14 08:30:00 UTC' ) ) );
check( 'data: fuso Roma (23:30 UTC = giorno dopo)', 'martedì 15 dicembre' === tmk_conv_mail_date_text( strtotime( '2026-12-14 23:30:00 UTC' ) ) );

// Email di accettazione
$ts   = strtotime( '2026-12-14 08:30:00 UTC' );
$html = tmk_conv_mail_accepted_html( array( 'Milano', 'Roma' ), $ts );
check( 'accettata: solo le citta scelte', false !== strpos( $html, 'nei nostri ristoranti di Milano e Roma.' ) );
check( 'accettata: nessuna citta non scelta', ! preg_match( '/Bologna|Rimini|Reggio Calabria/', $html ) );
check( 'accettata: data di accettazione', false !== strpos( $html, 'da <strong style="font-weight:900;color:#EC6723;">lunedì 14 dicembre</strong>' ) );
check( 'accettata: niente 1 ottobre', false === strpos( $html, 'ottobre' ) );
foreach ( array( 'AVETE IL 15% DI SCONTO* DA TEMAKINHO.', 'USATELO!', 'convenzionata con Temakinho', '–15% SUL MENU ALLA CARTA*', 'badge aziendale', 'mail istituzionale', 'Forse lo sapevate già.', 'Ma un 15% merita un promemoria.', 'PRENOTA DA TEMAKINHO', 'Mr. Temakinho', 'Sono escluse le combinazioni lunch', 'Lista allergeni e decongelati', 'Instagram', 'Facebook' ) as $needle ) {
	check( 'accettata: testo "' . $needle . '"', false !== strpos( $html, $needle ) );
}
foreach ( array( 'offerta-15-logo-temakinho.png', 'offerta-15-poke-bowl-pausa-pranzo.jpg', 'offerta-15-pausa-pranzo.jpg', 'offerta-15-edamame-bowl.jpg' ) as $img ) {
	check( 'accettata: immagine ' . $img, false !== strpos( $html, $img ) );
}
check( 'accettata: link pulsante come la pagina', false !== strpos( $html, 'href="https://temakinho.com/prenota/"' ) );
check( 'accettata: una sola citta', false !== strpos( tmk_conv_mail_accepted_html( array( 'Rimini' ), $ts ), 'nei nostri ristoranti di Rimini.' ) );
$evil = tmk_conv_mail_accepted_html( array( '<script>alert(1)</script>' ), $ts );
check( 'accettata: citta con HTML viene neutralizzata', false === strpos( $evil, '<script>alert' ) );
check( 'accettata: senza citta ricade su testo generico', false !== strpos( tmk_conv_mail_accepted_html( array(), $ts ), 'nei nostri ristoranti.' ) );

// Immagini incorporate: i file esistono e, all'invio, ogni src diventa un riferimento cid:
foreach ( tmk_conv_mail_images() as $key => $file ) {
	check( 'immagine presente su disco: ' . $file, is_readable( tmk_conv_mail_image_path( $key ) ) );
}
$GLOBALS['tmk_conv_mail_inline'] = true;
$inl = tmk_conv_mail_accepted_html( array( 'Milano' ), $ts );
$inl_no = tmk_conv_mail_rejected_html();
$GLOBALS['tmk_conv_mail_inline'] = false;
check( 'accettata inline: nessuna immagine esterna', ! preg_match( '/<img[^>]+src="https?:/', $inl ) );
check( 'accettata inline: ogni immagine e un cid', 6 === preg_match_all( '/<img[^>]+src="cid:tmk-[a-z_0-9]+"/', $inl ) );
check( 'accettata inline: nessun src senza protocollo (cid tolto)', 0 === preg_match( '/<img[^>]+src="(?!cid:|https?:)/', $inl ) );
check( 'rifiutata inline: solo il logo', 1 === preg_match_all( '/src="cid:tmk-logo"/', $inl_no ) && ! preg_match( '/<img[^>]+src="https?:/', $inl_no ) );
check( 'accettata: ogni immagine ha un alt', 0 === preg_match( '/<img(?![^>]*alt=")/', $html ) );
check( 'accettata: i titoli-immagine riportano il testo nell alt', false !== strpos( $html, 'alt="AVETE IL 15% DI SCONTO* DA TEMAKINHO. USATELO!"' ) && false !== strpos( $html, 'alt="–15% SUL MENU ALLA CARTA*"' ) );

// Email di rifiuto: testo del cliente
$no = tmk_conv_mail_rejected_html();
foreach ( array( 'Ciao,', 'Grazie per il tuo interesse nelle convenzioni aziendali Temakinho!', 'Abbiamo valutato la tua richiesta, ma al momento non ci è possibile attivare una convenzione per la tua azienda.', 'Speriamo comunque di poterti accogliere presto nei nostri ristoranti e di condividere con te tutta l’energia e i sapori di Temakinho.', 'A presto,<br>Il Team Temakinho' ) as $needle ) {
	check( 'rifiutata: "' . substr( $needle, 0, 40 ) . '…"', false !== strpos( $no, $needle ) );
}
check( 'rifiutata: nessuna promozione', ! preg_match( '/15%|sconto/i', $no ) );
check( 'oggetto accettata', 'Temakinho | La tua convenzione aziendale è attiva' === tmk_conv_mail_subject( 'accepted' ) );
check( 'oggetto rifiutata (come da cliente)', 'Temakinho | La tua richiesta di convenzione aziendale' === tmk_conv_mail_subject( 'rejected' ) );

if ( ! empty( $argv[1] ) && is_dir( $argv[1] ) ) {
	file_put_contents( rtrim( $argv[1], '/' ) . '/anteprima-accettata.html', tmk_conv_mail_accepted_html( array( 'Milano', 'Roma' ), $ts ) );
	file_put_contents( rtrim( $argv[1], '/' ) . '/anteprima-rifiutata.html', $no );
	echo "Anteprime scritte in " . $argv[1] . "\n";
}
echo $failed ? "\n$failed prove fallite\n" : "\nTutte le prove superate\n";
exit( $failed ? 1 : 0 );
