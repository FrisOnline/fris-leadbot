<?php
// Bij verwijderen blijven de instellingen standaard bewaard, zodat opnieuw installeren niets kost.
// Alles wissen: define( 'FRIS_LEADBOT_DELETE_DATA', true ) in wp-config.php.
// Het Gravity Forms-formulier en de leads blijven altijd bewaard.
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
delete_transient( 'fris_leadbot_manifest' );
if ( defined( 'FRIS_LEADBOT_DELETE_DATA' ) && FRIS_LEADBOT_DELETE_DATA ) {
	delete_option( 'fris_leadbot' );
	delete_post_meta_by_key( '_fris_leadbot_hide' );
}
