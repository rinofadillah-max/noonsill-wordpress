<?php
/**
 * Homes: post type, areas, fields and the search.
 */
defined( 'ABSPATH' ) || exit;

const NN_KINDS = array( 'kitchen' => 'Kitchen', 'living' => 'Living room', 'dining' => 'Dining room', 'bed' => 'Bedroom', 'study' => 'Study', 'bath' => 'Bath', 'hall' => 'Hall or closet' );
const NN_WALLS = array( 'N' => 'Top', 'E' => 'Right', 'S' => 'Bottom', 'W' => 'Left' );

function nn_register() {
	register_post_type( 'home', array(
		'labels'       => array( 'name' => 'Homes', 'singular_name' => 'Home', 'add_new_item' => 'Add a home', 'edit_item' => 'Edit home', 'all_items' => 'All homes', 'search_items' => 'Search homes', 'not_found' => 'No homes yet.', 'featured_image' => 'Photo' ),
		'public'       => true,
		'has_archive'  => 'homes',
		'rewrite'      => array( 'slug' => 'homes', 'with_front' => false ),
		'menu_icon'    => 'dashicons-admin-home',
		'menu_position' => 5,
		'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
		'show_in_rest' => false,
	) );
	register_taxonomy( 'area', 'home', array(
		'labels'            => array( 'name' => 'Areas', 'singular_name' => 'Area', 'add_new_item' => 'Add an area', 'edit_item' => 'Edit area' ),
		'public'            => true,
		'hierarchical'      => true,
		'show_admin_column' => true,
		'rewrite'           => array( 'slug' => 'areas', 'with_front' => false ),
	) );
}
add_action( 'init', 'nn_register' );

/** One home as a plain array. Returns null when the home has no plan yet. */
function nn_home( $post ) {
	static $cache = array();
	$post = get_post( $post );
	if ( ! $post || 'home' !== $post->post_type ) {
		return null;
	}
	if ( ! array_key_exists( $post->ID, $cache ) ) {
		$plan  = nn_clean_plan( get_post_meta( $post->ID, '_nn_plan', true ) );
		$terms = get_the_terms( $post, 'area' );
		$area  = $terms && ! is_wp_error( $terms ) ? $terms[0] : null;
		$deal  = 'rent' === get_post_meta( $post->ID, '_nn_deal', true ) ? 'rent' : 'sale';
		$price = (int) get_post_meta( $post->ID, '_nn_price', true );
		$cache[ $post->ID ] = ! $plan['rooms'] ? null : array(
			'id'    => $post->ID,
			'slug'  => $post->post_name,
			'name'  => get_the_title( $post ),
			'url'   => get_permalink( $post ),
			'plan'  => $plan,
			'area'  => $area,
			'deal'  => $deal,
			'price' => $price,
			'cost'  => $price ? '$' . number_format( $price ) . ( 'rent' === $deal ? ' a month' : '' ) : 'Ask for the price',
			'beds'  => (int) get_post_meta( $post->ID, '_nn_beds', true ),
			'baths' => (float) get_post_meta( $post->ID, '_nn_baths', true ),
			'sqft'  => (int) get_post_meta( $post->ID, '_nn_sqft', true ),
			'note'  => (string) get_post_meta( $post->ID, '_nn_note', true ),
			'know'  => array_filter( (array) get_post_meta( $post->ID, '_nn_know', true ), fn( $k ) => is_array( $k ) && ! empty( $k[0] ) ),
		);
	}
	return $cache[ $post->ID ];
}

/** Published homes with a plan, in menu order. */
function nn_homes() {
	static $all = null;
	if ( null === $all ) {
		$all = array_values( array_filter( array_map( 'nn_home', get_posts( array( 'post_type' => 'home', 'numberposts' => -1, 'orderby' => array( 'menu_order' => 'ASC', 'title' => 'ASC' ) ) ) ) ) );
	}
	return $all;
}

function nn_facts( $h ) {
	$beds  = 0 === $h['beds'] ? 'Studio' : sprintf( _n( '%d bedroom', '%d bedrooms', $h['beds'] ), $h['beds'] );
	$baths = sprintf( 1.0 === $h['baths'] ? '%s bath' : '%s baths', nn_n( $h['baths'] ) );
	return "$beds, $baths";
}

/** Room numbers of one kind. */
function nn_rooms_of( $plan, $kind ) {
	return array_keys( array_filter( $plan['rooms'], fn( $r ) => $r[1] === $kind ) );
}

