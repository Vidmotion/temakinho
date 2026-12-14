<?php
/**
 * Convenzioni aziendali — accettazione / rifiuto delle richieste (1.25.0).
 *
 * Elementor Submissions resta la fonte delle richieste e non viene mai modificata: la decisione sta
 * in una tabella propria (`{prefix}tmk_conv_decisions`, una riga per richiesta, chiave = Submission
 * ID). Senza riga una richiesta e' "in attesa" (se arrivata dopo l'attivazione di questo flusso) o
 * "precedente" (arrivata prima: gestita a mano, mai trattata come nuova).
 *
 * Chi puo' decidere: amministratori e ruolo "Gestione convenzioni" (capability
 * tmk_decide_conventions). Chi ha solo il ruolo di consultazione non vede i pulsanti e, anche con una
 * richiesta POST costruita a mano, il server rifiuta (capability + nonce legato alla richiesta).
 *
 * La decisione e' atomica (INSERT IGNORE sulla chiave): un doppio clic o due persone insieme non
 * mandano due email. L'esito dell'email e' registrato; se non parte si puo' reinviare.
 *
 * @package TMK_Design_System
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', static function () {
	if ( ! get_role( TMK_CONV_MANAGER_ROLE ) ) {
		add_role( TMK_CONV_MANAGER_ROLE, 'Gestione convenzioni', array( TMK_CONV_TEAM_CAP => true, TMK_CONV_DECIDE_CAP => true ) );
	}
	tmk_conv_decisions_install(); // idempotente e senza effetti sul sito se il database non risponde
} );

/** Puo' accettare o rifiutare le richieste. */
function tmk_conv_can_decide() {
	// Dal link riservato (senza password) si consulta e basta: nemmeno chi ha un account che decide ottiene i
	// comandi, cosi' quella pagina e' identica per tutti.
	if ( ! empty( $GLOBALS['tmk_conv_link_view'] ) ) {
		return false;
	}
	return is_user_logged_in() && ( current_user_can( TMK_CONV_DECIDE_CAP ) || current_user_can( 'manage_options' ) );
}

function tmk_conv_decisions_table() {
	global $wpdb;
	return $wpdb->prefix . 'tmk_conv_decisions';
}

/**
 * Crea la tabella e fissa il momento di attivazione del nuovo flusso. true = pronta.
 * Non interrompe mai la richiesta: chi la usa decide cosa fare se restituisce false.
 */
function tmk_conv_decisions_install() {
	if ( '1' === get_option( 'tmk_conv_decisions_schema' ) ) {
		return true;
	}
	global $wpdb;
	$table = tmk_conv_decisions_table();
	$sql   = "CREATE TABLE IF NOT EXISTS $table (
		submission_id bigint unsigned NOT NULL PRIMARY KEY,
		status varchar(10) NOT NULL,
		decided_gmt datetime NOT NULL,
		decided_by bigint unsigned NOT NULL,
		cities text NOT NULL,
		mail_status varchar(10) NOT NULL DEFAULT 'pending',
		mail_gmt datetime DEFAULT NULL
	) ENGINE=InnoDB " . $wpdb->get_charset_collate();
	if ( false === $wpdb->query( $sql ) ) { // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		error_log( 'tmk_conv_decisions_install: creazione tabella non riuscita' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
		return false;
	}
	if ( '' === (string) get_option( 'tmk_conv_decisions_since', '' ) ) {
		update_option( 'tmk_conv_decisions_since', current_time( 'mysql', true ), false );
	}
	update_option( 'tmk_conv_decisions_schema', '1', false );
	return true;
}

/** Le richieste arrivate prima di questo momento (UTC) sono "precedenti" finche' nessuno le decide. */
function tmk_conv_decisions_since() {
	$since = (string) get_option( 'tmk_conv_decisions_since', '' );
	return '' !== $since ? $since : current_time( 'mysql', true );
}

