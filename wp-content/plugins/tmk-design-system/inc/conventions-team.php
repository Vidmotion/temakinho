<?php
/** Consultazione privata delle richieste raccolte dal modulo convenzioni. */
defined( 'ABSPATH' ) || exit;

const TMK_CONV_TEAM_ROLE    = 'tmk_conv_reader';
const TMK_CONV_TEAM_CAP     = 'tmk_read_conventions';
/** 1.25.0 — chi puo' accettare/rifiutare le richieste (oltre agli amministratori). */
const TMK_CONV_MANAGER_ROLE = 'tmk_conv_manager';
const TMK_CONV_DECIDE_CAP   = 'tmk_decide_conventions';

function tmk_conv_team_url() {
	// Dal link riservato i moduli e i collegamenti tornano al link stesso, non alla pagina con la password.
	if ( ! empty( $GLOBALS['tmk_conv_link_view'] ) ) {
		return (string) $GLOBALS['tmk_conv_link_view'];
	}
	return home_url( '/area-team/convenzioni/' );
}

/** Opzione che custodisce il codice segreto del link riservato per i ristoranti (assente = link spento). */
const TMK_CONV_VIEW_OPTION = 'tmk_conv_view_token';

function tmk_conv_view_token() {
	$token = get_option( TMK_CONV_VIEW_OPTION, '' );
	return is_string( $token ) && preg_match( '/^[a-f0-9]{40}$/', $token ) ? $token : '';
}

/** Indirizzo da dare ai ristoranti: apre la sola consultazione, senza account. Vuoto se il link e' spento. */
function tmk_conv_view_link() {
	$token = tmk_conv_view_token();
	return '' === $token ? '' : home_url( '/area-team/consultazione/' . $token . '/' );
}

/** Crea, rigenera o spegne il link riservato. Solo per chi decide; torna al registro con l'esito. */
function tmk_conv_team_handle_link( $action ) {
	if ( ! tmk_conv_can_decide() ) {
		wp_die( 'Questo account non può gestire il link di consultazione.', '', array( 'response' => 403 ) );
	}
	if ( 'link_disattiva' === $action ) {
		delete_option( TMK_CONV_VIEW_OPTION );
		$code = 'link_disattivato';
	} elseif ( 'link_rigenera' === $action || '' === tmk_conv_view_token() ) {
		$had  = '' !== tmk_conv_view_token();
		update_option( TMK_CONV_VIEW_OPTION, bin2hex( random_bytes( 20 ) ), false );
		$code = $had ? 'link_rigenerato' : 'link_creato';
	} else {
		$code = 'link_creato'; // «Crea» con un link gia' attivo non lo cambia: serve «Rigenera»
	}
	wp_safe_redirect( add_query_arg( 'esito', $code, tmk_conv_team_url() ) . '#link', 303 );
	exit;
}

add_action( 'init', static function () {
	if ( ! get_role( TMK_CONV_TEAM_ROLE ) ) {
		add_role( TMK_CONV_TEAM_ROLE, 'Consultazione convenzioni', array( TMK_CONV_TEAM_CAP => true ) );
	}
} );

function tmk_conv_team_reader( $user = null ) {
	$user = $user ?: wp_get_current_user();
	// Vale per entrambi i ruoli del registro (consultazione e gestione): restano confinati al registro.
	return $user instanceof WP_User
		&& array() !== array_intersect( array( TMK_CONV_TEAM_ROLE, TMK_CONV_MANAGER_ROLE ), (array) $user->roles )
		&& ! user_can( $user, 'manage_options' );
}

add_filter( 'login_redirect', static function ( $url, $requested, $user ) {
	return tmk_conv_team_reader( $user ) ? tmk_conv_team_url() : $url;
}, 20, 3 );

