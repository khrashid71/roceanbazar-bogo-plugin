<?php
/**
 * Plugin Name: Custom WooCommerce BOGO Discounts
 * Plugin URI: https://roceanit.com
 * Description: Applies Buy 2 Get 1 Free and Buy 1 Get 2nd 50% Off cart discounts with wp-admin settings and Shop Manager RBAC support.
 * Version: 1.2.0
 * Author: Kazi Harunar Rashid
 * Author URI: https://roceanit.com
 * Requires Plugins: woocommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 1. Register WooCommerce Submenu Page (Accessible to Administrator & Shop Manager)
 */
add_action( 'admin_menu', 'rb_bogo_add_admin_menu' );
function rb_bogo_add_admin_menu() {
	add_submenu_page(
		'woocommerce',
		__( 'BOGO Discounts', 'rb-bogo' ),
		__( 'BOGO Discounts', 'rb-bogo' ),
		'manage_woocommerce',
		//'read',
		'rb-bogo-settings',
		'rb_bogo_settings_page_html'
	);
}

/**
 * 2. Register Settings, Sections, Fields & Shop Manager Save Capability
 */
add_action( 'admin_init', 'rb_bogo_register_settings' );
function rb_bogo_register_settings() {
	register_setting(
		'rb_bogo_options_group',
		'rb_bogo_settings',
		array(
			'sanitize_callback' => 'rb_bogo_sanitize_settings',
		)
	);

	// Allow users with 'manage_woocommerce' (e.g., Shop Manager) to save via options.php
	add_filter( 'option_page_capability_rb_bogo_options_group', 'rb_bogo_settings_capability' );

	add_settings_section(
		'rb_bogo_main_section',
		__( 'Promotion Rules', 'rb-bogo' ),
		function () {
			echo '<p>' . esc_html__( 'Configure product IDs for each BOGO rule. Discounts apply automatically to the cheapest eligible items in the cart.', 'rb-bogo' ) . '</p>';
		},
		'rb-bogo-settings'
	);

	// Buy 2 Get 1 Free Fields
	add_settings_field(
		'b2g1_enabled',
		__( 'Enable Buy 2 Get 1 Free', 'rb-bogo' ),
		'rb_bogo_checkbox_callback',
		'rb-bogo-settings',
		'rb_bogo_main_section',
		array( 'key' => 'b2g1_enabled' )
	);
	add_settings_field(
		'b2g1_ids',
		__( 'B2G1 Product IDs', 'rb-bogo' ),
		'rb_bogo_text_callback',
		'rb-bogo-settings',
		'rb_bogo_main_section',
		array(
			'key'         => 'b2g1_ids',
			'placeholder' => 'e.g. 101, 102, 105',
			'description' => 'Comma-separated WooCommerce Product IDs.',
		)
	);

	// Buy 1 Get 2nd 50% Off Fields
	add_settings_field(
		'b1g1_50_enabled',
		__( 'Enable Buy 1 Get 2nd 50% Off', 'rb-bogo' ),
		'rb_bogo_checkbox_callback',
		'rb-bogo-settings',
		'rb_bogo_main_section',
		array( 'key' => 'b1g1_50_enabled' )
	);
	add_settings_field(
		'b1g1_50_ids',
		__( 'B1G1 50% Off Product IDs', 'rb-bogo' ),
		'rb_bogo_text_callback',
		'rb-bogo-settings',
		'rb_bogo_main_section',
		array(
			'key'         => 'b1g1_50_ids',
			'placeholder' => 'e.g. 201, 202',
			'description' => 'Comma-separated WooCommerce Product IDs.',
		)
	);
}

function rb_bogo_settings_capability() {
	return 'manage_woocommerce';
}

/**
 * 3. Sanitize Input Before Saving
 */
function rb_bogo_sanitize_settings( $input ) {
	$sanitized                    = array();
	$sanitized['b2g1_enabled']    = ! empty( $input['b2g1_enabled'] ) ? 1 : 0;
	$sanitized['b1g1_50_enabled'] = ! empty( $input['b1g1_50_enabled'] ) ? 1 : 0;

	// Clean comma-separated IDs into positive integers only
	$sanitized['b2g1_ids']    = rb_bogo_clean_id_string( $input['b2g1_ids'] ?? '' );
	$sanitized['b1g1_50_ids'] = rb_bogo_clean_id_string( $input['b1g1_50_ids'] ?? '' );

	return $sanitized;
}