/** Richiesta del modulo convenzioni (non cestinata) con i dati che servono per l'email, o null. */
function tmk_conv_submission( $submission_id ) {
	global $wpdb;
	$forms = array_values( array_filter( tmk_conv_form_ids() ) );
	if ( ! $forms || $submission_id < 1 ) {
		return null;
	}
	$placeholders = implode( ',', array_fill( 0, count( $forms ), '%s' ) );
	$found        = $wpdb->get_var( $wpdb->prepare(
		"SELECT s.id FROM {$wpdb->prefix}e_submissions s WHERE s.id = %d AND s.element_id IN ($placeholders) AND s.status <> 'trash'", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		array_merge( array( $submission_id ), $forms )
	) );
	if ( ! $found ) {
		return null;
	}
	$values = array();
	foreach ( (array) $wpdb->get_results( $wpdb->prepare(
		"SELECT `key`, value FROM {$wpdb->prefix}e_submissions_values WHERE submission_id = %d AND `key` IN ('azienda','email','citta')",
		$submission_id
	), ARRAY_A ) as $row ) {
		$values[ $row['key'] ] = (string) $row['value'];
	}
	$email = trim( $values['email'] ?? '' );
	if ( ! is_email( $email ) ) {
		return null;
	}
	return array(
		'id'     => (int) $submission_id,
		'azienda' => $values['azienda'] ?? '',
		'email'  => $email,
		'cities' => tmk_conv_mail_parse_cities( $values['citta'] ?? '' ),
	);
}

/**
 * Invia l'email di esito al referente. Il mittente e' quello del modulo (info@temakinho.com,
 * dominio autenticato in Brevo), applicato con lo stesso meccanismo delle email del modulo.
 */
function tmk_conv_send_outcome( $email, $status, array $cities, $timestamp ) {
	$sender = tmk_conv_sender();
	if ( '' === $sender ) {
		return false;
	}
	// Foto e titoli viaggiano dentro il messaggio (cid:): si vedono anche se il programma di posta
	// blocca le immagini esterne. Il flag vale solo per la composizione di questa email.
	$GLOBALS['tmk_conv_mail_inline'] = true;
	$html                            = 'accepted' === $status ? tmk_conv_mail_accepted_html( $cities, $timestamp ) : tmk_conv_mail_rejected_html();
	$GLOBALS['tmk_conv_mail_inline'] = false;
	$embed                           = static function ( $mailer ) use ( $status ) {
		foreach ( tmk_conv_mail_image_keys( $status ) as $key ) {
			$path = tmk_conv_mail_image_path( $key );
			if ( '' !== $path && is_readable( $path ) ) {
				$mailer->addEmbeddedImage( $path, 'tmk-' . $key, basename( $path ), 'base64', 'image/' . ( 'png' === pathinfo( $path, PATHINFO_EXTENSION ) ? 'png' : 'jpeg' ) );
			}
		}
	};
	add_action( 'phpmailer_init', $embed );
	tmk_conv_sender_token( true );
	$token   = tmk_conv_sender_token();
	$headers = array(
		'Content-Type: text/html; charset=UTF-8',
		'From: Temakinho <' . $sender . '>',
		'Reply-To: ' . $sender,
		'X-TMK-Sender: ' . $token,
	);
	// Per le prove: il filtro permette di dirottare le email di esito su una casella di test (senza
	// scrivere l'indirizzo nel codice). In produzione nessuno lo usa e il destinatario e' il referente.
	$to = (string) apply_filters( 'tmk_conv_outcome_recipient', $email, $status );
	$sent = (bool) wp_mail( $to, tmk_conv_mail_subject( $status ), $html, $headers );
	remove_action( 'phpmailer_init', $embed );
	return $sent;
}

function tmk_conv_decision_set_mail( $submission_id, $sent ) {
	global $wpdb;
	$wpdb->update(
		tmk_conv_decisions_table(),
		array( 'mail_status' => $sent ? 'sent' : 'failed', 'mail_gmt' => $sent ? current_time( 'mysql', true ) : null ),
		array( 'submission_id' => (int) $submission_id ),
		array( '%s', '%s' ),
		array( '%d' )
	);
}

