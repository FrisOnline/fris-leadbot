<?php
defined( 'ABSPATH' ) || exit;

/**
 * Instellingen (Instellingen > Fris Leadbot) + metabox "verberg op deze pagina".
 *
 * Alles staat in één optie: fris_leadbot. Elke ingang (instellingenpagina, JSON-import,
 * REST /fris-leadbot/v1/config, WP-CLI) gaat door dezelfde merge(): alleen meegegeven
 * sleutels veranderen, de rest blijft staan. Standaardwaarden = de oorspronkelijke
 * waarden van Fris Online, zodat een update van 1.0 niets zichtbaar verandert.
 */
class Fris_Leadbot_Settings {

	const OPTION   = 'fris_leadbot';
	const META_KEY = '_fris_leadbot_hide';
	const METHODS  = array( 'call', 'whatsapp', 'email' );
	const MAX_CHALLENGES = 6;

	/** true = update_option zonder opnieuw te sanitizen (waarde is al schoon). */
	private static $raw = false;
	/** Meldingen van de laatste merge() (bijv. ongeldig e-mailadres). */
	public static $errors = array();

	public static function defaults() {
		return array(
			'enabled'       => 1,
			'delay'         => 5,
			'dismiss_days'  => 7,
			'done_days'     => 30,
			'whatsapp'      => '31182712040',
			'phone'         => '0182 - 712040',
			'notify_email'  => 'info@frisonline.nl',
			'privacy_url'   => function_exists( 'get_privacy_policy_url' ) ? get_privacy_policy_url() : '',
			'hide_qlwapp'   => 1,
			'form_id'       => 0,
			'brand'         => array(
				'name'          => 'Fris Online',
				'avatar_letter' => 'F',
				'avatar_url'    => '',
			),
			'aanspreekvorm' => 'je',
			'challenges'    => array(
				array( 'key' => 'customers', 'label' => 'Aan klanten komen' ),
				array( 'key' => 'better',    'label' => 'Betere leads genereren' ),
				array( 'key' => 'self',      'label' => 'Zelf leads genereren' ),
				array( 'key' => 'scale',     'label' => 'Mijn bedrijf schalen' ),
			),
			'other_enabled' => 1,
			'methods'       => self::METHODS,
			'fields'        => array(
				'company'  => 'required',
				'question' => 'optional',
			),
			'texts'         => array(),
			'style'         => array(
				'colors'   => 'site',
				'primary'  => '',
				'accent'   => '',
				'position' => 'right',
			),
		);
	}

	public static function get( $key = null ) {
		$d      = self::defaults();
		$stored = (array) get_option( self::OPTION, array() );
		// Site die van 1.0 komt (optie zonder 'style'): vaste Fris-kleuren houden, zodat er niets verandert.
		if ( $stored && ! isset( $stored['style'] ) ) {
			$d['style']['colors'] = 'eigen';
		}
		$opts = wp_parse_args( $stored, $d );
		foreach ( array( 'brand', 'fields', 'style' ) as $k ) {
			$opts[ $k ] = wp_parse_args( (array) $opts[ $k ], $d[ $k ] );
		}
		$opts['texts'] = (array) $opts['texts'];
		return null === $key ? $opts : ( isset( $opts[ $key ] ) ? $opts[ $key ] : null );
	}

	/** Volledige optie wegschrijven zonder dubbele sanitize. */
	private static function write( array $opts ) {
		self::$raw = true;
		update_option( self::OPTION, $opts );
		self::$raw = false;
	}

	public static function set( $key, $value ) {
		$opts         = self::get();
		$opts[ $key ] = $value;
		self::write( $opts );
	}

