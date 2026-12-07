<?php
defined( 'ABSPATH' ) || exit;

/**
 * Laadt de chatbot op de voorkant: één JS-bestand (defer, in de footer) en
 * één CSS-bestand dat alléén binnen de Shadow DOM van de chatbot wordt geladen.
 */
class Fris_Leadbot_Frontend {

	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
	}

	/** Moet de chatbot op deze pagina verschijnen? Aan te passen met de filter 'fris_leadbot_show'. */
	public static function should_show() {
		$show = (bool) Fris_Leadbot_Settings::get( 'enabled' );

		if ( is_admin() || wp_doing_ajax() || is_feed() || is_embed() || is_404() ) {
			$show = false;
		}
		if ( $show && is_singular() && get_post_meta( get_queried_object_id(), Fris_Leadbot_Settings::META_KEY, true ) ) {
			$show = false;
		}
		// Niet tonen in de Elementor/Beaver/Divi-editor en de Customizer.
		if ( isset( $_GET['elementor-preview'] ) || isset( $_GET['fl_builder'] ) || isset( $_GET['et_fb'] ) || is_customize_preview() ) {
			$show = false;
		}
		return (bool) apply_filters( 'fris_leadbot_show', $show );
	}

	public static function enqueue() {
		if ( ! self::should_show() ) {
			return;
		}
		$o     = Fris_Leadbot_Settings::get();
		$phone = (string) $o['phone'];

		$st = $o['style'];
		$vars = array();
		if ( $st['primary'] ) {
			$vars['--flb-primary']       = $st['primary'];
			$vars['--flb-primary-hover'] = $st['primary'];
		}
		if ( $st['accent'] ) {
			$vars['--flb-accent'] = $st['accent'];
		}

		$config = array(
			'restUrl'      => esc_url_raw( rest_url( 'fris-leadbot/v1/lead' ) ),
			'cssUrl'       => FRIS_LEADBOT_URL . 'assets/leadbot.css?ver=' . FRIS_LEADBOT_VERSION,
			'delayMs'      => (int) $o['delay'] * 1000,
			'dismissDays'  => (int) $o['dismiss_days'],
			'doneDays'     => (int) $o['done_days'],
			'typingMs'     => 650,
			'whatsapp'     => (string) $o['whatsapp'],
			'phoneDisplay' => $phone,
			'phoneTel'     => preg_replace( '/[^\d+]/', '', $phone ),
			'privacyUrl'   => (string) $o['privacy_url'],
			'avatarUrl'    => (string) $o['brand']['avatar_url'],
			'avatarLetter' => (string) $o['brand']['avatar_letter'],
			'challenges'   => array_values( (array) $o['challenges'] ),
			'other'        => (bool) $o['other_enabled'],
			'methods'      => array_values( (array) $o['methods'] ),
			'fields'       => $o['fields'],
			'style'        => array(
				'colors'   => $st['colors'],
				'position' => $st['position'],
				'vars'     => (object) $vars,
			),
			'texts'        => Fris_Leadbot_Texts::effective( $o ),
		);
		$config = apply_filters( 'fris_leadbot_config', $config );

		wp_register_script( 'fris-leadbot', FRIS_LEADBOT_URL . 'assets/leadbot.js', array(), FRIS_LEADBOT_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
		wp_add_inline_script( 'fris-leadbot', 'window.FrisLeadbot=' . wp_json_encode( $config ) . ';', 'before' );
		wp_enqueue_script( 'fris-leadbot' );

		if ( ! empty( $o['hide_qlwapp'] ) ) {
			wp_register_style( 'fris-leadbot-compat', false, array(), FRIS_LEADBOT_VERSION );
			wp_enqueue_style( 'fris-leadbot-compat' );
			wp_add_inline_style( 'fris-leadbot-compat', '.qlwapp,.qlwapp__container{display:none!important}' );
		}
	}
}
