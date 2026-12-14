<?php
/**
 * Plugin Name: TMK Convenzioni — staging (SOLO STAGING)
 * Description: Prepara lo staging del registro convenzioni: dati di prova, posta vera verso una casella di test, noindex. Si accende solo con TMK_STAGING=1 nell'ambiente: senza quella variabile non fa nulla. Vive solo sul branch `staging-convenzioni`, mai su `main`.
 *
 * Perche' esiste: lo staging e' un WordPress nuovo, senza Elementor Pro e senza i dati dei clienti.
 * Il registro legge le richieste dalle tabelle di Elementor Pro (e_submissions); qui le crea con le
 * sole colonne che il registro usa e le riempie con aziende inventate. Nessun dato reale.
 *
 * Variabili d'ambiente (le imposta Dokploy, nessuna e' scritta nel codice):
 *   TMK_STAGING=1                 accende tutto questo file
 *   TMK_STAGING_SEED=1            crea le tabelle e le richieste di prova, una volta sola
 *   TMK_STAGING_USERS_PASSWORD    password dei due utenti di prova (gestore, lettore); senza, non li crea
 *   TMK_TEST_MAILBOX              indirizzo che riceve TUTTE le email di esito e che le invia
 *   TMK_SMTP_HOST / _PORT / _USER / _PASS   server SMTP (Brevo); senza, le email non partono
 */
defined( 'ABSPATH' ) || exit;

if ( '1' !== (string) getenv( 'TMK_STAGING' ) ) {
	return;
}

if ( ! defined( 'TMK_STAGING' ) ) {
	define( 'TMK_STAGING', true );
}

/* Mai indicizzabile. */
add_filter( 'wp_robots', 'wp_robots_no_robots' );
add_action( 'send_headers', static function () {
	header( 'X-Robots-Tag: noindex, nofollow, noarchive' );
} );

/* Una sola casella per tutto: mittente e destinatario. Il referente dell'azienda non riceve mai nulla. */
$tmk_stg_mailbox = trim( (string) getenv( 'TMK_TEST_MAILBOX' ) );
if ( is_email( $tmk_stg_mailbox ) ) {
	add_filter( 'tmk_conv_sender_email', static function () use ( $tmk_stg_mailbox ) {
		return $tmk_stg_mailbox;
	} );
	add_filter( 'tmk_conv_outcome_recipient', static function () use ( $tmk_stg_mailbox ) {
		return $tmk_stg_mailbox;
	} );
}

/* ------------------------------------------------------------------------------------------------
 * COPIA CON DATI VERI (TMK_STAGING_REAL_DATA=1): rete di sicurezza generale.
 * Quando lo staging contiene il database di produzione, NIENTE deve raggiungere clienti o candidati:
 *  1. ogni email di WordPress (moduli, candidature, notifiche, convenzioni) va solo alla casella di prova,
 *     senza Cc/Ccn; l'oggetto riporta i destinatari originali, cosi' si vede a chi sarebbe arrivata;
 *  2. i plugin Brevo/Sendinblue e WP Mail SMTP sono disattivati (liste via API e SMTP di produzione, fuori dal nostro controllo);
 *  3. le chiamate HTTP verso l'esterno sono bloccate (webhook dei moduli, CRM, newsletter), salvo wordpress.org;
 *  4. il sito e' visibile solo a chi e' collegato: i dati veri non restano pubblici su un indirizzo aperto.
 * Senza la variabile non cambia nulla.
 * ------------------------------------------------------------------------------------------------ */
