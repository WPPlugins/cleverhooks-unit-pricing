<?php
/**
 * Unit-price conversion and calculation helper.
 *
 * @package UnitLabel
 */

namespace CleverHooks\UnitLabel;

defined( 'ABSPATH' ) || exit;

/**
 * Pure unit-price conversion and rounding calculator.
 *
 * Conversion factors (exact):
 * - Mass:   1 kg = 1000 g (base unit: g)
 * - Volume: 1 L  = 1000 ml (base unit: ml)
 * - Length: 1 m  = 1 m (base unit: m)
 * - Area:   1 m² = 1 m² (base unit: m²)
 *
 * Rounding rule:
 * - Unit price is rounded using PHP_ROUND_HALF_UP to the configured number of
 *   decimal places (defaults to WooCommerce's wc_get_price_decimals()).
 * - Formatting uses WooCommerce's wc_price() so currency symbol, position, and
 *   decimal/thousand separators match the store.
 */
class Calculator {

	/**
	 * Supported product net-quantity units mapped to family and base-unit factor.
	 *
	 * @return array<string, array{family: string, to_base: float, label: string}>
	 */
	public static function get_units() {
		return array(
			'g'  => array(
				'family'  => 'mass',
				'to_base' => 1.0,
				'label'   => __( 'g (grams)', 'cleverhooks-unit-pricing' ),
			),
			'kg' => array(
				'family'  => 'mass',
				'to_base' => 1000.0,
				'label'   => __( 'kg (kilograms)', 'cleverhooks-unit-pricing' ),
			),
			'ml' => array(
				'family'  => 'volume',
				'to_base' => 1.0,
				'label'   => __( 'ml (millilitres)', 'cleverhooks-unit-pricing' ),
			),
			'L'  => array(
				'family'  => 'volume',
				'to_base' => 1000.0,
				'label'   => __( 'L (litres)', 'cleverhooks-unit-pricing' ),
			),
			'm'  => array(
				'family'  => 'length',
				'to_base' => 1.0,
				'label'   => __( 'm (metres)', 'cleverhooks-unit-pricing' ),
			),
			'm2' => array(
				'family'  => 'area',
				'to_base' => 1.0,
				'label'   => __( 'm² (square metres)', 'cleverhooks-unit-pricing' ),
			),
		);
	}

	/**
	 * Supported reference display units mapped to family, base-unit factor, and labels.
	 *
	 * @return array<string, array{family: string, factor: float, label: string, option_label: string}>
	 */
	public static function get_references() {
		return array(
			'100g'  => array(
				'family'       => 'mass',
				'factor'       => 100.0,
				'label'        => __( '100 g', 'cleverhooks-unit-pricing' ),
				'option_label' => __( 'Per 100 g', 'cleverhooks-unit-pricing' ),
			),
			'1kg'   => array(
				'family'       => 'mass',
				'factor'       => 1000.0,
				'label'        => __( '1 kg', 'cleverhooks-unit-pricing' ),
				'option_label' => __( 'Per 1 kg', 'cleverhooks-unit-pricing' ),
			),
			'100ml' => array(
				'family'       => 'volume',
				'factor'       => 100.0,
				'label'        => __( '100 ml', 'cleverhooks-unit-pricing' ),
				'option_label' => __( 'Per 100 ml', 'cleverhooks-unit-pricing' ),
			),
			'1L'    => array(
				'family'       => 'volume',
				'factor'       => 1000.0,
				'label'        => __( '1 L', 'cleverhooks-unit-pricing' ),
				'option_label' => __( 'Per 1 L', 'cleverhooks-unit-pricing' ),
			),
			'1m'    => array(
				'family'       => 'length',
				'factor'       => 1.0,
				'label'        => __( '1 m', 'cleverhooks-unit-pricing' ),
				'option_label' => __( 'Per 1 m', 'cleverhooks-unit-pricing' ),
			),
			'1m2'   => array(
				'family'       => 'area',
				'factor'       => 1.0,
				'label'        => __( '1 m²', 'cleverhooks-unit-pricing' ),
				'option_label' => __( 'Per 1 m²', 'cleverhooks-unit-pricing' ),
			),
		);
	}

	/**
	 * Check whether a product unit and a reference unit belong to the same measurement family.
	 *
	 * @param string $unit          Product unit key (g, kg, ml, L, m, m2).
	 * @param string $reference_key Reference key (100g, 1kg, 100ml, 1L, 1m, 1m2).
	 * @return bool
	 */
	public static function is_compatible( $unit, $reference_key ) {
		$units = self::get_units();
		$refs  = self::get_references();

		if ( ! isset( $units[ $unit ], $refs[ $reference_key ] ) ) {
			return false;
		}

		return $units[ $unit ]['family'] === $refs[ $reference_key ]['family'];
	}

	/**
	 * Resolve the reference key for a given product unit.
	 *
	 * Uses the preferred reference when compatible; otherwise falls back to the
	 * standard reference for that measurement family so multi-category stores
	 * (e.g. grams and millilitres in the same shop) work without inventing
	 * cross-family conversions.
	 *
	 * @param string $unit                Product unit key.
	 * @param string $preferred_reference Preferred reference key from settings.
	 * @return string|null Compatible reference key or null if unit is unknown.
	 */
	public static function resolve_reference_for_unit( $unit, $preferred_reference ) {
		$units = self::get_units();
		if ( ! isset( $units[ $unit ] ) ) {
			return null;
		}

		if ( self::is_compatible( $unit, $preferred_reference ) ) {
			return $preferred_reference;
		}

		$family_defaults = array(
			'mass'   => '100g',
			'volume' => '1L',
			'length' => '1m',
			'area'   => '1m2',
		);

		$family = $units[ $unit ]['family'];
		return isset( $family_defaults[ $family ] ) ? $family_defaults[ $family ] : null;
	}

