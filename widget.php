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
		$repeater->add_control( 'draw_override', [
			'label' => 'Override draw date and time',
			'type' => Controls::DATE_TIME,
			'description' => 'Optional. Uses the WordPress site time zone. Leave blank to use the product date.',
		] );
		$this->add_control( 'slides', [
			'label' => 'Slides',
			'type' => Controls::REPEATER,
			'fields' => $repeater->get_controls(),
			'description' => 'Add one product for a static hero or drag multiple rows into slide order.',
			'prevent_empty' => false,
		] );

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
		$this->add_control( 'draw_display', [
			'label' => 'Draw display', 'type' => Controls::SELECT, 'default' => 'date',
			'options' => [ 'date' => 'Static date', 'countdown' => 'Flip countdown' ],
			'condition' => [ 'show_draw' => 'yes' ],
		] );
		$this->add_control( 'draw_prefix', [
			'label' => 'Draw label', 'type' => Controls::TEXT, 'default' => 'Draw',
			'condition' => [ 'show_draw' => 'yes' ],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'badge_content', [ 'label' => 'Competition Badges' ] );
		foreach ( $this->badge_states() as $state => $label ) {
			// Retain the saved Live label from earlier widget versions.
			$this->add_control( 'live' === $state ? 'badge' : 'badge_' . $state, [
				'label' => $label . ' text',
				'type' => Controls::TEXT,
				'default' => 'live' === $state ? 'Live competition' : $label,
				'description' => 'Leave blank to hide this badge.',
			] );
		}
		$this->add_control( 'badge_ending_hours', [
			'label' => 'Ending Soon threshold (hours)',
			'type' => Controls::NUMBER,
			'min' => 0,
			'step' => 0.5,
			'default' => 24,
			'description' => 'Hours before the competition closes. Set to 0 to disable Ending Soon.',
		] );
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
			'accent' => [ 'Button and bar colour', '--ccel-accent' ],
			'accent_text' => [ 'Button text colour', '--ccel-accent-text' ],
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

		$this->start_controls_section( 'badge_style', [ 'label' => 'Competition Badges', 'tab' => Controls::TAB_STYLE ] );
		foreach ( $this->badge_states() as $state => $label ) {
			$selector = '{{WRAPPER}} .ccel-badge--' . $state;
			$this->add_control( 'badge_' . $state . '_heading', [
				'label' => $label, 'type' => Controls::HEADING, 'separator' => 'before',
			] );
			foreach ( [ 'background-color' => 'Background colour', 'color' => 'Text colour' ] as $property => $name ) {
				$this->add_control( 'badge_' . $state . '_' . str_replace( '-', '_', $property ), [
					'label' => $name,
					'type' => Controls::COLOR,
					'selectors' => [ $selector => $property . ': {{VALUE}};' ],
				] );
			}
			$this->add_group_control( Typography::get_type(), [
				'name' => 'badge_' . $state . '_typography', 'selector' => $selector,
			] );
		}
		$this->add_responsive_control( 'badge_radius', [
			'label' => 'Corner radius', 'type' => Controls::SLIDER,
			'range' => [ 'px' => [ 'min' => 0, 'max' => 50 ] ],
			'selectors' => [ '{{WRAPPER}} .ccel-badge' => 'border-radius: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'draw_style', [ 'label' => 'Draw Date and Countdown', 'tab' => Controls::TAB_STYLE ] );
		foreach ( [
			'draw_text' => [ 'Text colour', '--ccel-draw-text' ],
			'draw_background' => [ 'Date background', '--ccel-draw-background' ],
			'draw_border' => [ 'Date border colour', '--ccel-draw-border' ],
			'flip_background' => [ 'Flip tile background', '--ccel-flip-background' ],
			'flip_text' => [ 'Flip digit colour', '--ccel-flip-text' ],
		] as $key => [ $label, $property ] ) {
			$this->add_control( $key, [
				'label' => $label, 'type' => Controls::COLOR,
				'selectors' => [ '{{WRAPPER}} .ccel-carousel' => $property . ': {{VALUE}};' ],
			] );
		}
		$this->add_responsive_control( 'draw_radius', [
			'label' => 'Corner radius', 'type' => Controls::SLIDER,
			'range' => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'selectors' => [ '{{WRAPPER}} .ccel-carousel' => '--ccel-draw-radius: {{SIZE}}{{UNIT}};' ],
		] );
		foreach ( [ 'date' => '.ccel-draw', 'digits' => '.ccel-digit' ] as $key => $selector ) {
			$this->add_group_control( Typography::get_type(), [
				'name' => 'draw_' . $key . '_typography', 'label' => 'date' === $key ? 'Date typography' : 'Digit typography',
				'selector' => '{{WRAPPER}} ' . $selector,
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
				$products[ $id ] = [ $product, $slide['draw_override'] ?? '' ];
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
				<?php $index = 0; foreach ( $products as [ $product, $override ] ) : ?>
					<?php $this->render_slide( $product, $settings, $index++, $count, $override ); ?>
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

	private function badge_states(): array {
		return [ 'live' => 'Live', 'ending' => 'Ending Soon', 'sold_out' => 'Sold Out' ];
	}

	private function render_badge( $product, array $settings, bool $sold_out, bool $closed, string $override ): void {
		$lottery = $product->is_type( 'lottery' );
		$end = $lottery
			? $this->draw_timestamp( (string) $product->get_meta( '_lottery_dates_to' ) )
			: $this->draw_timestamp( $override );
		$start = $lottery
			? $this->draw_timestamp( (string) $product->get_meta( '_lottery_dates_from' ) )
			: null;
		$now = time();
		$hours = max( 0, (float) ( $settings['badge_ending_hours'] ?? 24 ) );
		$ending_at = null !== $end && $hours > 0 ? $end - (int) min( $end, round( $hours * HOUR_IN_SECONDS ) ) : null;
		$future_end = null !== $end && $end > $now;

		if ( $sold_out ) {
			$state = 'sold_out';
		} elseif ( $closed || ( null !== $end && ! $future_end ) ) {
			return;
		} elseif ( null !== $start && $start > $now ) {
			$state = '';
		} else {
			$state = null !== $ending_at && $now >= $ending_at ? 'ending' : 'live';
		}

		$timed = ! $sold_out && ( $future_end || ( null !== $start && $start > $now ) );
		$labels = [
			'live' => $settings['badge'] ?? 'Live competition',
			'ending' => $settings['badge_ending'] ?? 'Ending Soon',
			'sold_out' => $settings['badge_sold_out'] ?? 'Sold Out',
		];
		?>
		<span class="ccel-badges"<?php if ( $timed ) : ?>
			data-ccel-badge-start="<?php echo esc_attr( $start ?? '' ); ?>"
			data-ccel-badge-ending="<?php echo esc_attr( $ending_at ?? '' ); ?>"
			data-ccel-badge-end="<?php echo esc_attr( $end ?? '' ); ?>"
		<?php endif; ?>>
			<?php foreach ( $timed ? [ 'live', 'ending' ] : [ $state ] as $key ) : ?>
				<?php if ( '' !== trim( $labels[ $key ] ) ) : ?>
					<span class="ccel-badge ccel-badge--<?php echo esc_attr( $key ); ?>" data-ccel-badge-state="<?php echo esc_attr( $key ); ?>"
						<?php echo $key === $state ? '' : 'hidden'; ?>><?php echo esc_html( $labels[ $key ] ); ?></span>
				<?php endif; ?>
			<?php endforeach; ?>
		</span>
		<?php
	}

	private function ticket_counts( $product ): array {
		if ( $product->is_type( 'lottery' ) ) {
			$total = is_callable( [ $product, 'get_max_tickets' ] )
				? (int) $product->get_max_tickets()
				: (int) $product->get_meta( '_max_tickets' );
			$count = is_callable( [ $product, 'get_lottery_participants_count' ] )
				? $product->get_lottery_participants_count()
				: $product->get_meta( '_lottery_participants_count' );
			$sold = empty( $count ) ? 0 : filter_var( $count, FILTER_VALIDATE_INT, [ 'options' => [ 'min_range' => 0 ] ] );

			if ( false !== $sold && $total > 0 && $sold <= $total ) {
				return [ $total, $total - $sold ];
			}

			return [ 0, null ];
		}

		$total = (int) $product->get_meta( '_ccel_ticket_total' );
		$stock = filter_var( $product->get_stock_quantity(), FILTER_VALIDATE_INT, [ 'options' => [ 'min_range' => 0 ] ] );
		$remaining = $product->managing_stock() && ! $product->backorders_allowed() && false !== $stock ? $stock : null;

		return [ $total, $remaining ];
	}

	private function draw_timestamp( string $value ): ?int {
		$value = trim( $value );
		foreach ( [ 'Y-m-d H:i:s', 'Y-m-d H:i' ] as $format ) {
			$date = \DateTimeImmutable::createFromFormat( '!' . $format, $value, wp_timezone() );
			if ( $date && $date->format( $format ) === $value ) {
				return $date->getTimestamp();
			}
		}

		return null;
	}

	private function render_draw( $product, array $settings, string $override ): void {
		if ( 'yes' !== ( $settings['show_draw'] ?? '' ) ) {
			return;
		}

		$timestamp = $this->draw_timestamp( $override );
		if ( null === $timestamp && $product->is_type( 'lottery' ) ) {
			$timestamp = $this->draw_timestamp( (string) $product->get_meta( '_lottery_dates_to' ) );
		}
		$date_text = null !== $timestamp
			? wp_date( get_option( 'date_format' ) . ', ' . get_option( 'time_format' ), $timestamp )
			: (string) $product->get_meta( '_ccel_draw_label' );
		if ( '' === $date_text ) {
			return;
		}
		$prefix = trim( $settings['draw_prefix'] ?? 'Draw' );
		$countdown = null !== $timestamp && 'countdown' === ( $settings['draw_display'] ?? 'date' );
		$units = [ __( 'Days', 'competition-carousel' ), __( 'Hours', 'competition-carousel' ), __( 'Minutes', 'competition-carousel' ), __( 'Seconds', 'competition-carousel' ) ];
		?>
		<div class="ccel-draw-display"<?php if ( $countdown ) : ?> data-ccel-deadline="<?php echo esc_attr( $timestamp ); ?>"<?php endif; ?>>
			<span class="ccel-draw">
				<?php echo '' === $prefix ? '' : esc_html( $prefix . ':' ); ?>
				<?php if ( null !== $timestamp ) : ?>
					<time datetime="<?php echo esc_attr( wp_date( DATE_ATOM, $timestamp ) ); ?>"><?php echo esc_html( $date_text ); ?></time>
				<?php else : ?>
					<?php echo esc_html( $date_text ); ?>
				<?php endif; ?>
			</span>
			<?php if ( $countdown ) : ?>
				<div class="ccel-countdown" aria-hidden="true" hidden>
					<?php if ( '' !== $prefix ) : ?><span class="ccel-countdown-label"><?php echo esc_html( $prefix ); ?></span><?php endif; ?>
					<?php foreach ( $units as $unit ) : ?>
						<span class="ccel-countdown-unit">
							<span class="ccel-digits"></span>
							<span><?php echo esc_html( $unit ); ?></span>
						</span>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	private function render_slide( $product, array $settings, int $index, int $count, string $override ): void {
		$title_tag = in_array( $settings['heading_tag'], [ 'h1', 'h2', 'h3' ], true ) ? $settings['heading_tag'] : 'h2';
		$description = $product->get_short_description();
		[ $total, $remaining ] = $this->ticket_counts( $product );
		$show_progress = 'yes' === ( $settings['show_progress'] ?? '' ) && null !== $remaining && $total > 0 && $remaining <= $total;
		$sold_out = 0 === $remaining || ( ! $product->is_type( 'lottery' ) && ! $product->is_in_stock() );
		$unavailable = $sold_out || ! $product->is_in_stock();
		$closed = $product->is_type( 'lottery' ) && is_callable( [ $product, 'is_closed' ] ) && $product->is_closed();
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
				<?php $this->render_badge( $product, $settings, $sold_out, $closed, $override ); ?>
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
						<?php echo esc_html( ( $unavailable || $closed ) ? 'View competition' : ( $price ? $button_text : ( 'Enter for' === $button_text ? 'Enter competition' : $button_text ) ) ); ?>
						<?php if ( ! $unavailable && ! $closed && $price ) : ?><span class="ccel-price"><?php echo wp_kses_post( $price ); ?></span><?php endif; ?>
					</a>
					<?php $this->render_draw( $product, $settings, $override ); ?>
				</div>
			</div>
		</article>
		<?php
	}
}
