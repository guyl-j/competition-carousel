<?php

namespace CCEL;

use Elementor\Controls_Manager as Controls;
use Elementor\Group_Control_Typography as Typography;
use Elementor\Repeater;
use Elementor\Widget_Base;

defined( 'ABSPATH' ) || exit;

final class Widget extends Widget_Base {
	public function get_name(): string { return 'ccel-competition-carousel'; }
	public function get_title(): string { return __( 'Competition Carousel', 'competition-carousel' ); }
	public function get_icon(): string { return 'eicon-slides'; }
	public function get_keywords(): array { return [ 'woocommerce', 'competition', 'raffle', 'tickets', 'hero' ]; }
	public function get_style_depends(): array { return [ 'ccel-carousel' ]; }
	public function get_script_depends(): array { return [ 'ccel-carousel' ]; }
	protected function is_dynamic_content(): bool { return true; }

	protected function register_controls(): void {
		$this->start_controls_section( 'products_section', [ 'label' => 'Competition Products' ] );

		$repeater = new Repeater();
		$options = [];
		// Only the editor needs the catalogue to populate the product picker.
		if ( is_admin() || \Elementor\Plugin::$instance->editor->is_edit_mode() || \Elementor\Plugin::$instance->preview->is_preview_mode() ) {
			$products = wc_get_products( [ 'status' => 'publish', 'limit' => -1, 'orderby' => 'title', 'order' => 'ASC' ] );
			foreach ( $products as $product ) {
				if ( ! get_post_field( 'post_password', $product->get_id() ) ) {
					$options[ $product->get_id() ] = sprintf( '%s (#%d)', $product->get_name(), $product->get_id() );
				}
			}
		}

		$repeater->add_control( 'product_id', [
			'label' => 'WooCommerce product',
			'type' => Controls::SELECT2,
			'options' => $options,
			'label_block' => true,
		] );
		$this->add_control( 'slides', [
			'label' => 'Slides',
			'type' => Controls::REPEATER,
			'fields' => $repeater->get_controls(),
			'description' => 'Add one product for a static hero or drag multiple rows into slide order.',
			'prevent_empty' => false,
		] );

		$this->add_control( 'badge', [ 'label' => 'Badge text', 'type' => Controls::TEXT, 'default' => 'Live competition' ] );
		$this->add_control( 'button_text', [ 'label' => 'Entry button text', 'type' => Controls::TEXT, 'default' => 'Enter for' ] );
		$this->add_control( 'heading_tag', [
			'label' => 'Title HTML tag', 'type' => Controls::SELECT, 'default' => 'h2',
			'options' => [ 'h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3' ],
		] );

		foreach ( [
			'description' => 'Short description',
			'progress' => 'Ticket progress',
			'price' => 'Price in button',
			'draw' => 'Draw date',
		] as $key => $label ) {
			$this->add_control( 'show_' . $key, [ 'label' => $label, 'type' => Controls::SWITCHER, 'default' => 'yes' ] );
		}
		$this->end_controls_section();

		$this->start_controls_section( 'carousel_section', [ 'label' => 'Carousel Behaviour' ] );
		$this->add_control( 'navigation', [
			'label' => 'Navigation', 'type' => Controls::SELECT, 'default' => 'arrows',
			'options' => [ 'arrows' => 'Arrows', 'dots' => 'Dots', 'both' => 'Arrows and dots', 'none' => 'None' ],
		] );
		$this->add_control( 'autoplay', [ 'label' => 'Autoplay', 'type' => Controls::SWITCHER ] );
		$this->add_control( 'delay', [
			'label' => 'Time per slide (seconds)', 'type' => Controls::NUMBER, 'min' => 2, 'max' => 60,
			'default' => 6, 'condition' => [ 'autoplay' => 'yes' ],
		] );
		$this->add_control( 'duration', [
			'label' => 'Fade duration (milliseconds)', 'type' => Controls::NUMBER, 'min' => 0, 'max' => 2000,
			'step' => 50, 'default' => 350,
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'image_style', [ 'label' => 'Background Image', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'height', [
			'label' => 'Minimum height', 'type' => Controls::SLIDER, 'size_units' => [ 'px', 'vh' ],
			'range' => [ 'px' => [ 'min' => 250, 'max' => 1500 ], 'vh' => [ 'min' => 30, 'max' => 100 ] ],
			'selectors' => [ '{{WRAPPER}} .ccel-carousel' => '--ccel-height: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'fit', [
			'label' => 'Image fit', 'type' => Controls::SELECT,
			'options' => [ 'cover' => 'Cover', 'contain' => 'Contain', 'fill' => 'Stretch', 'none' => 'Original size' ],
			'selectors' => [ '{{WRAPPER}} .ccel-image' => 'object-fit: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'position', [
			'label' => 'Image position', 'type' => Controls::SELECT,
			'options' => [ 'center center' => 'Centre', 'left center' => 'Left', 'right center' => 'Right', 'center top' => 'Top', 'center bottom' => 'Bottom' ],
			'selectors' => [ '{{WRAPPER}} .ccel-image' => 'object-position: {{VALUE}};' ],
		] );
		$this->add_control( 'overlay_colour', [
			'label' => 'Overlay tint', 'type' => Controls::COLOR,
			'selectors' => [ '{{WRAPPER}} .ccel-carousel' => '--ccel-overlay: {{VALUE}};' ],
		] );
		$this->add_control( 'overlay_style', [
			'label' => 'Overlay style', 'type' => Controls::SELECT, 'default' => 'gradient',
			'options' => [ 'gradient' => 'Fade from left', 'solid' => 'Solid tint', 'none' => 'None' ],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'content_style', [ 'label' => 'Slide Content', 'tab' => Controls::TAB_STYLE ] );
		$this->add_responsive_control( 'padding', [
			'label' => 'Content padding', 'type' => Controls::DIMENSIONS, 'size_units' => [ 'px', '%', 'em' ],
			'selectors' => [ '{{WRAPPER}} .ccel-slide' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'text_width', [
			'label' => 'Content width', 'type' => Controls::SLIDER, 'size_units' => [ 'px', '%' ],
			'range' => [ 'px' => [ 'min' => 240, 'max' => 1200 ], '%' => [ 'min' => 30, 'max' => 100 ] ],
			'selectors' => [ '{{WRAPPER}} .ccel-copy' => 'width: {{SIZE}}{{UNIT}};' ],
		] );
		foreach ( [
			'text_colour' => [ 'Text colour', '--ccel-text' ],
			'accent' => [ 'Badge, button and bar colour', '--ccel-accent' ],
			'accent_text' => [ 'Badge and button text colour', '--ccel-accent-text' ],
			'track_colour' => [ 'Progress track colour', '--ccel-track' ],
		] as $key => [ $label, $property ] ) {
			$this->add_control( $key, [
				'label' => $label, 'type' => Controls::COLOR,
				'selectors' => [ '{{WRAPPER}} .ccel-carousel' => $property . ': {{VALUE}};' ],
			] );
		}
		foreach ( [ 'title' => 'Title', 'description' => 'Description', 'button' => 'Button' ] as $key => $label ) {
			$this->add_group_control( Typography::get_type(), [
				'name' => $key . '_typography', 'label' => $label . ' typography',
				'selector' => '{{WRAPPER}} .ccel-' . $key,
			] );
		}
		$this->end_controls_section();
	}

	protected function render(): void {
		$settings = $this->get_settings_for_display();
		$products = [];
		foreach ( $settings['slides'] ?? [] as $slide ) {
			$id = absint( $slide['product_id'] ?? 0 );
			$product = $id ? wc_get_product( $id ) : false;
			if ( $product && 'publish' === $product->get_status() && ! get_post_field( 'post_password', $product->get_id() ) ) {
				$products[ $id ] = $product;
			}
		}
		if ( ! $products ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<p>' . esc_html__( 'Select a published WooCommerce product under Competition Products.', 'competition-carousel' ) . '</p>';
			}
			return;
		}

		$count = count( $products );
		$navigation = $settings['navigation'];
		$autoplay = $count > 1 && 'yes' === ( $settings['autoplay'] ?? '' );
		$duration = max( 0, min( 2000, (int) $settings['duration'] ) );
		$delay = max( 2, min( 60, (float) $settings['delay'] ) ) * 1000;
		?>
		<section class="ccel-carousel" aria-label="<?php esc_attr_e( 'Competitions', 'competition-carousel' ); ?>"
			data-overlay="<?php echo esc_attr( $settings['overlay_style'] ); ?>" data-delay="<?php echo esc_attr( $autoplay ? $delay : 0 ); ?>"
			style="--ccel-duration:<?php echo esc_attr( $duration ); ?>ms">
			<div class="ccel-slides">
				<?php $index = 0; foreach ( $products as $product ) : ?>
					<?php $this->render_slide( $product, $settings, $index++, $count ); ?>
				<?php endforeach; ?>
			</div>
			<?php if ( $count > 1 && ( 'none' !== $navigation || $autoplay ) ) : ?>
				<div class="ccel-nav" hidden>
					<?php if ( in_array( $navigation, [ 'arrows', 'both' ], true ) ) : ?>
						<button type="button" data-ccel-step="-1" aria-label="Previous competition">‹</button>
						<button type="button" data-ccel-step="1" aria-label="Next competition">›</button>
					<?php endif; ?>
					<?php if ( in_array( $navigation, [ 'dots', 'both' ], true ) ) : ?>
						<?php for ( $dot = 0; $dot < $count; ++$dot ) : ?>
							<button type="button" class="ccel-dot" data-ccel-to="<?php echo esc_attr( $dot ); ?>"
								aria-label="<?php echo esc_attr( sprintf( 'Show competition %d', $dot + 1 ) ); ?>"></button>
						<?php endfor; ?>
					<?php endif; ?>
					<?php if ( $autoplay ) : ?>
						<button type="button" class="ccel-toggle" data-ccel-toggle>Pause</button>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</section>
		<?php
	}

	private function render_slide( $product, array $settings, int $index, int $count ): void {
		$title_tag = in_array( $settings['heading_tag'], [ 'h1', 'h2', 'h3' ], true ) ? $settings['heading_tag'] : 'h2';
		$description = $product->get_short_description();
		$draw = $product->get_meta( '_ccel_draw_label' );
		$total = (int) $product->get_meta( '_ccel_ticket_total' );
		$stock = $product->get_stock_quantity();
		$remaining = filter_var( $stock, FILTER_VALIDATE_INT, [ 'options' => [ 'min_range' => 0 ] ] );
		$limited_stock = $product->managing_stock() && ! $product->backorders_allowed() && false !== $remaining;
		$show_progress = 'yes' === $settings['show_progress'] && $limited_stock && $total > 0 && $remaining <= $total;
		$sold_out = ! $product->is_in_stock() || ( $limited_stock && 0 === $remaining );
		$show_price = 'yes' === $settings['show_price'] && '' !== $product->get_price();
		$button_text = $settings['button_text'] ?: 'Enter competition';
		// WooCommerce supplies formatted HTML for ranges and sale prices.
		$price = $show_price ? $product->get_price_html() : '';
		?>
		<article class="ccel-slide" <?php echo $index ? 'hidden' : ''; ?>
			<?php if ( $count > 1 ) : ?>aria-label="<?php echo esc_attr( sprintf( 'Competition %1$d of %2$d', $index + 1, $count ) ); ?>"<?php endif; ?>>
			<?php echo wp_get_attachment_image( $product->get_image_id(), 'full', false, [
				'class' => 'ccel-image', 'alt' => '', 'loading' => $index ? 'lazy' : 'eager',
				'sizes' => '100vw',
			] ); ?>
			<div class="ccel-copy">
				<?php if ( $settings['badge'] || $sold_out ) : ?>
					<span class="ccel-badge"><?php echo esc_html( $sold_out ? 'Sold out' : $settings['badge'] ); ?></span>
				<?php endif; ?>
				<<?php echo $title_tag; ?> class="ccel-title"><?php echo esc_html( $product->get_name() ); ?></<?php echo $title_tag; ?>>
				<?php if ( 'yes' === $settings['show_description'] && $description ) : ?>
					<div class="ccel-description"><?php echo wp_kses_post( wpautop( $description ) ); ?></div>
				<?php endif; ?>
				<?php if ( $show_progress ) :
					$sold = $total - $remaining;
					?>
					<div class="ccel-progress">
						<div class="ccel-counts">
							<span><?php echo esc_html( sprintf( '%s sold', number_format_i18n( $sold ) ) ); ?></span>
							<span><?php echo esc_html( sprintf( '%1$s left of %2$s', number_format_i18n( $remaining ), number_format_i18n( $total ) ) ); ?></span>
						</div>
						<div class="ccel-track" role="progressbar" aria-label="Tickets sold" aria-valuemin="0"
							aria-valuemax="<?php echo esc_attr( $total ); ?>" aria-valuenow="<?php echo esc_attr( $sold ); ?>">
							<span style="width:<?php echo esc_attr( round( 100 * $sold / $total, 2 ) ); ?>%"></span>
						</div>
					</div>
				<?php endif; ?>
				<div class="ccel-actions">
					<a class="ccel-button" href="<?php echo esc_url( $product->get_permalink() ); ?>">
						<?php echo esc_html( $sold_out ? 'View competition' : ( $price ? $button_text : ( 'Enter for' === $button_text ? 'Enter competition' : $button_text ) ) ); ?>
						<?php if ( ! $sold_out && $price ) : ?><span class="ccel-price"><?php echo wp_kses_post( $price ); ?></span><?php endif; ?>
					</a>
					<?php if ( 'yes' === $settings['show_draw'] && $draw ) : ?>
						<span class="ccel-draw"><?php echo esc_html( sprintf( 'Draw: %s', $draw ) ); ?></span>
					<?php endif; ?>
				</div>
			</div>
		</article>
		<?php
	}
}