	/**
	 * Calculate the unit price for a raw numeric price, quantity, unit, and reference.
	 *
	 * Returns null whenever quantity is empty/zero/negative, price is negative,
	 * or the unit/reference pair is unknown or incompatible (never invents a conversion).
	 *
	 * @param float  $price         Selling price (already adjusted for tax basis).
	 * @param float  $quantity      Net quantity of the product.
	 * @param string $unit          Product unit key (g, kg, ml, L, m, m2).
	 * @param string $reference_key Reference unit key (100g, 1kg, 100ml, 1L, 1m, 1m2).
	 * @param int    $decimals      Decimal places for rounding.
	 * @return array{raw: float, rounded: float, reference_key: string, reference_label: string, decimals: int}|null
	 */
	public static function calculate( $price, $quantity, $unit, $reference_key, $decimals = 2 ) {
		if ( ! is_numeric( $price ) || ! is_numeric( $quantity ) ) {
			return null;
		}

		$price    = (float) $price;
		$quantity = (float) $quantity;

		if ( $quantity <= 0.0 || $price < 0.0 ) {
			return null;
		}

		if ( ! self::is_compatible( $unit, $reference_key ) ) {
			return null;
		}

		$units = self::get_units();
		$refs  = self::get_references();

		$qty_in_base = $quantity * $units[ $unit ]['to_base'];
		if ( $qty_in_base <= 0.0 ) {
			return null;
		}

		$ref_factor = $refs[ $reference_key ]['factor'];
		$raw        = ( $price * $ref_factor ) / $qty_in_base;
		$decimals   = max( 0, min( 6, (int) $decimals ) );
		$rounded    = round( $raw, $decimals, PHP_ROUND_HALF_UP );

		return array(
			'raw'             => $raw,
			'rounded'         => $rounded,
			'reference_key'   => $reference_key,
			'reference_label' => $refs[ $reference_key ]['label'],
			'decimals'        => $decimals,
		);
	}

	/**
	 * Determine the effective selling price for a WooCommerce product, respecting
	 * the sale-price toggle and tax-basis setting.
	 *
	 * @param \WC_Product $product        WooCommerce product or variation.
	 * @param bool        $use_sale_price Whether to use the sale price when on sale.
	 * @param string      $tax_basis      One of 'shop', 'incl', 'excl'.
	 * @return float|null Effective price or null if no price is set.
	 */
	public static function get_effective_price( \WC_Product $product, $use_sale_price = true, $tax_basis = 'shop' ) {
		$raw_price = '';

		if ( $use_sale_price && $product->is_on_sale() && '' !== $product->get_sale_price() ) {
			$raw_price = $product->get_sale_price();
		} elseif ( '' !== $product->get_regular_price() ) {
			$raw_price = $product->get_regular_price();
		} else {
			$raw_price = $product->get_price();
		}

		if ( '' === $raw_price || ! is_numeric( $raw_price ) ) {
			return null;
		}

		$raw_price = (float) $raw_price;

		if ( 'shop' === $tax_basis ) {
			$display_mode = get_option( 'woocommerce_tax_display_shop', 'excl' );
		} elseif ( 'incl' === $tax_basis ) {
			$display_mode = 'incl';
		} else {
			$display_mode = 'excl';
		}

		if ( 'incl' === $display_mode ) {
			$adjusted = wc_get_price_including_tax(
				$product,
				array(
					'qty'   => 1,
					'price' => $raw_price,
				)
			);
		} else {
			$adjusted = wc_get_price_excluding_tax(
				$product,
				array(
					'qty'   => 1,
					'price' => $raw_price,
				)
			);
		}

		if ( '' === $adjusted || ! is_numeric( $adjusted ) ) {
			return null;
		}

		return (float) $adjusted;
	}

	/**
	 * Resolve configured decimal places (empty string follows WooCommerce price decimals).
	 *
	 * @return int
	 */
	public static function get_decimals() {
		$setting = get_option( 'unitlabel_decimal_places', '' );
		if ( '' === $setting || ! is_numeric( $setting ) ) {
			return function_exists( 'wc_get_price_decimals' ) ? (int) wc_get_price_decimals() : 2;
		}

		return max( 0, min( 6, (int) $setting ) );
	}

	/**
	 * Format a calculated result with a merchant-editable label template.
	 *
	 * Placeholders: {price}, {reference}.
	 *
	 * @param array{rounded: float, reference_label: string, decimals: int} $result   Calculation result.
	 * @param string                                                        $template Label template.
	 * @return string Safe HTML string.
	 */
	public static function format_label( array $result, $template = '{price} / {reference}' ) {
		$formatted_price = wc_price(
			$result['rounded'],
			array(
				'decimals' => $result['decimals'],
			)
		);

		$safe_template = wp_strip_all_tags( (string) $template );
		if ( '' === trim( $safe_template ) ) {
			$safe_template = '{price} / {reference}';
		}

		$escaped_template = esc_html( $safe_template );
		$replaced         = str_replace(
			array( '{price}', '{reference}' ),
			array( $formatted_price, esc_html( $result['reference_label'] ) ),
			$escaped_template
		);

		return wp_kses(
			$replaced,
			array(
				'span' => array(
					'class' => array(),
				),
				'bdi'  => array(),
			)
		);
	}
}
