<?php
/**
 * The rules, and the one function that decides whether a product gets a badge.
 *
 * A rule is a label, a look, a placement and a set of conditions that all have
 * to hold. Keeping the decision in one pure-ish function is what makes the rule
 * tester possible: the tester calls the same code the shop page calls.
 */

defined( 'ABSPATH' ) || exit;

final class Pbadge_Rules {

	const OPTION = 'pbadge_rules';

	/**
	 * The badge types the admin offers, and the condition each one uses.
	 *
	 * @return array<string,array>
	 */
	public static function types() {
		return array(
			'new'        => array(
				'label'  => __( 'New arrival', 'product-badges' ),
				'hint'   => __( 'Published within the last N days.', 'product-badges' ),
				'fields' => array( 'days' ),
			),
			'low_stock'  => array(
				'label'  => __( 'Low stock', 'product-badges' ),
				'hint'   => __( 'Stock at or below a threshold. Products without stock management never match.', 'product-badges' ),
				'fields' => array( 'stock_max' ),
			),
			'bestseller' => array(
				'label'  => __( 'Bestseller', 'product-badges' ),
				'hint'   => __( 'Total sales at or above a threshold.', 'product-badges' ),
				'fields' => array( 'sales_min' ),
			),
			'custom'     => array(
				'label'  => __( 'Custom', 'product-badges' ),
				'hint'   => __( 'A label you write, matched by the conditions below.', 'product-badges' ),
				'fields' => array(),
			),
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	public static function defaults() {
		return array(
			'max_per_product' => 2,
			'rules'           => array(),
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	public static function settings() {
		$stored = get_option( self::OPTION, array() );
		$stored = is_array( $stored ) ? $stored : array();
		$stored = wp_parse_args( $stored, self::defaults() );

		$stored['max_per_product'] = max( 1, min( 5, (int) $stored['max_per_product'] ) );
		$stored['rules']           = is_array( $stored['rules'] ) ? $stored['rules'] : array();

		return $stored;
	}

	/**
	 * @return array<int,array>
	 */
	public static function rules() {
		$settings = self::settings();
		$rules    = array_values( $settings['rules'] );

		usort(
			$rules,
			function ( $a, $b ) {
				return (int) $a['priority'] <=> (int) $b['priority'];
			}
		);

		return $rules;
	}

	/**
	 * @param string $id Rule ID.
	 * @return array|null
	 */
	public static function get( $id ) {
		$settings = self::settings();
		return isset( $settings['rules'][ $id ] ) ? $settings['rules'][ $id ] : null;
	}

	/**
	 * A rule's shape, with defaults filled in.
	 *
	 * @param array $input Raw input.
	 * @param string $id   Existing ID when editing.
	 * @return array
	 */
	public static function sanitize( array $input, $id = '' ) {
		$types = self::types();
		$type  = isset( $input['type'] ) && isset( $types[ $input['type'] ] ) ? $input['type'] : 'new';

		$conditions = array();
		if ( isset( $input['days'] ) ) {
			$conditions['days'] = max( 1, min( 365, (int) $input['days'] ) );
		}
		if ( isset( $input['stock_max'] ) ) {
			$conditions['stock_max'] = max( 0, (int) $input['stock_max'] );
		}
		if ( isset( $input['sales_min'] ) ) {
			$conditions['sales_min'] = max( 0, (int) $input['sales_min'] );
		}

		$conditions['categories'] = array_values( array_filter( array_map( 'absint', (array) ( $input['categories'] ?? array() ) ) ) );
		$conditions['tags']       = array_values( array_filter( array_map( 'absint', (array) ( $input['tags'] ?? array() ) ) ) );

		if ( isset( $input['price_min'] ) && '' !== $input['price_min'] ) {
			$conditions['price_min'] = (float) $input['price_min'];
		}
		if ( isset( $input['price_max'] ) && '' !== $input['price_max'] ) {
			$conditions['price_max'] = (float) $input['price_max'];
		}
		if ( isset( $input['on_sale'] ) && '' !== $input['on_sale'] ) {
			$conditions['on_sale'] = 'yes' === $input['on_sale'];
		}

		// Resolve the enumerated fields before checking them: the fallback has to be
		// the value that gets stored, not only the value that gets tested. The
		// shorthand version of this read an unset key twice and stored null.
		$placement = isset( $input['placement'] ) ? (string) $input['placement'] : 'both';
		$placement = in_array( $placement, array( 'loop', 'single', 'both' ), true ) ? $placement : 'both';

		$position = isset( $input['position'] ) ? (string) $input['position'] : 'before_title';
		$position = in_array( $position, array( 'before_title', 'after_title' ), true ) ? $position : 'before_title';

		$style = isset( $input['style'] ) ? (string) $input['style'] : 'custom';
		$style = in_array( $style, array( 'new', 'sale', 'low', 'dark', 'custom' ), true ) ? $style : 'custom';

		return array(
			'id'         => '' !== $id ? $id : 'rule_' . substr( md5( wp_json_encode( $input ) . microtime() ), 0, 8 ),
			'label'      => sanitize_text_field( (string) ( $input['label'] ?? '' ) ),
			'type'       => $type,
			'enabled'    => ! empty( $input['enabled'] ),
			'placement'  => $placement,
			'position'   => $position,
			'priority'   => max( 1, min( 99, (int) ( $input['priority'] ?? 10 ) ) ),
			'style'      => $style,
			'conditions' => $conditions,
		);
	}

	/**
	 * Save (insert or replace) a rule.
	 *
	 * @param array  $input Raw input.
	 * @param string $id    Existing ID when editing.
	 * @return array The stored rule.
	 */
	public static function save( array $input, $id = '' ) {
		$settings = self::settings();
		$rule     = self::sanitize( $input, $id );

		$settings['rules'][ $rule['id'] ] = $rule;
		update_option( self::OPTION, $settings, false );

		return $rule;
	}

	/**
	 * @param string $id Rule ID.
	 * @return bool
	 */
	public static function delete( $id ) {
		$settings = self::settings();
		if ( ! isset( $settings['rules'][ $id ] ) ) {
			return false;
		}

		unset( $settings['rules'][ $id ] );
		update_option( self::OPTION, $settings, false );

		return true;
	}

	/**
	 * @param string $id Rule ID.
	 * @param bool   $enabled Enabled state.
	 * @return void
	 */
	public static function set_enabled( $id, $enabled ) {
		$settings = self::settings();
		if ( ! isset( $settings['rules'][ $id ] ) ) {
			return;
		}

		$settings['rules'][ $id ]['enabled'] = (bool) $enabled;
		update_option( self::OPTION, $settings, false );
	}

	/**
	 * Does this rule apply to this product, and why?
	 *
	 * The reason string is what the rule tester shows. It is built here so the
	 * tester and the shop page cannot disagree about why a badge appeared.
	 *
	 * @param array      $rule    Rule.
	 * @param WC_Product $product Product.
	 * @return array{matches:bool,reason:string}
	 */
	public static function evaluate( array $rule, $product ) {
		if ( empty( $rule['enabled'] ) ) {
			return array( 'matches' => false, 'reason' => __( 'The rule is switched off.', 'product-badges' ) );
		}

		if ( ! $product instanceof WC_Product ) {
			return array( 'matches' => false, 'reason' => __( 'No product to test.', 'product-badges' ) );
		}

		$conditions = isset( $rule['conditions'] ) ? $rule['conditions'] : array();

		// Type-specific condition first: it is the one the rule is named after.
		switch ( $rule['type'] ) {
			case 'new':
				$days    = isset( $conditions['days'] ) ? (int) $conditions['days'] : 30;
				$created = $product->get_date_created();
				if ( ! $created ) {
					return array( 'matches' => false, 'reason' => __( 'The product has no creation date.', 'product-badges' ) );
				}
				$age = ( time() - $created->getTimestamp() ) / DAY_IN_SECONDS;
				if ( $age > $days ) {
					return array(
						'matches' => false,
						/* translators: 1: age in days, 2: allowed days. */
						'reason'  => sprintf( __( 'Published %1$d days ago, older than %2$d.', 'product-badges' ), (int) $age, $days ),
					);
				}
				break;

			case 'low_stock':
				if ( ! $product->managing_stock() ) {
					return array( 'matches' => false, 'reason' => __( 'Stock is not managed for this product.', 'product-badges' ) );
				}
				$threshold = isset( $conditions['stock_max'] ) ? (int) $conditions['stock_max'] : 5;
				$stock     = (int) $product->get_stock_quantity();
				if ( $stock > $threshold || $stock < 0 ) {
					return array(
						'matches' => false,
						/* translators: 1: stock, 2: threshold. */
						'reason'  => sprintf( __( 'Stock is %1$d, above the threshold of %2$d.', 'product-badges' ), $stock, $threshold ),
					);
				}
				break;

			case 'bestseller':
				$minimum = isset( $conditions['sales_min'] ) ? (int) $conditions['sales_min'] : 50;
				$sales   = (int) $product->get_total_sales();
				if ( $sales < $minimum ) {
					return array(
						'matches' => false,
						/* translators: 1: sales, 2: minimum. */
						'reason'  => sprintf( __( '%1$d sales, below the threshold of %2$d.', 'product-badges' ), $sales, $minimum ),
					);
				}
				break;
		}

		// Conditions that apply to every type.
		if ( ! empty( $conditions['categories'] ) ) {
			$ids = $product->get_category_ids();
			if ( ! array_intersect( $conditions['categories'], $ids ) ) {
				return array( 'matches' => false, 'reason' => __( 'Not in any of the selected categories.', 'product-badges' ) );
			}
		}

		if ( ! empty( $conditions['tags'] ) ) {
			$ids = $product->get_tag_ids();
			if ( ! array_intersect( $conditions['tags'], $ids ) ) {
				return array( 'matches' => false, 'reason' => __( 'Not in any of the selected tags.', 'product-badges' ) );
			}
		}

		if ( isset( $conditions['price_min'] ) && (float) $product->get_price() < (float) $conditions['price_min'] ) {
			return array( 'matches' => false, 'reason' => __( 'Cheaper than the rule allows.', 'product-badges' ) );
		}

		if ( isset( $conditions['price_max'] ) && (float) $product->get_price() > (float) $conditions['price_max'] ) {
			return array( 'matches' => false, 'reason' => __( 'More expensive than the rule allows.', 'product-badges' ) );
		}

		if ( isset( $conditions['on_sale'] ) && $product->is_on_sale() !== (bool) $conditions['on_sale'] ) {
			return array(
				'matches' => false,
				'reason'  => $conditions['on_sale']
					? __( 'Not on sale.', 'product-badges' )
					: __( 'On sale, and the rule only matches full-price products.', 'product-badges' ),
			);
		}

		return array( 'matches' => true, 'reason' => self::describe( $rule, $product ) );
	}

	/**
	 * The badges a product should show in a context.
	 *
	 * @param WC_Product $product Product.
	 * @param string     $context "loop" or "single".
	 * @return array<int,array{label:string,style:string,rule:string,position:string}>
	 */
	public static function badges_for( $product, $context = 'loop' ) {
		$settings = self::settings();
		$badges   = array();

		foreach ( self::rules() as $rule ) {
			if ( 'both' !== $rule['placement'] && $context !== $rule['placement'] ) {
				continue;
			}

			$result = self::evaluate( $rule, $product );
			if ( ! $result['matches'] ) {
				continue;
			}

			$badges[] = array(
				'label'    => self::label( $rule, $product ),
				'style'    => $rule['style'],
				'rule'     => $rule['id'],
				'position' => $rule['position'],
			);

			if ( count( $badges ) >= $settings['max_per_product'] ) {
				break;
			}
		}

		return $badges;
	}

	/**
	 * The text on the badge. Stock and sale rules can interpolate.
	 *
	 * @param array      $rule    Rule.
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public static function label( array $rule, $product ) {
		$label = (string) $rule['label'];

		// A product can carry its own badge text, which is the "custom" case that
		// does not need a rule per product.
		$own = (string) $product->get_meta( '_pbadge_text' );
		if ( '' !== $own ) {
			$label = $own;
		}

		if ( '' === $label ) {
			$types = self::types();
			$label = isset( $types[ $rule['type'] ] ) ? $types[ $rule['type'] ]['label'] : __( 'Badge', 'product-badges' );
		}

		$replacements = array(
			'{stock}' => (string) (int) $product->get_stock_quantity(),
			'{sales}' => (string) (int) $product->get_total_sales(),
			'{price}' => wp_strip_all_tags( wc_price( $product->get_price() ) ),
		);

		return strtr( $label, $replacements );
	}

	/**
	 * A human sentence for the tester.
	 *
	 * @param array      $rule    Rule.
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public static function describe( array $rule, $product ) {
		$conditions = isset( $rule['conditions'] ) ? $rule['conditions'] : array();

		switch ( $rule['type'] ) {
			case 'new':
				$created = $product->get_date_created();
				$age     = $created ? (int) ( ( time() - $created->getTimestamp() ) / DAY_IN_SECONDS ) : 0;
				/* translators: %d: days. */
				return sprintf( __( 'Published %d days ago.', 'product-badges' ), $age );

			case 'low_stock':
				/* translators: 1: stock, 2: threshold. */
				return sprintf( __( '%1$d in stock, threshold %2$d.', 'product-badges' ), (int) $product->get_stock_quantity(), (int) ( $conditions['stock_max'] ?? 5 ) );

			case 'bestseller':
				/* translators: 1: sales, 2: threshold. */
				return sprintf( __( '%1$d sales, threshold %2$d.', 'product-badges' ), (int) $product->get_total_sales(), (int) ( $conditions['sales_min'] ?? 50 ) );

			default:
				return __( 'Every condition matched.', 'product-badges' );
		}
	}
}
