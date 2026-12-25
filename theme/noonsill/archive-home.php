<?php
/** All homes, and the search by room and hour. */
defined( 'ABSPATH' ) || exit;
get_header();
$nn_q = nn_ask( array_merge( array( 'room' => 'any' ), wp_unslash( $_GET ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
?>
<main id="content" class="nn-search">
	<div class="nn-title"><div class="nn-wrap nn-find">
		<h1>Find a home by its light</h1>
		<?php echo nn_ask_form( $nn_q, true ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	</div></div>
	<?php echo nn_daybar( $nn_q ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	<div class="nn-wrap nn-page"><?php echo nn_results( $nn_q ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
</main>
<?php
get_footer();
