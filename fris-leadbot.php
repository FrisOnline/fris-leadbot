<?php
/**
 * Plugin Name:       Fris Leadbot
 * Description:       Subtiele lead-chat. Vragen, teksten, contactgegevens en kleuren per site instelbaar (ook via REST/WP-CLI). Inzendingen lopen via Gravity Forms; elke stap gaat naar de GTM dataLayer.
 * Version:           1.2.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Fris Online
 * Text Domain:       fris-leadbot
 */

defined( 'ABSPATH' ) || exit;

define( 'FRIS_LEADBOT_VERSION', '1.2.0' );
define( 'FRIS_LEADBOT_FILE', __FILE__ );
define( 'FRIS_LEADBOT_DIR', plugin_dir_path( __FILE__ ) );
define( 'FRIS_LEADBOT_URL', plugin_dir_url( __FILE__ ) );

// Centrale updates via de laatste GitHub-release (zie readme.txt).
// Een site kan dit overschrijven in wp-config.php (leeg = geen updatecontrole).
if ( ! defined( 'FRIS_LEADBOT_UPDATE_URL' ) ) {
	define( 'FRIS_LEADBOT_UPDATE_URL', 'https://github.com/FrisOnline/fris-leadbot/releases/latest/download/fris-leadbot.json' );
}

require_once FRIS_LEADBOT_DIR . 'includes/class-texts.php';
require_once FRIS_LEADBOT_DIR . 'includes/class-settings.php';
require_once FRIS_LEADBOT_DIR . 'includes/class-gravity.php';
require_once FRIS_LEADBOT_DIR . 'includes/class-frontend.php';
require_once FRIS_LEADBOT_DIR . 'includes/class-rest.php';
require_once FRIS_LEADBOT_DIR . 'includes/class-updater.php';

Fris_Leadbot_Settings::init();
Fris_Leadbot_Gravity::init();
Fris_Leadbot_Frontend::init();
Fris_Leadbot_Rest::init();
Fris_Leadbot_Updater::init();

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once FRIS_LEADBOT_DIR . 'includes/class-cli.php';
	WP_CLI::add_command( 'fris-leadbot config', 'Fris_Leadbot_CLI' );
}

register_activation_hook( __FILE__, array( 'Fris_Leadbot_Gravity', 'maybe_create_form' ) );
