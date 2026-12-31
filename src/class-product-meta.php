<?php
/**
 * Product and variation net-quantity fields (separate from WooCommerce shipping weight).
 *
 * @package UnitLabel
 */

namespace CleverHooks\UnitLabel;

defined( 'ABSPATH' ) || exit;

/**
 * Adds a dedicated UnitLabel product data tab and variation net-quantity fields.
 */
class Product_Meta {

	/**
	 * Meta key for net quantity.
	 */
	const META_QUANTITY = '_unitlabel_net_quantity';

	/**
	 * Meta key for net unit.
	 */
	const META_UNIT = '_unitlabel_unit';

	/**
	 * Meta key for per-product opt-out.
	 */
	const META_HIDE = '_unitlabel_hide';

	/**
	 * Register product and variation hooks.
	 */
	public function init() {
		add_filter( 'woocommerce_product_data_tabs', array( $this, 'add_product_data_tab' ) );
		add_action( 'woocommerce_product_data_panels', array( $this, 'render_product_data_panel' ) );
		add_action( 'woocommerce_admin_process_product_object', array( $this, 'save_product_meta' ) );

		add_action( 'woocommerce_product_after_variable_attributes', array( $this, 'render_variation_fields' ), 10, 3 );
		add_action( 'woocommerce_save_product_variation', array( $this, 'save_variation_meta' ), 10, 2 );
	}

	/**
	 * Add the UnitLabel tab to WooCommerce Product Data.
	 *
	 * @param array<string, array<string, mixed>> $tabs Existing tabs.
	 * @return array<string, array<string, mixed>>
	 */
	public function add_product_data_tab( $tabs ) {
		$tabs['unitlabel'] = array(
			'label'    => __( 'Unit Pricing', 'cleverhooks-unit-pricing' ),
			'target'   => 'unitlabel_product_data',
			'class'    => array( 'show_if_simple', 'show_if_variable', 'show_if_external' ),
			'priority' => 65,
		);
		return $tabs;
	}

	/**
	 * Render the UnitLabel product data panel.
	 */
	public function render_product_data_panel() {
		global $post;

		$product_id = $post ? (int) $post->ID : 0;
		$quantity   = $product_id ? get_post_meta( $product_id, self::META_QUANTITY, true ) : '';
		$unit       = $product_id ? get_post_meta( $product_id, self::META_UNIT, true ) : '';
		$hide       = $product_id ? get_post_meta( $product_id, self::META_HIDE, true ) : 'no';

		$unit_options = array(
			'' => __( 'Select unit…', 'cleverhooks-unit-pricing' ),
		);
		foreach ( Calculator::get_units() as $key => $info ) {
			$unit_options[ $key ] = $info['label'];
		}

		echo '<div id="unitlabel_product_data" class="panel woocommerce_options_panel">';
		wp_nonce_field( 'unitlabel_save_product_meta', 'unitlabel_product_meta_nonce' );

		echo '<div class="options_group">';
		echo '<p class="form-field"><span class="description">';
		echo esc_html__( 'Stored separately from WooCommerce shipping weight. Leave net quantity empty to hide the unit price for this product.', 'cleverhooks-unit-pricing' );
		echo '</span></p>';

		woocommerce_wp_text_input(
			array(
				'id'                => self::META_QUANTITY,
				'label'             => __( 'Net quantity', 'cleverhooks-unit-pricing' ),
				'description'       => __( 'Product net content (for example, 500 for a 500 g bag or 750 for a 750 ml bottle).', 'cleverhooks-unit-pricing' ),
				'desc_tip'          => true,
				'type'              => 'number',
				'value'             => $quantity,
				'custom_attributes' => array(
					'step' => 'any',
					'min'  => '0',
				),
			)
		);

		woocommerce_wp_select(
			array(
				'id'          => self::META_UNIT,
				'label'       => __( 'Net unit', 'cleverhooks-unit-pricing' ),
				'description' => __( 'Measurement unit for the net quantity above.', 'cleverhooks-unit-pricing' ),
				'desc_tip'    => true,
				'value'       => $unit,
				'options'     => $unit_options,
			)
		);

		woocommerce_wp_checkbox(
			array(
				'id'          => self::META_HIDE,
				'label'       => __( 'Opt out', 'cleverhooks-unit-pricing' ),
				'description' => __( 'Do not show a unit price on this product', 'cleverhooks-unit-pricing' ),
				'value'       => 'yes' === $hide ? 'yes' : 'no',
			)
		);

		/**
		 * Allow extensions (such as UnitLabel Pro) to add fields to the UnitLabel product panel.
		 *
		 * @param int $product_id Product ID.
		 */
		do_action( 'unitlabel_product_panel_after_fields', $product_id );

		echo '</div>';
		echo '</div>';
	}

