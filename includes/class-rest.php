<?php
defined( 'ABSPATH' ) || exit;

/**
 * REST-route POST /wp-json/fris-leadbot/v1/lead
 * Publiek endpoint zonder nonce (werkt dus ook met paginacaching);
 * spam wordt geweerd met een honeypot, een minimale invultijd en rate limiting.
 */
class Fris_Leadbot_Rest {

	const RATE_LIMIT  = 5;    // max. inzendingen …
	const RATE_WINDOW = 3600; // … per uur per IP
	const MIN_MS      = 2500; // sneller dan dit = bot

	/** Zoals ze in Gravity Forms en de leadmail komen. */
	private static $methods = array(
		'call'     => 'Bel me terug',
		'whatsapp' => 'WhatsApp',
		'email'    => 'E-mail',
	);

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	public static function routes() {
		register_rest_route(
			'fris-leadbot/v1',
			'/lead',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'handle' ),
				'permission_callback' => '__return_true',
			)
		);
		// Configuratie lezen/schrijven (inrichtscript). Alleen beheerders.
		register_rest_route(
			'fris-leadbot/v1',
			'/config',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( __CLASS__, 'config_get' ),
					'permission_callback' => array( __CLASS__, 'can_manage' ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'config_set' ),
					'permission_callback' => array( __CLASS__, 'can_manage' ),
				),
			)
		);
	}

	public static function can_manage() {
		return current_user_can( 'manage_options' );
	}

	/** Config + de teksten zoals de bezoeker ze ziet. */
	private static function config_response( $errors = array() ) {
		$o = Fris_Leadbot_Settings::get();
		return new WP_REST_Response(
			array(
				'version' => FRIS_LEADBOT_VERSION,
				'config'  => $o,
				'texts'   => Fris_Leadbot_Texts::effective( $o ),
				'errors'  => $errors,
			),
			200
		);
	}

	public static function config_get() {
		return self::config_response();
	}

	/** Gedeeltelijke update: alleen meegegeven sleutels veranderen. ?dry=1 = alleen tonen. */
	public static function config_set( WP_REST_Request $req ) {
		$in = (array) $req->get_json_params();
		if ( $req->get_param( 'dry' ) ) {
			$o = Fris_Leadbot_Settings::merge( Fris_Leadbot_Settings::get(), $in );
			return new WP_REST_Response( array( 'dry' => true, 'config' => $o, 'texts' => Fris_Leadbot_Texts::effective( $o ), 'errors' => Fris_Leadbot_Settings::$errors ), 200 );
		}
		Fris_Leadbot_Settings::update( $in );
		return self::config_response( Fris_Leadbot_Settings::$errors );
	}

	private static function ok() {
		return new WP_REST_Response( array( 'success' => true ), 200 );
	}

	private static function fail( $msg, $status = 400 ) {
		return new WP_REST_Response( array( 'success' => false, 'message' => $msg ), $status );
	}

	public static function handle( WP_REST_Request $req ) {
		$p = (array) $req->get_json_params();

		// Honeypot of té snel ingevuld: doe alsof het gelukt is, maar sla niets op.
		if ( ! empty( $p['website'] ) || (int) ( $p['elapsed'] ?? 0 ) < self::MIN_MS ) {
			return self::ok();
		}

		// Rate limiting per (gehasht) IP.
		$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$key = 'flb_rl_' . md5( $ip . wp_salt( 'nonce' ) );
		$hits = (int) get_transient( $key );
		if ( $hits >= self::RATE_LIMIT ) {
			return self::fail( 'Te veel aanvragen, probeer het later opnieuw.', 429 );
		}

		$o      = Fris_Leadbot_Settings::get();
		$method = sanitize_key( $p['method'] ?? '' );
		if ( ! in_array( $method, (array) $o['methods'], true ) ) {
			$method = '';
		}
		$lead   = array(
			'challenge' => self::text( $p['challenge'] ?? '', 100 ),
			'method'    => self::$methods[ $method ] ?? '',
			'company'   => self::text( $p['company'] ?? '', 150 ),
			'name'      => self::text( $p['name'] ?? '', 150 ),
			'phone'     => self::text( $p['phone'] ?? '', 40 ),
			'email'     => sanitize_email( $p['email'] ?? '' ),
			'question'  => mb_substr( sanitize_textarea_field( $p['question'] ?? '' ), 0, 3000 ),
			'page'      => esc_url_raw( $p['page'] ?? '' ),
		);

		// Validatie (spiegelt de validatie in de browser).
		$needs_company = 'required' === $o['fields']['company'];
		if ( ! $lead['method'] || ! $lead['name'] || ( $needs_company && ! $lead['company'] ) ) {
			return self::fail( 'Vul alle verplichte velden in.' );
		}
		$needs_email = 'email' === $method;
		if ( $needs_email && ! is_email( $lead['email'] ) ) {
			return self::fail( 'Ongeldig e-mailadres.' );
		}
		if ( ! $needs_email && strlen( preg_replace( '/\D/', '', $lead['phone'] ) ) < 10 ) {
			return self::fail( 'Ongeldig telefoonnummer.' );
		}

		// Herkomst: UTM, click-ID's, landingspagina en referrer.
		$attr_lines = array();
		foreach ( (array) ( $p['attribution'] ?? array() ) as $k => $v ) {
			$k = sanitize_key( $k );
			if ( $k && is_scalar( $v ) && '' !== $v ) {
				$attr_lines[] = $k . ': ' . self::text( $v, 300 );
			}
		}
		$lead['attribution'] = implode( "\n", array_slice( $attr_lines, 0, 15 ) );

		$lead = apply_filters( 'fris_leadbot_lead', $lead, $p );

		$result = Fris_Leadbot_Gravity::submit( $lead );
		if ( is_wp_error( $result ) ) {
			error_log( '[Fris Leadbot] ' . $result->get_error_message() );
			return self::fail( 'Versturen mislukt.', 500 );
		}

		set_transient( $key, $hits + 1, self::RATE_WINDOW );
		do_action( 'fris_leadbot_submitted', $result, $lead );
		return self::ok();
	}

	private static function text( $v, $max ) {
		return mb_substr( sanitize_text_field( (string) $v ), 0, $max );
	}
}
