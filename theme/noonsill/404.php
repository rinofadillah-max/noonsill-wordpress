<?php
defined( 'ABSPATH' ) || exit;
get_header();
?>
<main id="content">
	<?php nn_title( 'No one lives here', 'This page doesn’t exist, or the home has been sold.' ); ?>
	<div class="nn-wrap nn-page"><a class="nn-btn" href="<?php echo esc_url( get_post_type_archive_link( 'home' ) ); ?>">See all homes</a></div>
</main>
<?php
get_footer();
