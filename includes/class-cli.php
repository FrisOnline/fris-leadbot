<?php
defined( 'ABSPATH' ) || exit;

/**
 * WP-CLI:
 *   wp fris-leadbot config get
 *   wp fris-leadbot config set --file=leadbot.json [--dry-run]
 *   wp fris-leadbot config set '{"brand":{"name":"Jan De Schilder"}}'
 * Alleen meegegeven sleutels veranderen (zelfde regels als de instellingenpagina).
 */
class Fris_Leadbot_CLI {

	/**
	 * Toon de huidige configuratie als JSON.
	 *
	 * @subcommand get
	 */
	public function get( $args, $assoc ) {
		WP_CLI::line( wp_json_encode( Fris_Leadbot_Settings::get(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
	}

	/**
	 * Werk de configuratie bij met (een deel van) de JSON.
	 *
	 * [<json>]
	 * : JSON als argument.
	 *
	 * [--file=<pad>]
	 * : JSON-bestand.
	 *
	 * [--dry-run]
	 * : Alleen tonen, niet opslaan.
	 *
	 * @subcommand set
	 */
	public function set( $args, $assoc ) {
		$json = isset( $assoc['file'] ) ? file_get_contents( $assoc['file'] ) : ( $args[0] ?? '' );
		$in   = json_decode( (string) $json, true );
		if ( ! is_array( $in ) ) {
			WP_CLI::error( 'Geen geldige JSON.' );
		}
		if ( ! empty( $assoc['dry-run'] ) ) {
			$o = Fris_Leadbot_Settings::merge( Fris_Leadbot_Settings::get(), $in );
		} else {
			$o = Fris_Leadbot_Settings::update( $in );
		}
		foreach ( Fris_Leadbot_Settings::$errors as $e ) {
			WP_CLI::warning( $e );
		}
		WP_CLI::line( wp_json_encode( $o, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
		WP_CLI::success( empty( $assoc['dry-run'] ) ? 'Opgeslagen.' : 'Droog: niets opgeslagen.' );
	}
}
