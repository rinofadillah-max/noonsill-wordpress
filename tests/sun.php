<?php
/**
 * Prints the sun sums of inc/sun.php as JSON, without WordPress. Run by tests/sun.test.js.
 */
define( 'ABSPATH', __DIR__ );

// The three things sun.php asks of WordPress and the plugin.
function nn_setting( $key ) {
	return array( 'lat' => 41.5, 'lon' => -72.0 )[ $key ];
}
function wp_timezone() {
	return new DateTimeZone( 'America/New_York' );
}
require __DIR__ . '/../plugin/noonsill-homes/inc/sun.php';

$plans = json_decode( file_get_contents( __DIR__ . '/plans.json' ), true );
$out   = array( 'months' => array(), 'cases' => array(), 'spans' => array() );
foreach ( range( 1, 12 ) as $m ) {
	$out['months'][ $m ] = nn_month( $m );
}
foreach ( $plans as $slug => $plan ) {
	foreach ( range( 1, 12 ) as $m ) {
		foreach ( array( 5, 6, 7.5, 8, 10, 12.5, 15, 17.5, 19 ) as $t ) {
			$out['cases'][] = array( $slug, $m, $t, nn_patches( $plan, $t, $m ), nn_lit( $plan, $t, $m ) );
		}
	}
	foreach ( array_keys( $plan['rooms'] ) as $i ) {
		$out['spans'][] = array( $slug, $i, nn_spans( $plan, array( $i ), 4 ) );
	}
}
echo json_encode( $out );
