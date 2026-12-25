<?php
/**
 * Floor plans as SVG, drawn in meters. The colors come from CSS, so a plan can sit on any background.
 */
defined( 'ABSPATH' ) || exit;

const NN_WALL = 0.2;

function nn_n( $v ) {
	return rtrim( rtrim( number_format( $v, 3, '.', '' ), '0' ), '.' );
}

function nn_d( ...$a ) {
	return implode( ' ', array_map( fn( $v ) => is_string( $v ) ? $v : nn_n( $v ), $a ) );
}

function nn_box( $x, $y, $w, $h ) {
	return nn_d( 'M', $x, $y, 'h', $w, 'v', $h, 'h', -$w, 'Z' );
}

function nn_plan_size( $plan ) {
	$w = $h = 0;
	foreach ( $plan['rooms'] as $r ) {
		$w = max( $w, $r[2] + $r[4] );
		$h = max( $h, $r[3] + $r[5] );
	}
	return array( $w, $h );
}

function nn_sun_path( $plan, $hour, $month ) {
	$d = '';
	foreach ( nn_patches( $plan, $hour, $month ) as list( , $p ) ) {
		$d .= 'M' . implode( 'L', array_map( fn( $q ) => number_format( $q[0], 3, '.', '' ) . ' ' . number_format( $q[1], 3, '.', '' ), $p ) ) . 'Z';
	}
	return $d;
}

