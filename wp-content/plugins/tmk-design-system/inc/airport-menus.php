<?php
/**
 * Menu degli aeroporti (Fiumicino e Linate, gestiti da Autogrill).
 *
 * Chi arriva dal QR code atterra su una pagina con il solo PDF sfogliabile del menu. Con il menu
 * del sito in testa finiva nei menu degli altri ristoranti. Su queste quattro pagine:
 *   - il menu in testa (anche il burger del telefono) e' vuoto e nascosto: restano il logo, che porta
 *     alla home come ovunque, e "Prenota ora";
 *   - sopra il PDF compaiono un pulsante INDIETRO, che porta alla pagina del ristorante (Fiumicino o
 *     Linate), e i due pulsanti ITALIANO / ENGLISH, che portano alla stessa pagina nell'altra lingua
 *     dello stesso aeroporto. Le lingue stanno solo li', non anche in testa.
 *
 * Le pagine e i loro PDF restano contenuti di WordPress, modificabili dal pannello come prima. Questo
 * file non cambia ne' pagine ne' menu salvati: agisce solo al momento di mostrare la pagina.
 * "Prenota ora" e il logo non sono toccati (D-32).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Aeroporto => slug della pagina italiana e di quella inglese. Aggiungere un aeroporto = una riga.
 *
 * @return array<string, array{it:string, en:string}>
 */
function tmk_airport_menu_pages() {
	return (array) apply_filters( 'tmk_airport_menu_pages', array(
		'fiumicino' => array( 'it' => 'menu-fiumicino-ita', 'en' => 'menu-fiumicino-eng' ),
		'linate'    => array( 'it' => 'menu-linate-ita', 'en' => 'menu-linate-eng' ),
	) );
}

/** Etichette dei due pulsanti: scritte nella lingua che indicano, come si fa per i selettori di lingua. */
function tmk_airport_menu_labels() {
	return array( 'it' => 'Italiano', 'en' => 'English' );
}

/**
 * Aeroporto => slug del ristorante (CPT location) a cui riporta il pulsante Indietro.
 *
 * @return array<string, string>
 */
function tmk_airport_menu_back_slugs() {
	return (array) apply_filters( 'tmk_airport_menu_back_slugs', array(
		'fiumicino' => 'fiumicino',
		'linate'    => 'linate',
	) );
}

/**
 * Destinazione del pulsante Indietro: la pagina del ristorante dell'aeroporto, o null se non esiste o
 * non e' pubblicata (meglio nessun pulsante di un link rotto). Il testo segue la lingua della pagina.
 *
 * @return array{url:string, label:string, aria:string}|null
 */
function tmk_airport_menu_back( $context ) {
	$slug = tmk_airport_menu_back_slugs()[ $context['airport'] ] ?? '';
	if ( '' === $slug ) {
		return null;
	}
	$loc = get_page_by_path( $slug, OBJECT, 'location' );
	if ( ! $loc || 'publish' !== $loc->post_status ) {
		return null;
	}
	$name = get_the_title( $loc );
	if ( 'en' === $context['lang'] ) {
		return array(
			'url'   => get_permalink( $loc ),
			'label' => 'Back',
			'aria'  => 'Back to the ' . $name . ' restaurant page',
		);
	}
	return array(
		'url'   => get_permalink( $loc ),
		'label' => 'Indietro',
		'aria'  => 'Torna alla pagina del ristorante ' . $name,
	);
}

/**
 * Aeroporto e lingua della pagina che si sta mostrando, o null se non e' una pagina menu aeroporto.
 *
 * @return array{airport:string, lang:string, title:string}|null
 */
function tmk_airport_menu_context() {
	if ( ! is_page() ) {
		return null;
	}
	$page = get_queried_object();
	if ( ! $page || empty( $page->post_name ) ) {
		return null;
	}
	foreach ( tmk_airport_menu_pages() as $airport => $slugs ) {
		foreach ( $slugs as $lang => $slug ) {
			if ( $slug === $page->post_name ) {
				return array(
					'airport' => (string) $airport,
					'lang'    => (string) $lang,
					'title'   => get_the_title( $page ),
				);
			}
		}
	}
	return null;
}

