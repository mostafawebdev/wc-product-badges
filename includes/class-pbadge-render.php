<?php
/**
 * Where badges appear and what they look like.
 *
 * The hooks are WooCommerce's own, so a badge lands where a theme expects a sale
 * flash to be, and a theme that removes those hooks removes the badges with them
 * instead of leaving them stranded in the markup.
 */

defined( 'ABSPATH' ) || exit;

final class Pbadge_Render {

	/**
	 * @return void
	 */
	public static function boot() {
		// Shop loop: 8 is just before the title, 8 on the after-title hook is
		// directly under it.
		add_action( 'woocommerce_before_shop_loop_item_title', array( __CLASS__, 'loop_before_title' ), 8 );
		add_action( 'woocommerce_after_shop_loop_item_title', array( __CLASS__, 'loop_after_title' ), 8 );

		// Single product: the summary opens at 5 with the title, 10 is the price.
		add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'single_before_title' ), 3 );
		add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'single_after_title' ), 6 );

		add_shortcode( 'pbadge_badges', array( __CLASS__, 'shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'styles' ) );
	}

	/**
	 * @return void
	 */
	public static function styles() {
		wp_enqueue_style( 'pbadge', plugins_url( 'assets/badges.css', PBADGE_FILE ), array(), PBADGE_VERSION );
	}

	/**
	 * @return void
	 */
	public static function loop_before_title() {
		self::output( 'loop', 'before_title' );
	}

	/**
	 * @return void
	 */
	public static function loop_after_title() {
		self::output( 'loop', 'after_title' );
	}

	/**
	 * @return void
	 */
	public static function single_before_title() {
		self::output( 'single', 'before_title' );
	}

	/**
	 * @return void
	 */
	public static function single_after_title() {
		self::output( 'single', 'after_title' );
	}

	/**
	 * @param string $context  "loop" or "single".
	 * @param string $position "before_title" or "after_title".
	 * @return void
	 */
	public static function output( $context, $position ) {
		global $product;

		if ( ! $product instanceof WC_Product ) {
			return;
		}

		$html = self::html( $product, $context, $position );
		if ( '' !== $html ) {
			echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in html().
		}
	}

	/**
	 * @param WC_Product $product  Product.
	 * @param string     $context  "loop" or "single".
	 * @param string     $position "before_title", "after_title" or "any".
	 * @return string
	 */
	public static function html( $product, $context = 'loop', $position = 'any' ) {
		$badges = Pbadge_Rules::badges_for( $product, $context );
		if ( empty( $badges ) ) {
			return '';
		}

		$shown = array();
		foreach ( $badges as $badge ) {
			if ( 'any' !== $position && $badge['position'] !== $position ) {
				continue;
			}
			$shown[] = $badge;
		}

		if ( empty( $shown ) ) {
			return '';
		}

		$html = sprintf( '<span class="pbadge-list pbadge-list--%s">', esc_attr( $context ) );
		foreach ( $shown as $badge ) {
			$html .= sprintf(
				'<span class="pbadge pbadge--%1$s" data-pbadge-rule="%2$s">%3$s</span>',
				esc_attr( $badge['style'] ),
				esc_attr( $badge['rule'] ),
				esc_html( $badge['label'] )
			);
		}
		$html .= '</span>';

		return $html;
	}

	/**
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'      => 0,
				'context' => 'single',
			),
			$atts,
			'pbadge_badges'
		);

		$product = wc_get_product( (int) $atts['id'] );
		if ( ! $product ) {
			return '';
		}

		return self::html( $product, 'single' === $atts['context'] ? 'single' : 'loop', 'any' );
	}
}
