<?php
/**
 * SOLO PER PROVE LOCALI (WordPress Playground, database SQLite usa e getta). Mai in produzione.
 *
 * - carica i file delle convenzioni senza Elementor;
 * - cattura le email invece di spedirle (opzione tmk_test_mail);
 * - ?tmk_test=setup  crea le tabelle di Elementor (versione minima), dati finti e due utenti di prova;
 * - ?tmk_test=run    esegue le prove sulla logica e stampa ok/FAIL.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TMK_DS_PATH', WP_CONTENT_DIR . '/plugins/tmk-design-system/' );
foreach ( array( 'conventions-form', 'conventions-registry', 'conventions-team', 'conventions-mail', 'conventions-decisions' ) as $tmk_file ) {
	require_once TMK_DS_PATH . 'inc/' . $tmk_file . '.php';
}

add_filter( 'pre_wp_mail', static function ( $null, $atts ) {
	if ( get_option( 'tmk_test_fail' ) ) {
		return false;
	}
	$log   = get_option( 'tmk_test_mail', array() );
	$log[] = array(
		'to'      => $atts['to'],
		'subject' => $atts['subject'],
		'headers' => $atts['headers'],
		'message' => $atts['message'],
	);
	update_option( 'tmk_test_mail', $log, false );
	return true;
}, 10, 2 );

/** Posta in arrivo finta: elenco delle email catturate, o il testo HTML di una (?i=N). */
function tmk_test_mails( $single ) {
	$log = (array) get_option( 'tmk_test_mail', array() );
	if ( $single ) {
		$i = isset( $_GET['i'] ) ? absint( $_GET['i'] ) : 0; // phpcs:ignore
		header( 'Content-Type: text/html; charset=UTF-8' );
		echo isset( $log[ $i ] ) ? $log[ $i ]['message'] : '<p>Email non trovata.</p>'; // phpcs:ignore
		return;
	}
	header( 'Content-Type: text/html; charset=UTF-8' );
	echo '<!doctype html><meta charset="utf-8"><title>Posta di prova</title><body style="font:16px system-ui;margin:24px"><h1>Posta di prova (nessuna email esce davvero)</h1>';
	if ( ! $log ) {
		echo '<p>Nessuna email ancora.</p>';
	}
	foreach ( array_reverse( array_keys( $log ), true ) as $i ) {
		printf( '<p><strong>#%d</strong> a <code>%s</code> — %s — <a href="?tmk_test=mail&i=%d" target="_blank">apri</a></p>', $i, esc_html( $log[ $i ]['to'] ), esc_html( $log[ $i ]['subject'] ), $i ); // phpcs:ignore
	}
}

function tmk_test_ids() {
	return array( 'legacy' => 1, 'beta' => 2, 'gamma' => 3, 'delta' => 4 );
}

add_action( 'wp_loaded', static function () {
	$what = isset( $_GET['tmk_test'] ) ? sanitize_key( $_GET['tmk_test'] ) : ''; // phpcs:ignore
	if ( ! in_array( $what, array( 'setup', 'run', 'mails', 'mail' ), true ) ) {
		return;
	}
	if ( 'mails' === $what || 'mail' === $what ) {
		tmk_test_mails( 'mail' === $what );
		exit;
	}
	header( 'Content-Type: text/plain; charset=UTF-8' );
	'setup' === $what ? tmk_test_setup() : tmk_test_run();
	exit;
} );