if ( '' !== trim( (string) getenv( 'TMK_STAGING_REAL_DATA' ) ) ) {
	$tmk_stg_safe_box = trim( (string) getenv( 'TMK_TEST_MAILBOX' ) );

	/*
	 * Una volta sola: toglie le voci di prova rimaste in una copia con dati veri (create quando lo staging aveva
	 * ancora i dati finti). Si riconoscono solo con DUE segni insieme, mai per parola: l'elenco e' chiuso.
	 *  - storico: riga 1, azienda «Storica Srl», email storica@example.com
	 *  - richieste: id «CONV-STG-n» E email «referenten@example.com» sul modulo delle convenzioni
	 */
	add_action( 'init', static function () {
		$marker = 'tmk_staging_seed_cleanup_1';
		if ( get_option( $marker ) || ! function_exists( 'tmk_conv_team_history_table' ) ) {
			return;
		}
		global $wpdb;
		$p = $wpdb->prefix;
		$t = tmk_conv_team_history_table();
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $t ) ) === $t ) {
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$t} WHERE source_row = 1 AND azienda = %s AND email = %s", 'Storica Srl', 'storica@example.com' ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
		$sub = "{$p}e_submissions";
		$val = "{$p}e_submissions_values";
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $val ) ) === $val ) {
			$ids = $wpdb->get_col( "SELECT s.id FROM {$sub} s JOIN {$val} a ON a.submission_id = s.id AND a.`key` = 'id_richiesta' AND a.value REGEXP '^CONV-STG-[0-9]+\$' JOIN {$val} e ON e.submission_id = s.id AND e.`key` = 'email' AND e.value REGEXP '^referente[0-9]+@example[.]com\$' WHERE s.element_id = '9fc0788'" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			foreach ( array_map( 'intval', (array) $ids ) as $sid ) {
				$wpdb->delete( $val, array( 'submission_id' => $sid ) );
				$wpdb->delete( $sub, array( 'id' => $sid ) );
				if ( function_exists( 'tmk_conv_decisions_table' ) ) {
					$wpdb->delete( tmk_conv_decisions_table(), array( 'submission_id' => $sid ) );
				}
			}
		}
		update_option( $marker, gmdate( 'c' ), false );
	}, 30 );

	/*
	 * Accesso di prova per chi collauda: se l'ambiente definisce TMK_STAGING_ADMIN_PASSWORD, l'utente «prova-admin»
	 * (gia' presente nella copia) prende quella password. Non crea utenti e non tocca nessun altro account.
	 * Per toglierlo basta cancellare la variabile in Dokploy: la password resta quella impostata e si cambia dal profilo.
	 */
	add_action( 'init', static function () {
		$pass = (string) getenv( 'TMK_STAGING_ADMIN_PASSWORD' );
		if ( '' === $pass ) {
			return;
		}
		$user = get_user_by( 'login', 'prova-admin' );
		if ( $user && ! wp_check_password( $pass, $user->user_pass, $user->ID ) ) {
			wp_set_password( $pass, $user->ID );
		}
	}, 31 );

	add_filter( 'wp_mail', static function ( $args ) use ( $tmk_stg_safe_box ) {
		$orig = is_array( $args['to'] ?? null ) ? implode( ', ', $args['to'] ) : (string) ( $args['to'] ?? '' );
		$headers = $args['headers'] ?? array();
		$headers = is_array( $headers ) ? $headers : preg_split( "/\r\n|\r|\n/", (string) $headers );
		$headers = array_values( array_filter( (array) $headers, static function ( $h ) {
			return ! preg_match( '/^\s*(cc|bcc)\s*:/i', (string) $h );
		} ) );
		$args['headers'] = $headers;
		// Senza casella valida la posta non parte: meglio nessuna mail che una mail al cliente.
		$args['to']      = is_email( $tmk_stg_safe_box ) ? $tmk_stg_safe_box : 'nessuno@invalid.invalid';
		$args['subject'] = '[STAGING → ' . $orig . '] ' . ( $args['subject'] ?? '' );
		return $args;
	}, PHP_INT_MAX );

	add_filter( 'option_active_plugins', static function ( $plugins ) {
		return array_values( array_filter( (array) $plugins, static function ( $p ) {
			return ! preg_match( '#(brevo|sendinblue|mailin|wp-mail-smtp|wpmailsmtp)#i', (string) $p );
		} ) );
	} );

	add_filter( 'pre_http_request', static function ( $pre, $args, $url ) {
		$host = (string) wp_parse_url( $url, PHP_URL_HOST );
		if ( '' === $host || 'localhost' === $host || '127.0.0.1' === $host || preg_match( '#(^|\.)wordpress\.org$#i', $host ) ) {
			return $pre;
		}
		return new WP_Error( 'tmk_staging_blocked', 'Staging con dati veri: chiamate esterne bloccate (' . $host . ').' );
	}, 1, 3 );

	add_action( 'template_redirect', static function () {
		if ( is_user_logged_in() || is_admin() || ( defined( 'DOING_AJAX' ) && DOING_AJAX ) ) {
			return;
		}
		$path = (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ); // phpcs:ignore
		if ( false !== strpos( $path, 'wp-login.php' ) ) {
			return;
		}
		// Link riservato di consultazione (codice segreto nell'indirizzo, spento finche' nessuno lo crea): e' proprio
		// la cosa da provare senza password. Mostra solo azienda, stato e citta' delle convenzioni attive.
		if ( 0 === strpos( $path, '/area-team/consultazione/' ) ) {
			return;
		}
		wp_safe_redirect( wp_login_url( home_url( $path ) ) );
		exit;
	}, 0 );
}

