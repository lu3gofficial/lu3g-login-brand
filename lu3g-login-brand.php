<?php
/**
 * Plugin Name:       LU3G Login Brand
 * Description:       Schermata di accesso a wp-admin nello stile LU3G, verifica in due passaggi (app di autenticazione con QR code) e, a scelta, lo stile LU3G in tutta la bacheca di WordPress.
 * Version:           1.8.1
 * Author:            LU3G
 * Author URI:        https://lu3g.it/
 * Plugin URI:        https://github.com/lu3gofficial/lu3g-login-brand
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * License:           GPL-2.0-or-later
 * Text Domain:       lu3g-login-brand
 * Update URI:        https://github.com/lu3gofficial/lu3g-login-brand
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class LU3G_Login_Brand {

	const OPT     = 'lu3g_login_brand';
	const VERSION = '1.8.1';
	const PAGE    = 'lu3g-login-brand';

	/** @var string Hook della pagina delle impostazioni (dipende dal menu in cui finisce). */
	private static $hook = '';

	public static function init() {
		// schermata di accesso
		add_action( 'login_enqueue_scripts', array( __CLASS__, 'login_styles' ) );
		add_filter( 'login_headerurl', array( __CLASS__, 'header_url' ) );
		add_filter( 'login_headertext', array( __CLASS__, 'header_text' ) );
		add_action( 'login_footer', array( __CLASS__, 'login_footer' ) );
		add_filter( 'login_message', array( __CLASS__, 'login_message' ) );
		add_filter( 'login_display_language_dropdown', '__return_false' );

		// impostazioni: menu LU3G (LU3G Hub), come gli altri plugin LU3G
		add_action( 'admin_menu', array( __CLASS__, 'admin_menu' ), 20 );
		add_action( 'admin_init', array( __CLASS__, 'register_setting' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( __CLASS__, 'action_links' ) );
	}

	/* ---------------------------------------------------------------- impostazioni */

	/**
	 * Valori predefiniti. Dalla 1.8.0 c'è un solo aspetto, "Tema LU3G" (l'aspetto "Colori del sito" con "Analizza il
	 * sito" è stato tolto): le vecchie chiavi salvate (logo, bg, accent, layout…) vengono ignorate.
	 */
	public static function defaults() {
		return array(
			'motion'           => 1,          // interazioni animate (entrata, pulsante, campi)
			'motion_style'     => 'sale',     // entrata della schermata di accesso (vedi self::entry_styles())
			'dashboard'        => 0,          // stile LU3G in tutta la bacheca di WordPress (spento di serie)
			'dashboard_motion' => 1,          // piccole animazioni nella bacheca (solo con 'dashboard' attivo)
			'dashboard_logo'   => 1,          // logo LU3G in cima al menu laterale (solo con 'dashboard' attivo)
			'splash'           => 1,          // schermata di caricamento dopo l'accesso
			'splash_style'     => 'linea',    // animazione della schermata (vedi LU3G_Login_Splash::styles())
			'font_head'        => '',         // Google Font dei titoli ('' = Manrope)
			'font_body'        => '',         // Google Font di testi, campi e pulsante ('' = DM Sans)
			'title'            => 'Accedi al sito',
			'button'           => 'Accedi al pannello',
			'tfa'              => 1,          // verifica in due passaggi disponibile per gli utenti (la attiva ognuno dal profilo)
			'tfa_roles'        => array(),    // ruoli per cui è obbligatoria
		);
	}

	public static function get() {
		$o = wp_parse_args( (array) get_option( self::OPT, array() ), self::defaults() );
		return array_intersect_key( $o, self::defaults() );
	}

	public static function register_setting() {
		register_setting( 'lu3g_login_brand', self::OPT, array( 'sanitize_callback' => array( __CLASS__, 'sanitize' ) ) );
	}

	public static function sanitize( $in ) {
		$in  = (array) $in;
		$out = array();

		$out['motion']           = empty( $in['motion'] ) ? 0 : 1;
		$entry                   = sanitize_key( $in['motion_style'] ?? '' );
		$out['motion_style']     = isset( self::entry_styles()[ $entry ] ) ? $entry : 'sale';
		$out['dashboard']        = empty( $in['dashboard'] ) ? 0 : 1;
		$out['dashboard_motion'] = empty( $in['dashboard_motion'] ) ? 0 : 1;
		$out['dashboard_logo']   = empty( $in['dashboard_logo'] ) ? 0 : 1;
		$out['splash']           = empty( $in['splash'] ) ? 0 : 1;
		$style                   = sanitize_key( $in['splash_style'] ?? '' );
		$out['splash_style']     = isset( LU3G_Login_Splash::styles()[ $style ] ) ? $style : 'linea';
		$out['title']            = substr( sanitize_text_field( $in['title'] ?? '' ), 0, 80 );
		$out['button']           = substr( sanitize_text_field( $in['button'] ?? '' ), 0, 60 );
		$out['tfa']              = empty( $in['tfa'] ) ? 0 : 1;
		$roles                   = array_keys( wp_roles()->roles );
		$out['tfa_roles']        = array_values( array_intersect( array_map( 'sanitize_key', (array) ( $in['tfa_roles'] ?? array() ) ), $roles ) );

		// Google Fonts scelti: si scaricano sul sito al salvataggio (se Google non risponde resta il predefinito)
		foreach ( array( 'font_head', 'font_body' ) as $key ) {
			$family      = trim( sanitize_text_field( $in[ $key ] ?? '' ) );
			$out[ $key ] = '';
			if ( '' === $family ) {
				continue;
			}
			$f = LU3G_Login_Fonts::find( $family );
			if ( ! $f ) {
				add_settings_error( self::OPT, 'lu3g-font-' . $key, '"' . $family . '" non è nell\'elenco dei Google Fonts: resta il font predefinito.' );
				continue;
			}
			$res = LU3G_Login_Fonts::import( $f[0] );
			if ( is_wp_error( $res ) ) {
				add_settings_error( self::OPT, 'lu3g-font-' . $key, $res->get_error_message() . ' Resta il font predefinito.' );
				continue;
			}
			$out[ $key ] = $f[0];
		}
		return $out;
	}

	/* ---------------------------------------------------------------- colori (usati dalla bacheca) */

	public static function rgb( $hex ) {
		$hex = ltrim( $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		return array( hexdec( substr( $hex, 0, 2 ) ), hexdec( substr( $hex, 2, 2 ) ), hexdec( substr( $hex, 4, 2 ) ) );
	}

	/** Mescola due colori: $t = quanto del secondo. */
	public static function mix( $a, $b, $t ) {
		$a = self::rgb( $a );
		$b = self::rgb( $b );
		$c = array( $a[0] + ( $b[0] - $a[0] ) * $t, $a[1] + ( $b[1] - $a[1] ) * $t, $a[2] + ( $b[2] - $a[2] ) * $t );
		return sprintf( '#%02x%02x%02x', max( 0, min( 255, round( $c[0] ) ) ), max( 0, min( 255, round( $c[1] ) ) ), max( 0, min( 255, round( $c[2] ) ) ) );
	}

	/* ---------------------------------------------------------------- animazione d'entrata */

	/** Entrate disponibili per la schermata di accesso: chiave => [nome, descrizione]. */
	public static function entry_styles() {
		return array(
			'sale'      => array( 'Sale', 'Logo, titolo e modulo salgono in sequenza. La classica.' ),
			'zoom'      => array( 'Zoom', 'Gli elementi crescono appena mentre compaiono.' ),
			'sfocatura' => array( 'Sfocatura', 'Gli elementi passano da sfocati a nitidi.' ),
			'cascata'   => array( 'Cascata', 'Ogni campo del modulo arriva uno dopo l\'altro.' ),
		);
	}

	/**
	 * Keyframe "lu3g-e" dell'entrata scelta. Con "cascata" anche le righe del modulo (campi, Ricordami, pulsante)
	 * entrano una alla volta. Va sempre dentro prefers-reduced-motion: no-preference.
	 */
	public static function entry_css( array $o ) {
		$style = isset( self::entry_styles()[ $o['motion_style'] ?? '' ] ) ? $o['motion_style'] : 'sale';
		$from  = array(
			'sale'      => 'opacity:0;transform:translateY(16px)',
			'zoom'      => 'opacity:0;transform:scale(.94)',
			'sfocatura' => 'opacity:0;filter:blur(10px);transform:translateY(4px)',
			'cascata'   => 'opacity:0;transform:translateY(12px)',
		);
		$css = '@keyframes lu3g-e{from{' . $from[ $style ] . '}to{opacity:1;transform:none;filter:none}}';
		if ( 'cascata' === $style ) {
			$css .= 'body.login form>*{animation:lu3g-e .6s cubic-bezier(.22,1,.36,1) backwards}';
			for ( $i = 1; $i <= 6; $i++ ) {
				$css .= 'body.login form>*:nth-child(' . $i . '){animation-delay:' . ( 0.25 + 0.08 * $i ) . 's}';
			}
		}
		// messaggi ed errori: scendono dall'alto (e l'errore trema appena, come conferma visiva)
		$css .= '@keyframes lu3g-msg{from{opacity:0;transform:translateY(-8px)}to{opacity:1;transform:none}}';
		$css .= '@keyframes lu3g-nudge{0%,100%{transform:none}25%{transform:translateX(-4px)}75%{transform:translateX(4px)}}';
		$css .= 'body.login .message,body.login .notice,body.login .success{animation:lu3g-msg .45s cubic-bezier(.22,1,.36,1) .2s backwards}';
		$css .= 'body.login #login_error{animation:lu3g-msg .4s cubic-bezier(.22,1,.36,1) backwards,lu3g-nudge .35s ease .4s}';
		return $css;
	}

	/* ---------------------------------------------------------------- schermata di accesso */

	public static function header_url() {
		return home_url( '/' );
	}

	public static function header_text() {
		return 'LU3G';
	}

	/** Titolo sopra il modulo (il filtro login_message lo stampa tra il logo e il modulo). */
	public static function login_message( $message ) {
		return '<h2 class="lu3g-titolo">' . esc_html( LU3G_Login_Report::title( self::get() ) ) . '</h2>' . $message;
	}

	public static function login_footer() {
		LU3G_Login_Report::footer( self::get() );
	}

	public static function lu3g_logo( $tone ) {
		$file = plugin_dir_path( __FILE__ ) . 'assets/lu3g-' . ( 'dark' === $tone ? 'scuro' : 'chiaro' ) . '.svg';
		return is_readable( $file ) ? 'data:image/svg+xml;base64,' . base64_encode( (string) file_get_contents( $file ) ) : '';
	}

	public static function login_styles() {
		$o = self::get();
		// Google Fonts scelti nelle impostazioni, dalla copia scaricata sul sito
		foreach ( array_unique( array_filter( array( $o['font_head'], $o['font_body'] ) ) ) as $i => $family ) {
			$css = LU3G_Login_Fonts::local_css( $family );
			if ( $css ) {
				wp_enqueue_style( 'lu3g-login-gfont-' . $i, $css, array(), null );
			}
		}
		// login.css di WordPress arriva dopo questo stile: i selettori partono da body.login per avere la precedenza
		echo '<style id="lu3g-login-brand">' . LU3G_Login_Report::css( $o, __FILE__, self::lu3g_logo( 'light' ) ) . '</style>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS costruito dal plugin
	}

	/* ---------------------------------------------------------------- pagina delle impostazioni */

	public static function url() {
		return admin_url( 'admin.php?page=' . self::PAGE );
	}

	/** Sotto il menu LU3G di LU3G Hub; se l'Hub non c'è, voce di menu principale "Accesso LU3G". */
	public static function admin_menu() {
		global $admin_page_hooks;
		if ( isset( $admin_page_hooks['lu3g-hub'] ) ) {
			self::$hook = (string) add_submenu_page( 'lu3g-hub', 'Accesso LU3G', 'Accesso', 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		} else {
			self::$hook = (string) add_menu_page( 'Accesso LU3G', 'Accesso LU3G', 'manage_options', self::PAGE, array( __CLASS__, 'page' ), 'dashicons-lock', 81 );
		}
		self::old_url();
	}

	/**
	 * Il vecchio indirizzo (Impostazioni → Accesso LU3G, fino alla 1.7) porta alla pagina nuova. Va fatto qui, durante la
	 * costruzione del menu: WordPress controlla che la pagina esista prima di admin_init.
	 */
	private static function old_url() {
		global $pagenow;
		if ( 'options-general.php' === $pagenow && isset( $_GET['page'] ) && self::PAGE === $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			wp_safe_redirect( self::url() );
			exit;
		}
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">Impostazioni</a>' );
		// "Controlla aggiornamenti" lo aggiunge includes/class-updater.php
		return $links;
	}

	public static function admin_assets( $hook ) {
		if ( '' !== self::$hook && self::$hook === $hook ) {
			LU3G_Login_Admin::assets( __FILE__, self::VERSION, self::OPT );   // vedi includes/class-admin.php
		}
	}

	public static function page() {
		if ( current_user_can( 'manage_options' ) ) {
			LU3G_Login_Admin::page( self::get(), self::OPT, self::VERSION );   // vedi includes/class-admin.php
		}
	}
}

LU3G_Login_Brand::init();

require_once __DIR__ . '/includes/class-fonts.php';
LU3G_Login_Fonts::init( __FILE__ );
require_once __DIR__ . '/includes/class-admin.php';
require_once __DIR__ . '/includes/class-layout-report.php';
require_once __DIR__ . '/includes/class-splash.php';
LU3G_Login_Splash::init();
require_once __DIR__ . '/includes/class-dashboard.php';
LU3G_Login_Dashboard::init();
require_once __DIR__ . '/includes/class-totp.php';
require_once __DIR__ . '/includes/class-2fa.php';
LU3G_Login_2FA::init( __FILE__ );
// aggiornamenti dalle release GitHub (vedi includes/class-updater.php)
require_once __DIR__ . '/includes/class-updater.php';
LU3G_Login_Brand_Updater::init( __FILE__ );
