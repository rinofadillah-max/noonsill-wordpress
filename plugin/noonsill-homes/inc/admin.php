<?php
/**
 * The editing screen for a home, the list of viewings, and settings.
 */
defined( 'ABSPATH' ) || exit;

add_action( 'add_meta_boxes_home', function () {
	add_meta_box( 'nn-facts', 'Price and facts', 'nn_box_facts', 'home', 'normal', 'high' );
	add_meta_box( 'nn-plan', 'Floor plan', 'nn_box_plan', 'home', 'normal', 'high' );
	add_meta_box( 'nn-know', 'Before you visit', 'nn_box_know', 'home', 'normal' );
} );

function nn_box_facts( $post ) {
	wp_nonce_field( 'nn_save', 'nn_nonce' );
	$g = fn( $k ) => get_post_meta( $post->ID, "_nn_$k", true );
	?>
	<p class="nn-row">
		<label>For <select name="nn[deal]"><option value="sale">sale</option><option value="rent" <?php selected( $g( 'deal' ), 'rent' ); ?>>rent, per month</option></select></label>
		<label>Price in dollars <input type="number" name="nn[price]" min="0" step="1" value="<?php echo esc_attr( $g( 'price' ) ); ?>"></label>
		<label>Bedrooms <input type="number" name="nn[beds]" min="0" max="20" value="<?php echo esc_attr( $g( 'beds' ) ); ?>"></label>
		<label>Baths <input type="number" name="nn[baths]" min="0" max="20" step="0.5" value="<?php echo esc_attr( $g( 'baths' ) ); ?>"></label>
		<label>Square feet <input type="number" name="nn[sqft]" min="0" value="<?php echo esc_attr( $g( 'sqft' ) ); ?>"></label>
	</p>
	<p><label>Note under the plan, if it needs one <input type="text" class="widefat" name="nn[note]" value="<?php echo esc_attr( $g( 'note' ) ); ?>"></label></p>
	<?php
}

