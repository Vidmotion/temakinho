<?php
/**
 * Prove locali: casella di test per le email di esito.
 *
 * Se accanto a questo file esiste `mailbox.local` (una sola riga con un indirizzo email), le email
 * di esito partono da quell'indirizzo e arrivano a quell'indirizzo, qualunque sia il referente
 * dell'azienda. Il file e' escluso da Git: l'indirizzo non va mai scritto nel codice, il repository
 * e' pubblico. Senza il file non cambia nulla.
 *
 * Usa i due punti di aggancio del plugin: `tmk_conv_sender_email` (gia' esistente) e
 * `tmk_conv_outcome_recipient` (aggiunto in 1.25.0).
 */
defined( 'ABSPATH' ) || exit;

function tmk_test_mailbox() {
	static $box = null;
	if ( null === $box ) {
		$box  = '';
		$file = __DIR__ . '/mailbox.local';
		if ( is_readable( $file ) ) {
			$value = trim( (string) file_get_contents( $file ) );
			$box   = is_email( $value ) ? $value : '';
		}
	}
	return $box;
}

if ( '' !== tmk_test_mailbox() ) {
	add_filter( 'tmk_conv_sender_email', 'tmk_test_mailbox' );
	add_filter( 'tmk_conv_outcome_recipient', 'tmk_test_mailbox' );
}
