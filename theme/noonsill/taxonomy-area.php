<?php
/** One part of town. */
defined( 'ABSPATH' ) || exit;
get_header();
$nn_t = get_queried_object();
$nn_l = array_filter( nn_homes(), fn( $h ) => $h['area'] && $h['area']->term_id === $nn_t->term_id );
?>
<main id="content">
	<?php nn_title( $nn_t->name, $nn_t->description, '<a href="' . esc_url( home_url( '/areas/' ) ) . '">Areas</a>' ); ?>
	<section class="nn-wrap nn-page">
		<h2><?php echo esc_html( $nn_l ? sprintf( _n( '%s home', '%s homes', count( $nn_l ) ), ucfirst( nn_count( count( $nn_l ) ) ) ) . ' here, at 8:00 am in April' : 'Nothing for sale or rent here right now' ); ?></h2>
		<?php echo $nn_l ? nn_cards( $nn_l ) : '<p class="nn-lede"><a href="' . esc_url( get_post_type_archive_link( 'home' ) ) . '">See homes in the rest of town</a></p>'; // phpcs:ignore WordPress.Security.EscapeOutput ?>
	</section>
</main>
<?php
get_footer();
