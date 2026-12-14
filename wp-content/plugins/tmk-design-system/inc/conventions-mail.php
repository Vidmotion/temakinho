<?php
/**
 * Convenzioni aziendali — email di esito (1.25.0).
 *
 * - Accettazione: riproduce la pagina /offerta-15/ (logo, foto, titoli, pulsante) con due sole
 *   differenze dinamiche: la data di partenza e' il giorno in cui TMK accetta, e l'elenco dei
 *   ristoranti riporta SOLO le citta' scelte dall'azienda nel modulo.
 * - Rifiuto: il testo concordato con il cliente, nello stesso involucro grafico (logo + piede).
 *
 * Funzioni pure (nessun accesso al database): HTML a tabelle e stili in linea per i client di posta;
 * il carattere Londrina Solid e' caricato dove il client supporta i font web, altrimenti si ricade su
 * Arial Narrow / Arial come nella pagina. Le immagini sono quelle gia' pubblicate nella libreria
 * media del sito (URL assoluti).
 *
 * @package TMK_Design_System
 */

defined( 'ABSPATH' ) || exit;

/** Contenuti della pagina /offerta-15/ riusati nell'email (URL assoluti e invariati). */
function tmk_conv_mail_assets() {
	$uploads = 'https://temakinho.com/wp-content/uploads/2026/10/';
	return array(
		'logo'   => $uploads . 'offerta-15-logo-temakinho.png',
		'hero'   => $uploads . 'offerta-15-poke-bowl-pausa-pranzo.jpg',
		'duo_1'  => $uploads . 'offerta-15-pausa-pranzo.jpg',
		'duo_2'  => $uploads . 'offerta-15-edamame-bowl.jpg',
		'font_r' => 'https://temakinho.com/wp-content/plugins/tmk-design-system/assets/fonts/LondrinaSolid-Regular.woff2',
		'font_b' => 'https://temakinho.com/wp-content/plugins/tmk-design-system/assets/fonts/LondrinaSolid-Black.woff2',
		// Stesso link del pulsante della pagina /offerta-15/ (copiato, non modificato).
		'cta'    => 'https://temakinho.com/prenota/',
	);
}

/** "Milano, Roma e Bologna": solo le citta' indicate, senza duplicati e senza voci vuote. */
function tmk_conv_mail_cities_text( $cities ) {
	$cities = array_values( array_unique( array_filter( array_map( 'trim', array_map( 'strval', (array) $cities ) ), 'strlen' ) ) );
	$n      = count( $cities );
	if ( 0 === $n ) {
		return '';
	}
	if ( 1 === $n ) {
		return $cities[0];
	}
	return implode( ', ', array_slice( $cities, 0, -1 ) ) . ' e ' . $cities[ $n - 1 ];
}

/** Citta' come salvate da Elementor ("Milano, Roma"; accetta anche un elenco JSON o una riga per voce). */
function tmk_conv_mail_parse_cities( $stored ) {
	if ( is_array( $stored ) ) {
		return array_values( array_filter( array_map( 'trim', array_map( 'strval', $stored ) ), 'strlen' ) );
	}
	$stored = trim( (string) $stored );
	if ( '' === $stored ) {
		return array();
	}
	if ( '[' === $stored[0] ) {
		$json = json_decode( $stored, true );
		if ( is_array( $json ) ) {
			return tmk_conv_mail_parse_cities( $json );
		}
	}
	return array_values( array_filter( array_map( 'trim', preg_split( '/[,\r\n]+/', $stored ) ), 'strlen' ) );
}

/** "giovedì 1° ottobre": giorno della settimana, giorno (1° per il primo) e mese, sempre in italiano. */
function tmk_conv_mail_date_text( $timestamp ) {
	$days   = array( 'domenica', 'lunedì', 'martedì', 'mercoledì', 'giovedì', 'venerdì', 'sabato' );
	$months = array( 1 => 'gennaio', 'febbraio', 'marzo', 'aprile', 'maggio', 'giugno', 'luglio', 'agosto', 'settembre', 'ottobre', 'novembre', 'dicembre' );
	$w      = (int) wp_date( 'w', $timestamp );
	$j      = (int) wp_date( 'j', $timestamp );
	$n      = (int) wp_date( 'n', $timestamp );
	return $days[ $w ] . ' ' . ( 1 === $j ? '1°' : (string) $j ) . ' ' . $months[ $n ];
}

function tmk_conv_mail_subject( $status ) {
	return 'accepted' === $status
		? 'Temakinho | La tua convenzione aziendale è attiva'
		: 'Temakinho | La tua richiesta di convenzione aziendale';
}