/**
 * Le due destinazioni (italiano, inglese) dello stesso aeroporto. Una lingua la cui pagina non esiste
 * o non e' pubblicata non compare: meglio un solo pulsante che un link rotto.
 *
 * @return array<string, array{label:string, url:string, current:bool}>
 */
function tmk_airport_menu_targets( $context ) {
	$slugs   = tmk_airport_menu_pages()[ $context['airport'] ] ?? array();
	$labels  = tmk_airport_menu_labels();
	$targets = array();
	foreach ( $slugs as $lang => $slug ) {
		$target = get_page_by_path( $slug );
		if ( ! $target || 'publish' !== $target->post_status ) {
			continue;
		}
		$targets[ $lang ] = array(
			'label'   => $labels[ $lang ] ?? strtoupper( $lang ),
			'url'     => get_permalink( $target ),
			'current' => $lang === $context['lang'],
		);
	}
	return $targets;
}

/** True se questa chiamata di wp_nav_menu() disegna il menu in testa (quello dell'intestazione). */
function tmk_airport_menu_is_header_menu( $args ) {
	$menu = is_object( $args ) ? ( $args->menu ?? '' ) : '';
	if ( $menu instanceof WP_Term ) {
		$menu = $menu->slug;
	}
	return 'tmk-header' === (string) $menu;
}

/**
 * Svuota il menu in testa. Vale per tutte le chiamate che disegnano quel menu, quindi anche per il
 * burger del telefono, che ne e' una copia. Il widget vuoto lo nasconde css/pages/airport-menu.css:
 * le lingue stanno solo sopra il PDF, non anche in testa.
 */
add_filter( 'wp_nav_menu_objects', function ( $items, $args ) {
	if ( ! tmk_airport_menu_context() || ! tmk_airport_menu_is_header_menu( $args ) ) {
		return $items;
	}
	return array();
}, 20, 2 );

/** Classe sul body: aggancia gli stili e lo script, e non tocca nessun'altra pagina. */
add_filter( 'body_class', function ( $classes ) {
	$context = tmk_airport_menu_context();
	if ( $context ) {
		$classes[] = 'tmk-airport-menu';
		$classes[] = 'tmk-airport-menu--' . $context['airport'];
		$classes[] = 'tmk-airport-menu--' . $context['lang'];
	}
	return $classes;
} );

/**
 * Pulsante Indietro e pulsanti lingua in cima alla pagina, prima del PDF. Dopo wpautop e do_shortcode (priorita' 20):
 * il markup e' gia' completo e non va rimaneggiato. Titolo h1 solo per i lettori di schermo:
 * la pagina non ne aveva nessuno.
 */
add_filter( 'the_content', function ( $content ) {
	if ( ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	$context = tmk_airport_menu_context();
	if ( ! $context ) {
		return $content;
	}
	$targets = tmk_airport_menu_targets( $context );
	$back    = tmk_airport_menu_back( $context );
	$html    = '<h1 class="tmk-sr-only">' . esc_html( $context['title'] ) . '</h1>';
	if ( ! $back && count( $targets ) < 2 ) {
		return $html . $content;
	}
	$html .= '<div class="tmk-airport-bar">';
	if ( $back ) {
		$html .= '<a class="tmk-airport-back" href="' . esc_url( $back['url'] ) . '" aria-label="' . esc_attr( $back['aria'] ) . '">'
			. '<svg class="tmk-airport-back__icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M15 5l-7 7 7 7"/></svg>'
			. '<span>' . esc_html( $back['label'] ) . '</span></a>';
	}
	if ( count( $targets ) >= 2 ) {
		$html .= '<nav class="tmk-airport-lang" aria-label="Lingua del menu · Menu language">';
		foreach ( $targets as $lang => $target ) {
			$html .= '<a class="tmk-airport-lang__btn' . ( $target['current'] ? ' is-current' : '' ) . '"'
				. ' href="' . esc_url( $target['url'] ) . '"'
				. ' lang="' . esc_attr( $lang ) . '" hreflang="' . esc_attr( $lang ) . '"'
				. ( $target['current'] ? ' aria-current="page"' : '' ) . '>'
				. esc_html( $target['label'] ) . '</a>';
		}
		$html .= '</nav>';
	}
	$html .= '</div>';
	return $html . $content;
}, 20 );