/** Furniture is only there to show scale. Each piece stands against a wall (N, E, S, W) or at a point in the room. */
function nn_furniture( $plan ) {
	$d = '';
	foreach ( $plan['fur'] as $f ) {
		$r = $plan['rooms'][ $f[1] ] ?? null;
		if ( ! $r ) {
			continue;
		}
		list( , , $x, $y, $w, $h ) = $r;
		$against = function ( $wall, $off, $l, $dp, $g = 0.12 ) use ( $x, $y, $w, $h ) {
			switch ( $wall ) {
				case 'N':
					return array( $x + $off, $y + $g, $l, $dp );
				case 'S':
					return array( $x + $off, $y + $h - $g - $dp, $l, $dp );
				case 'W':
					return array( $x + $g, $y + $off, $dp, $l );
			}
			return array( $x + $w - $g - $dp, $y + $off, $dp, $l );
		};
		switch ( $f[0] ) {
			case 'bed':
				list( , , $wall, $off, $bw ) = $f;
				list( $a, $b, $c, $e )       = $against( $wall, $off, $bw, 2.05 );
				$pw                          = $bw / 2 - 0.14;
				$d                          .= nn_box( $a, $b, $c, $e );
				$d                          .= array( 'N' => nn_d( 'M', $a, $b + 0.62, 'h', $c ), 'S' => nn_d( 'M', $a, $b + $e - 0.62, 'h', $c ), 'W' => nn_d( 'M', $a + 0.62, $b, 'v', $e ), 'E' => nn_d( 'M', $a + $c - 0.62, $b, 'v', $e ) )[ $wall ];
				foreach ( array( 0, 1 ) as $j ) {
					$d .= 'N' === $wall || 'S' === $wall
						? nn_box( $a + 0.1 + $j * $bw / 2, 'N' === $wall ? $b + 0.1 : $b + $e - 0.55, $pw, 0.45 )
						: nn_box( 'W' === $wall ? $a + 0.1 : $a + $c - 0.55, $b + 0.1 + $j * $bw / 2, 0.45, $pw );
				}
				break;
			case 'sofa':
				list( , , $wall, $off, $l ) = $f;
				list( $a, $b, $c, $e )      = $against( $wall, $off, $l, 0.92 );
				$d                         .= nn_box( $a, $b, $c, $e ) . array(
					'N' => nn_d( 'M', $a, $b + 0.28, 'h', $c, 'M', $a + $c / 2, $b + 0.28, 'V', $b + $e ),
					'S' => nn_d( 'M', $a, $b + $e - 0.28, 'h', $c, 'M', $a + $c / 2, $b, 'v', $e - 0.28 ),
					'W' => nn_d( 'M', $a + 0.28, $b, 'v', $e, 'M', $a + 0.28, $b + $e / 2, 'H', $a + $c ),
					'E' => nn_d( 'M', $a + $c - 0.28, $b, 'v', $e, 'M', $a, $b + $e / 2, 'h', $c - 0.28 ),
				)[ $wall ];
				break;
			case 'low':
				$d .= nn_box( $x + $f[2] - 0.55, $y + $f[3] - 0.3, 1.1, 0.6 );
				break;
			case 'chair':
				$d .= nn_box( $x + $f[2] - 0.4, $y + $f[3] - 0.4, 0.8, 0.8 ) . nn_d( 'M', $x + $f[2] + 0.18, $y + $f[3] - 0.4, 'v', 0.8 );
				break;
			case 'counter':
				list( , , $wall, $off, $l ) = $f;
				list( $a, $b, $c, $e )      = $against( $wall, $off + 0.05, $l - 0.1, 0.62, 0.05 );
				$d                         .= nn_box( $a, $b, $c, $e );
				$long                       = 'N' === $wall || 'S' === $wall;
				$d                         .= $long ? nn_box( $a + $c * 0.3, $b + 0.12, 0.62, 0.38 ) : nn_box( $a + 0.12, $b + $e * 0.3, 0.38, 0.62 );
				foreach ( array( 0, 0.32 ) as $q ) {
					$d .= $long ? nn_box( $a + $c * 0.68 + $q, $b + 0.14, 0.24, 0.34 ) : nn_box( $a + 0.14, $b + $e * 0.68 + $q, 0.34, 0.24 );
				}
				break;
			case 'table':
				$cx = $x + $f[2];
				$cy = $y + $f[3];
				$d .= nn_d( 'M', $cx - 0.55, $cy, 'a', 0.55, 0.55, 0, 1, 0, 1.1, 0, 'a', 0.55, 0.55, 0, 1, 0, -1.1, 0, 'Z' );
				foreach ( array_slice( array( array( 0, -1 ), array( 0, 1 ), array( 1, 0 ), array( -1, 0 ) ), 0, $f[4] ) as list( $dx, $dy ) ) {
					$d .= nn_box( $cx + $dx * 0.82 - 0.21, $cy + $dy * 0.82 - 0.21, 0.42, 0.42 );
				}
				break;
			case 'rtable':
				$cx = $x + $f[2];
				$cy = $y + $f[3];
				$d .= nn_box( $cx - 0.45, $cy - $f[4] / 2, 0.9, $f[4] );
				foreach ( array( -1, 1 ) as $s ) {
					foreach ( array( -0.25, 0.25 ) as $q ) {
						$d .= nn_box( $cx + $s * 0.7 - 0.2, $cy + $q * $f[4] - 0.21, 0.4, 0.42 );
					}
				}
				break;
			case 'desk':
				list( $a, $b, $c, $e ) = $against( $f[2], $f[3], $f[4], 0.7 );
				$d                    .= nn_box( $a, $b, $c, $e ) . nn_box( $a + $c / 2 - 0.25, $b + $e + 0.1, 0.5, 0.45 );
				break;
			case 'tub':
				$l                     = min( 1.7, ( 'W' === $f[2] || 'E' === $f[2] ? $h : $w ) - 0.25 );
				list( $a, $b, $c, $e ) = $against( $f[2], $f[3], $l, 0.75 );
				$d                    .= nn_box( $a, $b, $c, $e ) . nn_box( $a + 0.09, $b + 0.09, $c - 0.18, $e - 0.18 );
				break;
			case 'wc':
				list( $a, $b, $c, $e ) = $against( $f[2], $f[3], 0.4, 0.62 );
				$d                    .= nn_box( $a, $b, $c, $e );
				break;
		}
	}
	return $d;
}

/**
 * The whole plan. The label is what a screen reader hears, and the script changes it when the time changes.
 *
 * @param array $args at, month, label, names (print room names, hidden until asked for).
 */
