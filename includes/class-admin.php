<?php
/**
 * Pagina delle impostazioni (menu LU3G → Accesso; senza LU3G Hub: voce "Accesso LU3G").
 *
 * Struttura: intestazione scura con il logo LU3G e la barra delle sezioni (porta alla scheda, si accende quella che si
 * sta guardando); a sinistra le schede delle impostazioni (Testi, Font, Effetti, Sicurezza, Bacheca); a destra
 * l'anteprima della schermata di accesso, che si aggiorna mentre si cambia qualcosa e può rivedere l'animazione
 * d'entrata (assets/admin-ui.js); in basso la barra con "Salva".
 * Dalla 1.8.0 c'è un solo aspetto, "Tema LU3G": l'aspetto "Colori del sito" e "Analizza il sito" sono stati tolti.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class LU3G_Login_Admin {

	public static function assets( $plugin_file, $version, $opt ) {
		$o = LU3G_Login_Brand::get();
		wp_enqueue_style( 'lu3g-login-admin', plugins_url( 'assets/admin.css', $plugin_file ), array(), $version );
		wp_enqueue_script( 'lu3g-login-admin-ui', plugins_url( 'assets/admin-ui.js', $plugin_file ), array(), $version, true );
		wp_localize_script( 'lu3g-login-admin-ui', 'LU3GLogin', array(
			'home'     => home_url( '/' ),
			'opt'      => $opt,
			'fonts'    => LU3G_Login_Fonts::catalog_url(),
			'fontsDir' => plugins_url( 'assets/fonts/', $plugin_file ),
			'lu3g'     => LU3G_Login_Brand::lu3g_logo( 'light' ),
			'lu3gDark' => LU3G_Login_Brand::lu3g_logo( 'dark' ),
			'site'     => get_bloginfo( 'name' ),
			'saved'    => array( 'head' => $o['font_head'], 'body' => $o['font_body'] ),
		) );
	}

	private static function toggle( $n, $key, $o, $label, $desc ) {
		?>
		<label class="lu3g-switch">
			<input type="checkbox" name="<?php echo esc_attr( $n ); ?>[<?php echo esc_attr( $key ); ?>]" value="1" <?php checked( $o[ $key ], 1 ); ?>>
			<span class="lu3g-switch__track" aria-hidden="true"></span>
			<span class="lu3g-switch__text"><strong><?php echo esc_html( $label ); ?></strong><small><?php echo wp_kses( $desc, array( 'a' => array( 'href' => array(), 'target' => array() ) ) ); ?></small></span>
		</label>
		<?php
	}

	private static function font_field( $n, $key, $value, $label, $default ) {
		?>
		<div class="lu3g-font" data-key="<?php echo esc_attr( $key ); ?>">
			<label class="lu3g-label" for="lu3g-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label>
			<div class="lu3g-combo">
				<input type="text" id="lu3g-<?php echo esc_attr( $key ); ?>" class="lu3g-input lu3g-combo__input" name="<?php echo esc_attr( $n ); ?>[<?php echo esc_attr( $key ); ?>]"
					value="<?php echo esc_attr( $value ); ?>" placeholder="Predefinito: <?php echo esc_attr( $default ); ?>" autocomplete="off"
					role="combobox" aria-expanded="false" aria-autocomplete="list" aria-controls="lu3g-<?php echo esc_attr( $key ); ?>-list">
				<button type="button" class="lu3g-combo__clear" aria-label="Torna al font predefinito">×</button>
				<ul class="lu3g-combo__list" id="lu3g-<?php echo esc_attr( $key ); ?>-list" role="listbox" hidden></ul>
			</div>
			<p class="lu3g-font__sample" aria-hidden="true">Accedi al sito · Aa Bb Cc 123</p>
		</div>
		<?php
	}

	public static function page( array $o, $n, $version ) {
		?>
		<div class="wrap lu3g-admin" data-layout="report">
			<h1 class="screen-reader-text">Accesso LU3G</h1>
			<header class="lu3g-head">
				<img src="<?php echo esc_attr( LU3G_Login_Brand::lu3g_logo( 'light' ) ); ?>" alt="" width="34" height="34">
				<div>
					<p class="lu3g-head__title">Accesso LU3G</p>
					<p class="lu3g-head__sub">Schermata di accesso, verifica in due passaggi e bacheca · versione <?php echo esc_html( $version ); ?> ·
						<a href="https://github.com/lu3gofficial/lu3g-login-brand/releases" target="_blank" rel="noopener">Novità ↗</a></p>
				</div>
				<a class="lu3g-btn lu3g-btn--ghost" href="<?php echo esc_url( wp_login_url() ); ?>" target="_blank" rel="noopener">Apri la schermata di accesso ↗</a>
			</header>
			<nav class="lu3g-nav" aria-label="Sezioni">
				<a href="#lu3g-s-testi">Testi</a>
				<a href="#lu3g-s-font">Font</a>
				<a href="#lu3g-s-effetti">Effetti</a>
				<a href="#lu3g-s-sicurezza">Sicurezza</a>
				<a href="#lu3g-s-bacheca">Bacheca</a>
			</nav>

			<form method="post" action="options.php" class="lu3g-grid" id="lu3g-form">
				<?php settings_fields( 'lu3g_login_brand' ); ?>
				<div class="lu3g-col">

					<section class="lu3g-card" id="lu3g-s-testi">
						<h2>Testi</h2>
						<div class="lu3g-row">
							<div><label class="lu3g-label" for="lu3g-title">Titolo</label>
								<input type="text" class="lu3g-input" id="lu3g-title" name="<?php echo esc_attr( $n ); ?>[title]" value="<?php echo esc_attr( $o['title'] ); ?>" placeholder="Accedi al sito"></div>
							<div><label class="lu3g-label" for="lu3g-button">Pulsante</label>
								<input type="text" class="lu3g-input" id="lu3g-button" name="<?php echo esc_attr( $n ); ?>[button]" value="<?php echo esc_attr( $o['button'] ); ?>" placeholder="Accedi al pannello"></div>
						</div>
					</section>

					<section class="lu3g-card" id="lu3g-s-font">
						<h2>Font</h2>
						<p class="lu3g-hint">Tutti i Google Fonts. Al salvataggio il font scelto viene scaricato sul sito: la pagina di accesso non contatta Google.</p>
						<div class="lu3g-chips" role="group" aria-label="Filtra per categoria">
							<button type="button" class="lu3g-chip is-on" data-cat="">Tutti</button>
							<button type="button" class="lu3g-chip" data-cat="s">Sans serif</button>
							<button type="button" class="lu3g-chip" data-cat="r">Serif</button>
							<button type="button" class="lu3g-chip" data-cat="d">Display</button>
							<button type="button" class="lu3g-chip" data-cat="h">Calligrafici</button>
							<button type="button" class="lu3g-chip" data-cat="m">Monospace</button>
						</div>
						<div class="lu3g-row">
							<?php self::font_field( $n, 'font_head', $o['font_head'], 'Titoli', 'Manrope' ); ?>
							<?php self::font_field( $n, 'font_body', $o['font_body'], 'Testi, campi e pulsante', 'DM Sans' ); ?>
						</div>
					</section>

					<section class="lu3g-card" id="lu3g-s-effetti">
						<h2>Effetti</h2>
						<?php self::toggle( $n, 'motion', $o, 'Animazioni', 'Entrata in sequenza di logo, titolo e modulo; pulsante, campi e messaggi animati. Spente per chi ha "riduci animazioni".' ); ?>
						<div class="lu3g-anims lu3g-entries" id="lu3g-entries">
							<p class="lu3g-label">Entrata della schermata di accesso</p>
							<div class="lu3g-anims__grid lu3g-entries__grid" role="radiogroup" aria-label="Entrata della schermata di accesso">
								<?php foreach ( LU3G_Login_Brand::entry_styles() as $key => $info ) : ?>
									<label class="lu3g-anim lu3g-entry lu3g-entry--<?php echo esc_attr( $key ); ?>" title="<?php echo esc_attr( $info[1] ); ?>">
										<input type="radio" name="<?php echo esc_attr( $n ); ?>[motion_style]" value="<?php echo esc_attr( $key ); ?>" <?php checked( $o['motion_style'], $key ); ?>>
										<span class="lu3g-anim__stage lu3g-entry__stage" aria-hidden="true"><i></i><b></b><b></b><em></em></span>
										<strong><?php echo esc_html( $info[0] ); ?></strong>
										<small><?php echo esc_html( $info[1] ); ?></small>
									</label>
								<?php endforeach; ?>
							</div>
						</div>
						<?php self::toggle( $n, 'splash', $o, 'Schermata di caricamento dopo l\'accesso', 'Una volta, sulla prima pagina dopo il login, per circa 1,5 secondi; la pagina si carica intanto sotto.' ); ?>
						<div class="lu3g-anims" id="lu3g-anims">
							<p class="lu3g-label">Animazione</p>
							<div class="lu3g-anims__grid" role="radiogroup" aria-label="Animazione della schermata di caricamento">
								<?php foreach ( LU3G_Login_Splash::styles() as $key => $info ) : ?>
									<label class="lu3g-anim lu3g-anim--<?php echo esc_attr( $key ); ?>" title="<?php echo esc_attr( $info[1] ); ?>">
										<input type="radio" name="<?php echo esc_attr( $n ); ?>[splash_style]" value="<?php echo esc_attr( $key ); ?>" <?php checked( $o['splash_style'], $key ); ?>>
										<span class="lu3g-anim__stage" aria-hidden="true"><span class="lu3g-anim__curtain"></span><span class="lu3g-anim__fx"></span><span class="lu3g-anim__logo"></span></span>
										<strong><?php echo esc_html( $info[0] ); ?></strong>
										<small><?php echo esc_html( $info[1] ); ?></small>
									</label>
								<?php endforeach; ?>
							</div>
							<a class="lu3g-btn lu3g-btn--ghost lu3g-anims__try" id="lu3g-splash-try" href="<?php echo esc_url( admin_url( '?lu3g_splash=1&lu3g_splash_style=' . $o['splash_style'] ) ); ?>" target="_blank" rel="noopener">Prova a schermo intero ↗</a>
						</div>
					</section>

					<section class="lu3g-card" id="lu3g-s-sicurezza">
						<h2>Sicurezza</h2>
						<?php self::toggle( $n, 'tfa', $o, 'Verifica in due passaggi', 'Ogni utente può attivarla dal proprio profilo: all\'accesso, oltre alla password, serve il codice a 6 cifre di un\'app (Google Authenticator, Microsoft Authenticator…). Il codice si scrive nella schermata di accesso LU3G.' ); ?>
						<div class="lu3g-tfa" id="lu3g-tfa">
							<p class="lu3g-label">Obbligatoria per</p>
							<div class="lu3g-tfa__roles">
								<?php foreach ( wp_roles()->get_names() as $role => $label ) : ?>
									<label class="lu3g-check"><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[tfa_roles][]" value="<?php echo esc_attr( $role ); ?>" <?php checked( in_array( $role, (array) $o['tfa_roles'], true ) ); ?>> <?php echo esc_html( translate_user_role( $label ) ); ?></label>
								<?php endforeach; ?>
							</div>
							<p class="lu3g-hint">Chi ha uno di questi ruoli e non l'ha ancora attivata, dopo l'accesso viene portato al profilo finché non la attiva. Nessun ruolo = facoltativa per tutti.</p>
							<?php $count = LU3G_Login_2FA::count_enabled(); ?>
							<p class="lu3g-hint"><strong><?php echo (int) $count; ?></strong> <?php echo 1 === $count ? 'utente l\'ha attiva' : 'utenti l\'hanno attiva'; ?> ·
								<a href="<?php echo esc_url( admin_url( 'profile.php#lu3g-2fa' ) ); ?>">Configura la tua</a> ·
								<a href="<?php echo esc_url( admin_url( 'users.php' ) ); ?>">Utenti (colonna "Due passaggi")</a></p>
							<details class="lu3g-hint lu3g-tfa__sos"><summary>Se resti chiuso fuori</summary>
								<p>Un amministratore può spegnerla a un altro utente dal suo profilo. Se nessun amministratore riesce a entrare, aggiungi in <code>wp-config.php</code> la riga <code>define( 'LU3G_2FA_OFF', true );</code>: la verifica si spegne finché non la togli.</p>
							</details>
						</div>
					</section>

					<section class="lu3g-card" id="lu3g-s-bacheca">
						<h2>Bacheca</h2>
						<?php self::toggle( $n, 'dashboard', $o, 'Stile LU3G in tutta la bacheca', 'Menu laterale e barra in alto scuri come report.lu3g.com, voci arrotondate, font DM Sans, pulsanti e link nei colori LU3G. Le pagine restano chiare. Spegnendolo torna lo stile di WordPress.' ); ?>
						<div class="lu3g-dashbox" id="lu3g-dashbox">
							<div class="lu3g-dash" id="lu3g-dash" aria-hidden="true">
								<span class="lu3g-dash__bar"><i></i><i></i><i></i></span>
								<span class="lu3g-dash__menu"><i></i><i class="is-on"></i><i></i><i></i><i></i></span>
								<span class="lu3g-dash__page"><b></b><b></b><b></b><em></em></span>
							</div>
							<?php self::toggle( $n, 'dashboard_logo', $o, 'Logo LU3G in cima al menu', 'Porta alla Bacheca.' ); ?>
							<?php self::toggle( $n, 'dashboard_motion', $o, 'Animazioni nella bacheca', 'Pagine che entrano, sottomenu e menu della barra che compaiono, pulsanti con pressione al clic. Mai nell\'editor a blocchi.' ); ?>
						</div>
					</section>
				</div>

				<aside class="lu3g-preview" aria-label="Anteprima">
					<div class="lu3g-preview__bar"><span></span><span></span><span></span><em>Anteprima</em>
						<button type="button" class="lu3g-replay" id="lu3g-replay">↻ Rivedi l'entrata</button></div>
					<div class="lu3g-pv" id="lu3g-pv">
						<div class="lu3g-pv__inner">
							<div class="lu3g-pv__logos"><span class="lu3g-pv__site"></span><span class="lu3g-pv__lu3g"></span></div>
							<p class="lu3g-pv__title"></p>
							<div class="lu3g-pv__form">
								<span class="lu3g-pv__label">Email</span><span class="lu3g-pv__field">nome@azienda.it</span>
								<span class="lu3g-pv__label">Password</span><span class="lu3g-pv__field">La tua password<i></i></span>
								<span class="lu3g-pv__btn"></span>
							</div>
							<p class="lu3g-pv__links"><span>Password dimenticata?</span><span>Torna al sito</span></p>
						</div>
					</div>
				</aside>

				<div class="lu3g-savebar">
					<span class="lu3g-hint" id="lu3g-dirty" hidden>Modifiche non salvate</span>
					<?php submit_button( 'Salva', 'primary lu3g-btn lu3g-btn--primary', 'submit', false ); ?>
				</div>
			</form>
		</div>
		<?php
	}
}
