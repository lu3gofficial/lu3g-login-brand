<?php
/**
 * Prove del codice a tempo (includes/class-totp.php). Da riga di comando: php tests/totp.test.php
 * Vettori di prova ufficiali della RFC 6238 (SHA-1, segreto "12345678901234567890"), ridotti a 6 cifre.
 */
define( 'LU3G_TOTP_TEST', true );
require __DIR__ . '/../includes/class-totp.php';
$n = 0; $fail = 0;
function ok( $c, $m ) { global $n, $fail; $n++; if ( ! $c ) { $fail++; echo "✗ $m\n"; } else { echo "✓ $m\n"; } }
$T = 'LU3G_Login_TOTP';
$secret = $T::b32_encode( '12345678901234567890' );
ok( 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ' === $secret, 'Base32 del segreto RFC' );
ok( '12345678901234567890' === $T::b32_decode( strtolower( substr( $secret, 0, 8 ) . ' ' . substr( $secret, 8 ) ) ), 'decodifica con minuscole e spazi' );
foreach ( array( 59 => '287082', 1111111109 => '081804', 1111111111 => '050471', 1234567890 => '005924', 2000000000 => '279037', 20000000000 => '353130' ) as $t => $want ) {
	ok( $want === $T::code( $secret, $T::step( $t ) ), "RFC 6238 t=$t → $want" );
}
$s = $T::new_secret();
ok( 32 === strlen( $s ) && 20 === strlen( $T::b32_decode( $s ) ), 'segreto nuovo: 32 caratteri, 160 bit' );
$t = 1700000000; $c = $T::code( $s, $T::step( $t ) );
ok( $T::step( $t ) === $T::verify( $s, $c, 0, $t ), 'codice attuale accettato' );
ok( false !== $T::verify( $s, substr( $c, 0, 3 ) . ' ' . substr( $c, 3 ), 0, $t ), 'spazi nel codice ignorati' );
ok( false !== $T::verify( $s, $T::code( $s, $T::step( $t ) - 1 ), 0, $t ), 'codice dei 30 secondi prima accettato' );
ok( false === $T::verify( $s, $T::code( $s, $T::step( $t ) - 2 ), 0, $t ), 'codice di un minuto prima rifiutato' );
ok( false === $T::verify( $s, $c, $T::step( $t ), $t ), 'stesso codice due volte rifiutato' );
ok( false === $T::verify( $s, '12345', 0, $t ) && false === $T::verify( $s, 'abcdef', 0, $t ), 'formati sbagliati rifiutati' );
ok( false === $T::verify( '', '123456', 0, $t ), 'senza segreto rifiutato' );
$u = $T::uri( 'ABC', 'mario@esempio.it', 'Sito di prova' );
ok( 0 === strpos( $u, 'otpauth://totp/Sito%20di%20prova:mario%40esempio.it?secret=ABC&issuer=Sito%20di%20prova' ), 'URI otpauth' );
$sealed = $T::seal( $s );
ok( 0 === strpos( $sealed, 'g:' ) && false === strpos( $sealed, $s ) && $s === $T::open( $sealed ), 'segreto cifrato e decifrato' );
ok( '' === $T::open( 'g:' . base64_encode( str_repeat( 'x', 40 ) ) ), 'segreto manomesso: vuoto' );
echo "\n$n prove, $fail fallite\n"; exit( $fail ? 1 : 0 );