add_action( 'admin_init', static function () {
	if ( tmk_conv_team_reader() ) {
		wp_die( 'Questo account può consultare soltanto il registro convenzioni.', '', array( 'response' => 403 ) );
	}
}, 0 );
add_filter( 'show_admin_bar', static function ( $show ) {
	return tmk_conv_team_reader() ? false : $show;
} );
add_filter( 'rest_authentication_errors', static function ( $error ) {
	return tmk_conv_team_reader() ? new WP_Error( 'tmk_conv_denied', 'Accesso negato.', array( 'status' => 403 ) ) : $error;
}, 101 );
add_filter( 'wp_is_application_passwords_available_for_user', static function ( $allowed, $user ) {
	return tmk_conv_team_reader( $user ) ? false : $allowed;
}, 10, 2 );

add_filter( 'authenticate', static function ( $user ) {
	if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST && $user instanceof WP_User && tmk_conv_team_reader( $user ) ) {
		return new WP_Error( 'tmk_conv_denied', 'Accesso negato.' );
	}
	return $user;
}, 100 );

function tmk_conv_team_fields() {
	$fields = array(
		'source' => 'Origine', 'created' => 'Data di invio / attivazione', 'stato' => 'Stato', 'decisione' => 'Data di approvazione / decisione',
		'azienda' => 'Azienda', 'email' => 'Email',
		'citta' => 'Città selezionate', 'dipendenti' => 'Dipendenti', 'settore' => 'Settore',
		'sito_web' => 'Sito web', 'id_richiesta' => 'ID richiesta', 'privacy' => 'Consenso privacy', 'excel_total' => 'Totale (Excel)',
		'mail' => 'Email di esito',
	);
	if ( ! tmk_conv_can_decide() ) {
		unset( $fields['mail'] ); // l'esito dell'email interessa solo a chi decide
	}
	return $fields;
}

/** Colonne che non esistono come campi del modulo (calcolate o provenienti da altre tabelle). */
function tmk_conv_team_virtual_fields() {
	return array( 'source', 'created', 'excel_total', 'stato', 'decisione', 'mail' );
}

/** Città tra cui scegliere nei filtri: le stesse opzioni del modulo pubblico. */
function tmk_conv_team_cities() {
	return array( 'Milano', 'Roma', 'Bologna', 'Rimini', 'Reggio Calabria' );
}

/** Valori multipli del filtro (caselle): solo stringhe, solo città note. */
function tmk_conv_team_post_cities() {
	if ( ! isset( $_POST['citta'] ) || ! is_array( $_POST['citta'] ) ) {
		return array();
	}
	$posted = array_map(
		static function ( $v ) {
			return is_string( $v ) ? sanitize_text_field( wp_unslash( $v ) ) : '';
		},
		$_POST['citta']
	);
	return array_values( array_intersect( tmk_conv_team_cities(), $posted ) );
}

function tmk_conv_team_post( $key ) {
	return isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
}

/** Historical rows stay outside Elementor: an activation date does not imply a form submission. */
function tmk_conv_team_history_table() {
	global $wpdb;
	return $wpdb->prefix . 'tmk_conv_history';
}

function tmk_conv_team_install_history() {
	if ( '1' === get_option( 'tmk_conv_history_schema' ) ) {
		return;
	}
	global $wpdb;
	$table = tmk_conv_team_history_table();
	$sql = "CREATE TABLE IF NOT EXISTS $table (
		source_row int unsigned NOT NULL PRIMARY KEY,
		activation_gmt datetime DEFAULT NULL,
		azienda text NOT NULL,
		email text NOT NULL,
		citta text NOT NULL,
		dipendenti text NOT NULL,
		excel_total text NOT NULL
	) ENGINE=InnoDB " . $wpdb->get_charset_collate();
	if ( false === $wpdb->query( $sql ) ) {
		wp_die( 'Archivio storico temporaneamente indisponibile.', '', array( 'response' => 503 ) );
	}
	update_option( 'tmk_conv_history_schema', '1', false );
}

