<?php
/**
 * Convenzioni aziendali — email di esito (1.25.0).
 *
 * - Accettazione: riproduce la pagina /offerta-15/ (logo, foto, titoli, pulsante) con due sole
 *   differenze dinamiche: la data di partenza e' il giorno in cui TMK accetta, e l'elenco dei
 *   ristoranti riporta SOLO le citta' scelte dall'azienda nel modulo.
 * - Rifiuto: il testo concordato con il cliente, nello stesso involucro grafico (logo + piede).
 *
 * Funzioni pure (nessun accesso al database): HTML a tabelle e stili in linea per i client di posta.
 * I titoli sono immagini nel carattere Londrina Solid del sito (i programmi di posta non caricano i font
 * web); il testo di ogni titolo e' nella descrizione alternativa. Foto e titoli stanno in assets/mail/ e
 * all'invio sono incorporati nel messaggio (cid:), cosi' si vedono anche con le immagini esterne bloccate.
 *
 * @package TMK_Design_System
 */

defined( 'ABSPATH' ) || exit;

/** File delle immagini (cartella assets/mail/ del plugin). I titoli sono PNG nel carattere Londrina del sito. */
function tmk_conv_mail_images() {
	return array(
		'logo'   => 'offerta-15-logo-temakinho.png',
		'titolo' => 'titolo-sconto.png',
		'hero'   => 'offerta-15-poke-bowl-pausa-pranzo.jpg',
		'menu'   => 'titolo-menu.png',
		'duo_1'  => 'offerta-15-pausa-pranzo.jpg',
		'duo_2'  => 'offerta-15-edamame-bowl.jpg',
	);
}

/** Immagini davvero usate da ciascun tipo di email (le sole da incorporare nel messaggio). */
function tmk_conv_mail_image_keys( $status ) {
	return 'accepted' === $status ? array_keys( tmk_conv_mail_images() ) : array( 'logo' );
}

function tmk_conv_mail_image_path( $key ) {
	$files = tmk_conv_mail_images();
	return isset( $files[ $key ] ) ? dirname( __DIR__ ) . '/assets/mail/' . $files[ $key ] : '';
}

/**
 * Indirizzo dell'immagine. All'invio (flag "inline") e' un riferimento cid: alla foto allegata al messaggio,
 * quindi si vede anche quando il programma di posta blocca le immagini esterne. Nelle anteprime e se il
 * file manca ricade sull'URL pubblico. Nel template va stampato con esc_attr(), MAI con esc_url():
 * WordPress non ammette il protocollo cid: e lo toglierebbe, lasciando un src rotto.
 */
function tmk_conv_mail_src( $key ) {
	$path = tmk_conv_mail_image_path( $key );
	if ( ! empty( $GLOBALS['tmk_conv_mail_inline'] ) && '' !== $path && is_readable( $path ) ) {
		return 'cid:tmk-' . $key;
	}
	$files = tmk_conv_mail_images();
	return 'https://temakinho.com/wp-content/plugins/tmk-design-system/assets/mail/' . ( $files[ $key ] ?? '' );
}