function tmk_test_setup() {
	global $wpdb;
	$p = $wpdb->prefix;
	$wpdb->query( "DROP TABLE IF EXISTS {$p}e_submissions" );
	$wpdb->query( "DROP TABLE IF EXISTS {$p}e_submissions_values" );
	$wpdb->query( "DROP TABLE IF EXISTS {$p}tmk_conv_decisions" );
	$wpdb->query( "DROP TABLE IF EXISTS {$p}tmk_conv_history" );
	$wpdb->query( "CREATE TABLE {$p}e_submissions (id bigint unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY, element_id varchar(20), status varchar(20), created_at_gmt datetime)" );
	$wpdb->query( "CREATE TABLE {$p}e_submissions_values (id bigint unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY, submission_id bigint unsigned, `key` varchar(60), value longtext)" );
	delete_option( 'tmk_conv_decisions_schema' );
	delete_option( 'tmk_conv_history_schema' );
	delete_option( 'tmk_test_mail' );
	delete_option( 'tmk_test_fail' );
	update_option( 'tmk_conv_decisions_since', '2026-12-01 00:00:00', false );
	$rows = array(
		1 => array( '2026-10-20 09:00:00', 'Alfa Srl', 'alfa@example.com', 'Milano' ),
		2 => array( '2026-12-10 09:00:00', 'Beta SpA', 'beta@example.com', 'Milano, Roma' ),
		3 => array( '2026-12-11 09:00:00', 'Gamma Srl', 'gamma@example.com', 'Rimini' ),
		4 => array( '2026-12-12 09:00:00', 'Delta Srl', 'delta@example.com', 'Bologna, Reggio Calabria, Rimini' ),
	);
	foreach ( $rows as $id => $r ) {
		$wpdb->insert( "{$p}e_submissions", array( 'id' => $id, 'element_id' => '9fc0788', 'status' => 'new', 'created_at_gmt' => $r[0] ) );
		foreach ( array( 'azienda' => $r[1], 'email' => $r[2], 'citta' => $r[3], 'dipendenti' => '50', 'settore' => 'Test', 'sito_web' => '', 'id_richiesta' => 'CONV-TEST-' . $id, 'privacy' => 'on' ) as $k => $v ) {
			$wpdb->insert( "{$p}e_submissions_values", array( 'submission_id' => $id, 'key' => $k, 'value' => $v ) );
		}
	}
	tmk_conv_team_install_history();
	$wpdb->insert( tmk_conv_team_history_table(), array( 'source_row' => 1, 'activation_gmt' => '2026-11-05 00:00:00', 'azienda' => 'Storica Srl', 'email' => 'storica@example.com', 'citta' => 'Roma', 'dipendenti' => '10', 'excel_total' => '' ) );
	tmk_conv_decisions_install();
	foreach ( array( 'lettore' => TMK_CONV_TEAM_ROLE, 'gestore' => TMK_CONV_MANAGER_ROLE ) as $login => $role ) {
		$u = get_user_by( 'login', $login );
		if ( $u ) {
			wp_delete_user( $u->ID );
		}
		wp_insert_user( array( 'user_login' => $login, 'user_pass' => 'prova-locale-' . $login, 'user_email' => $login . '@example.com', 'role' => $role ) );
	}
	echo "setup completato\n";
}

function tmk_test_as( $login ) {
	$u = get_user_by( 'login', $login );
	wp_set_current_user( $u ? $u->ID : 0 );
}

function tmk_test_ids_of( $login, $stato, $citta = array() ) {
	tmk_test_as( $login );
	list( $rows ) = tmk_conv_team_query( array( 'q' => '', 'citta' => $citta, 'dal' => '', 'al' => '', 'stato' => $stato ), 1 );
	$out = array();
	foreach ( $rows as $r ) {
		$out[] = ( 'Storico Excel' === $r['source'] ? 'H' : '' ) . $r['id'];
	}
	sort( $out );
	return implode( ',', $out );
}

