<?php defined( 'ABSPATH' ) || exit; ?>
<footer class="nn-footer">
	<div class="nn-wrap">
		<div>
			<a class="nn-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php bloginfo( 'name' ); ?></a>
			<nav aria-label="Footer">
				<?php wp_nav_menu( array( 'theme_location' => 'menu-2', 'container' => false, 'depth' => 1, 'fallback_cb' => false ) ); ?>
			</nav>
		</div>
		<p>Demo project by Rino. Noonsill is not a real agency, and Ellery Point is not a real town. Homes, prices and people are made up.</p>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