/** Registra la decisione (una sola volta) e manda l'email. Restituisce il codice per il messaggio. */
function tmk_conv_decide( $submission_id, $status ) {
	global $wpdb;
	if ( ! in_array( $status, array( 'accepted', 'rejected' ), true ) || ! tmk_conv_decisions_install() ) {
		return 'errore';
	}
	$sub = tmk_conv_submission( $submission_id );
	if ( ! $sub ) {
		return 'errore';
	}
	$now      = current_time( 'mysql', true );
	$inserted = $wpdb->query( $wpdb->prepare(
		'INSERT IGNORE INTO ' . tmk_conv_decisions_table() . ' (submission_id, status, decided_gmt, decided_by, cities, mail_status) VALUES (%d, %s, %s, %d, %s, %s)', // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$sub['id'],
		$status,
		$now,
		get_current_user_id(),
		implode( ', ', $sub['cities'] ),
		'pending'
	) );
	if ( 1 !== (int) $inserted ) {
		return 'gia_deciso'; // un'altra persona (o un doppio clic) l'ha gia' decisa: nessuna seconda email
	}
	$sent = tmk_conv_send_outcome( $sub['email'], $status, $sub['cities'], (int) strtotime( $now . ' UTC' ) );
	tmk_conv_decision_set_mail( $sub['id'], $sent );
	$code = 'accepted' === $status ? 'accettata' : 'rifiutata';
	return $sent ? $code : $code . '_mail';
}

