<?php
/**
 * Footer — voce «Vuoi convenzionare la tua azienda con noi?» (convenzioni aziendali, punto 1 della richiesta).
 *
 * Il footer del sito e' un template Elementor (#27): vive nel database, non in Git, e un merge non lo
 * porterebbe in produzione. Questo modulo aggiunge la voce dal codice, cosi' viaggia con il plugin e
 * compare ovunque compaia quel footer, senza ritoccare il template a mano ambiente per ambiente.
 *
 * Aggancio: in fondo all'elenco di link della colonna «Il mondo TMK» (id elemento `tmkft050l`, quello di
 * «Lavora con Noi»). E' una voce come le altre: stessa struttura, quindi stesso carattere, colore,
 * allineamento e passo dell'elenco, senza stile proprio. Se un domani il template cambia e quell'id
 * sparisce, la voce semplicemente non esce (nessun errore).
 *
 * Spegnerla: `add_filter( 'tmk_footer_convention_link', '__return_false' );`
 * Cambiare colonna: filtro `tmk_footer_convention_link_widget` (id del widget che la ospita).
 *
 * @package TMK_Design_System
 */

defined( 'ABSPATH' ) || exit;

/** Pagina del modulo di richiesta convenzione (pubblicata, vedi STATO-CV-CONVENZIONI.md). */
function tmk_footer_convention_url() {
	return (string) apply_filters( 'tmk_footer_convention_link_url', home_url( '/convenzioni-aziendali/' ) );
}

/**
 * Voce dell'elenco: stessa struttura delle altre voci del footer (`li.elementor-icon-list-item`), cosi'
 * eredita da sola carattere, colore, interlinea e comportamento al passaggio del mouse.
 */
function tmk_footer_convention_link_html() {
	return '<li class="elementor-icon-list-item tmk-footer-convention"><a href="' . esc_url( tmk_footer_convention_url() ) . '">'
		. '<span class="elementor-icon-list-text">' . esc_html__( 'Vuoi convenzionare la tua azienda con noi?', 'tmk-design-system' ) . '</span></a></li>';
}

add_filter(
	'elementor/widget/render_content',
	static function ( $content, $widget ) {
		if ( ! is_string( $content ) || ! is_object( $widget ) || ! method_exists( $widget, 'get_id' ) ) {
			return $content;
		}
		if ( ! apply_filters( 'tmk_footer_convention_link', true ) ) {
			return $content;
		}
		$target = (string) apply_filters( 'tmk_footer_convention_link_widget', 'tmkft050l' );
		if ( $widget->get_id() !== $target ) {
			return $content;
		}
		// Una sola volta per richiesta, anche se il footer venisse stampato due volte.
		static $done = false;
		if ( $done ) {
			return $content;
		}
		// In fondo all'elenco, dentro il <ul>. Se la struttura cambia e non c'e' un <ul>, meglio nessuna voce.
		$pos = strripos( $content, '</ul>' );
		if ( false === $pos ) {
			return $content;
		}
		$done = true;
		return substr( $content, 0, $pos ) . tmk_footer_convention_link_html() . substr( $content, $pos );
	},
	10,
	2
);

/**
 * Elementor conserva il codice HTML gia' compilato dei widget (cache degli elementi) e, quando lo trova,
 * non passa piu' dal filtro qui sopra: il footer gia' in cache non mostrerebbe la voce fino alla scadenza
 * della cache. Alla prima richiesta dopo il rilascio la svuotiamo una volta sola; il numero in coda al
 * nome serve per ripeterlo, se un giorno la voce cambia.
 */
add_action(
	'init',
	static function () {
		$marker = 'tmk_footer_convention_link_cache_2';
		if ( get_option( $marker ) || ! class_exists( '\Elementor\Plugin' ) ) {
			return;
		}
		$plugin = \Elementor\Plugin::$instance;
		if ( ! isset( $plugin->files_manager ) ) {
			return;
		}
		$plugin->files_manager->clear_cache();
		update_option( $marker, gmdate( 'c' ), false );
	},
	99
);