/** A single row per submission. Apply filters to the pivoted fields so all columns stay available. */
function tmk_conv_team_query( $filters, $page, $export = false ) {
	global $wpdb;
	$forms = array_values( array_filter( tmk_conv_form_ids() ) );
	if ( ! $forms ) {
		return array( array(), 0, 1 );
	}
	$fields = tmk_conv_team_fields();
	foreach ( tmk_conv_team_virtual_fields() as $virtual ) {
		unset( $fields[ $virtual ] );
	}
	$columns = array();
	foreach ( array_keys( $fields ) as $key ) {
		$columns[] = $wpdb->prepare( "MAX(CASE WHEN v.`key`=%s THEN v.value END) AS `$key`", $key );
	}
	$placeholders = implode( ',', array_fill( 0, count( $forms ), '%s' ) );
	$where = $wpdb->prepare( "s.element_id IN ($placeholders) AND s.status <> 'trash'", $forms );
	// 1.25.0 — stato della richiesta: senza decisione e' "pending" se arrivata dopo l'attivazione del
	// nuovo flusso, "legacy" se precedente (gestita a mano: non va mai trattata come nuova).
	if ( ! tmk_conv_decisions_install() ) {
		wp_die( 'Registro temporaneamente indisponibile.', '', array( 'response' => 503 ) );
	}
	$dec   = tmk_conv_decisions_table();
	$since = $wpdb->prepare( '%s', tmk_conv_decisions_since() );
	$live = "SELECT s.id, 'Modulo' AS source, s.created_at_gmt AS created," . implode( ',', $columns ) . ", '' AS excel_total, CASE WHEN d.status IS NOT NULL THEN d.status WHEN s.created_at_gmt < $since THEN 'legacy' ELSE 'pending' END AS stato, d.decided_gmt AS decided, COALESCE(d.mail_status,'') AS mail FROM {$wpdb->prefix}e_submissions s LEFT JOIN {$wpdb->prefix}e_submissions_values v ON v.submission_id=s.id LEFT JOIN $dec d ON d.submission_id=s.id WHERE $where GROUP BY s.id,s.created_at_gmt,d.status,d.decided_gmt,d.mail_status"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	tmk_conv_team_install_history();
	$history = "SELECT source_row AS id, 'Storico Excel' AS source, activation_gmt AS created, azienda, email, citta, dipendenti, '' AS settore, '' AS sito_web, '' AS id_richiesta, '' AS privacy, excel_total, 'accepted' AS stato, activation_gmt AS decided, '' AS mail FROM " . tmk_conv_team_history_table();
	$select = " FROM ($live UNION ALL $history) entries WHERE 1=1";
	// Chi puo' solo consultare vede esclusivamente le convenzioni attive: richieste in attesa, rifiutate
	// e precedenti restano riservate a chi decide.
	$stato_map = array( 'in_attesa' => 'pending', 'attive' => 'accepted', 'rifiutate' => 'rejected', 'precedenti' => 'legacy' );
	$stato     = tmk_conv_can_decide() ? (string) ( $filters['stato'] ?? '' ) : 'attive';
	if ( 'tutte' !== $stato ) {
		$select .= $wpdb->prepare( ' AND stato = %s', $stato_map[ $stato ] ?? 'pending' );
	}
	foreach ( array( 'dal', 'al' ) as $key ) {
		// Chi consulta non vede le date: non filtra nemmeno per quelle.
		if ( '' === $filters[ $key ] || ! tmk_conv_can_decide() ) {
			continue;
		}
		$date = DateTimeImmutable::createFromFormat( '!Y-m-d', $filters[ $key ], wp_timezone() );
		if ( ! $date || $date->format( 'Y-m-d' ) !== $filters[ $key ] ) {
			wp_die( 'Data non valida.', '', array( 'response' => 400 ) );
		}
		$op = '>=';
		if ( 'al' === $key ) {
			$date = $date->modify( '+1 day' );
			$op = '<';
		}
		$select .= $wpdb->prepare( " AND created $op %s", $date->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' ) );
	}
	if ( '' !== $filters['q'] ) {
		$like = '%' . $wpdb->esc_like( $filters['q'] ) . '%';
		if ( tmk_conv_can_decide() ) {
			$select .= $wpdb->prepare( ' AND (azienda LIKE %s OR email LIKE %s OR id_richiesta LIKE %s)', $like, $like, $like );
		} else {
			// Chi consulta cerca solo per nome azienda: con email e ID la ricerca permetterebbe di "indovinare" dati che non vede.
			$select .= $wpdb->prepare( ' AND azienda LIKE %s', $like );
		}
	}
	$cities = array_values( array_filter( array_map( 'strval', (array) ( $filters['citta'] ?? array() ) ), 'strlen' ) );
	if ( $cities ) {
		$likes = array();
		foreach ( $cities as $city ) {
			$likes[] = $wpdb->prepare( 'citta LIKE %s', '%' . $wpdb->esc_like( $city ) . '%' );
		}
		$select .= ' AND (' . implode( ' OR ', $likes ) . ')';
	}
	$total = $export ? 0 : (int) $wpdb->get_var( 'SELECT COUNT(*)' . $select );
	$page  = min( max( 1, $page ), max( 1, (int) ceil( $total / 50 ) ) );
	$limit = $export ? '' : $wpdb->prepare( ' LIMIT 50 OFFSET %d', ( $page - 1 ) * 50 );
	$rows  = $wpdb->get_results( 'SELECT *' . $select . " ORDER BY created DESC, source ASC, CASE WHEN source = 'Storico Excel' THEN id END ASC, id DESC" . $limit, ARRAY_A );
	if ( $wpdb->last_error ) {
		wp_die( 'Registro temporaneamente indisponibile.', '', array( 'response' => 503 ) );
	}
	$stati = array( 'pending' => 'In attesa', 'accepted' => 'Attiva', 'rejected' => 'Rifiutata', 'legacy' => 'Precedente al nuovo flusso' );
	$mails = array( 'sent' => 'Inviata', 'failed' => 'Non inviata', 'pending' => 'In invio' );
	foreach ( $rows as &$row ) {
		$format = 'Storico Excel' === $row['source'] ? 'd/m/Y' : 'd/m/Y H:i';
		$row['decisione'] = $row['decided'] ? get_date_from_gmt( $row['decided'], $format ) : '';
		if ( $row['created'] ) {
			$row['created'] = get_date_from_gmt( $row['created'], $format );
		}
		$row['stato_raw'] = $row['stato'];
		$row['mail_raw']  = $row['mail'];
		$row['stato']     = $stati[ $row['stato'] ] ?? $row['stato'];
		$row['mail']      = $mails[ $row['mail'] ] ?? '';
	}
	unset( $row );
	return array( $rows, $total, $page );
}

/** Numero di voci per ogni stato, con gli altri filtri applicati. Solo per chi decide (chi consulta ha un solo stato). */
function tmk_conv_team_counts( array $filters ) {
	$counts = array();
	if ( ! tmk_conv_can_decide() ) {
		return $counts;
	}
	foreach ( array( 'in_attesa', 'attive', 'rifiutate', 'precedenti', 'tutte' ) as $stato ) {
		$counts[ $stato ] = (int) tmk_conv_team_query( array_merge( $filters, array( 'stato' => $stato ) ), 1 )[1];
	}
	return $counts;
}

/**
 * Ordine delle colonne a schermo: prima chi e' (azienda) e a che punto e' (stato), poi i dettagli.
 * L'esportazione Excel usa invece tmk_conv_team_fields() cosi' com'e': non cambia.
 */
function tmk_conv_team_display_fields() {
	$fields = tmk_conv_team_fields();
	// Chi consulta (account di sola lettura o link riservato) vede solo azienda, stato e citta': e' la stessa regola
	// per lo schermo e per l'Excel, che usa questo elenco.
	$basic = array( 'azienda', 'stato', 'citta' );
	$order  = array( 'azienda', 'stato', 'citta', 'created', 'decisione', 'email', 'dipendenti', 'settore', 'sito_web', 'source', 'id_richiesta', 'privacy', 'excel_total', 'mail' );
	$out    = array();
	foreach ( $order as $key ) {
		if ( isset( $fields[ $key ] ) ) {
			$out[ $key ] = $fields[ $key ];
		}
	}
	$all = $out + $fields; // rete di sicurezza: un campo nuovo non sparisce dalla tabella
	if ( tmk_conv_can_decide() ) {
		return $all;
	}
	$basic_fields = array_intersect_key( $all, array_flip( $basic ) );
	if ( isset( $basic_fields['citta'] ) ) {
		$basic_fields['citta'] = 'Città';
	}
	return $basic_fields;
}

/**
 * 1.25.0 — fogli dell'Excel. Il primo, "Convenzioni", rispecchia il registro: le convenzioni attive, con le
 * stesse colonne e nello stesso ordine che si vedono a schermo. Solo per chi decide c'e' anche "Rifiutate",
 * un foglio NASCOSTO con lo storico dei rifiuti: non si vede tra le schede e chi consulta non lo riceve affatto
 * (non e' una questione di nasconderlo: nel suo file non esiste). Ricerca, date e citta' scelte nei filtri si
 * applicano a entrambi i fogli; lo stato no, perche' ogni foglio ha il proprio.
 */
function tmk_conv_team_export_sheets( array $filters ) {
	$fields = tmk_conv_team_display_fields();
	$active = array_merge( $filters, array( 'stato' => 'attive' ) );
	list( $rows ) = tmk_conv_team_query( $active, 1, true );
	$sheets = array( array( 'name' => 'Convenzioni', 'fields' => $fields, 'rows' => $rows ) );
	if ( tmk_conv_can_decide() ) {
		list( $rejected ) = tmk_conv_team_query( array_merge( $filters, array( 'stato' => 'rifiutate' ) ), 1, true );
		$sheets[] = array( 'name' => 'Rifiutate', 'fields' => $fields, 'rows' => $rejected );
	}
	return $sheets;
}

function tmk_conv_team_table( $rows, $total, $page ) {
	$pages     = max( 1, (int) ceil( $total / 50 ) );
	$can_decide = tmk_conv_can_decide();
	$all       = tmk_conv_team_display_fields();
	// A schermo le colonne di tutti i giorni; il resto (settore, sito, origine, ID, privacy...) sta in «Altri dati»
	// sotto il nome dell'azienda: tutto resta consultabile, ma la tabella entra nello schermo senza scorrere di lato.
	// L'Excel invece ha tutte le colonne.
	$main_keys = $can_decide ? array( 'azienda', 'stato', 'citta', 'created', 'decisione', 'email', 'dipendenti' ) : array_keys( $all );
	$columns   = array_intersect_key( $all, array_flip( $main_keys ) );
	$more      = array_diff_key( $all, $columns ); // vuoto per chi consulta: ha gia' solo le tre colonne
	?>
	<?php if ( $can_decide ) : ?>
	<p class="tmk-team-meta"><strong><?php echo esc_html( $total ); ?></strong> <?php echo 1 === (int) $total ? 'richiesta' : 'richieste'; ?> · dalla più recente, poi quelle senza data</p>
	<?php else : ?>
	<p class="tmk-team-meta"><strong><?php echo esc_html( $total ); ?></strong> <?php echo 1 === (int) $total ? 'convenzione attiva' : 'convenzioni attive'; ?></p>
	<?php endif; ?>
	<?php if ( $rows ) : ?>
	<div class="scroll" tabindex="0" role="region" aria-label="Tabella richieste"><table class="tmk-team-table" role="table"><thead><tr role="row">
	<?php foreach ( $columns as $label ) : ?><th scope="col" role="columnheader"><?php echo esc_html( $label ); ?></th><?php endforeach; ?>
	<?php if ( $can_decide ) : ?><th scope="col" role="columnheader" class="col-actions">Azioni</th><?php endif; ?>
	</tr></thead><tbody>
	<?php foreach ( $rows as $row ) : ?><tr role="row"><?php foreach ( $columns as $key => $label ) : ?><td role="cell" data-key="<?php echo esc_attr( $key ); ?>" data-label="<?php echo esc_attr( $label ); ?>"><?php
		if ( 'stato' === $key ) {
			$stato_txt = (string) ( $row[ $key ] ?? '' );
			$short     = 'legacy' === ( $row['stato_raw'] ?? '' ) ? 'Precedente' : $stato_txt; // «Precedente al nuovo flusso» allargava la colonna
			echo '<span class="st st-' . esc_attr( $row['stato_raw'] ?? '' ) . '" title="' . esc_attr( $stato_txt ) . '">' . esc_html( $short ) . '</span>';
		} elseif ( 'email' === $key ) {
			// Piu' indirizzi nella stessa cella (separati da spazio, «;» o virgola): uno per riga, mai spezzati a meta'.
			$addresses = preg_split( '/[\s;,]+/', trim( (string) ( $row[ $key ] ?? '' ) ), -1, PREG_SPLIT_NO_EMPTY );
			echo implode( '<br>', array_map( 'esc_html', $addresses ) );
		} elseif ( 'citta' === $key ) {
			echo esc_html( preg_replace( '/\s*,\s*/', ', ', (string) ( $row[ $key ] ?? '' ) ) ); // «Milano,Roma» -> «Milano, Roma»
		} else {
			echo esc_html( $row[ $key ] ?? '' );
		}
		if ( 'azienda' === $key ) {
			$extra = array();
			foreach ( $more as $mkey => $mlabel ) {
				$val = trim( (string) ( $row[ $mkey ] ?? '' ) );
				if ( '' !== $val ) {
					$extra[ $mlabel ] = $val;
				}
			}
			if ( $extra ) {
				echo '<details class="tmk-team-more"><summary>Altri dati</summary><dl>';
				foreach ( $extra as $mlabel => $val ) {
					echo '<dt>' . esc_html( $mlabel ) . '</dt><dd>' . esc_html( $val ) . '</dd>';
				}
				echo '</dl></details>';
			}
		}
	?></td><?php endforeach; ?><?php if ( $can_decide ) : ?><td role="cell" class="col-actions" data-key="azioni" data-label="Azioni"><?php tmk_conv_team_actions( $row ); ?></td><?php endif; ?>
	</tr><?php endforeach; ?>
	</tbody></table></div>
	<?php else : ?><p class="tmk-team-empty"><strong>Nessuna richiesta</strong>Nessun risultato con questi filtri. Prova ad allargare le date o ad azzerarli.</p><?php endif; ?>
	<?php if ( $pages > 1 ) : ?><nav class="tmk-team-pages" aria-label="Pagine"><?php if ( $page > 1 ) : ?><button class="tmk-cta tmk-cta--secondary tmk-cta--sm" form="filters" name="pagina" value="<?php echo (int) $page - 1; ?>">Precedente</button><?php endif; ?>
	<span>Pagina <?php echo (int) $page; ?> di <?php echo (int) $pages; ?></span>
	<?php if ( $page < $pages ) : ?><button class="tmk-cta tmk-cta--secondary tmk-cta--sm" form="filters" name="pagina" value="<?php echo (int) $page + 1; ?>">Successiva</button><?php endif; ?></nav><?php endif; ?>
	<?php
}

/**
 * 1.25.0 — indirizzo corto per chi lavora nei ristoranti: /area-team/ porta al registro (e, se non c'e'
 * ancora una sessione, prima al login). Cosi' basta ricordare o salvare un solo indirizzo.
 */
add_action( 'template_redirect', static function () {
	$path = untrailingslashit( (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ) );
	if ( untrailingslashit( (string) wp_parse_url( home_url( '/area-team/' ), PHP_URL_PATH ) ) === $path ) {
		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow' );
		wp_safe_redirect( tmk_conv_team_url(), 302 );
		exit;
	}
}, -1 );

add_action( 'template_redirect', static function () {
	$path      = untrailingslashit( (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ) );
	$is_main   = untrailingslashit( (string) wp_parse_url( home_url( '/area-team/convenzioni/' ), PHP_URL_PATH ) ) === $path;
	$link_mode = false;
	if ( ! $is_main ) {
		// Link riservato per i ristoranti: /area-team/consultazione/{codice}/. Un codice sbagliato o un link spento
		// non rivelano niente: si esce e WordPress risponde col suo normale 404.
		$base = untrailingslashit( (string) wp_parse_url( home_url( '/area-team/consultazione/' ), PHP_URL_PATH ) ) . '/';
		if ( 0 !== strpos( $path, $base ) ) {
			return;
		}
		$given = substr( $path, strlen( $base ) );
		$token = tmk_conv_view_token();
		if ( '' === $token || ! is_string( $given ) || ! hash_equals( $token, $given ) ) {
			return;
		}
		$link_mode                     = true;
		$GLOBALS['tmk_conv_link_view'] = home_url( '/area-team/consultazione/' . $token . '/' );
	}
	nocache_headers();
	header( 'Cache-Control: private, no-store, max-age=0, must-revalidate' );
	header( 'X-Robots-Tag: noindex, nofollow, noarchive' );
	header( 'Referrer-Policy: no-referrer' );
	header( 'X-Content-Type-Options: nosniff' );
	header( 'X-Frame-Options: DENY' );
	if ( ! $link_mode ) {
		if ( ! is_user_logged_in() ) {
			auth_redirect();
			exit;
		}
		if ( ! current_user_can( TMK_CONV_TEAM_CAP ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Accesso riservato al team convenzioni.', '', array( 'response' => 403 ) );
		}
	}
	$action = tmk_conv_team_post( 'azione' );
	if ( $link_mode ) {
		// Solo lettura: l'unica cosa che si puo' chiedere e' l'elenco (o il suo Excel). Nessuna azione che modifichi
		// qualcosa e quindi nessun bisogno del controllo di sessione.
		if ( ! in_array( $action, array( 'lista', 'xlsx' ), true ) ) {
			$action = '';
		}
	} elseif ( 'POST' === $_SERVER['REQUEST_METHOD'] && ! wp_verify_nonce( tmk_conv_team_post( '_wpnonce' ), 'tmk_team_read' ) ) {
		wp_die( 'Sessione scaduta. Riapri il registro.', '', array( 'response' => 403 ) );
	}
	// 1.25.0 — accetta / rifiuta / reinvia l'email di esito: risponde con un redirect e termina.
	if ( ! $link_mode && 'POST' === $_SERVER['REQUEST_METHOD'] && in_array( $action, array( 'decidi', 'reinvia' ), true ) ) {
		tmk_conv_team_handle_decision( $action );
	}
	if ( ! $link_mode && 'POST' === $_SERVER['REQUEST_METHOD'] && in_array( $action, array( 'link_crea', 'link_rigenera', 'link_disattiva' ), true ) ) {
		tmk_conv_team_handle_link( $action );
	}
	status_header( 200 );
	$filters = array();
	foreach ( array( 'q', 'dal', 'al', 'stato' ) as $key ) {
		$filters[ $key ] = tmk_conv_team_post( $key );
	}
	$filters['citta'] = tmk_conv_team_post_cities();
	// Chi decide parte da tutte le voci (le richieste da decidere sono le piu' recenti, quindi in cima); chi consulta
	// vede sempre e solo le attive, senza date e senza ricerca su email e ID.
	if ( tmk_conv_can_decide() ) {
		$filters['stato'] = '' === $filters['stato'] ? 'tutte' : $filters['stato'];
	} else {
		$filters['stato'] = 'attive';
		$filters['dal']   = '';
		$filters['al']    = '';
	}
	$page = max( 1, (int) tmk_conv_team_post( 'pagina' ) );
	if ( 'xlsx' === $action ) {
		require_once __DIR__ . '/conventions-team-xlsx.php';
		tmk_conv_team_xlsx( tmk_conv_team_export_sheets( $filters ) );
		exit;
	}
	list( $rows, $total, $page ) = tmk_conv_team_query( $filters, $page );
	header( 'Content-Type: text/html; charset=UTF-8' );
	if ( 'lista' === $action ) {
		tmk_conv_team_table( $rows, $total, $page );
		// Aggiornamento dal vivo: insieme all'elenco arrivano i numeri aggiornati accanto a ogni stato.
		if ( tmk_conv_can_decide() ) {
			echo '<div hidden data-tmk-counts="' . esc_attr( wp_json_encode( tmk_conv_team_counts( $filters ) ) ) . '"></div>';
		}
		exit;
	}
	require __DIR__ . '/conventions-team-view.php';
	exit;
}, 0 );