function tmk_test_run() {
	global $wpdb;
	$fail = 0;
	$t    = static function ( $name, $ok, $detail = '' ) use ( &$fail ) {
		echo ( $ok ? 'ok   ' : 'FAIL ' ) . $name . ( $ok ? '' : '  [' . $detail . ']' ) . "\n";
		if ( ! $ok ) {
			$fail++;
		}
	};
	$mails = static function () {
		return (array) get_option( 'tmk_test_mail', array() );
	};
	$row = static function ( $id ) use ( $wpdb ) {
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . tmk_conv_decisions_table() . ' WHERE submission_id = %d', $id ), ARRAY_A );
	};

	// Permessi
	tmk_test_as( 'lettore' );
	$t( 'lettore: non puo decidere', ! tmk_conv_can_decide() );
	$t( 'lettore: confinato al registro', tmk_conv_team_reader() );
	tmk_test_as( 'gestore' );
	$t( 'gestore: puo decidere', tmk_conv_can_decide() );
	$t( 'gestore: confinato al registro (no wp-admin)', tmk_conv_team_reader() );

	// Visibilita' iniziale
	$g = tmk_test_ids_of( 'gestore', 'in_attesa' );
	$t( 'gestore: in attesa = 2,3,4 (la 1 e precedente)', '2,3,4' === $g, $g );
	$g = tmk_test_ids_of( 'gestore', 'precedenti' );
	$t( 'gestore: precedenti = 1', '1' === $g, $g );
	$g = tmk_test_ids_of( 'gestore', 'attive' );
	$t( 'gestore: attive = solo storico', 'H1' === $g, $g );
	$g = tmk_test_ids_of( 'lettore', 'tutte' );
	$t( 'lettore: anche chiedendo "tutte" vede solo le attive', 'H1' === $g, $g );
	tmk_test_as( 'gestore' );
	$t( 'conteggio in attesa = 3', 3 === tmk_conv_decisions_pending_count(), (string) tmk_conv_decisions_pending_count() );

	// Accettazione: email con solo le citta' scelte
	tmk_test_as( 'gestore' );
	$r = tmk_conv_decide( 2, 'accepted' );
	$t( 'accetta Beta: esito accettata', 'accettata' === $r, $r );
	$m = $mails();
	$t( 'accetta Beta: una email', 1 === count( $m ), (string) count( $m ) );
	// Con una casella di prova configurata (mailbox.local, fuori da Git) tutte le email vanno a lei e partono da lei.
	$box = function_exists( 'tmk_test_mailbox' ) ? tmk_test_mailbox() : '';
	$t( 'accetta Beta: destinatario', isset( $m[0] ) && ( $box ?: 'beta@example.com' ) === $m[0]['to'] );
	$t( 'accetta Beta: oggetto', isset( $m[0] ) && 'Temakinho | La tua convenzione aziendale è attiva' === $m[0]['subject'] );
	$t( 'accetta Beta: solo Milano e Roma', isset( $m[0] ) && false !== strpos( $m[0]['message'], 'nei nostri ristoranti di Milano e Roma.' ) && ! preg_match( '/Bologna|Rimini|Reggio/', $m[0]['message'] ) );
	$t( 'accetta Beta: niente "ottobre"', isset( $m[0] ) && false === strpos( $m[0]['message'], 'ottobre' ) );
	$h = isset( $m[0] ) ? implode( "\n", (array) $m[0]['headers'] ) : '';
	$from = $box ?: 'info@temakinho.com';
	$t( 'accetta Beta: mittente e Reply-To', false !== strpos( $h, 'From: Temakinho <' . $from . '>' ) && false !== strpos( $h, 'Reply-To: ' . $from ), $h );
	$t( 'accetta Beta: HTML', false !== strpos( $h, 'text/html' ) );
	$d = $row( 2 );
	$t( 'accetta Beta: registrata (accepted, email inviata)', $d && 'accepted' === $d['status'] && 'sent' === $d['mail_status'] );

	// Doppia decisione
	$r = tmk_conv_decide( 2, 'rejected' );
	$t( 'seconda decisione su Beta: gia_deciso', 'gia_deciso' === $r, $r );
	$t( 'seconda decisione: nessuna nuova email', 1 === count( $mails() ) );
	$d = $row( 2 );
	$t( 'seconda decisione: lo stato resta accepted', 'accepted' === $d['status'] );

	// Rifiuto
	$r = tmk_conv_decide( 3, 'rejected' );
	$t( 'rifiuta Gamma: esito rifiutata', 'rifiutata' === $r, $r );
	$m = $mails();
	$t( 'rifiuta Gamma: oggetto del cliente', isset( $m[1] ) && 'Temakinho | La tua richiesta di convenzione aziendale' === $m[1]['subject'] );
	$t( 'rifiuta Gamma: testo del cliente, nessuna promozione', isset( $m[1] ) && false !== strpos( $m[1]['message'], 'non ci è possibile attivare una convenzione' ) && ! preg_match( '/15%|sconto/i', $m[1]['message'] ) );

	// Visibilita' dopo le decisioni
	$g = tmk_test_ids_of( 'gestore', 'in_attesa' );
	$t( 'gestore: in attesa = 4', '4' === $g, $g );
	$g = tmk_test_ids_of( 'gestore', 'attive' );
	$t( 'gestore: attive = Beta + storico', '2,H1' === $g, $g );
	$g = tmk_test_ids_of( 'gestore', 'rifiutate' );
	$t( 'gestore: rifiutate = Gamma', '3' === $g, $g );
	$g = tmk_test_ids_of( 'lettore', 'rifiutate' );
	$t( 'lettore: non vede mai le rifiutate', '2,H1' === $g, $g );
	$g = tmk_test_ids_of( 'lettore', 'in_attesa' );
	$t( 'lettore: non vede mai le in attesa', '2,H1' === $g, $g );
	tmk_test_as( 'gestore' );
	list( $rows ) = tmk_conv_team_query( array( 'q' => '', 'citta' => '', 'dal' => '', 'al' => '', 'stato' => 'attive' ), 1 );
	$beta = null;
	foreach ( $rows as $x ) {
		if ( 'Modulo' === $x['source'] ) {
			$beta = $x;
		}
	}
	$t( 'riga Beta: stato "Attiva" e data di approvazione presente', $beta && 'Attiva' === $beta['stato'] && '' !== $beta['decisione'] && 'Inviata' === $beta['mail'], json_encode( $beta ) );

	// Email non partita -> reinvio
	update_option( 'tmk_test_fail', 1 );
	$r = tmk_conv_decide( 4, 'accepted' );
	$t( 'Delta con invio fallito: accettata_mail', 'accettata_mail' === $r, $r );
	$d = $row( 4 );
	$t( 'Delta: decisione salvata, email "failed"', $d && 'accepted' === $d['status'] && 'failed' === $d['mail_status'] );
	delete_option( 'tmk_test_fail' );
	$before = count( $mails() );
	$r      = tmk_conv_resend( 4 );
	$t( 'reinvio Delta: reinviata', 'reinviata' === $r, $r );
	$m = $mails();
	$t( 'reinvio Delta: una email in piu con 3 citta', count( $m ) === $before + 1 && false !== strpos( end( $m )['message'], 'di Bologna, Reggio Calabria e Rimini.' ) );
	// Filtro citta' a scelta multipla (OR) e come interagisce con la visibilita' del lettore.
	$g = tmk_test_ids_of( 'gestore', 'tutte', array( 'Rimini' ) );
	$t( 'filtro citta: Rimini = Gamma e Delta', '3,4' === $g, $g );
	$g = tmk_test_ids_of( 'gestore', 'tutte', array( 'Roma', 'Bologna' ) );
	$t( 'filtro citta: Roma + Bologna = Beta, Delta e lo storico', '2,4,H1' === $g, $g );
	$g = tmk_test_ids_of( 'gestore', 'tutte', array() );
	$t( 'filtro citta: nessuna scelta = tutte', '1,2,3,4,H1' === $g, $g );
	$g = tmk_test_ids_of( 'lettore', 'tutte', array( 'Rimini' ) );
	$t( 'filtro citta: il lettore vede solo le attive anche filtrando', '4' === $g, $g );
	$g = tmk_test_ids_of( 'gestore', 'tutte', array( "Roma' OR 1=1 --" ) );
	$t( 'filtro citta: testo malevolo = nessun risultato, nessun errore', '' === $g, $g );
	$r = tmk_conv_resend( 4 );
	$t( 'secondo reinvio: gia_inviata, nessuna email', 'gia_inviata' === $r && count( $mails() ) === $before + 1, $r );

	// Richiesta precedente: decisione esplicita consentita
	$r = tmk_conv_decide( 1, 'rejected' );
	$t( 'precedente decisa a mano: rifiutata', 'rifiutata' === $r, $r );

	// Input non validi
	$t( 'id inesistente: errore', 'errore' === tmk_conv_decide( 999, 'accepted' ) );
	$t( 'stato non valido: errore', 'errore' === tmk_conv_decide( 2, 'boh' ) );
	$t( 'reinvio senza decisione: errore', 'errore' === tmk_conv_resend( 3000 ) );

	// Esportazione: colonne coerenti col ruolo
	tmk_test_as( 'lettore' );
	$t( 'lettore: niente colonna "Email di esito"', ! isset( tmk_conv_team_fields()['mail'] ) );
	tmk_test_as( 'gestore' );
	$t( 'gestore: colonna "Email di esito"', isset( tmk_conv_team_fields()['mail'] ) );

	// Excel generato dal codice: foglio attivo + secondo foglio visibile "Rifiutate" (solo per chi decide)
	require_once TMK_DS_PATH . 'inc/conventions-team-xlsx.php';
	$read_xlsx = static function ( array $sheets ) {
		$file = tmk_conv_team_xlsx_build( $sheets );
		$zip  = new ZipArchive();
		$zip->open( $file );
		$out = array( 'names' => array(), 'hidden' => array(), 'texts' => array(), 'files' => array(), 'formulas' => 0, 'all' => '' );
		$wb  = simplexml_load_string( (string) $zip->getFromName( 'xl/workbook.xml' ) );
		foreach ( $wb->sheets->sheet as $sh ) {
			$out['names'][]  = (string) $sh['name'];
			$out['hidden'][] = 'hidden' === (string) $sh['state'];
		}
		for ( $i = 0; $i < $zip->numFiles; $i++ ) {
			$n = $zip->getNameIndex( $i );
			$out['files'][] = $n;
			$out['all']    .= (string) $zip->getFromIndex( $i );
		}
		foreach ( array_keys( $out['names'] ) as $i ) {
			$xml = simplexml_load_string( (string) $zip->getFromName( 'xl/worksheets/sheet' . ( $i + 1 ) . '.xml' ) );
			$txt = array();
			foreach ( $xml->sheetData->row as $r ) {
				$line = array();
				foreach ( $r->c as $c ) {
					$line[] = (string) $c->is->t;
				}
				$txt[] = $line;
			}
			$out['texts'][ $i ] = $txt;
			$out['formulas']   += count( $xml->xpath( '//*[local-name()="f"]' ) );
		}
		$zip->close();
		unlink( $file );
		return $out;
	};
	$flt = array( 'q' => '', 'dal' => '', 'al' => '', 'citta' => array() );
	tmk_test_as( 'gestore' );
	$sheets = tmk_conv_team_export_sheets( $flt );
	$x      = $read_xlsx( $sheets );
	$t( 'excel gestore: due fogli, Convenzioni e Rifiutate', array( 'Convenzioni', 'Rifiutate' ) === $x['names'], implode( ',', $x['names'] ) );
	$t( 'excel gestore: due fogli, nessuno nascosto, Rifiutate e il secondo', array( false, false ) === $x['hidden'] && 'Rifiutate' === ( $x['names'][1] ?? '' ) );
	$act = tmk_test_ids_of( 'gestore', 'attive' );
	$rej = tmk_test_ids_of( 'gestore', 'rifiutate' );
	$t( 'excel gestore: righe Convenzioni = attive del registro', count( $x['texts'][0] ) - 1 === count( array_filter( explode( ',', $act ) ) ), $act );
	$t( 'excel gestore: righe Rifiutate = rifiutate del registro', count( $x['texts'][1] ) - 1 === count( array_filter( explode( ',', $rej ) ) ) && count( $x['texts'][1] ) > 1, $rej );
	$head = $x['texts'][0][0] ?? array();
	$t( 'excel: intestazioni come a schermo (Azienda per prima)', 'Azienda' === ( $head[0] ?? '' ) && in_array( 'Stato', $head, true ) );
	$names_rej = array();
	foreach ( array_slice( $x['texts'][1], 1 ) as $line ) {
		$names_rej[] = $line[0];
	}
	$leak = false;
	foreach ( array_slice( $x['texts'][0], 1 ) as $line ) {
		$leak = $leak || in_array( $line[0], $names_rej, true );
	}
	$t( 'excel gestore: nessuna rifiutata nel foglio visibile', ! $leak );
	$st = array();
	foreach ( array_slice( $x['texts'][0], 1 ) as $line ) {
		$st[] = $line[ array_search( 'Stato', $head, true ) ];
	}
	$t( 'excel gestore: il foglio visibile ha solo "Attiva"', $st && array_unique( $st ) === array( 'Attiva' ), implode( ',', $st ) );
	$sheets_c = tmk_conv_team_export_sheets( array_merge( $flt, array( 'citta' => array( 'Rimini' ) ) ) );
	$t( 'excel: i filtri (citta) valgono su entrambi i fogli', count( $sheets_c[0]['rows'] ) === count( array_filter( explode( ',', tmk_test_ids_of( 'gestore', 'attive', array( 'Rimini' ) ) ) ) ) && count( $sheets_c[1]['rows'] ) === count( array_filter( explode( ',', tmk_test_ids_of( 'gestore', 'rifiutate', array( 'Rimini' ) ) ) ) ) );

	tmk_test_as( 'lettore' );
	$xl = $read_xlsx( tmk_conv_team_export_sheets( $flt ) );
	$t( 'excel lettore: un solo foglio, Convenzioni', array( 'Convenzioni' ) === $xl['names'], implode( ',', $xl['names'] ) );
	$t( 'excel lettore: il foglio Rifiutate non esiste nel file', ! in_array( 'xl/worksheets/sheet2.xml', $xl['files'], true ) && false === strpos( $xl['all'], 'Rifiutate' ) );
	$leak = false;
	foreach ( $names_rej as $n ) {
		$leak = $leak || false !== strpos( $xl['all'], htmlspecialchars( $n, ENT_XML1 ) );
	}
	$t( 'excel lettore: nessun dato di una rifiutata, in nessuna parte del file', ! $leak );
	$t( 'excel lettore: niente colonna "Email di esito"', ! in_array( 'Email di esito', $xl['texts'][0][0], true ) );
	$t( 'excel lettore: solo attive, come il registro', count( $xl['texts'][0] ) - 1 === count( array_filter( explode( ',', tmk_test_ids_of( 'lettore', 'tutte' ) ) ) ) );

	// Sicurezza del file: formule e caratteri non validi
	$evil = $read_xlsx( array( array( 'name' => 'Prova: [x]/y?*', 'fields' => array( 'a' => 'A' ), 'rows' => array( array( 'a' => '=HYPERLINK("http://x","y")' ), array( 'a' => "ok\x01\x08fine" ), array( 'a' => '<b>&' ) ) ), array( 'name' => 'Prova x y ', 'fields' => array( 'a' => 'A' ), 'rows' => array() ) ) );
	$t( 'excel: le formule restano testo (nessun elemento <f>)', 0 === $evil['formulas'] );
	$t( 'excel: caratteri di controllo tolti, XML valido', 'okfine' === $evil['texts'][0][2][0] && '<b>&' === $evil['texts'][0][3][0] );
	$t( 'excel: nome foglio ripulito e senza doppioni', 2 === count( array_unique( array_map( 'strtolower', $evil['names'] ) ) ) && ! preg_match( '/[:\\\/?*\[\]]/', implode( '', $evil['names'] ) ), implode( '|', $evil['names'] ) );

	// Consultazione ridotta: chi consulta vede solo azienda, stato e citta' (a schermo e nell'Excel)
	tmk_test_as( 'lettore' );
	$t( 'lettore: colonne solo azienda, stato e citta', array( 'azienda', 'stato', 'citta' ) === array_keys( tmk_conv_team_display_fields() ), implode( ',', array_keys( tmk_conv_team_display_fields() ) ) );
	$xl = $read_xlsx( tmk_conv_team_export_sheets( $flt ) );
	$t( 'excel lettore: tre colonne e nessuna email', 3 === count( $xl['texts'][0][0] ) && false === strpos( $xl['all'], '@' ), implode( '|', $xl['texts'][0][0] ) );
	list( $by_email ) = tmk_conv_team_query( array( 'q' => 'storica@example.com', 'citta' => array(), 'dal' => '', 'al' => '', 'stato' => 'tutte' ), 1 );
	list( $by_name )  = tmk_conv_team_query( array( 'q' => 'Storica', 'citta' => array(), 'dal' => '', 'al' => '', 'stato' => 'tutte' ), 1 );
	$t( 'lettore: cercando per email non trova niente (non si "indovinano" dati nascosti)', 0 === count( $by_email ), (string) count( $by_email ) );
	$t( 'lettore: cercando per nome azienda trova', count( $by_name ) >= 1 );
	tmk_test_as( 'gestore' );
	list( $m_email ) = tmk_conv_team_query( array( 'q' => 'storica@example.com', 'citta' => array(), 'dal' => '', 'al' => '', 'stato' => 'tutte' ), 1 );
	$t( 'gestore: la ricerca per email continua a funzionare', count( $m_email ) >= 1 );
	$t( 'gestore: tutte le colonne', count( tmk_conv_team_display_fields() ) > 3 );

	// Link riservato senza password
	delete_option( TMK_CONV_VIEW_OPTION );
	$t( 'link: spento di partenza (nessun indirizzo)', '' === tmk_conv_view_link() && '' === tmk_conv_view_token() );
	update_option( TMK_CONV_VIEW_OPTION, 'non-valido' );
	$t( 'link: un codice malformato non vale', '' === tmk_conv_view_token() );
	update_option( TMK_CONV_VIEW_OPTION, bin2hex( random_bytes( 20 ) ), false );
	$t( 'link: codice di 40 caratteri esadecimali', 1 === preg_match( '/^[a-f0-9]{40}$/', tmk_conv_view_token() ) );
	$t( 'link: l\'indirizzo contiene il codice', false !== strpos( tmk_conv_view_link(), '/area-team/consultazione/' . tmk_conv_view_token() . '/' ) );
	$GLOBALS['tmk_conv_link_view'] = tmk_conv_view_link();
	tmk_test_as( 'gestore' ); // anche chi ha un account che decide, dal link, consulta soltanto
	$t( 'link: dal link nemmeno il gestore puo decidere', ! tmk_conv_can_decide() );
	$t( 'link: dal link il gestore vede solo le tre colonne', 3 === count( tmk_conv_team_display_fields() ) );
	$t( 'link: i moduli tornano al link, non alla pagina con la password', tmk_conv_team_url() === $GLOBALS['tmk_conv_link_view'] );
	unset( $GLOBALS['tmk_conv_link_view'] );
	$t( 'link: tolto il link, il gestore torna a decidere', tmk_conv_can_decide() );
	delete_option( TMK_CONV_VIEW_OPTION );

	// Indirizzo corto per i ristoranti
	$t( 'indirizzo corto: /area-team/ e il registro sono diversi', untrailingslashit( home_url( '/area-team/' ) ) !== untrailingslashit( tmk_conv_team_url() ) );

	echo $fail ? "\n$fail prove fallite\n" : "\nTutte le prove superate\n";
}
