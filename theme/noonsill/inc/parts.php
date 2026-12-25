<?php
/**
 * Pieces shared by templates and shortcodes. Everything returned here is already escaped.
 */
defined( 'ABSPATH' ) || exit;

const NN_ROOMS = array( 'kitchen' => array( 'The kitchen', 'in the kitchen' ), 'living' => array( 'The living room', 'in the living room' ), 'bed' => array( 'A bedroom', 'in a bedroom' ), 'study' => array( 'The study', 'in the study' ), 'any' => array( 'Any room', '' ) );

function nn_count( $n ) {
	$w = array( 'no', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten', 'eleven', 'twelve' );
	return $w[ $n ] ?? number_format( $n );
}

function nn_options( $list, $now ) {
	$o = '';
	foreach ( $list as $v => $t ) {
		$o .= '<option value="' . esc_attr( $v ) . '"' . selected( (string) $v, (string) $now, false ) . '>' . esc_html( $t ) . '</option>';
	}
	return $o;
}

function nn_months( $now ) {
	return nn_options( array_combine( range( 1, 12 ), array_map( 'nn_month_name', range( 1, 12 ) ) ), $now );
}

function nn_hours( $now ) {
	$h = range( NN_FROM, NN_TO - 1 );
	$h[] = $now;
	sort( $h );
	$l = array();
	foreach ( $h as $v ) {
		$l[ nn_n( $v ) ] = nn_clock( $v );
	}
	return nn_options( $l, nn_n( $now ) );
}

/** Room, hour and month, as a sentence made of selects. */
function nn_ask_form( $q, $any = false ) {
	$rooms = array_map( fn( $r ) => $r[0], $any ? NN_ROOMS : array_slice( NN_ROOMS, 0, 4 ) );
	return '<form class="nn-ask" id="nn-ask" action="' . esc_url( get_post_type_archive_link( 'home' ) ) . '">'
		. '<div><select name="room" aria-label="Room">' . nn_options( $rooms, $q['room'] ) . '</select></div>'
		. '<div><label for="nn-at">at</label><select name="at" id="nn-at">' . nn_hours( $q['at'] ) . '</select></div>'
		. '<div><label for="nn-month">in</label><select name="month" id="nn-month">' . nn_months( $q['month'] ) . '</select></div>'
		. '<button class="nn-btn">' . esc_html( nn_show( count( array_filter( nn_homes(), fn( $h ) => nn_matches( $h, $q ) ) ) ) ) . '</button></form>';
}

function nn_show( $n ) {
	return $n ? sprintf( _n( 'Show %d home', 'Show %d homes', $n ), $n ) : 'Show the homes';
}

/** The day as fourteen hours. Each one is a link, so it works without scripts. */
function nn_daybar( $q, $url = '' ) {
	$h = '';
	for ( $i = NN_FROM; $i < NN_TO; $i++ ) {
		$on = $i === (int) $q['at'];
		$h .= sprintf(
			'<li><a href="%s" data-at="%d" style="--c:%s"%s><span>%d<i> %s</i></span></a></li>',
			esc_url( add_query_arg( array( 'room' => $q['room'], 'at' => $i, 'month' => $q['month'] ), $url ? $url : get_post_type_archive_link( 'home' ) ) ),
			$i,
			esc_attr( nn_sky( $i ) ),
			$on ? ' aria-current="true"' : '',
			( $i + 11 ) % 12 + 1,
			$i < 12 ? 'am' : 'pm'
		);
	}
	return '<nav class="nn-day" aria-label="Hour of the day"><ol>' . $h . '</ol></nav>';
}

function nn_north( $rot ) {
	return '<svg class="nn-north" viewBox="-17 -17 34 34" width="30" height="30" role="img" aria-label="' . esc_attr( 'North is ' . array( 'up', 'up and to the left', 'to the left', 'down and to the left', 'down', 'down and to the right', 'to the right', 'up and to the right' )[ (int) round( $rot / 45 ) % 8 ] ) . '"><path d="M0-15L9 12L0 6L-9 12Z" transform="rotate(' . nn_n( -$rot + 0 ) . ')"/></svg>';
}

function nn_sunin( $h, $q ) {
	$l = nn_lit( $h['plan'], $q['at'], $q['month'] );
	return $l ? 'Sun in the ' . lcfirst( nn_room_list( $h['plan'], $l ) ) : 'No direct sun inside';
}

function nn_label( $h, $q ) {
	return sprintf( 'Floor plan of %s at %s in %s. %s.', $h['name'], nn_clock( $q['at'] ), nn_month_name( $q['month'] ), nn_sunin( $h, $q ) );
}

/** The longest stretch of sun, in words. */
function nn_sun_words( $spans, $room ) {
	if ( ! $spans ) {
		return "No direct sun in the $room";
	}
	usort( $spans, fn( $a, $b ) => $b[1] - $b[0] <=> $a[1] - $a[0] );
	return ucfirst( $room ) . ' sun ' . nn_clock( $spans[0][0] ) . ' to ' . nn_clock( $spans[0][1] );
}

function nn_bar( $spans, $at = null ) {
	$w = fn( $t ) => nn_n( ( $t - NN_FROM ) / ( NN_TO - NN_FROM ) * 100 );
	$b = '';
	foreach ( $spans as list( $a, $z ) ) {
		$b .= '<i style="left:' . $w( $a ) . '%;width:' . nn_n( ( $z - $a ) / ( NN_TO - NN_FROM ) * 100 ) . '%"></i>';
	}
	return '<span class="nn-bar" aria-hidden="true">' . $b . ( null === $at ? '' : '<b style="left:' . $w( $at ) . '%"></b>' ) . '</span>';
}

/** One home in a list. The script reads the plan from the drawing and the rest from the data attributes. */
function nn_card( $h, $q, $hide = false ) {
	$kind  = in_array( $q['room'], array( 'any', '' ), true ) ? 'kitchen' : $q['room'];
	$spans = nn_spans( $h['plan'], nn_rooms_of( $h['plan'], $kind ), $q['month'] );
	return sprintf(
		'<li class="nn-card"%s data-deal="%s" data-beds="%d" data-price="%d" data-area="%s" data-name="%s">',
		$hide ? ' hidden' : '',
		esc_attr( $h['deal'] ),
		$h['beds'],
		$h['price'],
		esc_attr( $h['area'] ? $h['area']->slug : '' ),
		esc_attr( $h['name'] )
	)
		. '<div class="nn-card__plan">' . nn_plan_svg( $h['plan'], array( 'at' => $q['at'], 'month' => $q['month'], 'label' => nn_label( $h, $q ) ) ) . '</div>'
		. '<div class="nn-card__top"><h3><a href="' . esc_url( add_query_arg( array( 'at' => nn_n( $q['at'] ), 'month' => $q['month'] ), $h['url'] ) ) . '">' . esc_html( $h['name'] ) . '</a></h3><p>' . esc_html( $h['cost'] ) . '</p></div>'
		. '<div class="nn-card__facts"><p>' . esc_html( nn_facts( $h ) ) . '</p><p>' . esc_html( number_format( $h['sqft'] ) ) . ' sq ft</p></div>'
		. '<div class="nn-card__sun">' . nn_bar( $spans, $q['at'] ) . '<p>' . esc_html( nn_sun_words( $spans, array( 'kitchen' => 'kitchen', 'living' => 'living room', 'bed' => 'bedroom', 'study' => 'study' )[ $kind ] ) ) . '</p>' . nn_north( $h['plan']['rot'] ) . '</div></li>';
}

function nn_cards( $list, $q = null ) {
	$q = $q ? $q : nn_ask( array() );
	return '<ul class="nn-cards">' . implode( '', array_map( fn( $h ) => nn_card( $h, $q ), $list ) ) . '</ul>';
}

function nn_results_title( $n, $q ) {
	$when = nn_clock( $q['at'] );
	if ( 'any' === $q['room'] ) {
		return $n ? ucfirst( nn_count( $n ) ) . ( 1 === $n ? ' home at ' : ' homes at ' ) . $when : 'Nothing fits these filters';
	}
	if ( nn_sun( $q['at'], $q['month'] )[0] < deg2rad( 3 ) ) {
		return 'The sun isn’t up at ' . $when . ' in ' . nn_month_name( $q['month'] );
	}
	return ucfirst( nn_count( $n ) ) . ( 1 === $n ? ' home' : ' homes' ) . ' with sun ' . NN_ROOMS[ $q['room'] ][1] . ' at ' . $when;
}

/** Filters and every home. The ones that don't match are hidden, so the script can bring them back at once. */
function nn_results( $q, $tag = 'h2' ) {
	$n     = 0;
	$cards = '';
	foreach ( nn_homes() as $h ) {
		$ok     = (bool) nn_matches( $h, $q );
		$n     += $ok;
		$cards .= nn_card( $h, $q, ! $ok );
	}
	$areas = array( '' => 'All areas' );
	foreach ( get_terms( array( 'taxonomy' => 'area', 'hide_empty' => true, 'orderby' => 'term_id' ) ) as $t ) {
		$areas[ $t->slug ] = $t->name;
	}
	$sel = fn( $name, $label, $list ) => '<select name="' . $name . '" form="nn-ask" aria-label="' . esc_attr( $label ) . '">' . nn_options( $list, $q[ $name ] ? $q[ $name ] : '' ) . '</select>';
	return '<section class="nn-results" id="homes"><' . $tag . ' class="nn-h2" data-title aria-live="polite">' . esc_html( nn_results_title( $n, $q ) ) . "</$tag>"
		. '<div class="nn-filters"><div>'
		. $sel( 'deal', 'Sale or rent', array( '' => 'Sale or rent', 'sale' => 'For sale', 'rent' => 'For rent' ) )
		. $sel( 'price', 'Price limit', array( '' => 'Any price', 400000 => 'Up to $400,000', 450000 => 'Up to $450,000', 550000 => 'Up to $550,000', 1800 => 'Up to $1,800 a month', 2200 => 'Up to $2,200 a month' ) )
		. $sel( 'beds', 'Bedrooms', array( '' => 'Any bedrooms', 1 => '1 or more', 2 => '2 or more', 3 => '3 or more' ) )
		. $sel( 'area', 'Area', $areas )
		. '<button class="nn-btn nn-btn--line nn-nojs" form="nn-ask">Apply</button></div><p>All plans use the same scale. The arrow points north.</p></div>'
		. '<ul class="nn-cards">' . $cards . '</ul>'
		. '<div class="nn-none"' . ( $n ? ' hidden' : '' ) . '><p class="nn-lede">Try another hour, or take off a filter.</p><a class="nn-btn nn-btn--line" href="' . esc_url( get_post_type_archive_link( 'home' ) ) . '">See all homes</a></div></section>';
}

function nn_feet( $m ) {
	$f = round( $m * 3.2808 * 2 ) / 2;
	return floor( $f ) . '′' . ( fmod( $f, 1 ) ? ' 6″' : '' );
}

function nn_room_table( $h, $month ) {
	$p = $h['plan'];
	$o = array_flip( array_keys( NN_KINDS ) );
	$k = array_keys( array_filter( $p['rooms'], fn( $r ) => 'hall' !== $r[1] ) );
	usort( $k, fn( $a, $b ) => array( $o[ $p['rooms'][ $a ][1] ], $a ) <=> array( $o[ $p['rooms'][ $b ][1] ], $b ) );
	$t = '';
	foreach ( $k as $i ) {
		$r  = $p['rooms'][ $i ];
		$s  = nn_spans( $p, array( $i ), $month );
		$t .= '<tr data-room="' . $i . '"><th scope="row">' . esc_html( $r[0] ) . '</th><td>' . nn_feet( $r[4] ) . ' x ' . nn_feet( $r[5] ) . '</td><td>' . nn_bar( $s ) . '<span data-hours>' . esc_html( nn_hours_words( $s ) ) . '</span></td></tr>';
	}
	return '<table class="nn-measure"><thead class="screen-reader-text"><tr><th scope="col">Room</th><th scope="col">Size</th><th scope="col">Direct sun</th></tr></thead><tbody>' . $t . '</tbody></table>';
}

function nn_hours_words( $s ) {
	return $s ? implode( ', ', array_map( fn( $x ) => nn_clock( $x[0] ) . ' to ' . nn_clock( $x[1] ), $s ) ) : 'No direct sun';
}

/** Day, time with the rooms that will have sun, name and email. */
function nn_viewing_form( $h ) {
	$done = nn_confirmed( $h['id'] );
	if ( $done ) {
		$q = array( 'at' => $done['hour'], 'month' => (int) substr( $done['day'], 5, 2 ) );
		return '<div class="nn-done" tabindex="-1"><h2>' . esc_html( $done['date'] . ', ' . nn_clock( $done['hour'] ) ) . '</h2><p class="nn-lede">Your viewing is booked. ' . esc_html( nn_sunin( $h, $q ) ) . ' at that time, if the sky is clear.</p><p>This is a demo, so no email was sent and nobody will be there. The request is deleted within a day.</p><a class="nn-btn nn-btn--line" href="' . esc_url( $h['url'] ) . '">Back to ' . esc_html( $h['name'] ) . '</a></div>';
	}
	$st    = nn_viewing_state();
	$v     = $st['values'] + array( 'date' => '', 'hour' => '', 'name' => '', 'email' => '' );
	$e     = $st['errors'];
	$dates = nn_dates();
	$date  = isset( $dates[ $v['date'] ] ) ? $v['date'] : array_key_first( $dates );
	$ask   = '' !== $v['hour'] ? $v['hour'] : ( isset( $_GET['slot'] ) && is_numeric( $_GET['slot'] ) ? $_GET['slot'] : '' ); // phpcs:ignore
	$err   = fn( $k ) => isset( $e[ $k ] ) ? '<p class="nn-err" id="nn-e-' . $k . '">' . esc_html( $e[ $k ] ) . '</p>' : '';
	$busy  = array();
	foreach ( $dates as $d => $n ) {
		$busy[ $d ] = array_values( array_filter( NN_SLOTS, fn( $s ) => nn_taken( $h['id'], $d, $s ) ) );
	}
	$slots = '';
	$open  = nn_slots( (int) substr( $date, 5, 2 ) );
	foreach ( NN_SLOTS as $s ) {
		$dark   = ! in_array( $s, $open, true );
		$gone   = $dark || in_array( $s, $busy[ $date ], true );
		$on     = ! $gone && '' !== $ask && (float) $ask === (float) $s;
		$slots .= '<label class="nn-slot"' . ( $dark ? ' hidden' : '' ) . '><input type="radio" name="nn_hour" value="' . nn_n( $s ) . '" required' . checked( $on, true, false ) . disabled( $gone, true, false ) . '><b>' . nn_clock( $s ) . '</b><span data-lit>' . esc_html( nn_slot_words( $h, $s, (int) substr( $date, 5, 2 ) ) ) . '</span><i data-state>' . ( $gone ? 'Taken' : '' ) . '</i></label>';
	}
	return '<div class="nn-view__say"><h2>See it when the sun is in</h2><p class="nn-lede">For each viewing time we tell you which rooms will be lit. If it’s raining, move your visit for free.</p></div>'
		. '<form method="post" action="' . esc_url( $h['url'] ) . '#viewing" class="nn-form" data-busy="' . esc_attr( wp_json_encode( $busy ) ) . '">' . ( $e ? '<p class="nn-err nn-err--all" role="alert">Please check the parts marked below.</p>' : '' )
		. '<input type="hidden" name="nn_viewing" value="1"><p class="nn-trap" aria-hidden="true"><label>Leave this empty <input type="text" name="nn_website" tabindex="-1" autocomplete="off"></label></p>'
		. '<div class="nn-field"><label for="nn-date">Day</label><select id="nn-date" name="nn_date">' . nn_options( $dates, $date ) . '</select>' . $err( 'date' ) . '</div>'
		. '<fieldset class="nn-slots"' . ( isset( $e['hour'] ) ? ' aria-describedby="nn-e-hour"' : '' ) . '><legend>Time, and the rooms with sun</legend>' . $slots . '</fieldset>' . $err( 'hour' )
		. '<div class="nn-pair"><div class="nn-field"><label for="nn-name">Name</label><input id="nn-name" name="nn_name" autocomplete="name" maxlength="80" required value="' . esc_attr( $v['name'] ) . '"' . ( isset( $e['name'] ) ? ' aria-invalid="true" aria-describedby="nn-e-name"' : '' ) . '>' . $err( 'name' ) . '</div>'
		. '<div class="nn-field"><label for="nn-email">Email</label><input id="nn-email" type="email" name="nn_email" autocomplete="email" required value="' . esc_attr( $v['email'] ) . '"' . ( isset( $e['email'] ) ? ' aria-invalid="true" aria-describedby="nn-e-email"' : '' ) . '>' . $err( 'email' ) . '</div></div>'
		. '<p class="nn-demo">This is a demo. Please don’t enter real details. Requests are deleted within a day.</p><button class="nn-btn">Book this viewing</button></form>';
}

function nn_slot_words( $h, $hour, $month ) {
	$l = nn_lit( $h['plan'], $hour, $month );
	return $l ? nn_room_list( $h['plan'], $l ) : 'No direct sun';
}
