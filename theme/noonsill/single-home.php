<?php
/** One home: the plan through the day, every room, and viewing times. */
defined( 'ABSPATH' ) || exit;
get_header();
the_post();
$nn_h = nn_home( get_post() );
$nn_q = nn_ask();
if ( ! $nn_h ) {
	echo '<main id="content">';
	nn_title( get_the_title(), 'We’re still measuring this home. Come back soon.' );
	echo '</main>';
	get_footer();
	return;
}
$nn_p = $nn_h['plan'];
// phpcs:disable WordPress.Security.EscapeOutput -- built from escaped parts.
?>
<main id="content" class="nn-one" data-home>
	<div class="nn-hero"><div class="nn-wrap nn-one__top">
		<div class="nn-one__say">
			<?php if ( $nn_h['area'] ) { ?><p class="nn-up"><a href="<?php echo esc_url( get_term_link( $nn_h['area'] ) ); ?>"><?php echo esc_html( $nn_h['area']->name ); ?></a></p><?php } ?>
			<h1><?php echo esc_html( $nn_h['name'] ); ?></h1>
			<p class="nn-big"><?php echo esc_html( $nn_h['cost'] ); ?></p>
			<p class="nn-strong"><?php echo esc_html( nn_facts( $nn_h ) ); ?><br><?php echo esc_html( number_format( $nn_h['sqft'] ) ); ?> sq ft</p>
			<a class="nn-btn" href="#viewing">Book a viewing</a>
		</div>
		<div class="nn-one__plan">
			<?php echo nn_plan_svg( $nn_p, array( 'at' => $nn_q['at'], 'month' => $nn_q['month'], 'label' => nn_label( $nn_h, $nn_q ), 'names' => true ) ); ?>
			<?php if ( $nn_h['note'] ) { ?><p class="nn-note"><?php echo esc_html( $nn_h['note'] ); ?></p><?php } ?>
			<div class="nn-one__set">
				<p class="nn-live" aria-live="polite"><strong data-clock><?php echo esc_html( nn_clock( $nn_q['at'] ) ); ?></strong> <span data-sunin><?php echo esc_html( nn_sunin( $nn_h, $nn_q ) ); ?></span></p>
				<label>In <select data-month><?php echo nn_months( $nn_q['month'] ); ?></select></label>
				<label class="nn-js"><input type="checkbox" data-names> <span>Room names</span></label>
				<button class="nn-btn nn-btn--line nn-js" type="button" data-play>Play the day</button>
				<?php echo nn_north( $nn_p['rot'] ); ?>
			</div>
		</div>
	</div>
	<?php echo nn_daybar( $nn_q, $nn_h['url'] ); ?>
	</div>
	<section class="nn-wrap nn-page">
		<div class="nn-text"><?php the_content(); ?></div>
	</section>
	<section class="nn-wrap nn-rooms">
		<div class="nn-split"><h2>Every room, measured</h2><p>Sun hours are for mid <span data-monthname><?php echo esc_html( nn_month_name( $nn_q['month'] ) ); ?></span>. Feet are rounded to the nearest half.</p></div>
		<?php echo nn_room_table( $nn_h, $nn_q['month'] ); ?>
	</section>
	<?php if ( $nn_h['know'] ) { ?>
	<section class="nn-know"><div class="nn-wrap"><h2>Before you visit</h2><div class="nn-three">
		<?php foreach ( $nn_h['know'] as $nn_k ) { printf( '<div><h3>%s</h3><p>%s</p></div>', esc_html( $nn_k[0] ), esc_html( $nn_k[1] ) ); } ?>
	</div></div></section>
	<?php } ?>
	<section class="nn-wrap nn-view" id="viewing"><?php echo nn_viewing_form( $nn_h ); ?></section>
	<?php
	$nn_near = array_slice( array_filter( nn_homes(), fn( $x ) => $x['id'] !== $nn_h['id'] && $x['deal'] === $nn_h['deal'] && $x['area'] && $nn_h['area'] && $x['area']->term_id === $nn_h['area']->term_id ), 0, 3 );
	if ( $nn_near ) {
		?>
	<section class="nn-near"><div class="nn-wrap"><h2>Also in <?php echo esc_html( $nn_h['area']->name ); ?></h2><?php echo nn_cards( $nn_near ); ?></div></section>
	<?php } ?>
</main>
<?php
get_footer();
