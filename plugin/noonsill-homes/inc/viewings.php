<?php
/**
 * Viewing times and requests. A time can be taken once per home.
 */
defined( 'ABSPATH' ) || exit;

const NN_SLOTS = array( 8.5, 10, 12, 15, 17, 18.5 );
const NN_DAYS  = array( 4, 5, 6 ); // Thursday to Saturday.

add_action( 'init', function () {
	register_post_type( 'viewing', array(
		'labels'              => array( 'name' => 'Viewings', 'singular_name' => 'Viewing', 'all_items' => 'Viewings', 'not_found' => 'No viewing requests yet.' ),
		'public'              => false,
		'show_ui'             => true,
		'show_in_menu'        => 'edit.php?post_type=home',
		'supports'            => array( 'title' ),
		'capabilities'        => array( 'create_posts' => 'do_not_allow' ),
		'map_meta_cap'        => true,
		'exclude_from_search' => true,
	) );
} );

/** Viewing times with daylight left, because that's what people come for. */
function nn_slots( $month ) {
	return array_values( array_filter( NN_SLOTS, fn( $s ) => nn_sun( $s, $month )[0] > deg2rad( 3 ) ) );
}

/** The next six viewing days, from tomorrow, as Y-m-d => "Thursday, April 15". Not on Christmas or New Year's Day. */
function nn_dates() {
	$d   = current_datetime()->setTime( 12, 0 );
	$out = array();
	while ( count( $out ) < 6 ) {
		$d = $d->modify( '+1 day' );
		if ( in_array( (int) $d->format( 'N' ), NN_DAYS, true ) && ! in_array( $d->format( 'm-d' ), array( '12-25', '01-01' ), true ) ) {
			$out[ $d->format( 'Y-m-d' ) ] = $d->format( 'l, F j' );
		}
	}
	return $out;
}

function nn_slot_key( $home, $date, $hour ) {
	return 'nn_slot_' . (int) $home . '_' . $date . '_' . nn_n( $hour );
}

function nn_taken( $home, $date, $hour ) {
	return (bool) get_option( nn_slot_key( $home, $date, $hour ) );
}

/** Check a request. Returns array( clean values, errors by field ). */
function nn_check_viewing( $in, $home ) {
	$s = fn( $k ) => isset( $in[ $k ] ) && is_scalar( $in[ $k ] ) ? trim( sanitize_text_field( (string) $in[ $k ] ) ) : '';
	$v = array( 'date' => $s( 'nn_date' ), 'hour' => $s( 'nn_hour' ), 'name' => mb_substr( $s( 'nn_name' ), 0, 80 ), 'email' => sanitize_email( $s( 'nn_email' ) ) );
	$e = array();
	if ( ! isset( nn_dates()[ $v['date'] ] ) ) {
		$e['date'] = 'Choose one of the days in the list.';
	}
	if ( ! is_numeric( $v['hour'] ) || ! in_array( (float) $v['hour'], array_map( 'floatval', isset( $e['date'] ) ? NN_SLOTS : nn_slots( (int) substr( $v['date'], 5, 2 ) ) ), true ) ) {
		$e['hour'] = 'Choose a time.';
	} elseif ( ! $e && nn_taken( $home, $v['date'], $v['hour'] ) ) {
		$e['hour'] = 'Someone just took this time. Choose another one.';
	}
	if ( '' === $v['name'] ) {
		$e['name'] = 'Enter your name, so we know who to expect.';
	}
	if ( ! is_email( $v['email'] ) ) {
		$e['email'] = 'Enter an email address like name@example.com.';
	}
	return array( $v, $e );
}

function nn_viewing_state( $set = null ) {
	static $state = array( 'values' => array(), 'errors' => array() );
	if ( null !== $set ) {
		$state = $set;
	}
	return $state;
}