/* Invio vero via SMTP (Brevo). Le credenziali arrivano solo dall'ambiente. */
add_action( 'phpmailer_init', static function ( $mailer ) {
	$host = trim( (string) getenv( 'TMK_SMTP_HOST' ) );
	if ( '' === $host ) {
		return;
	}
	$mailer->isSMTP();
	$mailer->Host       = $host;
	$mailer->Port       = (int) ( getenv( 'TMK_SMTP_PORT' ) ?: 587 );
	$mailer->SMTPAuth   = true;
	$mailer->Username   = (string) getenv( 'TMK_SMTP_USER' );
	$mailer->Password   = (string) getenv( 'TMK_SMTP_PASS' );
	$mailer->SMTPSecure = 587 === $mailer->Port ? 'tls' : 'ssl';
}, PHP_INT_MAX - 1 );

/* Banner nel pannello: chi ci entra sa che non e' produzione. */
add_action( 'admin_notices', static function () {
	echo '<div class="notice notice-warning"><p><strong>STAGING convenzioni.</strong> Dati inventati, email dirottate su una casella di prova. Non è il sito del cliente.</p></div>';
} );

/* Attiva il plugin e prepara i dati di prova (una sola volta, dopo l'installazione di WordPress). */
add_action( 'init', static function () {
	if ( ! is_blog_installed() ) {
		return;
	}
	$plugin = 'tmk-design-system/tmk-design-system.php';
	if ( ! function_exists( 'is_plugin_active' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	if ( ! is_plugin_active( $plugin ) && file_exists( WP_PLUGIN_DIR . '/' . $plugin ) ) {
		activate_plugin( $plugin );
		return; // il plugin si carica alla richiesta successiva
	}
	if ( '1' !== (string) getenv( 'TMK_STAGING_SEED' ) || ! function_exists( 'tmk_conv_decisions_install' ) ) {
		return;
	}
	// Con dati veri le richieste di prova non vanno mai create: finirebbero mescolate a quelle dei clienti.
	if ( '' !== trim( (string) getenv( 'TMK_STAGING_REAL_DATA' ) ) ) {
		return;
	}
	if ( get_option( 'tmk_staging_seeded' ) ) {
		// Una volta sola: toglie le copie create se due richieste hanno inserito i dati insieme.
		if ( ! get_option( 'tmk_staging_deduped' ) && add_option( 'tmk_staging_deduped_lock', gmdate( 'c' ), '', 'no' ) ) {
			tmk_stg_dedupe();
			update_option( 'tmk_staging_deduped', gmdate( 'c' ), false );
		}
		return;
	}
	// Blocco atomico: add_option fallisce se la riga esiste gia', quindi parte una sola richiesta.
	if ( ! add_option( 'tmk_staging_seeding', gmdate( 'c' ), '', 'no' ) ) {
		return;
	}
	tmk_stg_seed();
	update_option( 'tmk_staging_seeded', gmdate( 'c' ), false );
	update_option( 'tmk_staging_deduped', gmdate( 'c' ), false ); // appena creati: niente da ripulire
}, 20 );

/* Elimina le richieste doppie (stesso id_richiesta) e le attivazioni storiche doppie, tenendo la piu' vecchia. */
function tmk_stg_dedupe() {
	global $wpdb;
	$p    = $wpdb->prefix;
	$dups = $wpdb->get_col( "SELECT v.submission_id FROM {$p}e_submissions_values v WHERE v.`key` = 'id_richiesta' AND v.submission_id NOT IN (SELECT MIN(submission_id) FROM {$p}e_submissions_values WHERE `key` = 'id_richiesta' GROUP BY value)" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	foreach ( array_map( 'intval', $dups ) as $sid ) {
		$wpdb->delete( "{$p}e_submissions_values", array( 'submission_id' => $sid ) );
		$wpdb->delete( "{$p}e_submissions", array( 'id' => $sid ) );
	}
	if ( function_exists( 'tmk_conv_team_history_table' ) ) {
		$t = tmk_conv_team_history_table();
		$wpdb->query( "DELETE h FROM {$t} h JOIN (SELECT azienda, MIN(source_row) AS keep_row FROM {$t} GROUP BY azienda) k ON h.azienda = k.azienda AND h.source_row <> k.keep_row" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}
}

function tmk_stg_seed() {
	global $wpdb;
	$p       = $wpdb->prefix;
	$charset = $wpdb->get_charset_collate();
	// Le sole colonne che il registro legge dalle tabelle di Elementor Pro.
	$wpdb->query( "CREATE TABLE IF NOT EXISTS {$p}e_submissions (id bigint unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY, element_id varchar(20), status varchar(20), created_at_gmt datetime) $charset" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$wpdb->query( "CREATE TABLE IF NOT EXISTS {$p}e_submissions_values (id bigint unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY, submission_id bigint unsigned, `key` varchar(60), value longtext, KEY submission_id (submission_id)) $charset" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

	// Le richieste arrivate dopo questa data sono "in attesa", prima sono "precedenti".
	update_option( 'tmk_conv_decisions_since', gmdate( 'Y-m-d H:i:s', strtotime( '-10 days' ) ), false );

	$now  = time();
	$demo = array(
		array( '-12 days', 'Alfa Srl', 'Milano' ),
		array( '-6 days', 'Beta SpA', 'Milano, Roma' ),
		array( '-4 days', 'Gamma Srl', 'Rimini' ),
		array( '-3 days', 'Delta Srl', 'Bologna, Reggio Calabria, Rimini' ),
		array( '-2 days', 'Epsilon Studio', 'Roma' ),
		array( '-1 days', 'Zeta Consulting', 'Milano, Bologna' ),
	);
	foreach ( $demo as $i => $r ) {
		$id = $i + 1;
		$wpdb->insert( "{$p}e_submissions", array( 'element_id' => '9fc0788', 'status' => 'new', 'created_at_gmt' => gmdate( 'Y-m-d H:i:s', strtotime( $r[0], $now ) ) ) );
		$sid = (int) $wpdb->insert_id;
		foreach ( array( 'azienda' => $r[1], 'email' => 'referente' . $id . '@example.com', 'citta' => $r[2], 'dipendenti' => (string) ( 20 * $id ), 'settore' => 'Prova', 'sito_web' => '', 'id_richiesta' => 'CONV-STG-' . $id, 'privacy' => 'on' ) as $k => $v ) {
			$wpdb->insert( "{$p}e_submissions_values", array( 'submission_id' => $sid, 'key' => $k, 'value' => $v ) );
		}
	}
	tmk_conv_team_install_history();
	$wpdb->insert( tmk_conv_team_history_table(), array( 'source_row' => 1, 'activation_gmt' => gmdate( 'Y-m-d H:i:s', strtotime( '-60 days', $now ) ), 'azienda' => 'Storica Srl', 'email' => 'storica@example.com', 'citta' => 'Roma', 'dipendenti' => '10', 'excel_total' => '' ) );
	tmk_conv_decisions_install();

	$pass = (string) getenv( 'TMK_STAGING_USERS_PASSWORD' );
	if ( '' !== $pass ) {
		foreach ( array( 'lettore' => TMK_CONV_TEAM_ROLE, 'gestore' => TMK_CONV_MANAGER_ROLE ) as $login => $role ) {
			if ( ! get_user_by( 'login', $login ) ) {
				wp_insert_user( array( 'user_login' => $login, 'user_pass' => $pass, 'user_email' => $login . '@example.com', 'role' => $role ) );
			}
		}
	}
}