/** Rimanda l'email di una decisione gia' presa la cui email non risulta inviata. */
function tmk_conv_resend( $submission_id ) {
	global $wpdb;
	if ( ! tmk_conv_decisions_install() ) {
		return 'errore';
	}
	$d = $wpdb->get_row( $wpdb->prepare( 'SELECT status, decided_gmt, cities, mail_status FROM ' . tmk_conv_decisions_table() . ' WHERE submission_id = %d', (int) $submission_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$sub = $d ? tmk_conv_submission( $submission_id ) : null;
	if ( ! $d || ! $sub ) {
		return 'errore';
	}
	if ( 'sent' === $d['mail_status'] ) {
		return 'gia_inviata';
	}
	$sent = tmk_conv_send_outcome( $sub['email'], $d['status'], tmk_conv_mail_parse_cities( $d['cities'] ), (int) strtotime( $d['decided_gmt'] . ' UTC' ) );
	tmk_conv_decision_set_mail( $sub['id'], $sent );
	return $sent ? 'reinviata' : 'reinvio_fallito';
}

/** Gestisce i POST "decidi" e "reinvia" del registro, poi torna al registro con l'esito. */
function tmk_conv_team_handle_decision( $action ) {
	if ( ! tmk_conv_can_decide() ) {
		wp_die( 'Questo account non può accettare o rifiutare le convenzioni.', '', array( 'response' => 403 ) );
	}
	$sid = absint( tmk_conv_team_post( 'sid' ) );
	if ( ! $sid || ! wp_verify_nonce( tmk_conv_team_post( '_decide' ), 'tmk_team_decide_' . $sid ) ) {
		wp_die( 'Sessione scaduta. Riapri il registro.', '', array( 'response' => 403 ) );
	}
	if ( 'reinvia' === $action ) {
		$code = tmk_conv_resend( $sid );
	} else {
		$choice = array( 'accetta' => 'accepted', 'rifiuta' => 'rejected' );
		$pick   = tmk_conv_team_post( 'decisione' );
		$code   = isset( $choice[ $pick ] ) ? tmk_conv_decide( $sid, $choice[ $pick ] ) : 'errore';
	}
	wp_safe_redirect( add_query_arg( 'esito', $code, tmk_conv_team_url() ), 303 );
	exit;
}

/** Pulsanti della riga: accetta/rifiuta se non ancora decisa; reinvia se l'email non e' partita. */
function tmk_conv_team_actions( $row ) {
	if ( 'Modulo' !== ( $row['source'] ?? '' ) ) {
		return; // le righe dello storico Excel non sono richieste del modulo
	}
	$sid    = (int) ( $row['id'] ?? 0 );
	$status = (string) ( $row['stato_raw'] ?? '' );
	$name   = (string) ( $row['azienda'] ?? '' );
	// Due nonce: quello di lettura (richiesto da ogni POST del registro) e uno legato a questa richiesta.
	$fields = '<input type="hidden" name="_wpnonce" value="' . esc_attr( wp_create_nonce( 'tmk_team_read' ) ) . '"><input type="hidden" name="sid" value="' . $sid . '"><input type="hidden" name="_decide" value="' . esc_attr( wp_create_nonce( 'tmk_team_decide_' . $sid ) ) . '">';
	$url    = esc_url( tmk_conv_team_url() );
	if ( in_array( $status, array( 'pending', 'legacy' ), true ) ) {
		$extra = 'legacy' === $status ? ' Era già stata gestita prima del nuovo flusso: l’email partirà comunque.' : '';
		echo '<form class="act" method="post" action="' . $url . '">' . $fields . '<input type="hidden" name="azione" value="decidi">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<button class="tmk-cta tmk-cta--primary tmk-cta--sm" name="decisione" value="accetta" data-confirm="' . esc_attr( 'Accettare la convenzione di «' . $name . '»? Parte subito l’email di conferma all’azienda.' . $extra ) . '">Accetta</button>';
		echo '<button class="tmk-cta tmk-cta--secondary tmk-cta--sm" name="decisione" value="rifiuta" data-confirm="' . esc_attr( 'Rifiutare la richiesta di «' . $name . '»? Parte subito l’email di rifiuto all’azienda.' . $extra ) . '">Rifiuta</button></form>';
		return;
	}
	if ( in_array( $status, array( 'accepted', 'rejected' ), true ) && in_array( $row['mail_raw'] ?? '', array( 'failed', 'pending' ), true ) ) {
		echo '<form class="act" method="post" action="' . $url . '">' . $fields . '<input type="hidden" name="azione" value="reinvia">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<button class="tmk-cta tmk-cta--secondary tmk-cta--sm" data-confirm="' . esc_attr( 'Rimandare l’email di esito a «' . $name . '»?' ) . '">Reinvia email</button></form>';
	}
}

/** Richieste del modulo arrivate dopo l'attivazione del flusso e ancora senza decisione. */
function tmk_conv_decisions_pending_count() {
	global $wpdb;
	$forms = array_values( array_filter( tmk_conv_form_ids() ) );
	if ( ! $forms || ! tmk_conv_decisions_install() ) {
		return 0;
	}
	$placeholders = implode( ',', array_fill( 0, count( $forms ), '%s' ) );
	return (int) $wpdb->get_var( $wpdb->prepare(
		"SELECT COUNT(*) FROM {$wpdb->prefix}e_submissions s LEFT JOIN " . tmk_conv_decisions_table() . " d ON d.submission_id = s.id WHERE s.element_id IN ($placeholders) AND s.status <> 'trash' AND d.submission_id IS NULL AND s.created_at_gmt >= %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		array_merge( $forms, array( tmk_conv_decisions_since() ) )
	) );
}

/** Testo del messaggio mostrato dopo un'azione (solo codici noti: il parametro dell'URL non e' mai stampato). */
function tmk_conv_team_flash() {
	$messages = array(
		'accettata'        => array( 'ok', 'Convenzione accettata. L’email di conferma è partita.' ),
		'rifiutata'        => array( 'ok', 'Richiesta rifiutata. L’email di rifiuto è partita.' ),
		'accettata_mail'   => array( 'warn', 'Convenzione accettata, ma l’email non risulta inviata: usa «Reinvia email».' ),
		'rifiutata_mail'   => array( 'warn', 'Richiesta rifiutata, ma l’email non risulta inviata: usa «Reinvia email».' ),
		'reinviata'        => array( 'ok', 'Email inviata.' ),
		'reinvio_fallito'  => array( 'warn', 'Invio non riuscito. Riprova tra poco.' ),
		'gia_inviata'      => array( 'ok', 'L’email era già stata inviata.' ),
		'gia_deciso'       => array( 'warn', 'Questa richiesta era già stata decisa: nessuna nuova email.' ),
		'link_creato'      => array( 'ok', 'Link creato. Copialo qui sotto e mandalo ai ristoranti.' ),
		'link_rigenerato'  => array( 'ok', 'Nuovo link creato. Quello di prima non funziona più: manda il nuovo ai ristoranti.' ),
		'link_disattivato' => array( 'ok', 'Link disattivato. Chi lo aveva salvato non riesce più ad aprirlo.' ),
		'errore'           => array( 'warn', 'Operazione non riuscita. Riapri il registro e riprova.' ),
	);
	$code = isset( $_GET['esito'] ) && is_string( $_GET['esito'] ) ? sanitize_key( wp_unslash( $_GET['esito'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	return $messages[ $code ] ?? null;
}