function nn_plan_svg( $plan, $args = array() ) {
	$args          = wp_parse_args( $args, array( 'at' => 8, 'month' => 4, 'label' => 'Floor plan', 'names' => false, 'class' => '', 'data' => true ) );
	$e             = NN_WALL;
	list( $w, $h ) = nn_plan_size( $plan );
	$wall          = $floor = $door = $glass = $lines = '';
	foreach ( $plan['rooms'] as $r ) {
		$wall  .= nn_box( $r[2] - $e, $r[3] - $e, $r[4] + 2 * $e, $r[5] + 2 * $e );
		$floor .= nn_box( $r[2] + 0.06, $r[3] + 0.06, $r[4] - 0.12, $r[5] - 0.12 );
	}
	foreach ( $plan['door'] as $q ) {
		list( $x, $y, $l, $z ) = $q;
		$door                 .= 'h' === $z || 'o' === $z ? nn_box( $x, $y - 0.08, $l, 0.16 ) : nn_box( $x - 0.08, $y, 0.16, $l );
		$g                     = $q[4] ?? 1;
		if ( 'h' === $z ) {
			$lines .= nn_d( 'M', $x, $y, 'v', $g * $l, 'A', $l, $l, 0, 0, $g > 0 ? 0 : 1, $x + $l, $y );
		} elseif ( 'v' === $z ) {
			$lines .= nn_d( 'M', $x, $y, 'h', -$g * $l, 'A', $l, $l, 0, 0, $g > 0 ? 0 : 1, $x, $y + $l );
		}
	}
	if ( ! empty( $plan['entry'] ) && isset( $plan['rooms'][ $plan['entry'][0] ] ) ) {
		list( $i, $z, $off )       = $plan['entry'];
		$l                         = 0.95;
		list( $x0, $y0, $x1, $y1 ) = nn_seg( $plan['rooms'][ $i ], $z, $off, $l );
		$door                     .= array( 'N' => nn_box( $x0, $y0 - $e - 0.02, $l, $e + 0.09 ), 'S' => nn_box( $x0, $y0 - 0.07, $l, $e + 0.09 ), 'W' => nn_box( $x0 - $e - 0.02, $y0, $e + 0.09, $l ), 'E' => nn_box( $x0 - 0.07, $y0, $e + 0.09, $l ) )[ $z ];
		$lines                    .= array(
			'N' => nn_d( 'M', $x0, $y0, 'v', $l, 'A', $l, $l, 0, 0, 0, $x1, $y1 ),
			'S' => nn_d( 'M', $x0, $y0, 'v', -$l, 'A', $l, $l, 0, 0, 1, $x1, $y1 ),
			'W' => nn_d( 'M', $x0, $y0, 'h', $l, 'A', $l, $l, 0, 0, 1, $x1, $y1 ),
			'E' => nn_d( 'M', $x0, $y0, 'h', -$l, 'A', $l, $l, 0, 0, 0, $x1, $y1 ),
		)[ $z ];
	}
	foreach ( $plan['win'] as list( $i, $z, $off, $l ) ) {
		list( $x0, $y0 ) = nn_seg( $plan['rooms'][ $i ], $z, $off, $l );
		$t               = $e - 0.06;
		$glass          .= array( 'N' => nn_box( $x0, $y0 - $e, $l, $t ), 'S' => nn_box( $x0, $y0 + 0.06, $l, $t ), 'W' => nn_box( $x0 - $e, $y0, $t, $l ), 'E' => nn_box( $x0 + 0.06, $y0, $t, $l ) )[ $z ];
	}
	$names = '';
	if ( $args['names'] ) {
		foreach ( $plan['rooms'] as $r ) {
			$tall   = $r[5] > $r[4] * 1.6;
			$size   = min( 0.44, ( $tall ? $r[5] : $r[4] ) / ( strlen( $r[0] ) * 0.56 ) );
			$cx     = $r[2] + $r[4] / 2;
			$cy     = $r[3] + $r[5] / 2;
			$names .= sprintf( '<text x="%1$s" y="%2$s" font-size="%3$s" text-anchor="middle" dominant-baseline="central"%4$s>%5$s</text>', nn_n( $cx ), nn_n( $cy ), nn_n( $size ), $tall ? sprintf( ' transform="rotate(-90 %s %s)"', nn_n( $cx ), nn_n( $cy ) ) : '', esc_html( $r[0] ) );
		}
	}
	$m = $e + 0.02;
	return sprintf(
		'<svg class="nn-plan %1$s" viewBox="%2$s %2$s %3$s %4$s" style="--w:%3$s;--h:%4$s" role="img" aria-label="%5$s"%6$s>'
		. '<path class="w" d="%7$s"/><path class="f" d="%8$s"/><path class="s" d="%9$s"/><g class="fur"><path d="%10$s"/></g><path class="l" d="%11$s"/><path class="g" d="%12$s"/>%13$s</svg>',
		esc_attr( $args['class'] ),
		nn_n( -$m ),
		nn_n( $w + 2 * $m ),
		nn_n( $h + 2 * $m ),
		esc_attr( $args['label'] ),
		$args['data'] ? ' data-plan="' . esc_attr( wp_json_encode( array( 'rot' => $plan['rot'], 'rooms' => $plan['rooms'], 'win' => $plan['win'] ) ) ) . '"' : '',
		$wall,
		$floor . $door,
		nn_sun_path( $plan, $args['at'], $args['month'] ),
		nn_furniture( $plan ),
		$lines,
		$glass,
		$names ? '<g class="names">' . $names . '</g>' : ''
	);
}
