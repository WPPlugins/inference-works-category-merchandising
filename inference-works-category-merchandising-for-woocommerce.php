<?php
/**
 * Plugin Name: Inference Works – Category Merchandising for WooCommerce
 * Description: Independent manual product order in each WooCommerce category.
 * Version: 0.2.6
 * Requires at least: 6.6
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * WC requires at least: 9.1
 * WC tested up to: 11.2
 * Author: Inference Works Sp. z o.o.
 * Author URI: https://inferenceworks.eu/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: inference-works-category-merchandising
  */
defined( 'ABSPATH' ) || exit;
if ( defined( 'IWCAT_FILE' ) ) {
	// Free and Pro share this bootstrap; only the edition loaded first runs.
	// The Freemius SDK recognises only "-premium" folders, so Pro switches Free off itself on activation.
	if ( '-pro' === substr( basename( __DIR__ ), -4 ) ) {
		register_activation_hook(
			__FILE__,
			static function () {
				deactivate_plugins( plugin_basename( IWCAT_FILE ) );
			}
		);
	}
	return;
}
define( 'IWCAT_VERSION', '0.2.6' );
define( 'IWCAT_FILE', __FILE__ );
require_once __DIR__ . '/includes/autoload.php';
if ( is_file( __DIR__ . '/includes/freemius.php' ) ) { require_once __DIR__ . '/includes/freemius.php'; }
if ( ! is_file( __DIR__ . '/includes/freemius.php' ) ) {
	// The WordPress.org build has no SDK and no uninstall.php: register the shared cleanup (Pro uses the SDK after_uninstall hook).
	add_action(
		'admin_init',
		static function () {
			register_uninstall_hook( IWCAT_FILE, array( '\InferenceWorks\CategoryMerchandising\Uninstaller', 'run' ) );
		}
	);
}
register_activation_hook( __FILE__, array( '\InferenceWorks\CategoryMerchandising\Installer', 'install' ) );
register_deactivation_hook( __FILE__, function () { wp_clear_scheduled_hook( 'iwcat_cleanup' ); wp_clear_scheduled_hook( 'iwcat_cleanup_batch' ); } );
add_action( 'before_woocommerce_init', function () {
    if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', IWCAT_FILE, true );
    }
} );
add_action( 'plugins_loaded', function () {
    if ( class_exists( 'WooCommerce' ) ) { \InferenceWorks\CategoryMerchandising\Plugin::init(); }
} );
