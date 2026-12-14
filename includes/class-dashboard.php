<?php
/**
 * Stile LU3G in tutta la bacheca di WordPress (opzione "Stile LU3G della bacheca", spenta di serie, disattivabile).
 *
 * Lo stile di report.lu3g.com portato in wp-admin:
 * - menu laterale e barra in alto quasi neri (#09090b), testi grigio chiaro, icone grigie;
 * - voci del menu a "pillola" con gli angoli arrotondati e un margine laterale, voce attiva bianca con testo nero,
 *   sottomenu su fondo #171719;
 * - logo LU3G in cima al menu laterale (si può spegnere), che porta alla Bacheca;
 * - font DM Sans (incluso nel plugin, nessuna chiamata esterna) per menu e barra;
 * - pulsanti principali neri, link scuri, campi attivi con il bordo scuro, colore dei componenti dell'editor a blocchi
 *   (--wp-admin-theme-color) nero.
 * Le pagine restano chiare: così i plugin che disegnano le proprie schermate non si rompono.
 *
 * Lo stile esce in admin_head con priorità 99, dopo lo schema colori scelto nel profilo utente, quindi lo sostituisce;
 * spegnendo l'opzione torna lo schema di WordPress. Con "Animazioni nella bacheca" aggiunge piccole transizioni: entrata
 * della pagina, sottomenu e menu della barra che compaiono, pulsanti con pressione al clic, avvisi e riquadri che salgono.
 * Tutto dentro prefers-reduced-motion: no-preference, mai nell'editor a blocchi.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class LU3G_Login_Dashboard {

	/** Larghezza del menu laterale aperto (WordPress: 160px). */
	const WIDTH = 190;

	/** @var string File principale del plugin (per l'indirizzo dei font). */
	private static $file = '';

	public static function init() {
		self::$file = dirname( __DIR__ ) . '/lu3g-login-brand.php';
		add_action( 'admin_head', array( __CLASS__, 'admin_styles' ), 99 );
		add_action( 'wp_head', array( __CLASS__, 'bar_styles' ), 99 );   // barra in alto quando si guarda il sito da collegati
		add_action( 'adminmenu', array( __CLASS__, 'menu_logo' ) );      // intestazione con logo in cima al menu (stampata in fondo, spostata col CSS)
		add_action( 'admin_menu', array( __CLASS__, 'tag_separators' ), PHP_INT_MAX );   // etichette dei gruppi
	}

	/** Colori del Tema LU3G (gli stessi della schermata di accesso). */
	public static function palette() {
		return array(
			'menu'    => LU3G_Login_Report::PAPER,
			'sub'     => LU3G_Login_Report::SURFACE,
			'hover'   => LU3G_Login_Report::RAISED,
			'text'    => LU3G_Login_Report::LABEL,
			'subtext' => LU3G_Login_Report::MUTED,
			'bright'  => LU3G_Login_Report::INK,
			'acc'     => LU3G_Login_Report::INK,     // voce attiva: bianca con testo nero
			'on_acc'  => LU3G_Login_Report::PAPER,
			'line'    => LU3G_Login_Report::LINE,
			'btn'     => LU3G_Login_Report::PAPER,   // pulsanti: neri con testo bianco
			'btn_h'   => '#27272a',
			'on_btn'  => LU3G_Login_Report::INK,
			'link'    => '#18181b',
			'link_h'  => '#52525b',
		);
	}

	private static function on() {
		$o = LU3G_Login_Brand::get();
		return ! empty( $o['dashboard'] ) ? $o : null;
	}

	public static function admin_styles() {
		$o = self::on();
		if ( ! $o ) {
			return;
		}
		$c   = self::palette();
		$css = self::font_css() . self::menu_css( $c, ! empty( $o['dashboard_logo'] ) ) . self::bar_css( $c ) . self::content_css( $c );
		if ( ! empty( $o['dashboard_motion'] ) ) {
			$css .= self::motion_css();
		}
		echo '<style id="lu3g-dashboard">' . $css . '</style>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS costruito dal plugin
	}

	public static function bar_styles() {
		if ( ! self::on() || ! is_admin_bar_showing() ) {
			return;
		}
		echo '<style id="lu3g-dashboard-bar">' . self::font_css() . self::bar_css( self::palette() ) . '</style>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS costruito dal plugin
	}

	/**
	 * Intestazione del menu: logo LU3G, nome del sito e "Pannello", con un link alla Bacheca. Stampata in fondo al menu
	 * (hook adminmenu) e portata in cima dal CSS (ordine visivo con flex).
	 */
	public static function menu_logo() {
		$o = self::on();
		if ( ! $o || empty( $o['dashboard_logo'] ) ) {
			return;
		}
		$name = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		echo '<li class="lu3g-menu-logo"><a href="' . esc_url( admin_url() ) . '"><img src="' . esc_attr( LU3G_Login_Brand::lu3g_logo( 'light' ) )
			. '" alt="" width="30" height="30"><span class="lu3g-menu-logo__text"><span class="lu3g-menu-logo__name">' . esc_html( '' !== trim( $name ) ? $name : 'Bacheca' )
			. '</span><span class="lu3g-menu-logo__sub">Pannello</span></span></a></li>';
	}

	/**
	 * Etichette dei gruppi del menu ("Contenuti" sopra Articoli, "Sistema" sopra Aspetto): i separatori di WordPress
	 * ricevono una classe in base al loro nome, il CSS ci scrive l'etichetta. Gli altri separatori (aggiunti da altri
	 * plugin) restano righe sottili.
	 */
	public static function tag_separators() {
		global $menu;
		if ( ! self::on() || ! is_array( $menu ) ) {
			return;
		}
		$map = array(
			'separator1'     => 'lu3g-sep lu3g-sep--contenuti',
			'separator2'     => 'lu3g-sep lu3g-sep--sistema',
			'separator-last' => 'lu3g-sep lu3g-sep--last',
		);
		foreach ( $menu as $k => $item ) {
			if ( isset( $item[2], $map[ $item[2] ] ) ) {
				$menu[ $k ][4] = trim( ( $item[4] ?? '' ) . ' ' . $map[ $item[2] ] ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- solo la classe del separatore
			}
		}
	}

	/** DM Sans incluso nel plugin, per menu e barra in alto. */
	private static function font_css() {
		$url = plugins_url( 'assets/fonts/dm-sans-latin-wght.woff2', self::$file );
		return '@font-face{font-family:"LU3G DM Sans";font-style:normal;font-display:swap;font-weight:100 1000;src:url("' . esc_url( $url ) . '") format("woff2-variations")}';
	}

	/**
	 * Menu laterale "blocco bianco" (scelto dall'utente tra tre proposte, 1.8.1):
	 * - intestazione con logo LU3G, nome del sito e "Pannello", separata da una riga;
	 * - voce attiva e il suo sottomenu in un unico blocco bianco arrotondato, dentro la colonna (niente che sporge);
	 *   la voce del sottomenu attiva su grigio chiaro, i contatori neri;
	 * - etichette di gruppo "Contenuti" e "Sistema" al posto dei separatori;
	 * - le altre voci arrotondate, grigio chiaro su nero, più chiare al passaggio del mouse.
	 * Con il menu chiuso a icone (e sotto i 783px, dove il menu è un pannello) restano le regole di WordPress per le
	 * posizioni: cambiano solo i colori.
	 */
	private static function menu_css( array $c, $logo ) {
		extract( $c ); // phpcs:ignore WordPress.PHP.DontExtract -- variabili locali dalla tavolozza qui sopra
		$f     = '"LU3G DM Sans",-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif';
		$block = '#fafafa';   // blocco della voce attiva
		$soft  = '#e4e4e7';   // voce del sottomenu attiva
		$mid   = '#52525b';   // testo delle altre voci del sottomenu nel blocco
		$wide  = '@media screen and (min-width:961px){';   // sotto i 961px WordPress chiude da solo il menu a icone
		$w     = self::WIDTH;
		$open  = 'body:not(.folded) ';

		$css  = "#adminmenuback,#adminmenuwrap,#adminmenu{background:{$menu}}";
		$css .= "#adminmenuback{border-right:1px solid {$line}}";
		$css .= "#adminmenu,#adminmenu a,#collapse-button{font-family:{$f}}";
		$css .= "#adminmenu a{color:{$text}}";
		$css .= "#adminmenu div.wp-menu-image:before{color:{$subtext}}";
		$css .= "#adminmenu a:hover,#adminmenu li.menu-top:hover,#adminmenu li.opensub>a.menu-top,#adminmenu li>a.menu-top:focus{color:{$bright};background-color:{$hover}}";
		$css .= "#adminmenu li.menu-top:hover div.wp-menu-image:before,#adminmenu li.opensub>a.menu-top div.wp-menu-image:before,#adminmenu li>a.menu-top:focus div.wp-menu-image:before{color:{$bright}}";
		// sottomenu a comparsa (voci non attive): pannello scuro
		$css .= "#adminmenu .wp-submenu,#adminmenu .wp-has-current-submenu.opensub .wp-submenu,.folded #adminmenu .wp-has-current-submenu .wp-submenu{background:{$sub}}";
		$css .= "#adminmenu li.wp-has-submenu.wp-not-current-submenu.opensub:hover:after,#adminmenu li.wp-has-submenu.wp-not-current-submenu:focus-within:after{border-right-color:{$sub}}";
		$css .= "#adminmenu .wp-submenu .wp-submenu-head{color:{$text}}";
		$css .= "#adminmenu .wp-submenu a{color:{$subtext}}";
		$css .= "#adminmenu .wp-submenu a:hover,#adminmenu .wp-submenu a:focus{color:{$bright};background:transparent}";
		$css .= "#adminmenu .wp-submenu li.current a{color:{$bright};font-weight:600}";
		// voce attiva (anche senza sottomenu e con il menu chiuso): bianca con testo e icona nera
		$css .= "#adminmenu li.current a.menu-top,#adminmenu li.wp-has-current-submenu a.wp-has-current-submenu,.folded #adminmenu li.current.menu-top{color:{$on_acc};background:{$acc};font-weight:600}";
		$css .= "#adminmenu li.wp-has-current-submenu div.wp-menu-image:before,#adminmenu li.current div.wp-menu-image:before,#adminmenu li.wp-has-current-submenu:hover div.wp-menu-image:before,"
			. "#adminmenu li.wp-has-current-submenu a:focus div.wp-menu-image:before,#adminmenu li.current a:hover div.wp-menu-image:before{color:{$on_acc}}";
		$css .= "#adminmenu li.wp-has-current-submenu div.wp-menu-image img,#adminmenu li.current div.wp-menu-image img{filter:brightness(0)}";
		// WordPress 7.2+: icone SVG del menu che prendono il colore del testo (currentColor) invece delle icone a font
		$css .= "#adminmenu div.wp-menu-image{color:{$subtext}}";
		$css .= "#adminmenu li.menu-top:hover div.wp-menu-image,#adminmenu li.opensub>a.menu-top div.wp-menu-image,#adminmenu li>a.menu-top:focus div.wp-menu-image{color:{$bright}}";
		$css .= "#adminmenu li.wp-has-current-submenu div.wp-menu-image,#adminmenu li.current div.wp-menu-image,#adminmenu li.wp-has-current-submenu:hover div.wp-menu-image,#adminmenu li.current:hover div.wp-menu-image{color:{$on_acc}}";
		$css .= "#adminmenu div.wp-menu-image svg{color:inherit}";
		// icone a immagine (SVG in data URI, colorate da WordPress in chiaro): nere dentro il blocco bianco
		$css .= "#adminmenu li.wp-has-current-submenu div.wp-menu-image.svg,#adminmenu li.current div.wp-menu-image.svg{filter:brightness(0)}";
		$css .= '#adminmenu li.wp-has-current-submenu a.wp-has-current-submenu:after,#adminmenu li.current a.menu-top:after{display:none}';
		$css .= "#adminmenu .awaiting-mod,#adminmenu .update-plugins{background:{$acc};color:{$on_acc}}";
		$css .= "#adminmenu li.wp-has-current-submenu .awaiting-mod,#adminmenu li.wp-has-current-submenu .update-plugins,#adminmenu li.current .update-plugins{background:{$on_acc};color:{$acc}}";
		$css .= "#collapse-button{color:{$subtext}}#collapse-button:hover,#collapse-button:focus{color:{$bright}}";

		// menu aperto, schermi larghi: menu più largo, voci arrotondate e blocco bianco
		$css .= $wide;
		// larghezza: menu e tutto ciò che WordPress (e i plugin più comuni) allineano a 160px
		$css .= "{$open}#adminmenuback,{$open}#adminmenuwrap,{$open}#adminmenu{width:{$w}px}";
		$css .= "{$open}#wpcontent,{$open}#wpfooter{margin-left:{$w}px}";
		$css .= "{$open}.interface-interface-skeleton{left:{$w}px}";                          // editor a blocchi
		$css .= "{$open}.woocommerce-layout__header{width:calc(100% - {$w}px)}";              // WooCommerce
		$css .= "{$open}.e-admin-top-bar{width:calc(100% - {$w}px)}";                         // barra di Elementor
		$css .= "{$open}#adminmenu>li.menu-top{margin:1px 8px}";
		$css .= "{$open}#adminmenu>li.menu-top>a.menu-top{border-radius:8px}";
		$css .= "{$open}#adminmenu li.menu-top:hover{background:transparent}";
		// i sottomenu a comparsa partono dal bordo del menu (le voci hanno 8px di margine)
		$css .= "{$open}#adminmenu .wp-submenu{left:" . ( $w - 8 ) . "px;border-radius:8px}";
		// blocco: voce attiva + sottomenu. Selettori più forti delle regole di hover e di "opensub" (che WordPress aggiunge
		// passando il mouse): prima il blocco perdeva il fondo bianco e testo e icona neri sparivano sul nero.
		$li    = array( "{$open}#adminmenu>li.wp-has-current-submenu.menu-top", "{$open}#adminmenu>li.current.menu-top" );
		$sel   = static function ( $suffix ) use ( $li ) {
			return implode( ',', array_map( static function ( $x ) use ( $suffix ) { return $x . $suffix; }, $li ) );
		};
		$css .= $sel( '' ) . ',' . $sel( ':hover' ) . ',' . $sel( '.opensub' ) . "{background:{$block};border-radius:10px;padding:3px;margin:4px 8px 8px}";
		$css .= $sel( '>a.menu-top' ) . ',' . $sel( ':hover>a.menu-top' ) . ',' . $sel( '.opensub>a.menu-top' ) . ',' . $sel( '>a.menu-top:focus' )
			. "{color:{$on_acc};background:transparent;border-radius:7px}";
		$css .= $sel( '>a.menu-top:hover' ) . "{background:#f0f0f1}";
		$css .= $sel( ' div.wp-menu-image' ) . ',' . $sel( ' div.wp-menu-image:before' ) . ',' . $sel( ':hover div.wp-menu-image' ) . ',' . $sel( ':hover div.wp-menu-image:before' )
			. ',' . $sel( '.opensub div.wp-menu-image' ) . ',' . $sel( '.opensub div.wp-menu-image:before' ) . "{color:{$on_acc}}";
		$css .= $sel( ' .wp-submenu' ) . ',' . $sel( '.opensub .wp-submenu' ) . ',' . $sel( ':hover .wp-submenu' )
			. '{position:relative;left:auto;top:auto;background:transparent;min-width:0;width:auto;margin:0;padding:2px 0 1px;border-radius:0;box-shadow:none}';
		$css .= "{$open}#adminmenu .wp-has-current-submenu .wp-submenu .wp-submenu-head{display:none}";
		$css .= "{$open}#adminmenu .wp-has-current-submenu .wp-submenu li{margin:1px 0}";
		$css .= $sel( ' .wp-submenu a' ) . "{color:{$mid};border-radius:7px;padding:6px 8px 6px 33px}";
		$css .= $sel( ' .wp-submenu a:hover' ) . ',' . $sel( ' .wp-submenu a:focus' ) . "{color:{$on_acc};background:#f0f0f1}";
		$css .= $sel( ' .wp-submenu li.current a' ) . ',' . $sel( ' .wp-submenu li.current a:hover' ) . "{color:{$on_acc};background:{$soft};font-weight:600}";
		$css .= $sel( ' .wp-submenu a:focus-visible' ) . "{box-shadow:0 0 0 2px {$on_acc};outline:0}";
		// etichette dei gruppi al posto dei separatori; gli altri separatori: riga sottile
		$css .= "{$open}#adminmenu li.wp-menu-separator{height:1px;margin:10px 16px;background:{$line}}";
		$css .= "{$open}#adminmenu li.wp-menu-separator .separator{display:none}";
		$css .= "{$open}#adminmenu li.lu3g-sep{height:auto;margin:14px 16px 4px;background:none}";
		$css .= "{$open}#adminmenu li.lu3g-sep:before{display:block;color:#71717a;font-size:11px;font-weight:600;letter-spacing:.06em;text-transform:uppercase;line-height:1.4}";
		$css .= "{$open}#adminmenu li.lu3g-sep--contenuti:before{content:\"Contenuti\"}";
		$css .= "{$open}#adminmenu li.lu3g-sep--sistema:before{content:\"Sistema\"}";
		$css .= "{$open}#adminmenu li.lu3g-sep--last{height:1px;margin:10px 16px;background:{$line}}";
		$css .= "{$open}#adminmenu li.lu3g-sep--last:before{content:none}";
		$css .= '}';

		// intestazione con logo, nome del sito e "Pannello"
		if ( $logo ) {
			$css .= '#adminmenu{display:flex;flex-direction:column}#adminmenu>li{order:1}#adminmenu>li.lu3g-menu-logo{order:0}';
			$css .= "#adminmenu li.lu3g-menu-logo{margin:10px 8px 8px;padding:0 0 12px;border-bottom:1px solid {$line}}";
			$css .= '#adminmenu li.lu3g-menu-logo a{display:flex;align-items:center;gap:10px;padding:6px;border-radius:8px;background:none!important;line-height:1.2}';
			$css .= "#adminmenu li.lu3g-menu-logo a:hover{background:{$hover}!important}";
			$css .= "#adminmenu li.lu3g-menu-logo a:focus{box-shadow:0 0 0 2px {$subtext};outline:0}";
			$css .= '#adminmenu li.lu3g-menu-logo img{display:block;flex:0 0 auto;width:30px;height:30px}';
			$css .= '#adminmenu .lu3g-menu-logo__text{display:flex;flex-direction:column;min-width:0}';
			$css .= "#adminmenu .lu3g-menu-logo__name{color:{$bright};font-size:13px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}";
			$css .= "#adminmenu .lu3g-menu-logo__sub{color:{$subtext};font-size:11px}";
			$css .= '.folded #adminmenu li.lu3g-menu-logo{margin:10px 0 8px;padding-bottom:10px}.folded #adminmenu li.lu3g-menu-logo a{justify-content:center;padding:4px 0}';
			$css .= '.folded #adminmenu .lu3g-menu-logo__text{display:none}.folded #adminmenu li.lu3g-menu-logo img{width:24px;height:24px}';
			// schermi stretti: il menu è un pannello che si apre dalla barra, l'intestazione non serve
			$css .= '@media screen and (max-width:782px){#adminmenu li.lu3g-menu-logo{display:none}}';
			$css .= '@media screen and (min-width:783px) and (max-width:960px){.auto-fold #adminmenu .lu3g-menu-logo__text{display:none}.auto-fold #adminmenu li.lu3g-menu-logo{margin:10px 0 8px;padding-bottom:10px}.auto-fold #adminmenu li.lu3g-menu-logo a{justify-content:center;padding:4px 0}.auto-fold #adminmenu li.lu3g-menu-logo img{width:24px;height:24px}}';
		}
		return $css;
	}

	/** Barra in alto (in wp-admin e sul sito). */
	private static function bar_css( array $c ) {
		extract( $c ); // phpcs:ignore WordPress.PHP.DontExtract
		$f    = '"LU3G DM Sans",-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif';
		$css  = "#wpadminbar{background:{$menu};color:{$text};border-bottom:1px solid {$line}}";
		$css .= "#wpadminbar,#wpadminbar *{font-family:{$f}}";
		$css .= "#wpadminbar .ab-icon,#wpadminbar .ab-icon:before,#wpadminbar .ab-item:before,#wpadminbar .ab-item:after,#wpadminbar #adminbarsearch:before{font-family:dashicons}";
		$css .= "#wpadminbar .ab-item,#wpadminbar a.ab-item,#wpadminbar>#wp-toolbar span.ab-label,#wpadminbar>#wp-toolbar span.noticon{color:{$text}}";
		$css .= "#wpadminbar .ab-icon,#wpadminbar .ab-icon:before,#wpadminbar .ab-item:before,#wpadminbar .ab-item:after{color:{$subtext}}";
		$css .= "#wpadminbar:not(.mobile) .ab-top-menu>li:hover>.ab-item,#wpadminbar:not(.mobile) .ab-top-menu>li>.ab-item:focus,#wpadminbar.nojq .quicklinks .ab-top-menu>li>.ab-item:focus,"
			. "#wpadminbar .ab-top-menu>li.hover>.ab-item,#wpadminbar.nojs .ab-top-menu>li.menupop:hover>.ab-item,#wpadminbar .ab-top-menu>li.menupop.hover>.ab-item{background:{$sub};color:{$bright}}";
		$css .= "#wpadminbar:not(.mobile)>#wp-toolbar li:hover span.ab-label,#wpadminbar>#wp-toolbar li.hover span.ab-label,#wpadminbar:not(.mobile)>#wp-toolbar a:focus span.ab-label{color:{$bright}}";
		$css .= "#wpadminbar:not(.mobile) li:hover .ab-icon:before,#wpadminbar:not(.mobile) li:hover .ab-item:before,#wpadminbar:not(.mobile) li:hover .ab-item:after,"
			. "#wpadminbar:not(.mobile) li:hover #adminbarsearch:before,#wpadminbar li.hover .ab-icon:before,#wpadminbar li.hover .ab-item:before,#wpadminbar li.hover .ab-item:after{color:{$bright}}";
		$css .= "#wpadminbar .menupop .ab-sub-wrapper,#wpadminbar .shortlink-input{background:{$sub};border:1px solid {$line};border-radius:0 0 8px 8px}";
		$css .= "#wpadminbar .quicklinks .menupop ul.ab-sub-secondary,#wpadminbar .quicklinks .menupop ul.ab-sub-secondary .ab-submenu{background:{$hover}}";
		$css .= "#wpadminbar .ab-submenu .ab-item,#wpadminbar .quicklinks .menupop ul li a,#wpadminbar .quicklinks .menupop.hover ul li a,#wpadminbar.nojs .quicklinks .menupop:hover ul li a{color:{$subtext}}";
		$css .= "#wpadminbar .quicklinks .menupop ul li a:hover,#wpadminbar .quicklinks .menupop ul li a:focus,#wpadminbar .quicklinks .menupop ul li a:hover strong,"
			. "#wpadminbar .quicklinks .menupop.hover ul li a:hover,#wpadminbar .quicklinks .menupop.hover ul li a:focus,#wpadminbar.nojs .quicklinks .menupop:hover ul li a:hover,"
			. "#wpadminbar li:hover .ab-item:before,#wpadminbar .menupop .menupop>.ab-item:hover:before{color:{$bright}}";
		$css .= "#wpadminbar #adminbarsearch:before{color:{$subtext}}";
		$css .= "#wpadminbar #wp-admin-bar-user-info .display-name{color:{$bright}}#wpadminbar #wp-admin-bar-user-info .username{color:{$subtext}}";
		return $css;
	}

	/** Contenuto: pulsanti principali, link, campi attivi, colore dei componenti dell'editor. */
	private static function content_css( array $c ) {
		extract( $c ); // phpcs:ignore WordPress.PHP.DontExtract
		$rgb  = implode( ',', LU3G_Login_Brand::rgb( $btn ) );
		$css  = "body.wp-admin.wp-core-ui{--wp-admin-theme-color:{$btn};--wp-admin-theme-color--rgb:{$rgb};"
			. "--wp-admin-theme-color-darker-10:{$btn_h};--wp-admin-theme-color-darker-20:" . LU3G_Login_Brand::mix( $btn_h, '#000000', 0.15 ) . '}';
		// link con la stessa forza di WordPress (a{}), così i plugin con colori propri restano come sono
		$css .= "a{color:{$link}}a:hover,a:active,a:focus{color:{$link_h}}";
		$css .= ".wp-core-ui .button-primary{background:{$btn};border-color:{$btn};color:{$on_btn};border-radius:6px}";
		$css .= ".wp-core-ui .button-primary:hover,.wp-core-ui .button-primary:focus,.wp-core-ui .button-primary.hover,.wp-core-ui .button-primary.focus{background:{$btn_h};border-color:{$btn_h};color:{$on_btn}}";
		$css .= ".wp-core-ui .button-primary:focus{box-shadow:0 0 0 1px #fff,0 0 0 3px {$btn}}";
		$css .= ".wp-core-ui .button-primary:active,.wp-core-ui .button-primary.active{background:{$btn_h};border-color:{$btn_h};color:{$on_btn}}";
		// pulsanti secondari (non quelli principali: con il focus avrebbero il testo scuro sul fondo nero)
		$css .= ".wp-core-ui .button:not(.button-primary),.wp-core-ui .button-secondary,.wrap .page-title-action{color:{$link};border-color:{$link};border-radius:6px}";
		$css .= ".wp-core-ui .button:not(.button-primary):hover,.wp-core-ui .button-secondary:hover,.wrap .page-title-action:hover{color:{$link_h};border-color:{$link_h}}";
		$css .= ".wp-core-ui .button:not(.button-primary):focus,.wp-core-ui .button-secondary:focus,.wrap .page-title-action:focus{border-color:{$link};box-shadow:0 0 0 1px {$link};color:{$link_h}}";
		$css .= "input[type=text]:focus,input[type=password]:focus,input[type=email]:focus,input[type=search]:focus,input[type=url]:focus,input[type=number]:focus,"
			. "input[type=tel]:focus,input[type=date]:focus,select:focus,textarea:focus{border-color:{$link};box-shadow:0 0 0 1px {$link}}";
		$css .= "input[type=checkbox],input[type=radio]{accent-color:{$link}}";
		$css .= "input[type=radio]:checked::before{background-color:{$link}}";
		$css .= ".notice-info,.notice.is-dismissible.notice-info{border-left-color:{$link}}";
		return $css;
	}

	private static function motion_css() {
		$e    = 'cubic-bezier(.22,1,.36,1)';
		$css  = '@media (prefers-reduced-motion:no-preference){';
		$css .= '@keyframes lu3g-d-in{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:none}}';
		$css .= '@keyframes lu3g-d-pop{from{opacity:0;transform:translateX(-6px)}to{opacity:1;transform:none}}';
		$css .= '@keyframes lu3g-d-drop{from{opacity:0;transform:translateY(-6px)}to{opacity:1;transform:none}}';
		// pagina che entra (mai nell'editor a blocchi, che ha elementi fissi propri)
		$css .= "body:not(.block-editor-page) #wpbody-content>.wrap{animation:lu3g-d-in .4s {$e} backwards}";
		// menu laterale (1.8.2):
		// - colori e fondi che sfumano, icona e nome che si spostano appena al passaggio del mouse;
		// - blocco della voce attiva che compare con un leggero ingrandimento, le sue voci che entrano una dopo l'altra;
		// - etichette dei gruppi che compaiono, sottomenu a comparsa che scivolano dal bordo;
		// - logo dell'intestazione che ruota appena, freccia di "Riduci menu" che gira.
		$css .= '@keyframes lu3g-d-block{from{opacity:0;transform:scale(.96)}to{opacity:1;transform:none}}';
		$css .= '@keyframes lu3g-d-fade{from{opacity:0}to{opacity:1}}';
		$css .= '#adminmenu a,#adminmenu div.wp-menu-image,#adminmenu div.wp-menu-image:before{transition:color .2s ease,background-color .2s ease}';
		$css .= "#adminmenu div.wp-menu-image,#adminmenu .wp-menu-name{transition:transform .3s {$e},color .2s ease}";
		$css .= '#adminmenu li.menu-top:not(.wp-has-current-submenu):not(.current):hover div.wp-menu-image{transform:translateX(2px)}';
		$css .= '#adminmenu li.menu-top:not(.wp-has-current-submenu):not(.current):hover .wp-menu-name{transform:translateX(3px)}';
		$css .= "#adminmenu .wp-not-current-submenu.opensub .wp-submenu,#adminmenu .wp-not-current-submenu:hover .wp-submenu{animation:lu3g-d-pop .22s {$e}}";
		$css .= '@media screen and (min-width:961px){';
		$css .= "body:not(.folded) #adminmenu>li.wp-has-current-submenu.menu-top,body:not(.folded) #adminmenu>li.current.menu-top{transform-origin:top center;animation:lu3g-d-block .4s {$e} backwards}";
		$css .= "body:not(.folded) #adminmenu .wp-has-current-submenu .wp-submenu li{animation:lu3g-d-pop .35s {$e} backwards}";
		for ( $i = 1; $i <= 8; $i++ ) {
			$css .= 'body:not(.folded) #adminmenu .wp-has-current-submenu .wp-submenu li:nth-child(' . $i . '){animation-delay:' . ( 0.08 + 0.04 * $i ) . 's}';
		}
		$css .= "body:not(.folded) #adminmenu .wp-has-current-submenu .wp-submenu a{transition:background-color .15s ease,color .15s ease,padding-left .25s {$e}}";
		$css .= 'body:not(.folded) #adminmenu .wp-has-current-submenu .wp-submenu li:not(.current) a:hover{padding-left:37px}';
		$css .= 'body:not(.folded) #adminmenu li.lu3g-sep:before{animation:lu3g-d-fade .6s ease .2s backwards}';
		$css .= '}';
		$css .= "#adminmenu li.lu3g-menu-logo img{transition:transform .5s {$e}}#adminmenu li.lu3g-menu-logo a:hover img{transform:rotate(-8deg) scale(1.05)}";
		$css .= "#collapse-button .collapse-button-icon:after,#collapse-button .collapse-button-icon{transition:transform .3s {$e}}";
		$css .= '#collapse-button:hover .collapse-button-icon{transform:translateX(-2px)}.folded #collapse-button:hover .collapse-button-icon{transform:translateX(2px)}';
		// barra in alto: menu a tendina che scendono
		$css .= "#wpadminbar .menupop.hover>.ab-sub-wrapper,#wpadminbar.nojs .menupop:hover>.ab-sub-wrapper{animation:lu3g-d-drop .2s {$e}}";
		// pulsanti: colore che sfuma e pressione al clic
		$css .= '.wp-core-ui .button,.wp-core-ui .button-primary,.wrap .page-title-action{transition:background-color .2s ease,border-color .2s ease,color .2s ease,box-shadow .2s ease,transform .12s ease}';
		$css .= '.wp-core-ui .button:active,.wp-core-ui .button-primary:active,.wrap .page-title-action:active{transform:scale(.97)}';
		// avvisi e riquadri della bacheca che salgono uno dopo l'altro
		$css .= "#wpbody-content .notice,#wpbody-content div.updated,#wpbody-content div.error{animation:lu3g-d-in .45s {$e} .1s backwards}";
		$css .= "#dashboard-widgets .postbox{animation:lu3g-d-in .5s {$e} backwards}";
		for ( $i = 1; $i <= 6; $i++ ) {
			$css .= '#dashboard-widgets .postbox:nth-child(' . $i . '){animation-delay:' . ( 0.05 * $i ) . 's}';
		}
		$css .= '}';
		return $css;
	}
}
