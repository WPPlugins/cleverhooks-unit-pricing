<?php
/**
 * Main UnitLabel plugin coordinator.
 *
 * @package UnitLabel
 */

namespace CleverHooks\UnitLabel;

defined( 'ABSPATH' ) || exit;

/**
 * Singleton plugin class.
 */
class Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Product meta handler.
	 *
	 * @var Product_Meta|null
	 */
	public $product_meta = null;

	/**
	 * Storefront display handler.
	 *
	 * @var Display|null
	 */
	public $display = null;

	/**
	 * Return the singleton instance.
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Initialize plugin components.
	 */
	public function init() {
		$this->product_meta = new Product_Meta();
		$this->product_meta->init();

		$this->display = new Display();
		$this->display->init();

		add_filter( 'woocommerce_get_settings_pages', array( $this, 'register_settings_page' ) );
		add_filter( 'plugin_action_links_' . UNITLABEL_BASENAME, array( $this, 'add_settings_link' ) );
		add_action( 'admin_init', array( $this, 'handle_dismiss_pro_notice' ) );
	}

	/**
	 * Set default options on activation without overwriting existing values.
	 */
	public static function activate() {
		$defaults = array(
			'unitlabel_enabled'                  => 'yes',
			'unitlabel_default_reference'        => '100g',
			'unitlabel_label_template'           => '{price} / {reference}',
			'unitlabel_tax_basis'                => 'shop',
			'unitlabel_use_sale_price'           => 'yes',
			'unitlabel_decimal_places'           => '',
			'unitlabel_hide_if_missing'          => 'yes',
			'unitlabel_delete_data_on_uninstall' => 'no',
		);

		foreach ( $defaults as $key => $value ) {
			if ( false === get_option( $key, false ) ) {
				add_option( $key, $value );
			}
		}
	}

	/**
	 * Deactivation hook (leaves settings intact).
	 */
	public static function deactivate() {
		// Intentionally empty; data cleanup runs only in uninstall.php when opted in.
	}

	/**
	 * Register WooCommerce -> Settings -> UnitLabel tab.
	 *
	 * @param array<int, \WC_Settings_Page> $pages Existing settings pages.
	 * @return array<int, \WC_Settings_Page>
	 */
	public function register_settings_page( $pages ) {
		$pages[] = new Settings();
		return $pages;
	}

	/**
	 * Add a Settings shortcut on the Plugins screen.
	 *
	 * @param array<int, string> $links Existing plugin action links.
	 * @return array<int, string>
	 */
	public function add_settings_link( $links ) {
		$url = admin_url( 'admin.php?page=wc-settings&tab=unitlabel' );
		array_unshift(
			$links,
			'<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'cleverhooks-unit-pricing' ) . '</a>'
		);
		return $links;
	}

	/**
	 * Handle nonce-protected dismissal of the Pro note on the settings page.
	 */
	public function handle_dismiss_pro_notice() {
		if ( ! isset( $_GET['unitlabel_dismiss_pro'] ) || '1' !== sanitize_text_field( wp_unslash( $_GET['unitlabel_dismiss_pro'] ) ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'unitlabel_dismiss_pro_notice' ) ) {
			return;
		}

		$user_id = get_current_user_id();
		if ( $user_id ) {
			update_user_meta( $user_id, 'unitlabel_dismiss_pro_notice', '1' );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=wc-settings&tab=unitlabel' ) );
		exit;
	}
}
