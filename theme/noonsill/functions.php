<?php
/**
 * Noonsill child theme.
 *
 * inc/parts.php  cards, filters and the hour bar
 * inc/codes.php  shortcodes used inside Elementor pages
 * Homes, floor plans and viewings come from the plugin "Noonsill homes".
 */
defined( 'ABSPATH' ) || exit;

add_action( 'after_setup_theme', function () {
	register_nav_menus( array( 'menu-1' => 'Header', 'menu-2' => 'Footer' ) );
} );

if ( function_exists( 'nn_homes' ) ) {
	require __DIR__ . '/inc/parts.php';
	require __DIR__ . '/inc/codes.php';
} elseif ( ! is_admin() && 'cli' !== PHP_SAPI ) {
	add_action( 'template_redirect', function () {
		wp_die( 'Activate the plugin “Noonsill homes” to show this site.', '', array( 'response' => 503 ) );
	} );
}

function nn_asset( $f ) {
	return get_stylesheet_directory_uri() . '/assets/' . $f;
}

add_action( 'wp_enqueue_scripts', function () {
	$v = wp_get_theme()->get( 'Version' );
	wp_enqueue_style( 'noonsill', get_stylesheet_uri(), array( 'hello-elementor' ), $v );
	wp_enqueue_script( 'noonsill', get_stylesheet_directory_uri() . '/site.js', array( 'nn-sun' ), $v, array( 'strategy' => 'defer' ) );
}, 20 );

// The font is in this theme, so nothing is requested from Google.
add_filter( 'elementor/frontend/print_google_fonts', '__return_false' );

add_action( 'wp_head', function () {
	printf( '<link rel="icon" type="image/svg+xml" href="%s">' . "\n", esc_url( nn_asset( 'icon.svg' ) ) );
	printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( get_stylesheet_directory_uri() . '/fonts/ysabeau-office.woff2' ) );
	printf( '<meta name="theme-color" content="%s">' . "\n", esc_attr( nn_sky( nn_ask()['at'] ) ) );
}, 1 );

/** Pages without a photo or a plan at the top start on the color of the sky at 8 am. */
function nn_title( $title, $text = '', $above = '' ) {
	echo '<header class="nn-title"><div class="nn-wrap"><div>' . ( $above ? '<p class="nn-up">' . $above . '</p>' : '' ) . '<h1>' . esc_html( $title ) . '</h1></div>' . ( $text ? '<p class="nn-lede">' . esc_html( $text ) . '</p>' : '' ) . '</div></header>'; // phpcs:ignore WordPress.Security.EscapeOutput
}

add_filter( 'document_title_parts', function ( $t ) {
	if ( is_post_type_archive( 'home' ) ) {
		$t['title'] = 'Homes by sunlight';
	} elseif ( is_tax( 'area' ) ) {
		$t['title'] = 'Homes in ' . single_term_title( '', false );
	}
	return $t;
} );

add_action( 'wp_head', function () {
	$d = is_singular() ? get_the_excerpt( get_queried_object_id() ) : ( is_tax( 'area' ) ? term_description() : ( is_post_type_archive( 'home' ) ? 'Search homes in Ellery Point by room and time of day, and see where the sun falls on the floor plan.' : '' ) );
	$d = trim( wp_strip_all_tags( $d ) );
	if ( $d ) {
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( wp_html_excerpt( $d, 158, '…' ) ) );
	}
}, 2 );

// Elementor's own page template has no main element, so the skip link had nowhere to go.
add_action( 'elementor/page_templates/header-footer/before_content', function () { echo '<main id="content">'; } );
add_action( 'elementor/page_templates/header-footer/after_content', function () { echo '</main>'; } );

/** Demo mode only: links to every example, so a visitor finds all of them. Turning demo off brings back the normal header. */
function nn_demo() {
	return ! empty( get_option( 'nn_settings', array() )['demo'] );
}
function nn_tour() {
	if ( ! nn_demo() ) {
		return;
	}
	$links = '';
	foreach ( array( '/' => 'Agency', '/home-one-home/' => 'One home', '/home-solo-agent/' => 'One agent', '/homes/31-quarry-lane/' => 'Listing page', '/design-system/' => 'Design system' ) as $path => $name ) {
		$here   = untrailingslashit( strtok( home_url( add_query_arg( array() ) ), '?' ) ) === untrailingslashit( home_url( $path ) );
		$links .= '<li><a href="' . esc_url( home_url( $path ) ) . '"' . ( $here ? ' aria-current="page"' : '' ) . '>' . esc_html( $name ) . '</a></li>';
	}
	echo '<nav class="nn-tour" aria-label="Examples in this demo"><div class="nn-wrap"><p>See every example in this demo</p><ul>' . $links . '</ul></div></nav>'; // phpcs:ignore
}
add_filter( 'wp_nav_menu_objects', fn( $items ) => nn_demo() ? array_filter( $items, fn( $i ) => ! in_array( 'nn-ds', (array) $i->classes, true ) ) : $items );