function nn_box_plan( $post ) {
	$plan = nn_clean_plan( get_post_meta( $post->ID, '_nn_plan', true ) );
	?>
	<div class="nn-editor" data-ajax="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>">
		<div class="nn-preview">
			<div class="nn-preview__plan"><?php echo $plan['rooms'] ? nn_plan_svg( $plan, array( 'names' => true, 'data' => false ) ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
			<label>Show the sun at <input type="range" min="6" max="19.5" step="0.5" value="8" class="nn-at"> <output>8:00 am</output></label>
			<label>in <select class="nn-month"><?php for ( $m = 1; $m <= 12; $m++ ) { printf( '<option value="%d"%s>%s</option>', $m, selected( $m, 4, false ), esc_html( nn_month_name( $m ) ) ); } ?></select></label>
			<label>Compass bearing of the top of the plan, 0 is north <input type="number" name="nn_plan[rot]" min="0" max="359" step="1" value="<?php echo esc_attr( nn_n( $plan['rot'] ) ); ?>"></label>
		</div>
		<p>Measure in meters from the top left corner of the home.</p>
		<h4>Rooms</h4>
		<table class="widefat nn-table" data-kind="rooms"><thead><tr><th>Name</th><th>Kind</th><th>From left</th><th>From top</th><th>Width</th><th>Depth</th><th></th></tr></thead><tbody></tbody></table>
		<h4>Windows</h4>
		<p>The distance is from the left or top end of that wall.</p>
		<table class="widefat nn-table" data-kind="win"><thead><tr><th>Room</th><th>Wall</th><th>Distance</th><th>Width</th><th></th></tr></thead><tbody></tbody></table>
		<details><summary>Doors and furniture</summary>
			<p>Optional, and only for the drawing. One list each, in the short form explained in readme.txt.</p>
			<label>Doors <textarea class="widefat code" rows="3" name="nn_plan[door]"><?php echo esc_textarea( wp_json_encode( $plan['door'] ) ); ?></textarea></label>
			<label>Front door <input type="text" class="widefat code" name="nn_plan[entry]" value="<?php echo esc_attr( wp_json_encode( $plan['entry'] ) ); ?>"></label>
			<label>Furniture <textarea class="widefat code" rows="5" name="nn_plan[fur]"><?php echo esc_textarea( wp_json_encode( $plan['fur'] ) ); ?></textarea></label>
		</details>
		<script type="application/json" class="nn-data"><?php echo wp_json_encode( array( 'rooms' => $plan['rooms'], 'win' => $plan['win'], 'kinds' => NN_KINDS, 'walls' => NN_WALLS ), JSON_HEX_TAG ); ?></script>
	</div>
	<?php
}

function nn_box_know( $post ) {
	$k = array_values( (array) get_post_meta( $post->ID, '_nn_know', true ) );
	echo '<p>Three honest things a buyer should hear before the visit, not at it.</p>';
	for ( $i = 0; $i < 3; $i++ ) {
		$r = is_array( $k[ $i ] ?? null ) ? $k[ $i ] : array( '', '' );
		printf( '<p><label>Heading <input type="text" class="widefat" name="nn_know[%1$d][0]" value="%2$s"></label><label>Text <textarea class="widefat" rows="2" name="nn_know[%1$d][1]">%3$s</textarea></label></p>', $i, esc_attr( $r[0] ), esc_textarea( $r[1] ?? '' ) );
	}
}

/** Turn the posted plan into the stored form. */
function nn_posted_plan( $in ) {
	$in = is_array( $in ) ? $in : array();
	foreach ( array( 'door', 'entry', 'fur' ) as $k ) {
		$in[ $k ] = is_string( $in[ $k ] ?? null ) ? json_decode( $in[ $k ], true ) : array();
	}
	return nn_clean_plan( $in );
}

add_action( 'save_post_home', function ( $id ) {
	if ( ! isset( $_POST['nn_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['nn_nonce'] ), 'nn_save' ) || ! current_user_can( 'edit_post', $id ) || wp_is_post_autosave( $id ) || wp_is_post_revision( $id ) ) {
		return;
	}
	$in = wp_unslash( $_POST );
	$f  = (array) ( $in['nn'] ?? array() );
	update_post_meta( $id, '_nn_deal', 'rent' === ( $f['deal'] ?? '' ) ? 'rent' : 'sale' );
	foreach ( array( 'price', 'beds', 'sqft' ) as $k ) {
		update_post_meta( $id, "_nn_$k", absint( $f[ $k ] ?? 0 ) );
	}
	update_post_meta( $id, '_nn_baths', max( 0, round( (float) ( $f['baths'] ?? 0 ) * 2 ) / 2 ) );
	update_post_meta( $id, '_nn_note', wp_slash( sanitize_text_field( $f['note'] ?? '' ) ) );
	update_post_meta( $id, '_nn_plan', wp_slash( nn_posted_plan( $in['nn_plan'] ?? array() ) ) );
	$know = array();
	foreach ( (array) ( $in['nn_know'] ?? array() ) as $r ) {
		if ( is_array( $r ) && '' !== trim( (string) ( $r[0] ?? '' ) ) ) {
			$know[] = array( sanitize_text_field( $r[0] ), sanitize_textarea_field( $r[1] ?? '' ) );
		}
	}
	update_post_meta( $id, '_nn_know', wp_slash( $know ) );
} );

/** Live preview while editing, drawn by the same code as the website. */
add_action( 'wp_ajax_nn_preview', function () {
	check_ajax_referer( 'nn_save' );
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_send_json_error( null, 403 );
	}
	$in   = wp_unslash( $_POST );
	$plan = nn_posted_plan( $in['nn_plan'] ?? array() );
	$at   = min( 20, max( 6, (float) ( $in['at'] ?? 8 ) ) );
	wp_send_json_success( array( 'clock' => nn_clock( $at ), 'svg' => $plan['rooms'] ? nn_plan_svg( $plan, array( 'at' => $at, 'month' => (int) ( $in['month'] ?? 4 ), 'names' => true, 'data' => false ) ) : '' ) );
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( in_array( $hook, array( 'post.php', 'post-new.php' ), true ) && 'home' === get_current_screen()->post_type ) {
		wp_enqueue_script( 'nn-admin', NN_URL . 'assets/admin.js', array(), NN_VERSION, true );
		wp_enqueue_style( 'nn-admin', NN_URL . 'assets/admin.css', array(), NN_VERSION );
	}
} );

// Lists.
add_filter( 'manage_home_posts_columns', fn( $c ) => array_slice( $c, 0, 2 ) + array( 'nn_price' => 'Price', 'nn_facts' => 'Facts' ) + $c );
add_action( 'manage_home_posts_custom_column', function ( $c, $id ) {
	$h = nn_home( $id );
	if ( 'nn_price' === $c ) {
		echo $h ? esc_html( $h['cost'] ) : 'No plan yet, so it isn’t shown';
	} elseif ( 'nn_facts' === $c && $h ) {
		echo esc_html( nn_facts( $h ) );
	}
}, 10, 2 );
add_filter( 'manage_viewing_posts_columns', fn() => array( 'cb' => '<input type="checkbox">', 'title' => 'Viewing', 'nn_name' => 'Name', 'nn_email' => 'Email', 'date' => 'Asked on' ) );
add_action( 'manage_viewing_posts_custom_column', function ( $c, $id ) {
	if ( 'nn_name' === $c || 'nn_email' === $c ) {
		echo esc_html( get_post_meta( $id, '_' . $c, true ) );
	}
}, 10, 2 );

// Settings.
add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=home', 'Settings', 'Settings', 'manage_options', 'nn-settings', function () {
		?>
		<div class="wrap"><h1>Homes settings</h1>
		<form method="post" action="options.php"><?php settings_fields( 'nn' ); ?>
			<table class="form-table" role="presentation">
				<tr><th><label for="nn-lat">Latitude of the town</label></th><td><input id="nn-lat" type="number" step="0.01" min="-65" max="65" name="nn_settings[lat]" value="<?php echo esc_attr( nn_setting( 'lat' ) ); ?>"></td></tr>
				<tr><th><label for="nn-lon">Longitude, west is negative</label></th><td><input id="nn-lon" type="number" step="0.01" min="-180" max="180" name="nn_settings[lon]" value="<?php echo esc_attr( nn_setting( 'lon' ) ); ?>"><p class="description">The clock and daylight saving time come from Settings &gt; General &gt; Timezone, now <?php echo esc_html( wp_timezone_string() ); ?>.</p></td></tr>
				<tr><th><label for="nn-email">Send viewing requests to</label></th><td><input id="nn-email" type="email" class="regular-text" name="nn_settings[email]" value="<?php echo esc_attr( nn_setting( 'email' ) ); ?>"></td></tr>
				<tr><th>Demo mode</th><td><label><input type="checkbox" name="nn_settings[demo]" value="1" <?php checked( nn_setting( 'demo' ) ); ?>> Send no emails, and delete requests after a day</label></td></tr>
			</table><?php submit_button(); ?></form></div>
		<?php
	} );
} );
add_action( 'admin_init', function () {
	register_setting( 'nn', 'nn_settings', array( 'type' => 'array', 'sanitize_callback' => function ( $v ) {
		$v = (array) $v;
		return array( 'lat' => min( 65, max( -65, (float) ( $v['lat'] ?? 0 ) ) ), 'lon' => min( 180, max( -180, (float) ( $v['lon'] ?? 0 ) ) ), 'email' => sanitize_email( $v['email'] ?? '' ), 'demo' => empty( $v['demo'] ) ? 0 : 1 );
	} ) );
} );