/** "Kitchen and living room", from room numbers. Rooms people sit in come first. */
function nn_room_list( $plan, $rooms ) {
	$order = array_flip( array_keys( NN_KINDS ) );
	usort( $rooms, fn( $a, $b ) => array( $order[ $plan['rooms'][ $a ][1] ], $a ) <=> array( $order[ $plan['rooms'][ $b ][1] ], $b ) );
	$n = array_values( array_unique( array_map( fn( $i ) => strtolower( $plan['rooms'][ $i ][0] ), $rooms ) ) );
	if ( ! $n ) {
		return 'None';
	}
	$last = array_pop( $n );
	return ucfirst( $n ? implode( ', ', $n ) . ' and ' . $last : $last );
}

function nn_month_name( $m ) {
	return array( 1 => 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December' )[ (int) $m ];
}

/** What the visitor asked for, from the address bar. Anything unknown falls back to a sunny kitchen at 8 in April. */
function nn_ask( $in = null ) {
	$in = null === $in ? wp_unslash( $_GET ) : $in; // phpcs:ignore WordPress.Security.NonceVerification
	$s  = fn( $k ) => isset( $in[ $k ] ) && is_scalar( $in[ $k ] ) ? sanitize_text_field( (string) $in[ $k ] ) : '';
	$at = is_numeric( $s( 'at' ) ) ? round( (float) $s( 'at' ) * 2 ) / 2 : 8.0;
	$m  = (int) $s( 'month' );
	$price = max( 0, (int) $s( 'price' ) );
	$deal  = in_array( $s( 'deal' ), array( 'sale', 'rent' ), true ) ? $s( 'deal' ) : ( $price ? ( $price >= 10000 ? 'sale' : 'rent' ) : '' );
	return array(
		'room'  => in_array( $s( 'room' ), array( 'kitchen', 'living', 'bed', 'study', 'any' ), true ) ? $s( 'room' ) : 'kitchen',
		'at'    => $at >= NN_FROM && $at < NN_TO ? $at : 8.0,
		'month' => $m >= 1 && $m <= 12 ? $m : 4,
		'deal'  => $deal,
		'beds'  => min( 5, max( 0, (int) $s( 'beds' ) ) ),
		'price' => $price,
		'area'  => sanitize_title( $s( 'area' ) ),
	);
}

/** Does a home fit the question? A price limit also says whether it's about sales or rents, see nn_ask(). */
function nn_matches( $h, $q ) {
	if ( $q['deal'] && $h['deal'] !== $q['deal'] || $q['beds'] && $h['beds'] < $q['beds'] || $q['area'] && ( ! $h['area'] || $h['area']->slug !== $q['area'] ) ) {
		return false;
	}
	if ( $q['price'] && $h['price'] > $q['price'] ) {
		return false;
	}
	return 'any' === $q['room'] || array_intersect( nn_rooms_of( $h['plan'], $q['room'] ), nn_lit( $h['plan'], $q['at'], $q['month'] ) );
}

/** Make a plan safe to draw, whatever is stored. Rows that don't fit are dropped. */
function nn_clean_plan( $p ) {
	$p   = is_array( $p ) ? $p : array();
	$num = fn( $v, $max = 60 ) => min( $max, max( 0, round( (float) $v, 2 ) ) );
	$out = array( 'rot' => fmod( (float) ( $p['rot'] ?? 0 ) + 720, 360 ), 'rooms' => array(), 'win' => array(), 'door' => array(), 'entry' => array(), 'fur' => array() );
	$map = array();
	foreach ( (array) ( $p['rooms'] ?? array() ) as $k => $r ) {
		if ( is_array( $r ) && count( $r ) >= 6 && '' !== trim( (string) $r[0] ) && $r[4] > 0.4 && $r[5] > 0.4 ) {
			$map[ $k ]      = count( $out['rooms'] );
			$out['rooms'][] = array( sanitize_text_field( $r[0] ), isset( NN_KINDS[ $r[1] ] ) ? $r[1] : 'hall', $num( $r[2] ), $num( $r[3] ), $num( $r[4] ), $num( $r[5] ) );
		}
	}
	foreach ( (array) ( $p['win'] ?? array() ) as $w ) {
		if ( is_array( $w ) && count( $w ) >= 4 && isset( $map[ $w[0] ], NN_WALLS[ $w[1] ] ) && $w[3] > 0.1 ) {
			$out['win'][] = array( $map[ $w[0] ], $w[1], $num( $w[2] ), $num( $w[3] ) );
		}
	}
	foreach ( (array) ( $p['door'] ?? array() ) as $d ) {
		if ( is_array( $d ) && count( $d ) >= 4 && $d[2] > 0.1 && in_array( $d[3], array( 'h', 'v', 'o', 'ov' ), true ) ) {
			$out['door'][] = array( $num( $d[0] ), $num( $d[1] ), $num( $d[2] ), $d[3], ( $d[4] ?? 1 ) < 0 ? -1 : 1 );
		}
	}
	$e = $p['entry'] ?? array();
	if ( is_array( $e ) && count( $e ) >= 3 && isset( $map[ $e[0] ], NN_WALLS[ $e[1] ] ) ) {
		$out['entry'] = array( $map[ $e[0] ], $e[1], $num( $e[2] ) );
	}
	$need = array( 'bed' => 5, 'sofa' => 5, 'counter' => 5, 'desk' => 5, 'table' => 5, 'rtable' => 5, 'low' => 4, 'chair' => 4, 'tub' => 4, 'wc' => 4 );
	foreach ( (array) ( $p['fur'] ?? array() ) as $f ) {
		if ( ! is_array( $f ) || ! isset( $need[ $f[0] ?? '' ], $map[ $f[1] ?? -1 ] ) || count( $f ) < $need[ $f[0] ] ) {
			continue;
		}
		$wall = ! in_array( $f[0], array( 'table', 'rtable', 'low', 'chair' ), true );
		if ( $wall && ! isset( NN_WALLS[ $f[2] ] ) ) {
			continue;
		}
		$n = array( $f[0], $map[ $f[1] ], $wall ? $f[2] : $num( $f[2] ) );
		for ( $i = 3; $i < $need[ $f[0] ]; $i++ ) {
			$n[] = $num( $f[ $i ] );
		}
		$out['fur'][] = $n;
	}
	return $out;
}

/** The search happens on the archive of all homes, so the archive must not cut the list into pages. */
add_action( 'pre_get_posts', function ( $q ) {
	if ( ! is_admin() && $q->is_main_query() && ( $q->is_post_type_archive( 'home' ) || $q->is_tax( 'area' ) ) ) {
		$q->set( 'posts_per_page', -1 );
		$q->set( 'orderby', array( 'menu_order' => 'ASC', 'title' => 'ASC' ) );
	}
} );

/** Search engines get the same facts a visitor sees. */
add_action( 'wp_head', function () {
	$h = is_singular( 'home' ) ? nn_home( get_queried_object() ) : null;
	if ( ! $h ) {
		return;
	}
	$d = array(
		'@context'     => 'https://schema.org',
		'@type'        => 'RealEstateListing',
		'name'         => $h['name'],
		'url'          => $h['url'],
		'description'  => wp_strip_all_tags( get_the_excerpt( $h['id'] ) ),
		'datePosted'   => get_the_date( 'Y-m-d', $h['id'] ),
		'mainEntity'   => array( '@type' => 'Residence', 'name' => $h['name'], 'numberOfBedrooms' => $h['beds'], 'numberOfBathroomsTotal' => $h['baths'], 'floorSize' => array( '@type' => 'QuantitativeValue', 'value' => $h['sqft'], 'unitCode' => 'FTK' ) ),
	);
	if ( $h['price'] ) {
		$d['offers'] = array( '@type' => 'Offer', 'price' => $h['price'], 'priceCurrency' => 'USD', 'businessFunction' => 'http://purl.org/goodrelations/v1#' . ( 'rent' === $h['deal'] ? 'LeaseOut' : 'Sell' ) );
	}
	echo '<script type="application/ld+json">' . wp_json_encode( $d, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ) . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput
} );

/** The script needs the sun for every month, and nothing else from the server. */
function nn_script() {
	if ( wp_script_is( 'nn-sun', 'registered' ) ) {
		return;
	}
	wp_register_script( 'nn-sun', NN_URL . 'assets/sun.js', array(), NN_VERSION, array( 'strategy' => 'defer' ) );
	$m = array();
	for ( $i = 1; $i <= 12; $i++ ) {
		$m[ $i ] = array_map( fn( $v ) => round( $v, 5 ), nn_month( $i ) );
	}
	wp_add_inline_script( 'nn-sun', 'window.nnSun=' . wp_json_encode( array( 'lat' => (float) nn_setting( 'lat' ), 'm' => $m ) ) . ';', 'before' );
}
add_action( 'wp_enqueue_scripts', 'nn_script', 5 );
