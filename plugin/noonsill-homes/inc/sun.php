<?php
/**
 * The sun, and the light it puts on a floor.
 *
 * Plans are in meters, x to the right and y down. 'rot' is the compass bearing of the top of the plan.
 * assets/sun.js holds the same sums for the browser. Change both together.
 */
defined( 'ABSPATH' ) || exit;

const NN_SILL = 0.5;  // Bottom of a window above the floor.
const NN_HEAD = 2.2;  // Top of a window above the floor.
const NN_FROM = 6;    // The day runs from 6 am to 8 pm in every picture.
const NN_TO   = 20;

/** Declination in degrees and the clock time of solar noon, on the 15th of a month. */
function nn_month( $m ) {
	static $c = array();
	$m = min( 12, max( 1, (int) $m ) );
	if ( ! isset( $c[ $m ] ) ) {
		$n       = array( 0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334 )[ $m - 1 ] + 15;
		$b       = deg2rad( 360 / 365 * ( $n - 81 ) );
		$eot     = 9.87 * sin( 2 * $b ) - 7.53 * cos( $b ) - 1.5 * sin( $b );
		$date    = new DateTimeImmutable( gmdate( 'Y' ) . '-' . sprintf( '%02d', $m ) . '-15 12:00', wp_timezone() );
		$c[ $m ] = array( 23.44 * sin( deg2rad( 360 / 365 * ( 284 + $n ) ) ), 12 - $eot / 60 - (float) nn_setting( 'lon' ) / 15 + $date->getOffset() / 3600 );
	}
	return $c[ $m ];
}

/** Height and compass direction of the sun, in radians, at an hour such as 8.5. */
function nn_sun( $hour, $month ) {
	list( $d, $noon ) = nn_month( $month );
	$d = deg2rad( $d );
	$f = deg2rad( (float) nn_setting( 'lat' ) );
	$h = deg2rad( ( $hour - $noon ) * 15 );
	return array(
		asin( sin( $f ) * sin( $d ) + cos( $f ) * cos( $d ) * cos( $h ) ),
		atan2( sin( $h ), cos( $h ) * sin( $f ) - tan( $d ) * cos( $f ) ) + M_PI,
	);
}

/** The two ends of an opening in a wall: x0, y0, x1, y1. */
function nn_seg( $room, $wall, $off, $len ) {
	list( , , $x, $y, $w, $h ) = $room;
	if ( 'N' === $wall || 'S' === $wall ) {
		$yy = $y + ( 'S' === $wall ? $h : 0 );
		return array( $x + $off, $yy, $x + $off + $len, $yy );
	}
	$xx = $x + ( 'E' === $wall ? $w : 0 );
	return array( $xx, $y + $off, $xx, $y + $off + $len );
}

/** Cut a polygon to a rectangle. */
function nn_clip( $p, $box ) {
	foreach ( array( array( 0, $box[0], 1 ), array( 0, $box[2], -1 ), array( 1, $box[1], 1 ), array( 1, $box[3], -1 ) ) as list( $i, $v, $g ) ) {
		$o = array();
		$n = count( $p );
		for ( $k = 0; $k < $n; $k++ ) {
			$a  = $p[ ( $k + $n - 1 ) % $n ];
			$b  = $p[ $k ];
			$in = ( $a[ $i ] - $v ) * $g >= 0;
			$to = ( $b[ $i ] - $v ) * $g >= 0;
			if ( $in !== $to ) {
				$t   = ( $v - $a[ $i ] ) / ( $b[ $i ] - $a[ $i ] );
				$o[] = array( $a[0] + $t * ( $b[0] - $a[0] ), $a[1] + $t * ( $b[1] - $a[1] ) );
			}
			if ( $to ) {
				$o[] = $b;
			}
		}
		$p = $o;
		if ( ! $p ) {
			break;
		}
	}
	return $p;
}

function nn_polygon_area( $p ) {
	$s = 0;
	$n = count( $p );
	for ( $k = 0; $k < $n; $k++ ) {
		$a  = $p[ ( $k + $n - 1 ) % $n ];
		$s += $a[0] * $p[ $k ][1] - $p[ $k ][0] * $a[1];
	}
	return abs( $s ) / 2;
}

