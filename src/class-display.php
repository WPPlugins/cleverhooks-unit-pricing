<?php
/**
 * Storefront unit-price display for classic and block product templates.
 *
 * @package UnitLabel
 */

namespace CleverHooks\UnitLabel;

defined( 'ABSPATH' ) || exit;

/**
 * Renders the unit-price label beside WooCommerce product prices and exposes hooks for Pro.
 */
class Display {

	/**
	 * Register storefront hooks.
	 */
	public function init() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_styles' ) );
		add_filter( 'woocommerce_get_price_html', array( $this, 'filter_price_html' ), 20, 2 );
		add_filter( 'woocommerce_available_variation', array( $this, 'filter_available_variation' ), 20, 3 );
	}

	/**
	 * Enqueue minimal storefront CSS.
	 */
	public function enqueue_styles() {
		if ( 'yes' !== get_option( 'unitlabel_enabled', 'yes' ) ) {
			return;
		}

		wp_enqueue_style(
			'cleverhooks-unit-pricing-storefront',
			UNITLABEL_URL . 'assets/css/cleverhooks-unit-pricing.css',
			array(),
			UNITLABEL_VERSION
		);
	}

	/**
	 * Append the unit-price label to WooCommerce price HTML when applicable.
	 *
	 * Works on both classic product templates and WooCommerce block templates
	 * (Product Price block and Product Collection block) because both render via
	 * WC_Product::get_price_html().
	 *
	 * @param string      $price_html Existing price HTML.
	 * @param \WC_Product $product    Product object.
	 * @return string
	 */
	public function filter_price_html( $price_html, $product ) {
		if ( ! $product instanceof \WC_Product ) {
			return $price_html;
		}

		if ( '' === trim( (string) $price_html ) ) {
			return $price_html;
		}

		if ( 'yes' !== get_option( 'unitlabel_enabled', 'yes' ) ) {
			return $price_html;
		}

		$context = $this->detect_context( $product );
		if ( 'admin' === $context || 'excluded' === $context ) {
			return $price_html;
		}

		$default_should_display = ( 'single' === $context );

		/**
		 * Control whether UnitLabel displays in the current storefront context.
		 *
		 * Free plugin displays on 'single' product pages only. UnitLabel Pro
		 * filters this to enable 'archive' (shop, category, tag, and block loops).
		 *
		 * @param bool        $should_display Whether to display in this context.
		 * @param \WC_Product $product        Product object.
		 * @param string      $context        Context slug ('single' or 'archive').
		 */
		$should_display = (bool) apply_filters( 'unitlabel_should_display_in_context', $default_should_display, $product, $context );
		if ( ! $should_display ) {
			return $price_html;
		}

		$label_html = $this->build_label_html_for_product( $product, $context );
		if ( '' === $label_html ) {
			return $price_html;
		}

		return $price_html . ' ' . $label_html;
	}

	/**
	 * Ensure variation price HTML inside variable product JSON includes the variation's unit price.
	 *
	 * @param array<string, mixed>  $variation_data Variation JSON data.
	 * @param \WC_Product_Variable  $variable       Parent variable product.
	 * @param \WC_Product_Variation $variation     Variation product.
	 * @return array<string, mixed>
	 */
	public function filter_available_variation( $variation_data, $variable, $variation ) {
		if ( ! $variation instanceof \WC_Product_Variation ) {
			return $variation_data;
		}

		if ( 'yes' !== get_option( 'unitlabel_enabled', 'yes' ) ) {
			return $variation_data;
		}

		if ( isset( $variation_data['price_html'] ) && false !== strpos( (string) $variation_data['price_html'], 'unitlabel-price' ) ) {
			return $variation_data;
		}

		$label_html = $this->build_label_html_for_product( $variation, 'single' );
		if ( '' === $label_html ) {
			return $variation_data;
		}

		$existing                     = isset( $variation_data['price_html'] ) ? (string) $variation_data['price_html'] : '';
		$variation_data['price_html'] = '' !== $existing
			? $existing . ' ' . $label_html
			: '<span class="price">' . $variation->get_price_html() . ' ' . $label_html . '</span>';

		return $variation_data;
	}

	/**
	 * Build the complete formatted unit-price HTML for a product or variation.
	 *
	 * @param \WC_Product $product Product or variation.
	 * @param string      $context Context slug ('single' or 'archive').
	 * @return string Safe HTML or empty string when hidden/unavailable.
	 */
	public function build_label_html_for_product( \WC_Product $product, $context = 'single' ) {
		/**
		 * Control whether UnitLabel should display for a specific product (e.g. category/tag exclusions in Pro).
		 *
		 * @param bool        $allowed Whether display is allowed.
		 * @param \WC_Product $product Product object.
		 * @param string      $context Context slug.
		 */
		$allowed = (bool) apply_filters( 'unitlabel_should_display_for_product', true, $product, $context );
		if ( ! $allowed ) {
			return '';
		}

		// Variable product parent: only show a parent unit price if all active priced variations share the exact same unit price.
		if ( $product->is_type( 'variable' ) ) {
			return $this->build_variable_parent_label( $product, $context );
		}

		$net_data = Product_Meta::get_product_net_data( $product );
		if ( $net_data['hidden'] ) {
			return '';
		}

		$hide_if_missing = 'yes' === get_option( 'unitlabel_hide_if_missing', 'yes' );
		if ( $net_data['quantity'] <= 0.0 || '' === $net_data['unit'] ) {
			return $hide_if_missing ? '' : '';
		}

		$use_sale  = 'yes' === get_option( 'unitlabel_use_sale_price', 'yes' );
		$tax_basis = (string) get_option( 'unitlabel_tax_basis', 'shop' );
		$price     = Calculator::get_effective_price( $product, $use_sale, $tax_basis );

		if ( null === $price ) {
			return '';
		}

		$default_ref   = (string) get_option( 'unitlabel_default_reference', '100g' );
		$reference_key = Calculator::resolve_reference_for_unit( $net_data['unit'], $default_ref );

		/**
		 * Filter the reference key used for a product.
		 *
		 * @param string|null $reference_key Reference key (e.g. '100g', '1kg').
		 * @param \WC_Product $product       Product object.
		 * @param string      $unit          Product net unit.
		 */
		$reference_key = apply_filters( 'unitlabel_product_reference', $reference_key, $product, $net_data['unit'] );
		if ( ! is_string( $reference_key ) || '' === $reference_key ) {
			return '';
		}

		$decimals = Calculator::get_decimals();
		$result   = Calculator::calculate( $price, $net_data['quantity'], $net_data['unit'], $reference_key, $decimals );
		if ( null === $result ) {
			return '';
		}

		$template = (string) get_option( 'unitlabel_label_template', '{price} / {reference}' );

		/**
		 * Filter the label template for a product (used by UnitLabel Pro per-product override).
		 *
		 * @param string      $template Label template containing {price} and {reference}.
		 * @param \WC_Product $product  Product object.
		 * @param string      $context  Context slug.
		 */
		$template = (string) apply_filters( 'unitlabel_label_template', $template, $product, $context );

		$primary_text = Calculator::format_label( $result, $template );
		$html         = '<span class="unitlabel-price">' . $primary_text . '</span>';

		/**
		 * Allow extensions (such as UnitLabel Pro) to append extra formatted labels (e.g. a second reference unit).
		 *
		 * @param array<int, string>   $extra_labels   List of already-escaped HTML label strings.
		 * @param \WC_Product          $product        Product object.
		 * @param string               $context        Context slug.
		 * @param array<string, mixed> $result         Primary calculation result.
		 * @param float                $price          Effective selling price.
		 * @param array<string, mixed> $net_data       Product net quantity and unit.
		 */
		$extra_labels = apply_filters( 'unitlabel_extra_labels', array(), $product, $context, $result, $price, $net_data );
		if ( is_array( $extra_labels ) && ! empty( $extra_labels ) ) {
			foreach ( $extra_labels as $extra_label ) {
				if ( is_string( $extra_label ) && '' !== trim( $extra_label ) ) {
					$html .= ' <span class="unitlabel-price unitlabel-price--secondary">(' . $extra_label . ')</span>';
				}
			}
		}

		/**
		 * Filter the complete formatted unit-price HTML.
		 *
		 * @param string               $html    Formatted HTML.
		 * @param \WC_Product          $product Product object.
		 * @param string               $context Context slug.
		 * @param array<string, mixed> $result  Primary calculation result.
		 */
		return (string) apply_filters( 'unitlabel_formatted_label_html', $html, $product, $context, $result );
	}

	/**
	 * Build a parent label for a variable product only when every priced variation
	 * resolves to the exact same unit price (avoids misleading "from" unit prices).
	 *
	 * @param \WC_Product_Variable $product Variable product.
	 * @param string               $context Context slug.
	 * @return string
	 */
	private function build_variable_parent_label( \WC_Product_Variable $product, $context ) {
		if ( 'yes' === get_post_meta( $product->get_id(), Product_Meta::META_HIDE, true ) ) {
			return '';
		}

		$children = $product->get_visible_children();
		if ( empty( $children ) ) {
			return '';
		}

		$labels = array();
		foreach ( $children as $child_id ) {
			$variation = wc_get_product( $child_id );
			if ( ! $variation instanceof \WC_Product_Variation ) {
				continue;
			}
			$child_label = $this->build_label_html_for_product( $variation, $context );
			if ( '' === $child_label ) {
				return '';
			}
			$labels[ $child_label ] = true;
			if ( count( $labels ) > 1 ) {
				return '';
			}
		}

		if ( 1 !== count( $labels ) ) {
			return '';
		}

		return (string) array_key_first( $labels );
	}

	/**
	 * Detect the current rendering context for a product.
	 *
	 * @param \WC_Product $product Product object.
	 * @return string One of 'admin', 'excluded', 'single', 'archive'.
	 */
	public function detect_context( \WC_Product $product ) {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return 'admin';
		}

		if ( did_action( 'woocommerce_email_header' ) ) {
			return 'excluded';
		}

		if ( ( function_exists( 'is_cart' ) && is_cart() ) || ( function_exists( 'is_checkout' ) && is_checkout() ) ) {
			return 'excluded';
		}

		if ( function_exists( 'is_product' ) && is_product() ) {
			$loop_name = function_exists( 'wc_get_loop_prop' ) ? (string) wc_get_loop_prop( 'name' ) : '';
			if ( '' !== $loop_name ) {
				return 'archive';
			}

			$queried_id = (int) get_queried_object_id();
			$product_id = $product->is_type( 'variation' ) ? (int) $product->get_parent_id() : (int) $product->get_id();

			if ( $queried_id > 0 && $product_id === $queried_id ) {
				return 'single';
			}

			return 'archive';
		}

		return 'archive';
	}
}