/** Stile comune dei testi: stesso carattere e stessi colori della pagina. */
function tmk_conv_mail_font() {
	return "font-family:'Londrina Solid','Arial Narrow',Arial,Helvetica,sans-serif;";
}

/** Involucro comune: <head> con font e regole mobile, logo in alto, piede con link e social. */
function tmk_conv_mail_shell( $title, $inner_html ) {
	$a    = tmk_conv_mail_assets();
	$font = tmk_conv_mail_font();
	$year = wp_date( 'Y' );
	ob_start();
	?>
<!DOCTYPE html>
<html lang="it">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="x-apple-disable-message-reformatting">
<title><?php echo esc_html( $title ); ?></title>
<style>
@font-face{font-family:'Londrina Solid';font-weight:400;font-style:normal;src:url('<?php echo esc_url( $a['font_r'] ); ?>') format('woff2');}
@font-face{font-family:'Londrina Solid';font-weight:900;font-style:normal;src:url('<?php echo esc_url( $a['font_b'] ); ?>') format('woff2');}
body{margin:0;padding:0;background:#ffffff;}
img{border:0;outline:none;text-decoration:none;}
a{color:#EC6723;}
@media (max-width:620px){
  .tmk-wrap{padding:0 18px !important;}
  .tmk-h1{font-size:22px !important;line-height:24px !important;}
  .tmk-text{font-size:18px !important;line-height:22px !important;}
  .tmk-big{font-size:22px !important;line-height:24px !important;}
  .tmk-duo{display:block !important;width:100% !important;padding:0 0 14px 0 !important;}
}
</style>
</head>
<body style="margin:0;padding:0;background:#ffffff;">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background:#ffffff;"><tr><td align="center" style="padding:18px 0 34px;">
<table role="presentation" width="600" cellspacing="0" cellpadding="0" border="0" style="width:100%;max-width:600px;"><tr><td class="tmk-wrap" style="padding:0 15px;<?php echo esc_attr( $font ); ?>color:#111111;">

<div style="text-align:center;margin:6px 0 14px;"><img src="<?php echo esc_url( $a['logo'] ); ?>" width="450" height="199" alt="Temakinho" style="display:inline-block;width:450px;max-width:100%;height:auto;"></div>

<?php echo $inner_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- gia' composto con funzioni di escape ?>

<div style="height:1px;line-height:1px;font-size:1px;background:#E5E5E5;margin:0 0 22px;">&nbsp;</div>

<div style="text-align:center;">
<p style="<?php echo esc_attr( $font ); ?>font-size:18px;line-height:22px;font-weight:900;color:#111111;margin:0 0 10px;">© <?php echo esc_html( $year ); ?> Temakinho</p>
<p style="font-family:Arial,Helvetica,sans-serif;font-size:12px;line-height:20px;margin:0 0 8px;"><a href="https://temakinho.com/pages/privacy-policy" style="color:#EC6723;text-decoration:underline;">Privacy Policy</a><br><a href="https://temakinho.com/allergeni/" style="color:#EC6723;text-decoration:underline;">Lista allergeni e decongelati</a></p>
<p style="font-family:Arial,Helvetica,sans-serif;font-size:12px;line-height:20px;margin:0;"><a href="https://www.instagram.com/temakinho/" style="color:#111111;text-decoration:underline;margin:0 7px;">Instagram</a><a href="https://www.facebook.com/Temakinho/" style="color:#111111;text-decoration:underline;margin:0 7px;">Facebook</a></p>
</div>

</td></tr></table>
</td></tr></table>
</body>
</html>
	<?php
	return (string) ob_get_clean();
}

/**
 * Email di accettazione: stesso testo, foto e grafica di /offerta-15/.
 *
 * @param string[] $cities    Citta' scelte dall'azienda nel modulo (solo queste vengono elencate).
 * @param int      $timestamp Momento dell'accettazione (UTC): da quel giorno vale la convenzione.
 */
function tmk_conv_mail_accepted_html( array $cities, $timestamp ) {
	$a      = tmk_conv_mail_assets();
	$font   = tmk_conv_mail_font();
	$orange = 'color:#EC6723;';
	$list   = tmk_conv_mail_cities_text( $cities );
	$where  = '' !== $list ? 'nei nostri ristoranti di ' . esc_html( $list ) : 'nei nostri ristoranti';
	$text   = $font . 'font-size:20px;line-height:24px;font-weight:400;color:#111111;margin:0 0 20px;';
	$img    = 'display:block;width:100%;height:auto;border-radius:7px;';
	ob_start();
	?>
<h1 class="tmk-h1" style="<?php echo esc_attr( $font ); ?>font-size:32px;line-height:32px;font-weight:900;color:#111111;margin:10px 0 20px;">AVETE IL 15% DI SCONTO* DA TEMAKINHO.<br><span style="<?php echo esc_attr( $orange ); ?>">USATELO!</span></h1>

<p class="tmk-text" style="<?php echo esc_attr( $text ); ?>">La vostra azienda è <strong style="font-weight:900;<?php echo esc_attr( $orange ); ?>">convenzionata con Temakinho</strong>: da <strong style="font-weight:900;<?php echo esc_attr( $orange ); ?>"><?php echo esc_html( tmk_conv_mail_date_text( $timestamp ) ); ?></strong> avete diritto al 15% di sconto <?php echo $where; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- gia' escapato sopra ?>.</p>

<img src="<?php echo esc_url( $a['hero'] ); ?>" width="570" height="321" alt="Poke bowl Temakinho, pausa pranzo" style="<?php echo esc_attr( $img ); ?>">

<p class="tmk-big" style="<?php echo esc_attr( $font ); ?>font-size:34px;line-height:36px;font-weight:900;<?php echo esc_attr( $orange ); ?>margin:22px 0 10px;">–15% SUL MENU ALLA CARTA*</p>

<p class="tmk-text" style="<?php echo esc_attr( $text ); ?>">Per la tua <strong style="font-weight:900;<?php echo esc_attr( $orange ); ?>">pausa pranzo</strong> o per una <strong style="font-weight:900;<?php echo esc_attr( $orange ); ?>">cena fuori</strong>, basta mostrare il <strong style="font-weight:900;">badge aziendale</strong> o la <strong style="font-weight:900;">mail istituzionale</strong>.</p>

<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:0 0 24px;"><tr>
<td class="tmk-duo" width="50%" valign="top" style="padding:0 10px 0 0;"><img src="<?php echo esc_url( $a['duo_1'] ); ?>" width="275" height="155" alt="Pausa pranzo da Temakinho" style="<?php echo esc_attr( $img ); ?>"></td>
<td class="tmk-duo" width="50%" valign="top" style="padding:0 0 0 10px;"><img src="<?php echo esc_url( $a['duo_2'] ); ?>" width="275" height="155" alt="Edamame e bowl Temakinho" style="<?php echo esc_attr( $img ); ?>"></td>
</tr></table>

<p class="tmk-text" style="<?php echo esc_attr( $text ); ?>"><strong style="font-weight:900;">Forse lo sapevate già.</strong><br><strong style="font-weight:900;<?php echo esc_attr( $orange ); ?>">Ma un 15% merita un promemoria.</strong></p>

<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:4px 0 24px;"><tr>
<td align="center" bgcolor="#EC6723" style="background:#EC6723;border-radius:7px;"><a href="<?php echo esc_url( $a['cta'] ); ?>" style="display:block;<?php echo esc_attr( $font ); ?>font-size:16px;line-height:20px;font-weight:400;letter-spacing:.4px;color:#ffffff;text-decoration:none;text-align:center;padding:14px 0;border-radius:7px;">PRENOTA DA TEMAKINHO</a></td>
</tr></table>

<p class="tmk-text" style="<?php echo esc_attr( $text ); ?>">Mr. Temakinho</p>

<p style="font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:18px;color:#858588;margin:0 0 18px;">*Sconto valido sul menu alla carta. Sono escluse le combinazioni lunch, gli aperitivi e le promozioni legate a eventi.</p>
	<?php
	return tmk_conv_mail_shell( tmk_conv_mail_subject( 'accepted' ), (string) ob_get_clean() );
}

/** Email di rifiuto: il testo concordato con il cliente, parola per parola. */
function tmk_conv_mail_rejected_html() {
	$font = tmk_conv_mail_font();
	$text = $font . 'font-size:20px;line-height:24px;font-weight:400;color:#111111;margin:0 0 20px;';
	$p    = array(
		'Ciao,',
		'Grazie per il tuo interesse nelle convenzioni aziendali Temakinho!',
		'Abbiamo valutato la tua richiesta, ma al momento non ci è possibile attivare una convenzione per la tua azienda.',
		'Speriamo comunque di poterti accogliere presto nei nostri ristoranti e di condividere con te tutta l’energia e i sapori di Temakinho.',
	);
	ob_start();
	foreach ( $p as $line ) {
		echo '<p class="tmk-text" style="' . esc_attr( $text ) . '">' . esc_html( $line ) . '</p>' . "\n";
	}
	echo '<p class="tmk-text" style="' . esc_attr( $text ) . '">A presto,<br>Il Team Temakinho</p>' . "\n";
	return tmk_conv_mail_shell( tmk_conv_mail_subject( 'rejected' ), (string) ob_get_clean() );
}
