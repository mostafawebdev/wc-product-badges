<?php
/**
 * Plugin Name:       Product Badges for WooCommerce
 * Description:       Rule-driven badges for shop and product pages: new arrivals, low stock, bestsellers and anything you want to say by hand.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Mostafa Ahmed
 * Author URI:        https://mostafaweb.info
 * License:           MIT
 * Text Domain:       product-badges
 * WC requires at least: 8.0
 * WC tested up to:   10.3
 */

defined( 'ABSPATH' ) || exit;

define( 'PBADGE_VERSION', '1.0.0' );
define( 'PBADGE_FILE', __FILE__ );
define( 'PBADGE_DIR', plugin_dir_path( __FILE__ ) );

/**
 * The plugin needs WooCommerce, and says so instead of fataling.
 *
 * @return bool
 */
function pbadge_woocommerce_active() {
	return class_exists( 'WooCommerce' );
}

add_action(
	'plugins_loaded',
	function () {
		if ( ! pbadge_woocommerce_active() ) {
			add_action(
				'admin_notices',
				function () {
					printf(
						'<div class="notice notice-error"><p>%s</p></div>',
						esc_html__( 'Product Badges needs WooCommerce to be active.', 'product-badges' )
					);
				}
			);
			return;
		}

		require_once PBADGE_DIR . 'includes/class-pbadge-rules.php';
		require_once PBADGE_DIR . 'includes/class-pbadge-render.php';
		require_once PBADGE_DIR . 'includes/class-pbadge-admin.php';

		Pbadge_Render::boot();

		if ( is_admin() ) {
			Pbadge_Admin::boot();
		}
	}
);

// Declare compatibility with WooCommerce's own storage and blocks.
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', PBADGE_FILE, true );
		}
	}
);