/** Contenuti della pagina /offerta-15/ riusati nell'email. */
function tmk_conv_mail_assets() {
	return array(
		// Stesso link del pulsante della pagina /offerta-15/ (copiato, non modificato).
		'cta' => 'https://temakinho.com/prenota/',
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

/** Carattere dei testi: quello di sistema, perche' i programmi di posta non caricano i font del sito (i titoli sono immagini). */
function tmk_conv_mail_font() {
	return 'font-family:Helvetica,Arial,sans-serif;';
}

/** Involucro comune: logo in alto, contenuto in una scheda bianca su fondo crema, piede con link e social. */
function tmk_conv_mail_shell( $title, $inner_html ) {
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
body{margin:0;padding:0;background:#F7F1E3;}
img{border:0;outline:none;text-decoration:none;}
a{color:#EC6723;}
@media (max-width:620px){
  .tmk-outer{padding:0 !important;}
  .tmk-card{border-radius:0 !important;}
  .tmk-wrap{padding:24px 18px 28px !important;}
  .tmk-text{font-size:16px !important;line-height:24px !important;}
  .tmk-duo{display:block !important;width:100% !important;padding:0 0 12px 0 !important;}
}
</style>
</head>
<body style="margin:0;padding:0;background:#F7F1E3;">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background:#F7F1E3;"><tr><td class="tmk-outer" align="center" style="padding:28px 12px 40px;">
<table role="presentation" class="tmk-card" width="600" cellspacing="0" cellpadding="0" border="0" style="width:100%;max-width:600px;background:#ffffff;border-radius:14px;"><tr><td class="tmk-wrap" style="padding:34px 36px 34px;<?php echo esc_attr( $font ); ?>color:#2A2A2A;">

<div style="text-align:center;margin:0 0 18px;"><img src="<?php echo esc_attr( tmk_conv_mail_src( 'logo' ) ); ?>" width="340" height="150" alt="Temakinho" style="display:inline-block;width:340px;max-width:100%;height:auto;"></div>

<?php echo $inner_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- gia' composto con funzioni di escape ?>

<div style="height:1px;line-height:1px;font-size:1px;background:#E9E3D6;margin:6px 0 22px;">&nbsp;</div>

<div style="text-align:center;">
<p style="<?php echo esc_attr( $font ); ?>font-size:15px;line-height:20px;font-weight:700;color:#111111;margin:0 0 10px;">© <?php echo esc_html( $year ); ?> Temakinho</p>
<p style="<?php echo esc_attr( $font ); ?>font-size:12px;line-height:20px;margin:0 0 8px;"><a href="https://temakinho.com/pages/privacy-policy" style="color:#EC6723;text-decoration:underline;">Privacy Policy</a><br><a href="https://temakinho.com/allergeni/" style="color:#EC6723;text-decoration:underline;">Lista allergeni e decongelati</a></p>
<p style="<?php echo esc_attr( $font ); ?>font-size:12px;line-height:20px;margin:0;"><a href="https://www.instagram.com/temakinho/" style="color:#111111;text-decoration:underline;margin:0 7px;">Instagram</a><a href="https://www.facebook.com/Temakinho/" style="color:#111111;text-decoration:underline;margin:0 7px;">Facebook</a></p>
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
	$text   = $font . 'font-size:18px;line-height:27px;font-weight:400;color:#2A2A2A;margin:0 0 22px;text-align:center;';
	$img    = 'display:block;width:100%;height:auto;border-radius:10px;';
	$title  = 'display:block;width:100%;max-width:528px;height:auto;margin:0 auto;';
	ob_start();
	?>
<img src="<?php echo esc_attr( tmk_conv_mail_src( 'titolo' ) ); ?>" width="528" height="225" alt="AVETE IL 15% DI SCONTO* DA TEMAKINHO. USATELO!" style="<?php echo esc_attr( $title ); ?>margin-bottom:14px;">

<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:0 0 26px;"><tr>
<td bgcolor="#FFF4E8" style="background:#FFF4E8;border-radius:10px;border-left:5px solid #EC6723;padding:18px 22px;">
<p class="tmk-text" style="<?php echo esc_attr( $font ); ?>font-size:18px;line-height:27px;font-weight:400;color:#2A2A2A;margin:0;text-align:left;">La vostra azienda è <strong style="font-weight:900;<?php echo esc_attr( $orange ); ?>">convenzionata con Temakinho</strong>: da <strong style="font-weight:900;<?php echo esc_attr( $orange ); ?>"><?php echo esc_html( tmk_conv_mail_date_text( $timestamp ) ); ?></strong> avete diritto al 15% di sconto <?php echo $where; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- gia' escapato sopra ?>.</p>
</td></tr></table>

<img src="<?php echo esc_attr( tmk_conv_mail_src( 'hero' ) ); ?>" width="528" height="297" alt="Poke bowl Temakinho, pausa pranzo" style="<?php echo esc_attr( $img ); ?>">

<img src="<?php echo esc_attr( tmk_conv_mail_src( 'menu' ) ); ?>" width="528" height="68" alt="–15% SUL MENU ALLA CARTA*" style="<?php echo esc_attr( $title ); ?>margin-top:26px;margin-bottom:8px;">

<p class="tmk-text" style="<?php echo esc_attr( $text ); ?>">Per la tua <strong style="font-weight:900;<?php echo esc_attr( $orange ); ?>">pausa pranzo</strong> o per una <strong style="font-weight:900;<?php echo esc_attr( $orange ); ?>">cena fuori</strong>, basta mostrare il <strong style="font-weight:900;">badge aziendale</strong> o la <strong style="font-weight:900;">mail istituzionale</strong>.</p>

<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:0 0 26px;"><tr>
<td class="tmk-duo" width="50%" valign="top" style="padding:0 7px 0 0;"><img src="<?php echo esc_attr( tmk_conv_mail_src( 'duo_1' ) ); ?>" width="260" height="146" alt="Pausa pranzo da Temakinho" style="<?php echo esc_attr( $img ); ?>"></td>
<td class="tmk-duo" width="50%" valign="top" style="padding:0 0 0 7px;"><img src="<?php echo esc_attr( tmk_conv_mail_src( 'duo_2' ) ); ?>" width="260" height="146" alt="Edamame e bowl Temakinho" style="<?php echo esc_attr( $img ); ?>"></td>
</tr></table>

<p class="tmk-text" style="<?php echo esc_attr( $text ); ?>"><strong style="font-weight:900;">Forse lo sapevate già.</strong><br><strong style="font-weight:900;<?php echo esc_attr( $orange ); ?>">Ma un 15% merita un promemoria.</strong></p>

<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:4px 0 26px;"><tr>
<td align="center" bgcolor="#EC6723" style="background:#EC6723;border-radius:10px;"><a href="<?php echo esc_url( $a['cta'] ); ?>" style="display:block;<?php echo esc_attr( $font ); ?>font-size:19px;line-height:24px;font-weight:700;letter-spacing:.6px;color:#ffffff;text-decoration:none;text-align:center;padding:17px 0;border-radius:10px;">PRENOTA DA TEMAKINHO</a></td>
</tr></table>

<p class="tmk-text" style="<?php echo esc_attr( $text ); ?>">Mr. Temakinho</p>

<p style="<?php echo esc_attr( $font ); ?>font-size:13px;line-height:19px;color:#7A7A7E;margin:0 0 20px;text-align:center;">*Sconto valido sul menu alla carta. Sono escluse le combinazioni lunch, gli aperitivi e le promozioni legate a eventi.</p>
	<?php
	return tmk_conv_mail_shell( tmk_conv_mail_subject( 'accepted' ), (string) ob_get_clean() );
}

/** Email di rifiuto: il testo concordato con il cliente, parola per parola. */
function tmk_conv_mail_rejected_html() {
	$font = tmk_conv_mail_font();
	$text = $font . 'font-size:18px;line-height:28px;font-weight:400;color:#2A2A2A;margin:0 0 20px;';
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
