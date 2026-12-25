<?php
/**
 * Shortcodes for Elementor pages. Prices, plans and sun always come from the homes themselves.
 */
defined( 'ABSPATH' ) || exit;

function nn_by_slug( $slug ) {
	foreach ( nn_homes() as $h ) {
		if ( $h['slug'] === $slug ) {
			return $h;
		}
	}
	return null;
}

function nn_code( $name, $defaults, $fn ) {
	add_shortcode( $name, function ( $a ) use ( $defaults, $fn, $name ) {
		$a = shortcode_atts( $defaults, $a, $name );
		$h = array_key_exists( 'home', $a ) ? nn_by_slug( $a['home'] ) : null;
		if ( array_key_exists( 'home', $a ) && ! $h ) {
			return current_user_can( 'edit_posts' ) ? '<p>There is no home “' . esc_html( $a['home'] ) . '” with a floor plan.</p>' : '';
		}
		return $fn( $a, $h );
	} );
}

nn_code( 'nn_ask', array(), fn() => nn_ask_form( nn_ask() ) );
nn_code( 'nn_daybar', array(), fn() => nn_daybar( nn_ask() ) );
nn_code( 'nn_results', array(), fn() => nn_results( nn_ask() ) );

nn_code( 'nn_hero', array( 'home' => '' ), function ( $a, $h ) {
	$q = nn_ask();
	return '<div class="nn-heroplan" data-hero data-name="' . esc_attr( $h['name'] ) . '"><a href="' . esc_url( $h['url'] ) . '">' . nn_plan_svg( $h['plan'], array( 'at' => $q['at'], 'month' => $q['month'], 'label' => nn_label( $h, $q ) ) ) . '</a><p>' . nn_north( $h['plan']['rot'] ) . '<span data-cap>' . esc_html( $h['name'] . ' at ' . nn_clock( $q['at'] ) . '. ' . nn_sunin( $h, $q ) . '.' ) . '</span></p></div>';
} );

/** A plan at one fixed hour, as in "One day at 31 Quarry Lane". */
nn_code( 'nn_plan', array( 'home' => '', 'at' => '8', 'month' => '4', 'night' => '' ), function ( $a, $h ) {
	if ( 'next' === $a['month'] ) { // The month of the next viewing day.
		$a['month'] = (int) substr( array_key_first( nn_dates() ), 5, 2 );
	}
	$q = nn_ask( $a );
	if ( $a['night'] ) {
		$q['at'] = 20.5;
	}
	return '<div class="nn-still">' . nn_plan_svg( $h['plan'], array( 'at' => $q['at'], 'month' => $q['month'], 'data' => false, 'class' => $a['night'] ? 'nn-plan--night' : '', 'label' => $a['night'] ? 'Floor plan of ' . $h['name'] . ' after dark, with light in every window' : nn_label( $h, $q ) ) ) . '</div>';
} );

nn_code( 'nn_sunin', array( 'home' => '', 'at' => '8', 'month' => '4' ), function ( $a, $h ) {
	$q = nn_ask( $a );
	return '<p class="nn-sunin"><strong>Sun in</strong><br>' . esc_html( nn_room_list( $h['plan'], nn_lit( $h['plan'], $q['at'], $q['month'] ) ) ) . '</p>';
} );

nn_code( 'nn_facts', array( 'home' => '' ), fn( $a, $h ) => '<p class="nn-big">' . esc_html( $h['cost'] ) . '</p><p class="nn-strong">' . esc_html( nn_facts( $h ) ) . '<br>' . esc_html( number_format( $h['sqft'] ) ) . ' sq ft</p>' );
nn_code( 'nn_rooms', array( 'home' => '', 'month' => '4' ), fn( $a, $h ) => nn_room_table( $h, nn_ask( $a )['month'] ) );

nn_code( 'nn_homes', array( 'show' => '' ), function ( $a ) {
	return '<div class="nn-few">' . nn_cards( array_filter( array_map( 'nn_by_slug', array_map( 'trim', explode( ',', $a['show'] ) ) ) ) ) . '</div>';
} );

/** Viewing times for one home on its next viewing day. */
nn_code( 'nn_times', array( 'home' => '' ), function ( $a, $h ) {
	$dates = nn_dates();
	$date  = array_key_first( $dates );
	$m     = (int) substr( $date, 5, 2 );
	$r     = '';
	foreach ( nn_slots( $m ) as $s ) {
		$gone = nn_taken( $h['id'], $date, $s );
		$r   .= '<li><b>' . nn_clock( $s ) . '</b><span>' . esc_html( nn_slot_words( $h, $s, $m ) ) . '</span>' . ( $gone ? '<i>Taken</i>' : '<a href="' . esc_url( add_query_arg( 'slot', nn_n( $s ), $h['url'] ) ) . '#viewing" aria-label="' . esc_attr( 'Choose ' . nn_clock( $s ) ) . '">Choose</a>' ) . '</li>';
	}
	return '<h3 class="nn-times__h">' . esc_html( $h['name'] . ', ' . $dates[ $date ] ) . '</h3><ul class="nn-times">' . $r . '</ul>';
} );

/** The town map with links to its parts. */
nn_code( 'nn_map', array(), function () {
	$at = array( 'orchard-side' => array( 25, 25 ), 'upper-ellery' => array( 79, 11 ), 'millrace' => array( 18, 64 ), 'quayside' => array( 72, 63 ) );
	$l  = '';
	foreach ( get_terms( array( 'taxonomy' => 'area', 'hide_empty' => false, 'orderby' => 'term_id' ) ) as $t ) {
		if ( isset( $at[ $t->slug ] ) ) {
			$l .= '<a href="' . esc_url( get_term_link( $t ) ) . '" style="left:' . $at[ $t->slug ][0] . '%;top:' . $at[ $t->slug ][1] . '%">' . esc_html( $t->name ) . '</a>';
		}
	}
	return '<div class="nn-map"><img src="' . esc_url( nn_asset( 'map.svg' ) ) . '" width="860" height="860" alt="Map of Ellery Point. A stream runs through the west side to the water in the south. A hill rises in the northeast.">' . $l . '<span>Ellery Sound</span></div>';
} );

nn_code( 'nn_areas', array( 'count' => '' ), function ( $a ) {
	$r = '';
	foreach ( get_terms( array( 'taxonomy' => 'area', 'hide_empty' => false, 'orderby' => 'term_id' ) ) as $t ) {
		$r .= '<li><h3><a href="' . esc_url( get_term_link( $t ) ) . '">' . esc_html( $t->name ) . '</a></h3><p>' . esc_html( $t->description ) . '</p>' . ( $a['count'] ? '<p class="nn-note">' . esc_html( sprintf( _n( '%s home', '%s homes', $t->count ), ucfirst( nn_count( $t->count ) ) ) ) . ' right now</p>' : '' ) . '</li>';
	}
	return '<ul class="nn-areas">' . $r . '</ul>';
} );
