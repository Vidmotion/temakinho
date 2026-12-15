<?php
/**
 * Menu degli aeroporti (Fiumicino e Linate, gestiti da Autogrill).
 *
 * Chi arriva dal QR code atterra su una pagina con il solo PDF sfogliabile del menu. Con il menu
 * del sito in testa finiva nei menu degli altri ristoranti. Su queste quattro pagine:
 *   - il menu in testa (anche il burger del telefono) mostra solo ITALIANO e ENGLISH, che portano
 *     alla stessa pagina nell'altra lingua dello stesso aeroporto;
 *   - sopra il PDF compaiono gli stessi due pulsanti, grandi, cosi' non serve nemmeno aprire il burger;
 *   - su telefono il PDF si ingrandisce da solo (js/pages/airport-menu.js).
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
 * Sostituisce le voci del menu in testa con le due lingue. Vale per tutte le chiamate che disegnano
 * quel menu, quindi anche per il burger del telefono, che ne e' una copia.
 */
add_filter( 'wp_nav_menu_objects', function ( $items, $args ) {
	$context = tmk_airport_menu_context();
	if ( ! $context || ! tmk_airport_menu_is_header_menu( $args ) ) {
		return $items;
	}
	$out   = array();
	$order = 1;
	foreach ( tmk_airport_menu_targets( $context ) as $lang => $target ) {
		$item = wp_setup_nav_menu_item( (object) array(
			'ID'               => -$order,
			'db_id'            => -$order,
			'post_type'        => 'nav_menu_item',
			'post_status'      => 'publish',
			'post_title'       => $target['label'],
			'title'            => $target['label'],
			'url'              => $target['url'],
			'menu_item_parent' => 0,
			'object_id'        => -$order,
			'object'           => 'custom',
			'type'             => 'custom',
			'type_label'       => 'Link personalizzato',
			'target'           => '',
			'attr_title'       => '',
			'description'      => '',
			'classes'          => array( 'menu-item', 'menu-item-type-custom', 'tmk-airport-lang-item', 'tmk-airport-lang-item--' . $lang ),
			'xfn'              => '',
			'menu_order'       => $order,
		) );
		if ( $target['current'] ) {
			$item->current   = true;
			$item->classes[] = 'current-menu-item';
		}
		$out[] = $item;
		$order++;
	}
	// Nessuna pagina pubblicata: meglio lasciare il menu com'e' che mostrarne uno vuoto.
	return $out ? $out : $items;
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
 * Pulsanti lingua in cima alla pagina, prima del PDF. Dopo wpautop e do_shortcode (priorita' 20):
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
	if ( count( $targets ) < 2 ) {
		return $content;
	}
	$html  = '<h1 class="tmk-sr-only">' . esc_html( $context['title'] ) . '</h1>';
	$html .= '<nav class="tmk-airport-lang" aria-label="Lingua del menu · Menu language">';
	foreach ( $targets as $lang => $target ) {
		$html .= '<a class="tmk-airport-lang__btn' . ( $target['current'] ? ' is-current' : '' ) . '"'
			. ' href="' . esc_url( $target['url'] ) . '"'
			. ' lang="' . esc_attr( $lang ) . '" hreflang="' . esc_attr( $lang ) . '"'
			. ( $target['current'] ? ' aria-current="page"' : '' ) . '>'
			. esc_html( $target['label'] ) . '</a>';
	}
	$html .= '</nav>';
	return $html . $content;
}, 20 );
