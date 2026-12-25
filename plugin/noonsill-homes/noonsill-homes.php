<?php
/**
 * Plugin Name: Noonsill homes
 * Description: Homes with floor plans that show where the sun falls, a search by room and hour, and viewing requests.
 * Author: Rino Fadillah
 * Version: 1.0.0
 * Requires PHP: 8.0
 * License: GPL-2.0-or-later
 *
 * inc/sun.php       where the sun is, and which part of each floor it reaches
 * inc/plan.php      floor plans as SVG
 * inc/homes.php     the "home" post type, its fields and the search
 * inc/viewings.php  viewing times and requests
 * inc/admin.php     the editing screen and settings
 */
defined( 'ABSPATH' ) || exit;

define( 'NN_VERSION', '1.0.0' );
define( 'NN_URL', plugin_dir_url( __FILE__ ) );

foreach ( array( 'sun', 'plan', 'homes', 'viewings', 'admin' ) as $nn_file ) {
	require __DIR__ . "/inc/$nn_file.php";
}

/** Settings with their defaults. The latitude and longitude are those of the town, not of a home. */
function nn_setting( $key ) {
	$s = wp_parse_args( (array) get_option( 'nn_settings', array() ), array( 'lat' => 41.5, 'lon' => -72.0, 'email' => get_option( 'admin_email' ), 'demo' => 1 ) );
	return $s[ $key ];
}

register_activation_hook( __FILE__, function () {
	nn_register();
	flush_rewrite_rules();
	if ( ! wp_next_scheduled( 'nn_clean' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'nn_clean' );
	}
} );

register_deactivation_hook( __FILE__, function () {
	wp_clear_scheduled_hook( 'nn_clean' );
	flush_rewrite_rules();
} );
