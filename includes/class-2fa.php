<?php
/**
 * Verifica in due passaggi (dalla 1.8.0): password + codice a 6 cifre di un'app di autenticazione.
 *
 * Attivazione (ogni utente, dal proprio profilo → "Verifica in due passaggi"):
 * 1. "Attiva": il sito crea un segreto e mostra il QR code (generato nella pagina da assets/qr.js, nessun servizio
 *    esterno) e la chiave da scrivere a mano;
 * 2. l'utente inquadra il QR con l'app (Google Authenticator, Microsoft Authenticator, Authy, 1Password…) e scrive il
 *    primo codice: se è giusto la verifica si accende;
 * 3. compaiono 10 codici di recupero da usare una sola volta, se il telefono non c'è (salvati sul sito solo cifrati
 *    in modo irreversibile, come le password).
 *
 * Accesso: dopo la password giusta WordPress non entra subito. L'accesso appena creato viene annullato (cookie e sessione)
 * e si passa alla pagina "Verifica in due passaggi" della schermata di accesso LU3G (wp-login.php?action=lu3g_2fa), con
 * lo stesso stile. Lì si scrive il codice dell'app o un codice di recupero; con il codice giusto si entra davvero, con
 * "Ricordami" e la pagina di destinazione di prima.
 * - Il passaggio dura 10 minuti e vale per 5 tentativi; dopo 10 codici sbagliati in 15 minuti l'utente si blocca per
 *   15 minuti (chi conosce la password non può provare tutti i codici).
 * - Un codice dell'app vale una volta sola (vedi LU3G_Login_TOTP::verify).
 * - Gli altri plugin che reagiscono all'accesso (wp_login: schermata di caricamento, registri, WooCommerce…) partono solo
 *   quando il codice è giusto.
 * - XML-RPC con la password non funziona per chi ha la verifica attiva (si userebbe senza codice). Le password per le
 *   applicazioni di WordPress restano valide: si creano dal profilo, da collegati.
 *
 * Amministratori: in Accesso LU3G → Sicurezza la verifica si può rendere obbligatoria per alcuni ruoli (chi non l'ha
 * ancora attivata viene portato al profilo finché non la attiva). Dal profilo di un altro utente si può spegnere la sua
 * verifica (telefono perso). Nell'elenco Utenti la colonna "Due passaggi" dice chi l'ha attiva.
 * Emergenza (nessun amministratore riesce a entrare): in wp-config.php define( 'LU3G_2FA_OFF', true ); spegne il controllo.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class LU3G_Login_2FA {

	const ACTION      = 'lu3g_2fa';
	const META_SECRET = 'lu3g_2fa_secret';     // segreto cifrato (attiva)
	const META_PEND   = 'lu3g_2fa_pending';    // segreto cifrato in attesa di conferma
	const META_LAST   = 'lu3g_2fa_last';       // ultimo intervallo di 30 s usato
	const META_CODES  = 'lu3g_2fa_recovery';   // hash dei codici di recupero non ancora usati
	const META_SINCE  = 'lu3g_2fa_since';      // quando è stata attivata
	const META_FAIL   = 'lu3g_2fa_fail';       // [ numero di errori, inizio della finestra ]
	const TTL         = 600;                   // secondi per scrivere il codice dopo la password
	const TRIES       = 5;                     // tentativi per ogni passaggio
	const LOCK_MAX    = 10;                    // errori in LOCK_WIN che bloccano l'utente
	const LOCK_WIN    = 900;

	/** @var string File principale del plugin. */
	private static $file = '';
	/** @var bool L'accesso sta passando dopo il codice giusto: wp_login non va intercettato di nuovo. */
	private static $passing = false;
	/** @var string Sessione appena creata da WordPress (per annullarla). */
	private static $session = '';

	public static function init( $file ) {
		self::$file = $file;
		add_action( 'set_logged_in_cookie', array( __CLASS__, 'remember_session' ), 10, 6 );
		add_action( 'wp_login', array( __CLASS__, 'intercept' ), -999999, 2 );
		add_action( 'login_form_' . self::ACTION, array( __CLASS__, 'screen' ) );
		add_filter( 'login_message', array( __CLASS__, 'login_notice' ), 5 );
		add_filter( 'authenticate', array( __CLASS__, 'block_xmlrpc' ), 99, 3 );

		add_action( 'show_user_profile', array( __CLASS__, 'profile' ), 1 );
		add_action( 'edit_user_profile', array( __CLASS__, 'profile' ), 1 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'profile_assets' ) );
		add_action( 'wp_ajax_lu3g_2fa', array( __CLASS__, 'ajax' ) );
		add_action( 'admin_init', array( __CLASS__, 'enforce' ) );
		add_action( 'admin_notices', array( __CLASS__, 'enforce_notice' ) );
		add_filter( 'manage_users_columns', array( __CLASS__, 'users_column' ) );
		add_filter( 'manage_users_custom_column', array( __CLASS__, 'users_cell' ), 10, 3 );
	}

	/* ---------------------------------------------------------------- stato */

	public static function is_on() {
		if ( defined( 'LU3G_2FA_OFF' ) && LU3G_2FA_OFF ) {
			return false;
		}
		return ! empty( LU3G_Login_Brand::get()['tfa'] );
	}

	public static function enabled( $user_id ) {
		return '' !== (string) get_user_meta( (int) $user_id, self::META_SECRET, true );
	}

	/** Obbligatoria per il ruolo dell'utente? */
	public static function required( $user ) {
		$roles = (array) LU3G_Login_Brand::get()['tfa_roles'];
		return $user instanceof WP_User && $roles && array_intersect( $roles, (array) $user->roles );
	}

	private static function secret( $user_id ) {
		return LU3G_Login_TOTP::open( (string) get_user_meta( $user_id, self::META_SECRET, true ) );
	}

	/** Blocco dopo troppi errori: secondi che mancano, 0 se libero. */
	private static function locked( $user_id ) {
		$f = (array) get_user_meta( $user_id, self::META_FAIL, true );
		if ( count( $f ) < 2 || $f[0] < self::LOCK_MAX ) {
			return 0;
		}
		$left = (int) $f[1] + self::LOCK_WIN - time();
		return max( 0, $left );
	}

	private static function fail( $user_id ) {
		$f = (array) get_user_meta( $user_id, self::META_FAIL, true );
		if ( count( $f ) < 2 || time() - (int) $f[1] > self::LOCK_WIN ) {
			$f = array( 0, time() );
		}
		$f[0]++;
		update_user_meta( $user_id, self::META_FAIL, $f );
	}

	/**
	 * Controlla un codice: dell'app (6 cifre) o di recupero (usato una volta sola e poi cancellato).
	 *
	 * @return string 'app', 'recovery' o '' (sbagliato).
	 */
	public static function check_code( $user_id, $code ) {
		$code = trim( (string) $code );
		if ( preg_match( '/^[\d\s]{6,8}$/', $code ) ) {
			$step = LU3G_Login_TOTP::verify( self::secret( $user_id ), $code, (int) get_user_meta( $user_id, self::META_LAST, true ) );
			if ( false !== $step ) {
				update_user_meta( $user_id, self::META_LAST, $step );
				return 'app';
			}
			return '';
		}
		$norm  = strtolower( preg_replace( '/[^a-z0-9]/i', '', $code ) );
		$codes = (array) get_user_meta( $user_id, self::META_CODES, true );
		if ( 10 !== strlen( $norm ) ) {
			return '';
		}
		foreach ( $codes as $i => $hash ) {
			if ( is_string( $hash ) && wp_check_password( $norm, $hash ) ) {
				unset( $codes[ $i ] );
				update_user_meta( $user_id, self::META_CODES, array_values( $codes ) );
				return 'recovery';
			}
		}
		return '';
	}

	/** 10 codici di recupero nuovi (es. 4k7m-p2xq9a): restituiti in chiaro una volta, salvati solo come hash. */
	private static function new_codes( $user_id ) {
		$alpha = 'abcdefghjkmnpqrstuvwxyz23456789';   // senza caratteri che si confondono (0/o, 1/l/i)
		$plain = array();
		$hash  = array();
		for ( $i = 0; $i < 10; $i++ ) {
			$c = '';
			for ( $j = 0; $j < 10; $j++ ) {
				$c .= $alpha[ random_int( 0, strlen( $alpha ) - 1 ) ];
			}
			$plain[] = substr( $c, 0, 4 ) . '-' . substr( $c, 4 );
			$hash[]  = wp_hash_password( $c );
		}
		update_user_meta( $user_id, self::META_CODES, $hash );
		return $plain;
	}

	/* ---------------------------------------------------------------- accesso */

	public static function remember_session( $cookie, $expire, $expiration, $user_id, $scheme, $token = '' ) {
		self::$session = (string) $token;
	}

	/**
	 * Password giusta: se l'utente ha la verifica attiva, l'accesso appena creato si annulla e si passa al codice.
	 * Priorità bassissima: gli altri plugin sull'accesso partono solo dopo il codice giusto.
	 */
	public static function intercept( $user_login, $user ) {
		if ( self::$passing || ! self::is_on() || ! $user instanceof WP_User || ! self::enabled( $user->ID ) ) {
			return;
		}
		if ( '' !== self::$session && class_exists( 'WP_Session_Tokens' ) ) {
			WP_Session_Tokens::get_instance( $user->ID )->destroy( self::$session );
		}
		wp_clear_auth_cookie();
		wp_set_current_user( 0 );

		// phpcs:disable WordPress.Security.NonceVerification -- dati del modulo di accesso appena verificato da WordPress
		$redirect = isset( $_REQUEST['redirect_to'] ) ? wp_unslash( (string) $_REQUEST['redirect_to'] ) : '';
		$pending  = array(
			'uid'      => (int) $user->ID,
			'remember' => ! empty( $_POST['rememberme'] ),
			'redirect' => $redirect,
			'interim'  => ! empty( $_REQUEST['interim-login'] ),
			'tries'    => 0,
		);
		// phpcs:enable
		$token = bin2hex( random_bytes( 24 ) );
		set_transient( self::key( $token ), $pending, self::TTL );
		$url = add_query_arg(
			array(
				'action'     => self::ACTION,
				'lu3g_token' => $token,
			),
			wp_login_url()
		);
		if ( $pending['interim'] ) {
			$url = add_query_arg( 'interim-login', '1', $url );
		}
		wp_safe_redirect( $url );
		exit;
	}

	private static function key( $token ) {
		return 'lu3g_2fa_' . substr( hash( 'sha256', (string) $token ), 0, 40 );
	}

	/** Pagina del codice nella schermata di accesso (wp-login.php?action=lu3g_2fa). */
	public static function screen() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- il token stesso è il segreto del passaggio; il POST ha il nonce
		$token   = isset( $_REQUEST['lu3g_token'] ) ? preg_replace( '/[^a-f0-9]/', '', (string) wp_unslash( $_REQUEST['lu3g_token'] ) ) : '';
		// phpcs:enable
		$pending = '' !== $token ? get_transient( self::key( $token ) ) : false;
		if ( ! is_array( $pending ) || empty( $pending['uid'] ) ) {
			self::back_to_login( 'scaduto' );
		}
		$user = get_userdata( (int) $pending['uid'] );
		if ( ! $user || ! self::enabled( $user->ID ) ) {
			delete_transient( self::key( $token ) );
			self::back_to_login( 'scaduto' );
		}
		$errors = new WP_Error();
		$left   = self::locked( $user->ID );

		if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated
			if ( ! isset( $_POST['_lu3g2fa'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_lu3g2fa'] ) ), 'lu3g_2fa_' . $token ) ) {
				$errors->add( 'nonce', 'La pagina è rimasta aperta troppo a lungo: scrivi di nuovo il codice.' );
			} elseif ( $left ) {
				$errors->add( 'locked', 'Troppi codici sbagliati. Riprova tra ' . max( 1, (int) ceil( $left / 60 ) ) . ' minuti.' );
			} else {
				$code = isset( $_POST['lu3g_code'] ) ? sanitize_text_field( wp_unslash( $_POST['lu3g_code'] ) ) : '';
				$kind = self::check_code( $user->ID, $code );
				if ( $kind ) {
					delete_transient( self::key( $token ) );
					delete_user_meta( $user->ID, self::META_FAIL );
					self::finish( $user, $pending, 'recovery' === $kind );
				}
				self::fail( $user->ID );
				$pending['tries']++;
				if ( $pending['tries'] >= self::TRIES ) {
					delete_transient( self::key( $token ) );
					self::back_to_login( 'tentativi' );
				}
				set_transient( self::key( $token ), $pending, self::TTL );
				$errors->add( 'code', 'Codice non valido. Controlla di usare il codice attuale dell\'app per questo sito, oppure un codice di recupero.' );
			}
		} elseif ( $left ) {
			$errors->add( 'locked', 'Troppi codici sbagliati. Riprova tra ' . max( 1, (int) ceil( $left / 60 ) ) . ' minuti.' );
		}

		$interim = ! empty( $pending['interim'] );
		login_header( 'Verifica in due passaggi', '', $errors );
		$action = add_query_arg( array( 'action' => self::ACTION ), wp_login_url() );
		?>
		<form name="lu3g2faform" id="lu3g-2fa-form" action="<?php echo esc_url( $action ); ?>" method="post" autocomplete="off">
			<p class="lu3g-2fa-intro">Apri l'app di autenticazione sul telefono e scrivi il codice a 6 cifre di questo sito.</p>
			<p>
				<label for="lu3g_code" id="lu3g-code-label">Codice di verifica</label>
				<input type="text" name="lu3g_code" id="lu3g_code" class="input lu3g-code" value="" size="20" autocomplete="one-time-code"
					inputmode="numeric" maxlength="14" spellcheck="false" autocapitalize="off" placeholder="000 000" required autofocus>
			</p>
			<p class="lu3g-2fa-alt"><button type="button" class="button-link" id="lu3g-use-recovery">Non hai il telefono? Usa un codice di recupero</button></p>
			<input type="hidden" name="lu3g_token" value="<?php echo esc_attr( $token ); ?>">
			<?php if ( $interim ) : ?><input type="hidden" name="interim-login" value="1"><?php endif; ?>
			<?php wp_nonce_field( 'lu3g_2fa_' . $token, '_lu3g2fa', false ); ?>
			<p class="submit"><input type="submit" name="lu3g-2fa-submit" id="lu3g-2fa-submit" class="button button-primary button-large" value="Verifica e accedi"></p>
		</form>
		<p id="nav"><a href="<?php echo esc_url( wp_login_url() ); ?>">← Torna all'accesso</a></p>
		<script>
		(function () {
			var b = document.getElementById('lu3g-use-recovery'), i = document.getElementById('lu3g_code'), l = document.getElementById('lu3g-code-label');
			if (!b || !i) return;
			b.addEventListener('click', function () {
				var rec = i.getAttribute('inputmode') === 'numeric';
				i.setAttribute('inputmode', rec ? 'text' : 'numeric');
				i.setAttribute('autocomplete', rec ? 'off' : 'one-time-code');
				i.placeholder = rec ? 'xxxx-xxxxxx' : '000 000';
				l.textContent = rec ? 'Codice di recupero' : 'Codice di verifica';
				b.textContent = rec ? 'Usa il codice dell\'app' : 'Non hai il telefono? Usa un codice di recupero';
				i.value = ''; i.focus();
			});
		})();
		</script>
		<?php
		login_footer( 'lu3g_code' );
		exit;
	}

	/** Codice giusto: accesso vero, poi gli altri plugin (wp_login) e la pagina di destinazione. */
	private static function finish( WP_User $user, array $pending, $used_recovery ) {
		wp_set_auth_cookie( $user->ID, ! empty( $pending['remember'] ) );
		wp_set_current_user( $user->ID );
		self::$passing = true;
		do_action( 'wp_login', $user->user_login, $user ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- l'hook di WordPress, che era stato fermato
		self::$passing = false;

		if ( $used_recovery ) {
			// un codice di recupero usato: si ricorda di controllare quanti ne restano
			update_user_meta( $user->ID, 'lu3g_2fa_recovery_used', time() );
		}
		if ( ! empty( $pending['interim'] ) ) {
			// sessione scaduta dentro la bacheca: la finestrina si chiude da sola (come fa WordPress)
			add_filter(
				'login_body_class',
				static function ( $c ) {
					$c[] = 'interim-login';
					$c[] = 'interim-login-success';
					return $c;
				}
			);
			login_header( '', '<p class="message">Accesso eseguito.</p>' );
			echo '</div>';
			do_action( 'login_footer' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
			echo '</body></html>';
			exit;
		}
		$requested = (string) $pending['redirect'];
		$to        = '' !== $requested ? $requested : admin_url();
		$to        = apply_filters( 'login_redirect', $to, $requested, $user ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
		if ( ( empty( $to ) || 'wp-admin/' === $to || admin_url() === $to ) && ! $user->has_cap( 'edit_posts' ) ) {
			$to = $user->has_cap( 'read' ) ? admin_url( 'profile.php' ) : home_url();
		}
		wp_safe_redirect( $to );
		exit;
	}

	private static function back_to_login( $why ) {
		wp_safe_redirect( add_query_arg( 'lu3g_2fa_msg', $why, wp_login_url() ) );
		exit;
	}

	/** Messaggio nella pagina di accesso quando il passaggio del codice è scaduto o finito. */
	public static function login_notice( $message ) {
		$why  = isset( $_GET['lu3g_2fa_msg'] ) ? sanitize_key( wp_unslash( $_GET['lu3g_2fa_msg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$text = array(
			'scaduto'   => 'Il tempo per scrivere il codice è scaduto: accedi di nuovo.',
			'tentativi' => 'Troppi codici sbagliati: accedi di nuovo con la password.',
		);
		return isset( $text[ $why ] ) ? $message . '<div id="login_error" class="notice notice-error"><p>' . esc_html( $text[ $why ] ) . '</p></div>' : $message;
	}

	/** XML-RPC con la sola password: non per chi ha la verifica attiva. */
	public static function block_xmlrpc( $user, $username, $password ) {
		if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST && $user instanceof WP_User && self::is_on() && self::enabled( $user->ID ) ) {
			return new WP_Error( 'lu3g_2fa', 'Questo account usa la verifica in due passaggi: usa una password per le applicazioni.' );
		}
		return $user;
	}

	/* ---------------------------------------------------------------- obbligatoria per alcuni ruoli */

	private static function must_setup() {
		$u = wp_get_current_user();
		return self::is_on() && $u->ID && self::required( $u ) && ! self::enabled( $u->ID );
	}

	/** Chi deve attivarla e non l'ha fatto resta sul profilo (gli altri indirizzi lo riportano lì). */
	public static function enforce() {
		global $pagenow;
		if ( wp_doing_ajax() || ! self::must_setup() || in_array( $pagenow, array( 'profile.php', 'admin-ajax.php', 'admin-post.php' ), true ) ) {
			return;
		}
		wp_safe_redirect( admin_url( 'profile.php#lu3g-2fa' ) );
		exit;
	}

	public static function enforce_notice() {
		global $pagenow;
		if ( 'profile.php' === $pagenow && self::must_setup() ) {
			echo '<div class="notice notice-warning"><p><strong>Verifica in due passaggi obbligatoria.</strong> Per il tuo ruolo serve attivarla prima di usare la bacheca: trovi il riquadro qui sotto.</p></div>';
		}
	}

	/* ---------------------------------------------------------------- profilo */

	public static function profile_assets( $hook ) {
		if ( ! self::is_on() || ! in_array( $hook, array( 'profile.php', 'user-edit.php' ), true ) ) {
			return;
		}
		wp_enqueue_style( 'lu3g-2fa', plugins_url( 'assets/2fa.css', self::$file ), array(), LU3G_Login_Brand::VERSION );
		wp_enqueue_script( 'lu3g-qr', plugins_url( 'assets/qr.js', self::$file ), array(), LU3G_Login_Brand::VERSION, true );
		wp_enqueue_script( 'lu3g-2fa', plugins_url( 'assets/2fa.js', self::$file ), array( 'lu3g-qr' ), LU3G_Login_Brand::VERSION, true );
		wp_localize_script(
			'lu3g-2fa',
			'LU3G2FA',
			array(
				'ajax' => admin_url( 'admin-ajax.php' ),
				'site' => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			)
		);
	}

	public static function profile( $user ) {
		if ( ! self::is_on() || ! $user instanceof WP_User ) {
			return;
		}
		$own      = get_current_user_id() === $user->ID;
		$on       = self::enabled( $user->ID );
		$left     = count( (array) get_user_meta( $user->ID, self::META_CODES, true ) );
		$since    = (int) get_user_meta( $user->ID, self::META_SINCE, true );
		$required = self::required( $user );
		$nonce    = wp_create_nonce( 'lu3g_2fa_' . $user->ID );
		?>
		<div class="lu3g-2fa" id="lu3g-2fa" data-user="<?php echo esc_attr( $user->ID ); ?>" data-nonce="<?php echo esc_attr( $nonce ); ?>" data-own="<?php echo $own ? '1' : '0'; ?>">
			<div class="lu3g-2fa__head">
				<span class="lu3g-2fa__icon" aria-hidden="true"></span>
				<div>
					<h2>Verifica in due passaggi</h2>
					<p>Oltre alla password, all'accesso serve un codice a 6 cifre dell'app di autenticazione sul telefono.</p>
				</div>
				<span class="lu3g-2fa__pill <?php echo $on ? 'is-on' : ''; ?>" data-pill><?php echo $on ? 'Attiva' : 'Spenta'; ?></span>
			</div>

			<?php if ( $on ) : ?>
				<div class="lu3g-2fa__body" data-state="on">
					<p class="lu3g-2fa__info"><?php echo $since ? 'Attiva dal ' . esc_html( wp_date( get_option( 'date_format' ), $since ) ) . '. ' : ''; ?>
						Codici di recupero ancora disponibili: <strong data-left><?php echo (int) $left; ?></strong> su 10.
						<?php if ( $left <= 3 ) : ?><span class="lu3g-2fa__warn">Sono pochi: creane di nuovi.</span><?php endif; ?></p>
					<?php if ( $own ) : ?>
						<div class="lu3g-2fa__row">
							<label for="lu3g-2fa-code-own">Codice dell'app (o di recupero) per confermare</label>
							<input type="text" id="lu3g-2fa-code-own" class="regular-text lu3g-2fa__code" inputmode="numeric" autocomplete="one-time-code" maxlength="14" placeholder="000 000">
						</div>
						<div class="lu3g-2fa__actions">
							<button type="button" class="button" data-act="regen">Nuovi codici di recupero</button>
							<?php if ( ! $required ) : ?>
								<button type="button" class="button lu3g-2fa__danger" data-act="disable">Disattiva</button>
							<?php else : ?>
								<span class="description">Per il tuo ruolo è obbligatoria: non si può spegnere.</span>
							<?php endif; ?>
						</div>
					<?php elseif ( current_user_can( 'edit_user', $user->ID ) ) : ?>
						<div class="lu3g-2fa__actions">
							<button type="button" class="button lu3g-2fa__danger" data-act="reset">Disattiva per questo utente</button>
							<span class="description">Se ha perso il telefono: al prossimo accesso basterà la password<?php echo $required ? ', poi dovrà attivarla di nuovo' : ''; ?>.</span>
						</div>
					<?php endif; ?>
				</div>
			<?php elseif ( $own ) : ?>
				<div class="lu3g-2fa__body" data-state="off">
					<?php if ( $required ) : ?><p class="lu3g-2fa__warn">Per il tuo ruolo è obbligatoria.</p><?php endif; ?>
					<ol class="lu3g-2fa__steps">
						<li>Installa sul telefono un'app di autenticazione: Google Authenticator, Microsoft Authenticator, Authy, 1Password…</li>
						<li>Premi "Attiva" e inquadra il QR code con l'app.</li>
						<li>Scrivi il codice che compare nell'app e salva i codici di recupero.</li>
					</ol>
					<div class="lu3g-2fa__actions"><button type="button" class="button button-primary" data-act="start">Attiva</button></div>
				</div>
			<?php else : ?>
				<div class="lu3g-2fa__body" data-state="off">
					<p class="description">Non attiva. La attiva l'utente dal proprio profilo<?php echo $required ? ' (per il suo ruolo è obbligatoria: gli verrà chiesto al prossimo accesso)' : ''; ?>.</p>
				</div>
			<?php endif; ?>
			<div class="lu3g-2fa__panel" data-panel hidden></div>
			<p class="lu3g-2fa__msg" data-msg role="status" aria-live="polite"></p>
		</div>
		<?php
	}

	/** Azioni del riquadro nel profilo (AJAX): start, confirm, regen, disable, reset. */
	public static function ajax() {
		$uid = isset( $_POST['user'] ) ? absint( $_POST['user'] ) : 0;
		if ( ! $uid || ! check_ajax_referer( 'lu3g_2fa_' . $uid, 'nonce', false ) || ! self::is_on() ) {
			wp_send_json_error( array( 'msg' => 'Sessione scaduta: ricarica la pagina.' ), 403 );
		}
		$act  = isset( $_POST['act'] ) ? sanitize_key( wp_unslash( $_POST['act'] ) ) : '';
		$own  = get_current_user_id() === $uid;
		$user = get_userdata( $uid );
		if ( ! $user ) {
			wp_send_json_error( array( 'msg' => 'Utente non trovato.' ), 404 );
		}
		$code = isset( $_POST['code'] ) ? sanitize_text_field( wp_unslash( $_POST['code'] ) ) : '';

		switch ( $act ) {
			case 'start':
				if ( ! $own || self::enabled( $uid ) ) {
					break;
				}
				$secret = LU3G_Login_TOTP::new_secret();
				update_user_meta( $uid, self::META_PEND, LU3G_Login_TOTP::seal( $secret ) );
				$account = $user->user_email ? $user->user_email : $user->user_login;
				$issuer  = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
				$issuer  = '' !== trim( $issuer ) ? $issuer : wp_parse_url( home_url(), PHP_URL_HOST );
				wp_send_json_success(
					array(
						'uri'    => LU3G_Login_TOTP::uri( $secret, $account, $issuer ),
						'secret' => trim( chunk_split( $secret, 4, ' ' ) ),
					)
				);
				break;

			case 'confirm':
				if ( ! $own || self::enabled( $uid ) ) {
					break;
				}
				$secret = LU3G_Login_TOTP::open( (string) get_user_meta( $uid, self::META_PEND, true ) );
				$step   = '' !== $secret ? LU3G_Login_TOTP::verify( $secret, $code ) : false;
				if ( false === $step ) {
					wp_send_json_error( array( 'msg' => 'Codice non valido. Controlla che l\'ora del telefono sia automatica e scrivi il codice attuale.' ) );
				}
				update_user_meta( $uid, self::META_SECRET, LU3G_Login_TOTP::seal( $secret ) );
				update_user_meta( $uid, self::META_LAST, $step );
				update_user_meta( $uid, self::META_SINCE, time() );
				delete_user_meta( $uid, self::META_PEND );
				wp_send_json_success( array( 'codes' => self::new_codes( $uid ) ) );
				break;

			case 'regen':
				if ( ! $own || ! self::enabled( $uid ) ) {
					break;
				}
				if ( ! self::check_code( $uid, $code ) ) {
					wp_send_json_error( array( 'msg' => 'Codice non valido: serve il codice attuale dell\'app o un codice di recupero.' ) );
				}
				wp_send_json_success( array( 'codes' => self::new_codes( $uid ) ) );
				break;

			case 'disable':
				if ( ! $own || ! self::enabled( $uid ) || self::required( $user ) ) {
					break;
				}
				if ( ! self::check_code( $uid, $code ) ) {
					wp_send_json_error( array( 'msg' => 'Codice non valido: serve il codice attuale dell\'app o un codice di recupero.' ) );
				}
				self::wipe( $uid );
				wp_send_json_success( array( 'msg' => 'Verifica in due passaggi disattivata.' ) );
				break;

			case 'reset':
				if ( $own || ! current_user_can( 'edit_user', $uid ) || ! current_user_can( 'edit_users' ) ) {
					break;
				}
				self::wipe( $uid );
				wp_send_json_success( array( 'msg' => 'Verifica in due passaggi disattivata per questo utente.' ) );
				break;
		}
		wp_send_json_error( array( 'msg' => 'Operazione non permessa.' ), 403 );
	}

	private static function wipe( $uid ) {
		foreach ( array( self::META_SECRET, self::META_PEND, self::META_LAST, self::META_CODES, self::META_SINCE, self::META_FAIL, 'lu3g_2fa_recovery_used' ) as $k ) {
			delete_user_meta( $uid, $k );
		}
	}

	/* ---------------------------------------------------------------- elenco utenti */

	public static function users_column( $cols ) {
		if ( self::is_on() ) {
			$cols['lu3g_2fa'] = 'Due passaggi';
		}
		return $cols;
	}

	public static function users_cell( $out, $col, $uid ) {
		if ( 'lu3g_2fa' !== $col ) {
			return $out;
		}
		if ( self::enabled( $uid ) ) {
			return '<span style="color:#15803d;font-weight:600">● Attiva</span>';
		}
		$u = get_userdata( $uid );
		return self::required( $u ) ? '<span style="color:#b91c1c">Obbligatoria, da attivare</span>' : '<span aria-label="Non attiva">—</span>';
	}

	/** Quanti utenti l'hanno attiva (per il pannello delle impostazioni). */
	public static function count_enabled() {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT user_id) FROM {$wpdb->usermeta} WHERE meta_key = %s AND meta_value <> ''", self::META_SECRET ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}
}