	/**
	 * Save UnitLabel product meta when a product is saved in admin.
	 *
	 * @param \WC_Product $product Product object being saved.
	 */
	public function save_product_meta( \WC_Product $product ) {
		if ( ! isset( $_POST['unitlabel_product_meta_nonce'] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( $_POST['unitlabel_product_meta_nonce'] ) );
		if ( ! wp_verify_nonce( $nonce, 'unitlabel_save_product_meta' ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $product->get_id() ) ) {
			return;
		}

		$raw_qty = isset( $_POST[ self::META_QUANTITY ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::META_QUANTITY ] ) ) : '';
		$qty     = self::sanitize_quantity( $raw_qty );

		$raw_unit = isset( $_POST[ self::META_UNIT ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::META_UNIT ] ) ) : '';
		$unit     = self::sanitize_unit( $raw_unit );

		$hide = isset( $_POST[ self::META_HIDE ] ) ? 'yes' : 'no';

		$product->update_meta_data( self::META_QUANTITY, $qty );
		$product->update_meta_data( self::META_UNIT, $unit );
		$product->update_meta_data( self::META_HIDE, $hide );
	}

	/**
	 * Render net-quantity and unit fields on each product variation.
	 *
	 * @param int                  $loop           Variation loop index.
	 * @param array<string, mixed> $variation_data Variation data.
	 * @param \WP_Post             $variation      Variation post object.
	 */
	public function render_variation_fields( $loop, $variation_data, $variation ) {
		$variation_id = (int) $variation->ID;
		$quantity     = get_post_meta( $variation_id, self::META_QUANTITY, true );
		$unit         = get_post_meta( $variation_id, self::META_UNIT, true );
		$hide         = get_post_meta( $variation_id, self::META_HIDE, true );

		$unit_options = array(
			'' => __( 'Inherit / none', 'cleverhooks-unit-pricing' ),
		);
		foreach ( Calculator::get_units() as $key => $info ) {
			$unit_options[ $key ] = $info['label'];
		}

		echo '<div class="unitlabel-variation-fields">';
		wp_nonce_field( 'unitlabel_save_variation_meta', 'unitlabel_variation_nonce[' . (int) $loop . ']' );

		woocommerce_wp_text_input(
			array(
				'id'                => 'unitlabel_variation_quantity_' . (int) $loop,
				'name'              => 'unitlabel_variation_quantity[' . (int) $loop . ']',
				'label'             => __( 'Net quantity (unit pricing)', 'cleverhooks-unit-pricing' ),
				'wrapper_class'     => 'form-row form-row-first',
				'type'              => 'number',
				'value'             => $quantity,
				'custom_attributes' => array(
					'step' => 'any',
					'min'  => '0',
				),
			)
		);

		woocommerce_wp_select(
			array(
				'id'            => 'unitlabel_variation_unit_' . (int) $loop,
				'name'          => 'unitlabel_variation_unit[' . (int) $loop . ']',
				'label'         => __( 'Net unit (unit pricing)', 'cleverhooks-unit-pricing' ),
				'wrapper_class' => 'form-row form-row-last',
				'value'         => $unit,
				'options'       => $unit_options,
			)
		);

		woocommerce_wp_checkbox(
			array(
				'id'            => 'unitlabel_variation_hide_' . (int) $loop,
				'name'          => 'unitlabel_variation_hide[' . (int) $loop . ']',
				'label'         => __( 'Hide unit price for this variation', 'cleverhooks-unit-pricing' ),
				'wrapper_class' => 'form-row form-row-full',
				'value'         => 'yes' === $hide ? 'yes' : 'no',
			)
		);

		echo '</div>';
	}

	/**
	 * Save UnitLabel meta for a single variation.
	 *
	 * @param int $variation_id Variation ID.
	 * @param int $loop         Variation loop index.
	 */
	public function save_variation_meta( $variation_id, $loop ) {
		if ( ! isset( $_POST['unitlabel_variation_nonce'][ $loop ] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( $_POST['unitlabel_variation_nonce'][ $loop ] ) );
		if ( ! wp_verify_nonce( $nonce, 'unitlabel_save_variation_meta' ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $variation_id ) ) {
			return;
		}

		$raw_qty  = isset( $_POST['unitlabel_variation_quantity'][ $loop ] ) ? sanitize_text_field( wp_unslash( $_POST['unitlabel_variation_quantity'][ $loop ] ) ) : '';
		$raw_unit = isset( $_POST['unitlabel_variation_unit'][ $loop ] ) ? sanitize_text_field( wp_unslash( $_POST['unitlabel_variation_unit'][ $loop ] ) ) : '';
		$hide     = isset( $_POST['unitlabel_variation_hide'][ $loop ] ) ? 'yes' : 'no';

		update_post_meta( $variation_id, self::META_QUANTITY, self::sanitize_quantity( $raw_qty ) );
		update_post_meta( $variation_id, self::META_UNIT, self::sanitize_unit( $raw_unit ) );
		update_post_meta( $variation_id, self::META_HIDE, $hide );
	}

	/**
	 * Sanitize a net-quantity input string.
	 *
	 * @param string $value Raw quantity value.
	 * @return string Clean positive decimal string or empty string.
	 */
	public static function sanitize_quantity( $value ) {
		$trimmed = trim( (string) $value );
		if ( '' === $trimmed || ! is_numeric( $trimmed ) ) {
			return '';
		}

		$num = (float) $trimmed;
		if ( $num <= 0.0 ) {
			return '';
		}

		return wc_format_decimal( $num );
	}

	/**
	 * Sanitize a net-unit key against the allowed units list.
	 *
	 * @param string $value Raw unit key.
	 * @return string Valid unit key or empty string.
	 */
	public static function sanitize_unit( $value ) {
		$units = Calculator::get_units();
		return isset( $units[ $value ] ) ? $value : '';
	}

	/**
	 * Read net quantity and unit for a product or variation (variations may inherit parent).
	 *
	 * @param \WC_Product $product Product or variation.
	 * @return array{quantity: float, unit: string, hidden: bool}
	 */
	public static function get_product_net_data( \WC_Product $product ) {
		$product_id = $product->get_id();
		$hide       = 'yes' === get_post_meta( $product_id, self::META_HIDE, true );
		$raw_qty    = get_post_meta( $product_id, self::META_QUANTITY, true );
		$unit       = get_post_meta( $product_id, self::META_UNIT, true );

		if ( $product->is_type( 'variation' ) ) {
			$parent_id = $product->get_parent_id();
			if ( $parent_id ) {
				if ( 'yes' === get_post_meta( $parent_id, self::META_HIDE, true ) ) {
					$hide = true;
				}
				if ( '' === $raw_qty ) {
					$raw_qty = get_post_meta( $parent_id, self::META_QUANTITY, true );
				}
				if ( '' === $unit ) {
					$unit = get_post_meta( $parent_id, self::META_UNIT, true );
				}
			}
		}

		$qty = is_numeric( $raw_qty ) ? (float) $raw_qty : 0.0;

		return array(
			'quantity' => $qty,
			'unit'     => self::sanitize_unit( (string) $unit ),
			'hidden'   => $hide,
		);
	}
}
