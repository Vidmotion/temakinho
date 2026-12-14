<?php
// Prova della rete di sicurezza dello staging con dati veri (inc. posta, Brevo, HTTP esterno).
//   php ops/convenzioni/tests/test_staging_guard.php
define( 'ABSPATH', '/x/' );
$bad = isset( $argv[1] ) && 'badbox' === $argv[1];
putenv( 'TMK_STAGING=1' ); putenv( 'TMK_TEST_MAILBOX=' . ( $bad ? 'non-valida' : 'prova@example.test' ) ); putenv( 'TMK_STAGING_REAL_DATA=1' );
$F = array();
function add_filter( $t, $cb, $p = 10, $n = 1 ) { global $F; $F[ $t ][] = $cb; }
function add_action( $t, $cb, $p = 10, $n = 1 ) { global $F; $F[ $t ][] = $cb; }
function is_email( $e ) { return (bool) filter_var( $e, FILTER_VALIDATE_EMAIL ); }
function wp_parse_url( $u, $c = -1 ) { return parse_url( $u, $c ); }
class WP_Error { public $code; function __construct( $c = '', $m = '' ) { $this->code = $c; } }
function wp_robots_no_robots() {}
require __DIR__ . '/../staging/tmk-conv-staging.php';
$ok = 0; $ko = 0;
function t( $n, $c ) { global $ok, $ko; echo ( $c ? 'ok   ' : 'FAIL ' ) . $n . "\n"; $c ? $ok++ : $ko++; }

if ( $bad ) {
t( 'casella non valida: la posta non va al cliente', ( $F['wp_mail'][0]( array( 'to' => 'cliente@azienda.it', 'subject' => 's', 'headers' => array(), 'message' => 'm' ) ) )['to'] !== 'cliente@azienda.it' );
echo "\n" . ( $ko ? "$ko prove fallite\n" : "Tutte le prove superate\n" );
exit( $ko ? 1 : 0 );
}
$mail = $F['wp_mail'][0]( array( 'to' => array( 'cliente@azienda.it', 'altro@azienda.it' ), 'subject' => 'Ciao',
	'headers' => array( 'Cc: boss@azienda.it', 'BCC: x@y.it', 'Reply-To: cliente@azienda.it', 'From: a@b.it' ), 'message' => 'm' ) );
t( 'destinatario = solo casella di prova', $mail['to'] === 'prova@example.test' );
t( 'Cc e Ccn eliminati', ! preg_grep( '/^(cc|bcc):/i', $mail['headers'] ) );
t( 'Reply-To e From restano (non spediscono)', count( $mail['headers'] ) === 2 );
t( 'oggetto mostra i destinatari originali', false !== strpos( $mail['subject'], 'cliente@azienda.it, altro@azienda.it' ) );
$mail = $F['wp_mail'][0]( array( 'to' => 'x@y.it', 'subject' => 's', 'headers' => "Cc: z@z.it\nFrom: a@b.it", 'message' => 'm' ) );
t( 'intestazioni testuali: Cc tolto', ! preg_grep( '/^cc:/i', $mail['headers'] ) );

$pl = $F['option_active_plugins'][0]( array( 'elementor/elementor.php', 'mailin/sendinblue.php', 'brevo/brevo.php', 'wp-mail-smtp/wp_mail_smtp.php', 'tmk-design-system/tmk-design-system.php' ) );
t( 'Brevo/Sendinblue/WP Mail SMTP disattivati, gli altri restano', $pl === array( 'elementor/elementor.php', 'tmk-design-system/tmk-design-system.php' ) );

$h = $F['pre_http_request'][0];
t( 'chiamata a Brevo bloccata', $h( false, array(), 'https://api.brevo.com/v3/contacts' ) instanceof WP_Error );
t( 'webhook generico bloccato', $h( false, array(), 'https://hooks.zapier.com/x' ) instanceof WP_Error );
t( 'wordpress.org consentito', $h( false, array(), 'https://api.wordpress.org/core/version-check/1.7/' ) === false );

$out = array(); exec( PHP_BINARY . ' ' . escapeshellarg( __FILE__ ) . ' badbox', $out, $rc );
echo implode( "\n", $out ) . "\n";
$ko += $rc ? 1 : 0;
echo "\n" . ( $ko ? "$ko prove fallite\n" : "Tutte le prove superate\n" );
exit( $ko ? 1 : 0 );
