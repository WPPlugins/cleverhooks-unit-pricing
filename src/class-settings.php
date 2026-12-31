<?php
/**
 * WooCommerce settings tab for UnitLabel.
 *
 * @package UnitLabel
 */

namespace CleverHooks\UnitLabel;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( '\WC_Settings_Page' ) ) {
	return;
}

/**
 * Registers WooCommerce -> Settings -> UnitLabel.
 */
class Settings extends \WC_Settings_Page {

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->id    = 'unitlabel';
		$this->label = __( 'Unit Pricing', 'cleverhooks-unit-pricing' );

		parent::__construct();
	}

	/**
	 * Get settings array for the UnitLabel tab.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function get_settings() {
		$reference_options = array();
		foreach ( Calculator::get_references() as $key => $ref ) {
			$reference_options[ $key ] = $ref['option_label'];
		}

		$settings = array(
			array(
				'title' => __( 'Unit Pricing settings', 'cleverhooks-unit-pricing' ),
				'type'  => 'title',
				'desc'  => __( 'Clever Hooks Unit Pricing calculates and displays a unit price from each product’s net quantity. Price-indication rules vary by country and product type; this plugin is a calculator and editable label, not legal advice.', 'cleverhooks-unit-pricing' ),
				'id'    => 'unitlabel_general_options',
			),
			array(
				'title'   => __( 'Enable unit pricing', 'cleverhooks-unit-pricing' ),
				'desc'    => __( 'Display calculated unit prices on product pages', 'cleverhooks-unit-pricing' ),
				'id'      => 'unitlabel_enabled',
				'default' => 'yes',
				'type'    => 'checkbox',
			),
			array(
				'title'    => __( 'Default reference', 'cleverhooks-unit-pricing' ),
				'desc'     => __( 'Preferred reference unit when a product’s unit can convert to it (e.g. grams to 100 g or 1 kg). Products in another measurement family automatically use that family’s standard reference.', 'cleverhooks-unit-pricing' ),
				'id'       => 'unitlabel_default_reference',
				'default'  => '100g',
				'type'     => 'select',
				'class'    => 'wc-enhanced-select',
				'options'  => $reference_options,
				'desc_tip' => true,
			),
			array(
				'title'    => __( 'Label template', 'cleverhooks-unit-pricing' ),
				'desc'     => __( 'Available placeholders: {price} and {reference}. Example: {price} / {reference}', 'cleverhooks-unit-pricing' ),
				'id'       => 'unitlabel_label_template',
				'default'  => '{price} / {reference}',
				'type'     => 'text',
				'css'      => 'min-width: 280px;',
				'desc_tip' => false,
			),
			array(
				'title'    => __( 'Tax basis', 'cleverhooks-unit-pricing' ),
				'desc'     => __( 'Choose whether unit prices follow your shop’s tax display setting or always include/exclude tax.', 'cleverhooks-unit-pricing' ),
				'id'       => 'unitlabel_tax_basis',
				'default'  => 'shop',
				'type'     => 'select',
				'class'    => 'wc-enhanced-select',
				'options'  => array(
					'shop' => __( 'Follow shop display (default)', 'cleverhooks-unit-pricing' ),
					'incl' => __( 'Including tax', 'cleverhooks-unit-pricing' ),
					'excl' => __( 'Excluding tax', 'cleverhooks-unit-pricing' ),
				),
				'desc_tip' => true,
			),
			array(
				'title'   => __( 'Use sale price when on sale', 'cleverhooks-unit-pricing' ),
				'desc'    => __( 'Calculate the unit price from the active sale price when a product is on sale', 'cleverhooks-unit-pricing' ),
				'id'      => 'unitlabel_use_sale_price',
				'default' => 'yes',
				'type'    => 'checkbox',
			),
			array(
				'title'             => __( 'Decimal places', 'cleverhooks-unit-pricing' ),
				'desc'              => __( 'Leave blank to follow WooCommerce’s price decimal places. Uses standard half-up rounding.', 'cleverhooks-unit-pricing' ),
				'id'                => 'unitlabel_decimal_places',
				'default'           => '',
				'type'              => 'number',
				'custom_attributes' => array(
					'min'  => 0,
					'max'  => 6,
					'step' => 1,
				),
				'css'               => 'width: 80px;',
			),
			array(
				'title'   => __( 'Hide if quantity is missing', 'cleverhooks-unit-pricing' ),
				'desc'    => __( 'Do not show a label when a product has no net quantity or a zero quantity', 'cleverhooks-unit-pricing' ),
				'id'      => 'unitlabel_hide_if_missing',
				'default' => 'yes',
				'type'    => 'checkbox',
			),
			array(
				'title'   => __( 'Delete data on uninstall', 'cleverhooks-unit-pricing' ),
				'desc'    => __( 'Remove all Unit Pricing settings and product net-quantity fields when the plugin is deleted', 'cleverhooks-unit-pricing' ),
				'id'      => 'unitlabel_delete_data_on_uninstall',
				'default' => 'no',
				'type'    => 'checkbox',
			),
			array(
				'type' => 'sectionend',
				'id'   => 'unitlabel_general_options',
			),
		);

		/**
		 * Filter UnitLabel settings fields (used by UnitLabel Pro to add its own section).
		 *
		 * @param array<int, array<string, mixed>> $settings Settings fields.
		 */
		return apply_filters( 'unitlabel_settings_fields', $settings );
	}

	/**
	 * Output the settings page, including a short dismissible note about Pro when Pro is not active.
	 */
	public function output() {
		$this->maybe_render_pro_note();
		parent::output();
	}

	/**
	 * Save settings with capability check and field sanitization.
	 */
	public function save() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		parent::save();
	}

	/**
	 * Render a short, dismissible note pointing to UnitLabel Pro on the settings page only.
	 */
	private function maybe_render_pro_note() {
		if ( defined( 'UNITLABEL_PRO_VERSION' ) ) {
			return;
		}

		$user_id = get_current_user_id();
		if ( $user_id && '1' === get_user_meta( $user_id, 'unitlabel_dismiss_pro_notice', true ) ) {
			return;
		}

		$dismiss_url = wp_nonce_url(
			add_query_arg(
				array(
					'page'                  => 'wc-settings',
					'tab'                   => 'unitlabel',
					'unitlabel_dismiss_pro' => '1',
				),
				admin_url( 'admin.php' )
			),
			'unitlabel_dismiss_pro_notice'
		);

		echo '<div class="notice notice-info inline" style="margin: 12px 0 16px;">';
		echo '<p>';
		printf(
			/* translators: %s: link to Clever Hooks website */
			esc_html__( 'Need unit prices on shop and category archives, category/tag exclusions, per-product label overrides, or a second reference unit? Learn more about Clever Hooks Unit Pricing Pro at %s.', 'cleverhooks-unit-pricing' ),
			'<a href="' . esc_url( UNITLABEL_PRO_URL ) . '" target="_blank" rel="noopener noreferrer">cleverhooks.com</a>'
		);
		echo ' <a href="' . esc_url( $dismiss_url ) . '" style="margin-left: 8px;">' . esc_html__( 'Dismiss', 'cleverhooks-unit-pricing' ) . '</a>';
		echo '</p>';
		echo '</div>';
	}
}
