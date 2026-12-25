<?php defined( 'ABSPATH' ) || exit; ?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?> style="--sky:<?php echo esc_attr( nn_sky( nn_ask()['at'] ) ); ?>">
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#content"><?php esc_html_e( 'Skip to content', 'hello-elementor' ); ?></a>
<?php nn_tour(); ?>
<header class="nn-header">
	<div class="nn-wrap">
		<a class="nn-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php bloginfo( 'name' ); ?></a>
		<button class="nn-toggle" type="button" aria-expanded="false" aria-controls="nn-nav">Menu</button>
		<nav class="nn-nav" id="nn-nav" aria-label="Main">
			<?php wp_nav_menu( array( 'theme_location' => 'menu-1', 'container' => false, 'depth' => 1, 'fallback_cb' => false ) ); ?>
		</nav>
	</div>
</header>
