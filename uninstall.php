<?php
// Runs when the plugin is deleted in wp-admin. Removes the settings (with the API key) and the spend totals.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

delete_option( 'ats_settings' );

foreach ( array( 'ats_spend_', '_transient_ats_rl_', '_transient_timeout_ats_rl_' ) as $prefix ) {
	$names = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( $prefix ) . '%' ) );
	array_map( 'delete_option', $names );
}