function rb_bogo_clean_id_string( $raw ) {
	$parts = array_filter( array_map( 'absint', explode( ',', $raw ) ) );
	return implode( ', ', array_unique( $parts ) );
}

/**
 * 4. Field Render Callbacks
 */
function rb_bogo_checkbox_callback( $args ) {
	$options = get_option( 'rb_bogo_settings', array() );
	$key     = $args['key'];
	$checked = ! empty( $options[ $key ] ) ? 'checked' : '';
	echo '<input type="checkbox" name="rb_bogo_settings[' . esc_attr( $key ) . ']" value="1" ' . $checked . ' />';
}

function rb_bogo_text_callback( $args ) {
	$options     = get_option( 'rb_bogo_settings', array() );
	$key         = $args['key'];
	$value       = $options[ $key ] ?? '';
	$placeholder = $args['placeholder'] ?? '';
	$description = $args['description'] ?? '';
	echo '<input type="text" class="regular-text" name="rb_bogo_settings[' . esc_attr( $key ) . ']" value="' . esc_attr( $value ) . '" placeholder="' . esc_attr( $placeholder ) . '" />';
	if ( $description ) {
		echo '<p class="description">' . esc_html( $description ) . '</p>';
	}
}

/**
 * 5. Render Settings Page HTML
 */
function rb_bogo_settings_page_html() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( esc_html__( 'You do not have permission to access this page.', 'rb-bogo' ) );
	}
	?>
	<div class="wrap">
		<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
		<?php settings_errors(); ?>
		<form action="options.php" method="post">
			<?php
			settings_fields( 'rb_bogo_options_group' );
			do_settings_sections( 'rb-bogo-settings' );
			submit_button( __( 'Save BOGO Settings', 'rb-bogo' ) );
			?>
		</form>
	</div>
	<?php
}

/**
 * 6. Apply Cart Discounts Using Saved Options
 */
add_action( 'woocommerce_cart_calculate_fees', 'rb_bogo_apply_cart_discounts', 20 );
function rb_bogo_apply_cart_discounts( $cart ) {
	if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
		return;
	}

	if ( ! $cart || $cart->is_empty() ) {
		return;
	}

	$options         = get_option( 'rb_bogo_settings', array() );
	$b2g1_enabled    = ! empty( $options['b2g1_enabled'] );
	$b1g1_50_enabled = ! empty( $options['b1g1_50_enabled'] );

	if ( ! $b2g1_enabled && ! $b1g1_50_enabled ) {
		return;
	}

	$b2g1_product_ids    = array_filter( array_map( 'absint', explode( ',', $options['b2g1_ids'] ?? '' ) ) );
	$b1g1_50_product_ids = array_filter( array_map( 'absint', explode( ',', $options['b1g1_50_ids'] ?? '' ) ) );

	$b2g1_prices    = array();
	$b1g1_50_prices = array();

	foreach ( $cart->get_cart() as $cart_item ) {
		$product_id = (int) $cart_item['product_id'];
		$qty        = (int) $cart_item['quantity'];
		$price      = (float) $cart_item['data']->get_price();

		if ( $b2g1_enabled && in_array( $product_id, $b2g1_product_ids, true ) ) {
			for ( $i = 0; $i < $qty; $i++ ) {
				$b2g1_prices[] = $price;
			}
		}

		if ( $b1g1_50_enabled && in_array( $product_id, $b1g1_50_product_ids, true ) ) {
			for ( $i = 0; $i < $qty; $i++ ) {
				$b1g1_50_prices[] = $price;
			}
		}
	}

	// Buy 2 Get 1 Free
	if ( count( $b2g1_prices ) >= 3 ) {
		sort( $b2g1_prices );
		$free_items = intdiv( count( $b2g1_prices ), 3 );
		$discount   = array_sum( array_slice( $b2g1_prices, 0, $free_items ) );

		if ( $discount > 0 ) {
			$cart->add_fee( __( 'Buy 2 Get 1 Free Discount', 'rb-bogo' ), -$discount, true );
		}
	}

	// Buy 1 Get 2nd 50% Off
	if ( count( $b1g1_50_prices ) >= 2 ) {
		sort( $b1g1_50_prices );
		$half_off_items = intdiv( count( $b1g1_50_prices ), 2 );
		$discount       = array_sum( array_slice( $b1g1_50_prices, 0, $half_off_items ) ) * 0.5;

		if ( $discount > 0 ) {
			$cart->add_fee( __( 'Buy 1 Get 2nd 50% Off', 'rb-bogo' ), -$discount, true );
		}
	}
}
