<?php
/** Plain pages. Elementor pages use Elementor's own template. */
defined( 'ABSPATH' ) || exit;
get_header();
echo '<main id="content">';
while ( have_posts() ) {
	the_post();
	nn_title( get_the_title() );
	echo '<div class="nn-wrap nn-page">';
	the_content();
	echo '</div>';
}
echo '</main>';
get_footer();
