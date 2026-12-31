<?php
/**
 * Clean up UnitLabel options and product meta when uninstalled, if opted in.
 *
 * @package UnitLabel
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( 'yes' !== get_option( 'unitlabel_delete_data_on_uninstall', 'no' ) ) {
	return;
}

$unitlabel_options = array(
	'unitlabel_enabled',
	'unitlabel_default_reference',
	'unitlabel_label_template',
	'unitlabel_tax_basis',
	'unitlabel_use_sale_price',
	'unitlabel_decimal_places',
	'unitlabel_hide_if_missing',
	'unitlabel_delete_data_on_uninstall',
);

foreach ( $unitlabel_options as $unitlabel_option ) {
	delete_option( $unitlabel_option );
}

$unitlabel_meta_keys = array(
	'_unitlabel_net_quantity',
	'_unitlabel_unit',
	'_unitlabel_hide',
);

foreach ( $unitlabel_meta_keys as $unitlabel_meta_key ) {
	delete_post_meta_by_key( $unitlabel_meta_key );
}

delete_metadata( 'user', 0, 'unitlabel_dismiss_pro_notice', '', true );
