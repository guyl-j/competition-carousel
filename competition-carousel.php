<?php
/**
 * Plugin Name: Competition Carousel for Elementor
 * Description: Full-width WooCommerce competition slides with ticket availability and draw details.
 * Version: 1.2.0
 * Author: Framework Web
 * Requires PHP: 7.4
 * Text Domain: competition-carousel
 */

defined( 'ABSPATH' ) || exit;

add_action( 'elementor/widgets/register', static function ( $manager ) {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}

	wp_register_style( 'ccel-carousel', plugins_url( 'assets/carousel.css', __FILE__ ), [], '1.2.0' );
	wp_register_script( 'ccel-carousel', plugins_url( 'assets/carousel.js', __FILE__ ), [ 'elementor-frontend' ], '1.2.0', true );

	require_once __DIR__ . '/widget.php';
	$manager->register( new \CCEL\Widget() );
} );

add_action( 'admin_notices', static function () {
	if ( current_user_can( 'activate_plugins' ) && ( ! did_action( 'elementor/loaded' ) || ! class_exists( 'WooCommerce' ) ) ) {
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'Competition Carousel requires Elementor and WooCommerce to be active.', 'competition-carousel' ) . '</p></div>';
	}
} );

add_action( 'woocommerce_product_options_inventory_product_data', static function () {
	woocommerce_wp_text_input( [
		'id' => '_ccel_ticket_total',
		'label' => __( 'Total competition tickets', 'competition-carousel' ),
		'type' => 'number',
		'custom_attributes' => [ 'min' => '1', 'step' => '1' ],
		'desc_tip' => true,
		'description' => __( 'Original ticket allocation. Enable product-level stock management and set stock to the number of tickets remaining.', 'competition-carousel' ),
	] );

	woocommerce_wp_text_input( [
		'id' => '_ccel_draw_label',
		'label' => __( 'Competition draw date and time', 'competition-carousel' ),
		'desc_tip' => true,
		'description' => __( 'Optional display text, for example 20 December at 8 pm UK time.', 'competition-carousel' ),
	] );
} );

add_action( 'woocommerce_admin_process_product_object', static function ( $product ) {
	if ( isset( $_POST['_ccel_ticket_total'] ) ) {
		$total = filter_var( wp_unslash( $_POST['_ccel_ticket_total'] ), FILTER_VALIDATE_INT, [ 'options' => [ 'min_range' => 1 ] ] );
		$product->update_meta_data( '_ccel_ticket_total', $total ?: '' );
	}
	if ( isset( $_POST['_ccel_draw_label'] ) ) {
		$product->update_meta_data( '_ccel_draw_label', sanitize_text_field( wp_unslash( $_POST['_ccel_draw_label'] ) ) );
	}
} );