/** The form posts to the home's own address. wp-admin can stay closed to the public. */
add_action( 'template_redirect', function () {
	if ( ! is_singular( 'home' ) || 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! isset( $_POST['nn_viewing'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	$h = nn_home( get_queried_object() );
	if ( ! $h ) {
		return;
	}
	$in               = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification
	list( $v, $err ) = nn_check_viewing( $in, $h['id'] );
	if ( ! empty( $in['nn_website'] ) ) { // Only a bot fills in the hidden field.
		$err['hour'] = 'This request looked automatic, so it was not sent. Please try again.';
	}
	// add_option() fails when the row exists, so two people can't take the same time at the same moment.
	if ( ! $err && ! add_option( nn_slot_key( $h['id'], $v['date'], $v['hour'] ), time(), '', false ) ) {
		$err['hour'] = 'Someone just took this time. Choose another one.';
	}
	if ( $err ) {
		nn_viewing_state( array( 'values' => $v, 'errors' => $err ) );
		nocache_headers();
		return;
	}
	$token = wp_generate_password( 20, false );
	$when  = nn_dates()[ $v['date'] ] . ', ' . nn_clock( (float) $v['hour'] );
	$id    = wp_insert_post( array(
		'post_type'   => 'viewing',
		'post_status' => 'private',
		'post_title'  => $h['name'] . ', ' . $when,
		'meta_input'  => array( '_nn_home' => $h['id'], '_nn_date' => $v['date'], '_nn_hour' => nn_n( $v['hour'] ), '_nn_name' => $v['name'], '_nn_email' => $v['email'], '_nn_token' => $token ),
	) );
	if ( ! $id || is_wp_error( $id ) ) {
		delete_option( nn_slot_key( $h['id'], $v['date'], $v['hour'] ) );
		nn_viewing_state( array( 'values' => $v, 'errors' => array( 'hour' => 'We couldn’t save your viewing. Please try again.' ) ) );
		return;
	}
	if ( ! nn_setting( 'demo' ) ) {
		wp_mail( nn_setting( 'email' ), 'Viewing request: ' . $h['name'], "$when\n{$v['name']}\n{$v['email']}\n\n" . admin_url( 'edit.php?post_type=viewing' ) );
		wp_mail( $v['email'], 'Your viewing at ' . $h['name'], "Hello {$v['name']},\n\nWe have your request for {$h['name']} on $when. We'll write back to confirm.\n\n{$h['url']}" );
	}
	wp_safe_redirect( add_query_arg( 'viewing', $token, $h['url'] ) . '#viewing' );
	exit;
} );

/** The request behind a confirmation link: only the time, never the name or email. */
function nn_confirmed( $home ) {
	$t = isset( $_GET['viewing'] ) && is_string( $_GET['viewing'] ) ? preg_replace( '/[^A-Za-z0-9]/', '', $_GET['viewing'] ) : ''; // phpcs:ignore
	if ( 20 !== strlen( $t ) ) {
		return null;
	}
	$p = get_posts( array( 'post_type' => 'viewing', 'post_status' => 'private', 'numberposts' => 1, 'meta_query' => array( array( 'key' => '_nn_token', 'value' => $t ), array( 'key' => '_nn_home', 'value' => $home ) ) ) );
	return $p ? array( 'date' => date_i18n( 'l, F j', strtotime( get_post_meta( $p[0]->ID, '_nn_date', true ) . ' 12:00' ) ), 'day' => get_post_meta( $p[0]->ID, '_nn_date', true ), 'hour' => (float) get_post_meta( $p[0]->ID, '_nn_hour', true ) ) : null;
}

/** Deleting a viewing gives the time back. */
function nn_free_slot( $id ) {
	if ( 'viewing' === get_post_type( $id ) ) {
		delete_option( nn_slot_key( get_post_meta( $id, '_nn_home', true ), get_post_meta( $id, '_nn_date', true ), get_post_meta( $id, '_nn_hour', true ) ) );
	}
}
add_action( 'before_delete_post', 'nn_free_slot' );
add_action( 'wp_trash_post', 'nn_free_slot' );

/** In demo mode requests are deleted after a day. Otherwise they go 30 days after the viewing. */
add_action( 'nn_clean', function ( $min_age = DAY_IN_SECONDS ) {
	$demo = nn_setting( 'demo' );
	foreach ( get_posts( array( 'post_type' => 'viewing', 'post_status' => 'any', 'numberposts' => -1 ) ) as $p ) {
		$old = $demo ? time() - get_post_time( 'U', true, $p ) >= $min_age : strtotime( get_post_meta( $p->ID, '_nn_date', true ) ) < time() - 30 * DAY_IN_SECONDS;
		if ( $old ) {
			wp_delete_post( $p->ID, true );
		}
	}
} );