	/** Gedeeltelijke config toepassen en opslaan (REST, WP-CLI). Geeft de nieuwe config terug. */
	public static function update( array $in ) {
		$old = self::get();
		$new = self::merge( $old, $in );
		self::write( $new );
		self::sync( $old, $new );
		return $new;
	}

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'init', array( __CLASS__, 'register_meta' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'metabox' ) );
		add_action( 'save_post', array( __CLASS__, 'save_metabox' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( FRIS_LEADBOT_FILE ), array( __CLASS__, 'action_link' ) );
	}

	public static function action_link( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=fris-leadbot' ) ) . '">Instellingen</a>' );
		return $links;
	}

	public static function menu() {
		add_options_page( 'Fris Leadbot', 'Fris Leadbot', 'manage_options', 'fris-leadbot', array( __CLASS__, 'page' ) );
	}

	public static function register() {
		register_setting(
			'fris_leadbot',
			self::OPTION,
			array( 'sanitize_callback' => array( __CLASS__, 'sanitize' ) )
		);
	}

	/** Per pagina verbergen ook via REST: POST /wp/v2/pages/<id> {"meta":{"_fris_leadbot_hide":"1"}}. */
	public static function register_meta() {
		register_post_meta(
			'',
			self::META_KEY,
			array(
				'type'          => 'string',
				'single'        => true,
				'show_in_rest'  => true,
				'auth_callback' => function ( $allowed, $meta_key, $post_id ) {
					return current_user_can( 'edit_post', $post_id );
				},
			)
		);
	}

	/* ---------- Opschonen ---------- */

	/** Sanitize-callback van de Settings API (formulier op de instellingenpagina). */
	public static function sanitize( $in ) {
		if ( self::$raw ) {
			return $in;
		}
		$old = self::get();
		if ( ! is_array( $in ) ) {
			return $old;
		}
		if ( isset( $in['_import'] ) ) {
			$json = trim( (string) $in['_import'] );
			if ( '' === $json ) {
				return $old;
			}
			$in = json_decode( $json, true );
			if ( ! is_array( $in ) ) {
				add_settings_error( self::OPTION, 'json', 'Ongeldige JSON, er is niets gewijzigd.' );
				return $old;
			}
		}
		$new = self::merge( $old, $in );
		self::sync( $old, $new );
		foreach ( self::$errors as $i => $msg ) {
			add_settings_error( self::OPTION, 'flb' . $i, $msg );
		}
		return $new;
	}

	/** Sleutels uit $in toepassen op $old. Onbekende sleutels worden genegeerd. */
	public static function merge( array $old, array $in ) {
		self::$errors = array();
		$out          = $old;

		foreach ( array( 'enabled', 'hide_qlwapp', 'other_enabled' ) as $k ) {
			if ( array_key_exists( $k, $in ) ) {
				$out[ $k ] = empty( $in[ $k ] ) ? 0 : 1;
			}
		}
		$ranges = array( 'delay' => 120, 'dismiss_days' => 365, 'done_days' => 365, 'form_id' => PHP_INT_MAX );
		foreach ( $ranges as $k => $max ) {
			if ( array_key_exists( $k, $in ) ) {
				$out[ $k ] = max( 0, min( $max, (int) $in[ $k ] ) );
			}
		}
		if ( array_key_exists( 'whatsapp', $in ) ) {
			$out['whatsapp'] = self::wa_number( $in['whatsapp'] );
		}
		if ( array_key_exists( 'phone', $in ) ) {
			$out['phone'] = sanitize_text_field( (string) $in['phone'] );
		}
		if ( array_key_exists( 'privacy_url', $in ) ) {
			$out['privacy_url'] = esc_url_raw( (string) $in['privacy_url'] );
		}
		if ( array_key_exists( 'notify_email', $in ) ) {
			$email = sanitize_email( (string) $in['notify_email'] );
			if ( $email && is_email( $email ) ) {
				$out['notify_email'] = $email;
			} else {
				self::$errors[] = 'Ongeldig e-mailadres voor de leads, het oude adres is behouden.';
			}
		}
		if ( array_key_exists( 'aanspreekvorm', $in ) && in_array( $in['aanspreekvorm'], array( 'je', 'u' ), true ) ) {
			$out['aanspreekvorm'] = $in['aanspreekvorm'];
		}

		if ( isset( $in['brand'] ) && is_array( $in['brand'] ) ) {
			$b = $in['brand'];
			if ( array_key_exists( 'name', $b ) ) {
				$out['brand']['name'] = mb_substr( sanitize_text_field( (string) $b['name'] ), 0, 60 );
			}
			if ( array_key_exists( 'avatar_letter', $b ) ) {
				$out['brand']['avatar_letter'] = mb_substr( sanitize_text_field( (string) $b['avatar_letter'] ), 0, 2 );
			}
			if ( array_key_exists( 'avatar_url', $b ) ) {
				$out['brand']['avatar_url'] = esc_url_raw( (string) $b['avatar_url'] );
			}
		}

		if ( array_key_exists( 'challenges', $in ) ) {
			$ch = self::challenges( $in['challenges'] );
			if ( $ch || ! empty( $out['other_enabled'] ) ) {
				$out['challenges'] = $ch;
			} else {
				self::$errors[] = 'Geef minstens één keuze op (of zet "iets anders" aan). De oude keuzes zijn behouden.';
			}
		}

		if ( array_key_exists( 'methods', $in ) ) {
			$m = self::methods( $in['methods'] );
			if ( $m ) {
				$out['methods'] = $m;
			} else {
				self::$errors[] = 'Kies minstens één contactmethode. De oude keuze is behouden.';
			}
		}

		if ( isset( $in['fields'] ) && is_array( $in['fields'] ) ) {
			$allowed = array(
				'company'  => array( 'required', 'optional', 'off' ),
				'question' => array( 'optional', 'off' ),
			);
			foreach ( $allowed as $k => $vals ) {
				if ( isset( $in['fields'][ $k ] ) && in_array( $in['fields'][ $k ], $vals, true ) ) {
					$out['fields'][ $k ] = $in['fields'][ $k ];
				}
			}
		}

		if ( isset( $in['texts'] ) && is_array( $in['texts'] ) ) {
			$labels = Fris_Leadbot_Texts::labels();
			$texts  = (array) $out['texts'];
			foreach ( $in['texts'] as $k => $v ) {
				if ( isset( $labels[ $k ] ) && is_scalar( $v ) ) {
					$texts[ $k ] = sanitize_text_field( (string) $v );
				}
			}
			// Leeg of gelijk aan de standaard = geen afwijking.
			$std = Fris_Leadbot_Texts::defaults( $out['aanspreekvorm'] );
			foreach ( $texts as $k => $v ) {
				if ( '' === $v || ( isset( $std[ $k ] ) && $std[ $k ] === $v ) ) {
					unset( $texts[ $k ] );
				}
			}
			$out['texts'] = $texts;
		}

		if ( isset( $in['style'] ) && is_array( $in['style'] ) ) {
			$s = $in['style'];
			if ( isset( $s['colors'] ) && in_array( $s['colors'], array( 'site', 'eigen' ), true ) ) {
				$out['style']['colors'] = $s['colors'];
			}
			foreach ( array( 'primary', 'accent' ) as $k ) {
				if ( array_key_exists( $k, $s ) ) {
					$out['style'][ $k ] = (string) sanitize_hex_color( (string) $s[ $k ] );
				}
			}
			if ( isset( $s['position'] ) && in_array( $s['position'], array( 'right', 'left' ), true ) ) {
				$out['style']['position'] = $s['position'];
			}
		}

		return $out;
	}

	/** Ontvanger gewijzigd? Werk de Gravity Forms-notificatie bij. */
	private static function sync( array $old, array $new ) {
		if ( $new['notify_email'] !== $old['notify_email'] ) {
			Fris_Leadbot_Gravity::sync_notification( $new['notify_email'], (int) $old['form_id'] );
		}
	}

	/** 06-, 0031-, +31- of 31-nummer → 316…; alleen cijfers. */
	public static function wa_number( $v ) {
		$d = preg_replace( '/\D/', '', (string) $v );
		if ( 0 === strpos( $d, '00' ) ) {
			$d = substr( $d, 2 );
		} elseif ( 0 === strpos( $d, '0' ) ) {
			$d = '31' . substr( $d, 1 );
		}
		return $d;
	}

	/** Keuzes: tekst (één per regel), lijst van teksten of lijst van {key,label}. */
	public static function challenges( $v ) {
		if ( is_string( $v ) ) {
			$v = preg_split( '/\r\n|\r|\n/', $v );
		}
		$out  = array();
		$keys = array( 'other' => true );
		foreach ( (array) $v as $i => $item ) {
			$label = is_array( $item ) ? ( $item['label'] ?? '' ) : $item;
			$label = mb_substr( sanitize_text_field( (string) $label ), 0, 60 );
			if ( '' === $label ) {
				continue;
			}
			$key = is_array( $item ) && ! empty( $item['key'] ) ? sanitize_key( $item['key'] ) : sanitize_title( $label );
			$key = substr( $key ?: 'keuze', 0, 40 );
			$base = $key;
			for ( $n = 2; isset( $keys[ $key ] ); $n++ ) {
				$key = $base . '-' . $n;
			}
			$keys[ $key ] = true;
			$out[]        = array( 'key' => $key, 'label' => $label );
			if ( count( $out ) >= self::MAX_CHALLENGES ) {
				break;
			}
		}
		return $out;
	}

	/** Contactmethodes: lijst (volgorde blijft) of {call:1, email:0, …}. */
	public static function methods( $v ) {
		$v = (array) $v;
		if ( $v && array_keys( $v ) !== range( 0, count( $v ) - 1 ) ) {
			$v = array_keys( array_filter( $v ) );
		}
		return array_values( array_unique( array_intersect( array_map( 'strval', $v ), self::METHODS ) ) );
	}

	/* ---------- Instellingenpagina ---------- */

	private static function tabs() {
		return array(
			'algemeen' => 'Algemeen',
			'gesprek'  => 'Gesprek',
			'teksten'  => 'Teksten',
			'weergave' => 'Weergave',
			'import'   => 'Import / export',
		);
	}

	private static function n( $path ) {
		return esc_attr( self::OPTION . $path );
	}

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o       = self::get();
		$tabs    = self::tabs();
		$tab     = isset( $_GET['tab'] ) && is_string( $_GET['tab'] ) && isset( $tabs[ $_GET['tab'] ] ) ? sanitize_key( $_GET['tab'] ) : 'algemeen'; // phpcs:ignore WordPress.Security.NonceVerification
		$form_id = (int) $o['form_id'];
		?>
		<div class="wrap">
			<h1>Fris Leadbot</h1>

			<?php if ( ! class_exists( 'GFAPI' ) ) : ?>
				<div class="notice notice-error"><p><strong>Gravity Forms is niet actief.</strong> De chatbot kan pas leads versturen als Gravity Forms actief is.</p></div>
			<?php elseif ( $form_id && GFAPI::form_id_exists( $form_id ) ) : ?>
				<div class="notice notice-info inline"><p>
					Inzendingen worden opgeslagen in Gravity Forms-formulier
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=gf_entries&id=' . $form_id ) ); ?>"><strong>#<?php echo (int) $form_id; ?> “Fris Leadbot”</strong></a>
					en gemaild naar <strong><?php echo esc_html( $o['notify_email'] ); ?></strong>.
				</p></div>
			<?php endif; ?>

			<nav class="nav-tab-wrapper">
				<?php foreach ( $tabs as $k => $label ) : ?>
					<a href="<?php echo esc_url( admin_url( 'options-general.php?page=fris-leadbot&tab=' . $k ) ); ?>" class="nav-tab<?php echo $k === $tab ? ' nav-tab-active' : ''; ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>

			<form method="post" action="options.php">
				<?php settings_fields( 'fris_leadbot' ); // referer bevat &tab=…, dus je komt terug op hetzelfde tabblad ?>
				<table class="form-table" role="presentation">
					<?php call_user_func( array( __CLASS__, 'tab_' . $tab ), $o ); ?>
				</table>
				<?php submit_button( 'import' === $tab ? 'Importeren' : null ); ?>
			</form>
		</div>
		<?php
	}

	private static function checkbox( $path, $checked, $label ) {
		printf(
			'<input type="hidden" name="%1$s" value="0"><label><input type="checkbox" name="%1$s" value="1" %2$s> %3$s</label>',
			self::n( $path ),
			checked( $checked, true, false ),
			esc_html( $label )
		);
	}

	private static function row( $label, $html, $desc = '' ) {
		echo '<tr><th scope="row">' . esc_html( $label ) . '</th><td>' . $html; // phpcs:ignore WordPress.Security.EscapeOutput -- $html is opgebouwd met esc_*
		if ( $desc ) {
			echo '<p class="description">' . esc_html( $desc ) . '</p>';
		}
		echo '</td></tr>';
	}

	private static function input( $path, $value, $type = 'text', $class = 'regular-text', $extra = '' ) {
		return sprintf( '<input type="%s" name="%s" value="%s" class="%s" %s>', esc_attr( $type ), self::n( $path ), esc_attr( $value ), esc_attr( $class ), $extra );
	}

	private static function select( $path, $value, array $choices ) {
		$h = '<select name="' . self::n( $path ) . '">';
		foreach ( $choices as $k => $label ) {
			$h .= '<option value="' . esc_attr( $k ) . '"' . selected( $value, $k, false ) . '>' . esc_html( $label ) . '</option>';
		}
		return $h . '</select>';
	}

	public static function tab_algemeen( $o ) {
		echo '<tr><th scope="row">Actief</th><td>';
		self::checkbox( '[enabled]', (bool) $o['enabled'], 'Chatbot tonen op de website' );
		echo '<p class="description">Per pagina uitzetten kan via het vakje “Fris Leadbot” in de pagina-editor.</p></td></tr>';
		self::row( 'Vertraging (seconden)', self::input( '[delay]', (int) $o['delay'], 'number', 'small-text', 'min="0" max="120"' ) );
		self::row( 'Na wegklikken stil (dagen)', self::input( '[dismiss_days]', (int) $o['dismiss_days'], 'number', 'small-text', 'min="0" max="365"' ), 'Zo lang opent de chat niet meer vanzelf. Het bolletje blijft zichtbaar.' );
		self::row( 'Na een aanvraag stil (dagen)', self::input( '[done_days]', (int) $o['done_days'], 'number', 'small-text', 'min="0" max="365"' ) );
		self::row( 'Leads mailen naar', self::input( '[notify_email]', $o['notify_email'], 'email' ) );
		self::row( 'WhatsApp-nummer', self::input( '[whatsapp]', $o['whatsapp'] ), 'Mag als 06-nummer; wordt opgeslagen als 316…' );
		self::row( 'Telefoon (bij storing)', self::input( '[phone]', $o['phone'] ), 'Wordt getoond als het versturen onverhoopt mislukt.' );
		self::row( 'Privacyverklaring', self::input( '[privacy_url]', $o['privacy_url'], 'url' ) );
		echo '<tr><th scope="row">Bestaande WhatsApp-knop</th><td>';
		self::checkbox( '[hide_qlwapp]', (bool) $o['hide_qlwapp'], 'Verberg de knop van de plugin “Social Chat” (qlwapp) zolang de chatbot actief is' );
		echo '</td></tr>';
	}

	public static function tab_gesprek( $o ) {
		$std = Fris_Leadbot_Texts::defaults( $o['aanspreekvorm'] );
		self::row( 'Aanspreekvorm', self::select( '[aanspreekvorm]', $o['aanspreekvorm'], array( 'je' => 'je / jij', 'u' => 'u' ) ), 'Kiest de standaardteksten. Eigen teksten (tabblad Teksten) blijven staan.' );
		self::row( 'Openingsvraag', self::input( '[texts][q1]', $o['texts']['q1'] ?? '', 'text', 'large-text', 'placeholder="' . esc_attr( $std['q1'] ) . '"' ), 'Leeg = standaardtekst.' );
		$lines = implode( "\n", wp_list_pluck( $o['challenges'], 'label' ) );
		self::row( 'Keuzes', '<textarea name="' . self::n( '[challenges]' ) . '" rows="6" class="large-text">' . esc_textarea( $lines ) . '</textarea>', 'Eén keuze per regel, maximaal ' . self::MAX_CHALLENGES . '. Bijvoorbeeld de diensten.' );
		echo '<tr><th scope="row">Iets anders</th><td>';
		self::checkbox( '[other_enabled]', (bool) $o['other_enabled'], 'Toon de knop “' . ( $o['texts']['other'] ?? $std['other'] ) . '” met een vrije vraag' );
		echo '</td></tr>';

		$names = array( 'call' => 'Terugbellen', 'whatsapp' => 'WhatsApp', 'email' => 'E-mail' );
		$h     = '<input type="hidden" name="' . self::n( '[methods][]' ) . '" value="">';
		foreach ( $names as $k => $label ) {
			$h .= '<label style="margin-right:16px"><input type="checkbox" name="' . self::n( '[methods][]' ) . '" value="' . esc_attr( $k ) . '" ' . checked( in_array( $k, $o['methods'], true ), true, false ) . '> ' . esc_html( $label ) . '</label>';
		}
		self::row( 'Contactmethodes', $h );
		self::row( 'Veld bedrijfsnaam', self::select( '[fields][company]', $o['fields']['company'], array( 'required' => 'Verplicht', 'optional' => 'Optioneel', 'off' => 'Uit (bijv. particulieren)' ) ) );
		self::row( 'Veld vraag', self::select( '[fields][question]', $o['fields']['question'], array( 'optional' => 'Optioneel', 'off' => 'Uit' ) ), 'In het formulier na een keuze. Bij “iets anders” wordt de vraag altijd gesteld.' );
	}

	public static function tab_teksten( $o ) {
		$std = Fris_Leadbot_Texts::defaults( $o['aanspreekvorm'] );
		echo '<tr><td colspan="2" style="padding-left:0"><p class="description">Leeg = standaardtekst (grijs). Plekhouders: {bedrijf}, {challenge} (gekozen keuze), {question}, {name}.</p></td></tr>';
		foreach ( Fris_Leadbot_Texts::labels() as $k => $label ) {
			self::row( $label, self::input( '[texts][' . $k . ']', $o['texts'][ $k ] ?? '', 'text', 'large-text', 'placeholder="' . esc_attr( $std[ $k ] ?? '' ) . '"' ) );
		}
	}

	public static function tab_weergave( $o ) {
		self::row( 'Bedrijfsnaam', self::input( '[brand][name]', $o['brand']['name'] ), 'Wordt gebruikt voor {bedrijf} in de teksten (kop, WhatsApp-bericht).' );
		self::row( 'Avatar: letter', self::input( '[brand][avatar_letter]', $o['brand']['avatar_letter'], 'text', 'small-text', 'maxlength="2"' ) );
		self::row( 'Avatar: foto (URL)', self::input( '[brand][avatar_url]', $o['brand']['avatar_url'], 'url' ), 'Bijv. de foto van de contactpersoon uit de mediabibliotheek. Leeg = letter.' );
		self::row( 'Kleuren', self::select( '[style][colors]', $o['style']['colors'], array( 'site' => 'Kleuren en lettertype van de site (design tokens)', 'eigen' => 'Vaste Fris-kleuren' ) ), 'Site: gebruikt --primary, --on-primary, --accent, --ink, --surface, --line, --font-body, --radius. Ontbreekt een token, dan valt het terug op de Fris-kleur.' );
		self::row( 'Primaire kleur (optioneel)', self::input( '[style][primary]', $o['style']['primary'], 'text', 'small-text', 'placeholder="#1B0851"' ), 'Overschrijft --primary alleen in de chat.' );
		self::row( 'Accentkleur (optioneel)', self::input( '[style][accent]', $o['style']['accent'], 'text', 'small-text', 'placeholder="#40F59B"' ) );
		self::row( 'Positie', self::select( '[style][position]', $o['style']['position'], array( 'right' => 'Rechtsonder', 'left' => 'Linksonder' ) ) );
	}

	public static function tab_import( $o ) {
		$export = $o;
		unset( $export['form_id'] );
		self::row( 'Huidige instellingen', '<textarea readonly rows="12" class="large-text code" onclick="this.select()">' . esc_textarea( wp_json_encode( $export, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ) . '</textarea>' );
		self::row( 'Importeren', '<textarea name="' . self::n( '[_import]' ) . '" rows="8" class="large-text code" placeholder="{&quot;brand&quot;:{&quot;name&quot;:&quot;…&quot;}}"></textarea>', 'Plak (een deel van) de JSON. Alleen de meegegeven sleutels veranderen.' );
	}

	/* ---------- Metabox: per pagina verbergen ---------- */

	public static function metabox() {
		foreach ( get_post_types( array( 'public' => true ) ) as $pt ) {
			add_meta_box( 'fris-leadbot', 'Fris Leadbot', array( __CLASS__, 'metabox_html' ), $pt, 'side', 'low' );
		}
	}

	public static function metabox_html( $post ) {
		wp_nonce_field( 'fris_leadbot_meta', 'fris_leadbot_meta_nonce' );
		printf(
			'<label><input type="checkbox" name="fris_leadbot_hide" value="1" %s> Chatbot verbergen op deze pagina</label>',
			checked( get_post_meta( $post->ID, self::META_KEY, true ), '1', false )
		);
	}

	public static function save_metabox( $post_id ) {
		if ( ! isset( $_POST['fris_leadbot_meta_nonce'] )
			|| ! wp_verify_nonce( sanitize_key( $_POST['fris_leadbot_meta_nonce'] ), 'fris_leadbot_meta' )
			|| ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE )
			|| ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		if ( ! empty( $_POST['fris_leadbot_hide'] ) ) {
			update_post_meta( $post_id, self::META_KEY, '1' );
		} else {
			delete_post_meta( $post_id, self::META_KEY );
		}
	}
}