/** Patches of sun on the floor: a list of (room number, polygon). Spots under a quarter of a square meter don't count. */
function nn_patches( $plan, $hour, $month ) {
	list( $al, $az ) = nn_sun( $hour, $month );
	if ( $al < deg2rad( 3 ) ) {
		return array();
	}
	$az -= deg2rad( $plan['rot'] );
	$vx  = -sin( $az );
	$vy  = cos( $az );
	$t   = 1 / tan( $al );
	$in  = array( 'N' => array( 0, 1 ), 'S' => array( 0, -1 ), 'W' => array( 1, 0 ), 'E' => array( -1, 0 ) );
	$a   = NN_SILL * $t;
	$b   = NN_HEAD * $t;
	$out = array();
	foreach ( $plan['win'] as list( $i, $wall, $off, $len ) ) {
		if ( $vx * $in[ $wall ][0] + $vy * $in[ $wall ][1] < 0.12 ) {
			continue;
		}
		$r                           = $plan['rooms'][ $i ];
		list( $x0, $y0, $x1, $y1 ) = nn_seg( $r, $wall, $off, $len );
		$p                           = nn_clip(
			array( array( $x0 + $vx * $a, $y0 + $vy * $a ), array( $x1 + $vx * $a, $y1 + $vy * $a ), array( $x1 + $vx * $b, $y1 + $vy * $b ), array( $x0 + $vx * $b, $y0 + $vy * $b ) ),
			array( $r[2] + 0.05, $r[3] + 0.05, $r[2] + $r[4] - 0.05, $r[3] + $r[5] - 0.05 )
		);
		if ( count( $p ) > 2 && nn_polygon_area( $p ) > 0.25 ) {
			$out[] = array( $i, $p );
		}
	}
	return $out;
}

/** Numbers of the rooms with sun, in the order of the plan. */
function nn_lit( $plan, $hour, $month ) {
	$r = array_unique( array_column( nn_patches( $plan, $hour, $month ), 0 ) );
	sort( $r );
	return $r;
}

/** Stretches of the day with sun in any of these rooms, in steps of 10 minutes: list of (from, to). */
function nn_spans( $plan, $rooms, $month ) {
	$out = array();
	$on  = null;
	for ( $q = NN_FROM * 6; $q <= NN_TO * 6 + 1; $q++ ) {
		$lit = $q <= NN_TO * 6 && array_intersect( $rooms, nn_lit( $plan, $q / 6, $month ) );
		if ( $lit && null === $on ) {
			$on = $q / 6;
		} elseif ( ! $lit && null !== $on ) {
			$out[] = array( $on, ( $q - 1 ) / 6 );
			$on    = null;
		}
	}
	return $out;
}

/** 8.5 as "8:30 am". */
function nn_clock( $hour ) {
	$m = (int) round( $hour * 60 );
	return sprintf( '%d:%02d %s', ( intdiv( $m, 60 ) + 11 ) % 12 + 1, $m % 60, $m < 720 ? 'am' : 'pm' );
}

/** Color of the sky by the clock, the same all year. */
function nn_sky( $hour ) {
	$s = array( array( 6, 'C9A9BE' ), array( 7, 'F2C3BD' ), array( 8, 'F9D6CB' ), array( 10, 'E9E3E0' ), array( 12.5, 'D3E8EF' ), array( 15, 'E3E6DF' ), array( 17, 'F7D3A0' ), array( 18.5, 'F7A96F' ), array( 19.4, 'D98C8C' ), array( 20, '54345F' ) );
	$n = count( $s );
	for ( $i = 1; $i < $n && $hour > $s[ $i ][0]; $i++ );
	$i = min( $i, $n - 1 );
	$f = min( 1, max( 0, ( $hour - $s[ $i - 1 ][0] ) / ( $s[ $i ][0] - $s[ $i - 1 ][0] ) ) );
	$c = '#';
	foreach ( array( 0, 2, 4 ) as $k ) {
		$c .= sprintf( '%02X', round( hexdec( substr( $s[ $i - 1 ][1], $k, 2 ) ) * ( 1 - $f ) + hexdec( substr( $s[ $i ][1], $k, 2 ) ) * $f ) );
	}
	return $c;
}
