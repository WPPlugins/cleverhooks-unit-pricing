<?php
/**
 * Plugin Name:       Clever Hooks Unit Pricing for WooCommerce
 * Description:       Show calculated unit prices (per 100 g, 1 kg, 100 ml, 1 L, 1 m, or 1 m²) on WooCommerce product pages using a dedicated net-quantity field separate from shipping weight.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Clever Hooks
 * Author URI:        https://cleverhooks.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       cleverhooks-unit-pricing
 * Domain Path:       /languages
 * WC requires at least: 8.0
 * WC tested up to:   11.2
 *
 * @package UnitLabel
 */

defined( 'ABSPATH' ) || exit;

define( 'UNITLABEL_VERSION', '1.0.0' );
define( 'UNITLABEL_FILE', __FILE__ );
define( 'UNITLABEL_PATH', plugin_dir_path( __FILE__ ) );
define( 'UNITLABEL_URL', plugin_dir_url( __FILE__ ) );
define( 'UNITLABEL_BASENAME', plugin_basename( __FILE__ ) );
define( 'UNITLABEL_PRO_URL', 'https://cleverhooks.com' );

/**
 * Autoload CleverHooks\UnitLabel classes from src/.
 *
 * @param string $class_name Fully qualified class name.
 */
function unitlabel_autoload( $class_name ) {
	$prefix = 'CleverHooks\\UnitLabel\\';
	if ( 0 !== strpos( $class_name, $prefix ) ) {
		return;
	}

	$relative = substr( $class_name, strlen( $prefix ) );
	$parts    = explode( '\\', $relative );
	$leaf     = array_pop( $parts );
	$dirs     = array_map(
		static function ( $part ) {
			return strtolower( str_replace( '_', '-', $part ) );
		},
		$parts
	);

	$file = UNITLABEL_PATH . 'src/' . ( $dirs ? implode( '/', $dirs ) . '/' : '' ) . 'class-' . strtolower( str_replace( '_', '-', $leaf ) ) . '.php';
	if ( is_readable( $file ) ) {
		require_once $file;
	}
}
spl_autoload_register( 'unitlabel_autoload' );

register_activation_hook( __FILE__, array( 'CleverHooks\\UnitLabel\\Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'CleverHooks\\UnitLabel\\Plugin', 'deactivate' ) );

add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', UNITLABEL_FILE, true );
		}
	}
);

/**
 * Boot UnitLabel once WooCommerce is loaded.
 */
function unitlabel_boot() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', 'unitlabel_missing_woocommerce_notice' );
		return;
	}

	CleverHooks\UnitLabel\Plugin::instance()->init();
}
add_action( 'plugins_loaded', 'unitlabel_boot', 20 );

/**
 * Show an admin notice when WooCommerce is not active.
 */
function unitlabel_missing_woocommerce_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	echo '<div class="notice notice-error"><p>';
	echo esc_html__( 'Clever Hooks Unit Pricing for WooCommerce requires WooCommerce to be installed and active.', 'cleverhooks-unit-pricing' );
	echo '</p></div>';
}
