<?php
/**
 * Codici a tempo (TOTP, RFC 6238) per la verifica in due passaggi: gli stessi di Google Authenticator, Microsoft
 * Authenticator, Authy, 1Password, Bitwarden e simili. 6 cifre, nuovo codice ogni 30 secondi, SHA-1.
 *
 * - Segreto: 20 byte casuali (random_bytes), mostrati in Base32 (RFC 4648) per l'inserimento a mano e nel QR code
 *   (otpauth://totp/...).
 * - Verifica: accetta il codice dei 30 secondi attuali, del precedente e del successivo (orologi un po' sfasati) e mai due
 *   volte lo stesso intervallo: chi intercetta un codice già usato non può riusarlo.
 * - Il segreto salvato sull'utente è cifrato (AES-256-GCM, chiave derivata dai sali di wp-config.php): copiare il database
 *   non basta per generare codici.
 *
 * Senza funzioni di WordPress tranne in seal()/open() (wp_salt): si prova da riga di comando (tests/totp.test.php).
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'LU3G_TOTP_TEST' ) ) {
	exit;
}

final class LU3G_Login_TOTP {

	const DIGITS = 6;
	const PERIOD = 30;
	const B32    = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

	/** Nuovo segreto in Base32 (32 caratteri = 160 bit). */
	public static function new_secret() {
		return self::b32_encode( random_bytes( 20 ) );
	}

	public static function b32_encode( $bin ) {
		$bits = '';
		foreach ( str_split( $bin ) as $c ) {
			$bits .= str_pad( decbin( ord( $c ) ), 8, '0', STR_PAD_LEFT );
		}
		$out = '';
		foreach ( str_split( $bits, 5 ) as $chunk ) {
			$out .= self::B32[ bindec( str_pad( $chunk, 5, '0' ) ) ];
		}
		return $out;
	}

	/** Base32 → binario (spazi, trattini e minuscole tollerati). Stringa vuota se non valido. */
	public static function b32_decode( $s ) {
		$s    = strtoupper( preg_replace( '/[\s=-]/', '', (string) $s ) );
		$bits = '';
		for ( $i = 0, $n = strlen( $s ); $i < $n; $i++ ) {
			$v = strpos( self::B32, $s[ $i ] );
			if ( false === $v ) {
				return '';
			}
			$bits .= str_pad( decbin( $v ), 5, '0', STR_PAD_LEFT );
		}
		$out = '';
		foreach ( str_split( $bits, 8 ) as $byte ) {
			if ( 8 === strlen( $byte ) ) {
				$out .= chr( bindec( $byte ) );
			}
		}
		return $out;
	}

	/** Codice per un intervallo (contatore = secondi Unix / 30). */
	public static function code( $secret_b32, $step ) {
		$key  = self::b32_decode( $secret_b32 );
		$msg  = pack( 'N*', 0 ) . pack( 'N*', $step );
		$hash = hash_hmac( 'sha1', $msg, $key, true );
		$off  = ord( $hash[19] ) & 0xf;
		$num  = ( ( ord( $hash[ $off ] ) & 0x7f ) << 24 ) | ( ord( $hash[ $off + 1 ] ) << 16 ) | ( ord( $hash[ $off + 2 ] ) << 8 ) | ord( $hash[ $off + 3 ] );
		return str_pad( (string) ( $num % ( 10 ** self::DIGITS ) ), self::DIGITS, '0', STR_PAD_LEFT );
	}

	public static function step( $time = null ) {
		return (int) floor( ( null === $time ? time() : $time ) / self::PERIOD );
	}

	/**
	 * Verifica un codice. Restituisce l'intervallo usato (da salvare come "ultimo usato") o false.
	 *
	 * @param string   $secret_b32 Segreto.
	 * @param string   $code       Codice scritto dall'utente (spazi ignorati).
	 * @param int      $last       Ultimo intervallo già usato: quelli fino a questo non valgono più.
	 * @param int|null $time       Ora (per le prove).
	 * @return int|false
	 */
	public static function verify( $secret_b32, $code, $last = 0, $time = null ) {
		$code = preg_replace( '/\s+/', '', (string) $code );
		if ( ! preg_match( '/^\d{' . self::DIGITS . '}$/', $code ) || '' === self::b32_decode( $secret_b32 ) ) {
			return false;
		}
		$now = self::step( $time );
		foreach ( array( 0, -1, 1 ) as $d ) {
			$s = $now + $d;
			if ( $s > (int) $last && hash_equals( self::code( $secret_b32, $s ), $code ) ) {
				return $s;
			}
		}
		return false;
	}

	/** Indirizzo per il QR code delle app (Key Uri Format di Google Authenticator). */
	public static function uri( $secret_b32, $account, $issuer ) {
		$label = rawurlencode( $issuer ) . ':' . rawurlencode( $account );
		return 'otpauth://totp/' . $label . '?secret=' . $secret_b32 . '&issuer=' . rawurlencode( $issuer ) . '&algorithm=SHA1&digits=' . self::DIGITS . '&period=' . self::PERIOD;
	}

	/* ---------------------------------------------------------------- cifratura del segreto salvato */

	private static function key() {
		$salt = function_exists( 'wp_salt' ) ? wp_salt( 'auth' ) : 'lu3g-test-salt';
		return hash( 'sha256', $salt . '|lu3g-2fa', true );
	}

	/** Cifra (AES-256-GCM). Senza OpenSSL resta in chiaro con un prefisso, così si riconosce. */
	public static function seal( $plain ) {
		if ( ! function_exists( 'openssl_encrypt' ) ) {
			return 'p:' . $plain;
		}
		$iv  = random_bytes( 12 );
		$tag = '';
		$ct  = openssl_encrypt( $plain, 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, $iv, $tag );
		return 'g:' . base64_encode( $iv . $tag . $ct );
	}

	public static function open( $sealed ) {
		$sealed = (string) $sealed;
		if ( 0 === strpos( $sealed, 'p:' ) ) {
			return substr( $sealed, 2 );
		}
		if ( 0 !== strpos( $sealed, 'g:' ) || ! function_exists( 'openssl_decrypt' ) ) {
			return '';
		}
		$raw = base64_decode( substr( $sealed, 2 ), true );
		if ( false === $raw || strlen( $raw ) < 29 ) {
			return '';
		}
		$plain = openssl_decrypt( substr( $raw, 28 ), 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, substr( $raw, 0, 12 ), substr( $raw, 12, 16 ) );
		return false === $plain ? '' : $plain;
	}
}
