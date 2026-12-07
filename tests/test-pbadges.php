<?php
/**
 * Runs inside a real WordPress + WooCommerce install:
 *
 *     wp eval-file tests/test-pbadges.php
 *
 * @package Product_Badges
 */

defined( 'ABSPATH' ) || exit;

$GLOBALS['pb_checks'] = 0;
$GLOBALS['pb_failed'] = 0;

/**
 * @param string $label  What is being checked.
 * @param bool   $result Outcome.
 * @param string $detail Shown on failure.
 * @return void
 */
function pb_check( $label, $result, $detail = '' ) {
	$GLOBALS['pb_checks']++;
	if ( $result ) {
		return;
	}

	$GLOBALS['pb_failed']++;
	echo "FAIL  {$label}" . ( '' !== $detail ? "  ({$detail})" : '' ) . "\n";
}

/**
 * @param string $label  What is being checked.
 * @param mixed  $actual Value produced.
 * @param mixed  $expect Expected value.
 * @return void
 */
function pb_same( $label, $actual, $expect ) {
	pb_check(
		$label,
		$actual === $expect,
		'got ' . var_export( $actual, true ) . ', expected ' . var_export( $expect, true )
	);
}

/**
 * @param array $args Product arguments.
 * @return WC_Product_Simple
 */
function pb_product( array $args = array() ) {
	$product = new WC_Product_Simple();
	$product->set_name( $args['name'] ?? 'Demo product' );
	$product->set_status( 'publish' );
	$product->set_regular_price( (string) ( $args['price'] ?? 20 ) );
	$product->set_price( (string) ( $args['price'] ?? 20 ) );

	if ( isset( $args['stock'] ) ) {
		$product->set_manage_stock( true );
		$product->set_stock_quantity( $args['stock'] );
	}

	if ( isset( $args['sales'] ) ) {
		$product->set_total_sales( $args['sales'] );
	}

	if ( isset( $args['sale_price'] ) ) {
		$product->set_sale_price( (string) $args['sale_price'] );
	}

	if ( isset( $args['age_days'] ) ) {
		$product->set_date_created( time() - ( (int) $args['age_days'] * DAY_IN_SECONDS ) );
	}

	if ( ! empty( $args['category'] ) ) {
		$product->set_category_ids( array( $args['category'] ) );
	}

	$product->save();

	return $product;
}

// A clean slate: no rules, no leftovers from an earlier run.
delete_option( Pbadge_Rules::OPTION );

$category = wp_insert_term( 'Field notes', 'product_cat' );
$category_id = is_wp_error( $category ) ? 0 : (int) $category['term_id'];

$fresh   = pb_product( array( 'name' => 'Fresh product', 'age_days' => 2, 'stock' => 40 ) );
$old     = pb_product( array( 'name' => 'Older product', 'age_days' => 120, 'stock' => 40 ) );
$low     = pb_product( array( 'name' => 'Almost gone', 'stock' => 3 ) );
$unmanaged = pb_product( array( 'name' => 'Always available' ) );
$popular = pb_product( array( 'name' => 'Popular product', 'sales' => 120 ) );
$sale    = pb_product( array( 'name' => 'Discounted', 'price' => 40, 'sale_price' => 25 ) );
$categorised = pb_product( array( 'name' => 'Categorised', 'age_days' => 2, 'category' => $category_id ) );
$pricey  = pb_product( array( 'name' => 'Expensive', 'price' => 900 ) );

/* -------------------------------------------------------------------------
 * New arrivals
 * ---------------------------------------------------------------------- */

$new_rule = Pbadge_Rules::save(
	array(
		'label'     => 'Just landed',
		'type'      => 'new',
		'days'      => 30,
		'enabled'   => '1',
		'placement' => 'both',
		'position'  => 'before_title',
		'priority'  => 10,
		'style'     => 'new',
	)
);

pb_check( 'a new product matches a new-arrival rule', Pbadge_Rules::evaluate( $new_rule, $fresh )['matches'] );
pb_check( 'an old product does not', ! Pbadge_Rules::evaluate( $new_rule, $old )['matches'] );
pb_check( 'the reason says why', false !== strpos( Pbadge_Rules::evaluate( $new_rule, $old )['reason'], 'older than' ), Pbadge_Rules::evaluate( $new_rule, $old )['reason'] );

/* -------------------------------------------------------------------------
 * Low stock
 * ---------------------------------------------------------------------- */

$low_rule = Pbadge_Rules::save(
	array(
		'label'     => 'Only {stock} left',
		'type'      => 'low_stock',
		'stock_max' => 5,
		'enabled'   => '1',
		'priority'  => 20,
		'style'     => 'low',
	)
);

pb_check( 'a low-stock product matches', Pbadge_Rules::evaluate( $low_rule, $low )['matches'] );
pb_check( 'plenty of stock does not match', ! Pbadge_Rules::evaluate( $low_rule, $fresh )['matches'] );
pb_check( 'a product without stock management does not match', ! Pbadge_Rules::evaluate( $low_rule, $unmanaged )['matches'] );
pb_same( 'the stock placeholder is filled in', Pbadge_Rules::label( $low_rule, $low ), 'Only 3 left' );

/* -------------------------------------------------------------------------
 * Bestsellers, sales, categories, price
 * ---------------------------------------------------------------------- */

$best_rule = Pbadge_Rules::save(
	array(
		'label'    => 'Bestseller',
		'type'     => 'bestseller',
		'sales_min' => 100,
		'enabled'  => '1',
		'priority' => 30,
		'style'    => 'dark',
	)
);
pb_check( 'a bestseller matches', Pbadge_Rules::evaluate( $best_rule, $popular )['matches'] );
pb_check( 'a quiet product does not', ! Pbadge_Rules::evaluate( $best_rule, $fresh )['matches'] );

$sale_rule = Pbadge_Rules::save(
	array(
		'label'     => 'On sale',
		'type'      => 'custom',
		'enabled'   => '1',
		'priority'  => 40,
		'style'     => 'sale',
		'on_sale'   => 'yes',
	)
);
pb_check( 'the on-sale condition matches a discounted product', Pbadge_Rules::evaluate( $sale_rule, $sale )['matches'] );
pb_check( 'and rejects a full-price one', ! Pbadge_Rules::evaluate( $sale_rule, $fresh )['matches'] );

$category_rule = Pbadge_Rules::save(
	array(
		'label'      => 'Field notes',
		'type'       => 'custom',
		'enabled'    => '1',
		'priority'   => 50,
		'categories' => array( $category_id ),
	)
);
pb_check( 'a category condition matches its category', Pbadge_Rules::evaluate( $category_rule, $categorised )['matches'] );
pb_check( 'and rejects another category', ! Pbadge_Rules::evaluate( $category_rule, $fresh )['matches'] );

$price_rule = Pbadge_Rules::save(
	array(
		'label'     => 'Under 100',
		'type'      => 'custom',
		'enabled'   => '1',
		'priority'  => 60,
		'price_max' => 100,
	)
);
pb_check( 'a price ceiling matches a cheap product', Pbadge_Rules::evaluate( $price_rule, $fresh )['matches'] );
pb_check( 'and rejects an expensive one', ! Pbadge_Rules::evaluate( $price_rule, $pricey )['matches'] );

/* -------------------------------------------------------------------------
 * Disabled rules, ordering and the limit
 * ---------------------------------------------------------------------- */

$disabled = Pbadge_Rules::save(
	array(
		'label'   => 'Never shown',
		'type'    => 'custom',
		'enabled' => '',
	)
);
pb_check( 'a disabled rule never matches', ! Pbadge_Rules::evaluate( $disabled, $fresh )['matches'] );
pb_check( 'and says so', false !== strpos( Pbadge_Rules::evaluate( $disabled, $fresh )['reason'], 'switched off' ) );

Pbadge_Rules::delete( $disabled['id'] );
Pbadge_Rules::delete( $price_rule['id'] );
Pbadge_Rules::delete( $category_rule['id'] );
Pbadge_Rules::delete( $sale_rule['id'] );
Pbadge_Rules::delete( $best_rule['id'] );
Pbadge_Rules::delete( $low_rule['id'] );
Pbadge_Rules::delete( $new_rule['id'] );

$late = Pbadge_Rules::save( array( 'label' => 'Second', 'type' => 'custom', 'enabled' => '1', 'priority' => 50, 'style' => 'dark' ) );
$early = Pbadge_Rules::save( array( 'label' => 'First', 'type' => 'custom', 'enabled' => '1', 'priority' => 5, 'style' => 'new' ) );
$third = Pbadge_Rules::save( array( 'label' => 'Third', 'type' => 'custom', 'enabled' => '1', 'priority' => 90, 'style' => 'low' ) );

$badges = Pbadge_Rules::badges_for( $fresh, 'loop' );
pb_same( 'badges are capped by the display setting', count( $badges ), 2 );
pb_same( 'the lowest priority number wins', $badges[0]['label'], 'First' );
pb_same( 'and the next one follows', $badges[1]['label'], 'Second' );

$settings                    = Pbadge_Rules::settings();
$settings['max_per_product'] = 3;
update_option( Pbadge_Rules::OPTION, $settings, false );
pb_same( 'raising the limit shows more badges', count( Pbadge_Rules::badges_for( $fresh, 'loop' ) ), 3 );

$settings['max_per_product'] = 99;
update_option( Pbadge_Rules::OPTION, $settings, false );
pb_same( 'the limit is clamped to five', Pbadge_Rules::settings()['max_per_product'], 5 );

/* -------------------------------------------------------------------------
 * Placement
 * ---------------------------------------------------------------------- */

Pbadge_Rules::delete( $late['id'] );
Pbadge_Rules::delete( $early['id'] );
Pbadge_Rules::delete( $third['id'] );

$loop_only = Pbadge_Rules::save(
	array(
		'label'     => 'Shop only',
		'type'      => 'custom',
		'enabled'   => '1',
		'placement' => 'loop',
		'position'  => 'before_title',
		'style'     => 'new',
	)
);

pb_same( 'a loop-only rule renders in the loop', count( Pbadge_Rules::badges_for( $fresh, 'loop' ) ), 1 );
pb_same( 'and not on the product page', count( Pbadge_Rules::badges_for( $fresh, 'single' ) ), 0 );
pb_same( 'a position filter excludes the other position', Pbadge_Render::html( $fresh, 'loop', 'after_title' ), '' );

/* -------------------------------------------------------------------------
 * Markup
 * ---------------------------------------------------------------------- */

$html = Pbadge_Render::html( $fresh, 'loop', 'before_title' );
pb_check( 'the badge has its class', false !== strpos( $html, 'class="pbadge pbadge--new"' ), $html );
pb_check( 'the badge names the rule that made it', false !== strpos( $html, 'data-pbadge-rule="' . $loop_only['id'] . '"' ), $html );
pb_check( 'the badge is wrapped in a list', false !== strpos( $html, 'pbadge-list--loop' ), $html );

$nasty = Pbadge_Rules::save(
	array(
		'label'   => 'Café & "co" <b>now</b>',
		'type'    => 'custom',
		'enabled' => '1',
		'style'   => 'custom',
	)
);
$nasty_html = Pbadge_Render::html( $fresh, 'loop', 'any' );
pb_same( 'tags are stripped from a label on save', $nasty['label'], 'Café & "co" now' );
pb_check( 'a label is escaped on output', false !== strpos( $nasty_html, 'Café &amp; &quot;co&quot; now' ), $nasty_html );
pb_check( 'no raw markup reaches the page', false === strpos( $nasty_html, '<b>' ), $nasty_html );

$fresh->update_meta_data( '_pbadge_text', 'Staff pick' );
$fresh->save();
pb_check( 'a product can override the badge text', false !== strpos( Pbadge_Render::html( $fresh, 'loop', 'any' ), 'Staff pick' ) );
Pbadge_Rules::delete( $nasty['id'] );

/* -------------------------------------------------------------------------
 * Hooks and the shortcode
 * ---------------------------------------------------------------------- */

pb_same( 'the shop loop hook is registered', has_action( 'woocommerce_before_shop_loop_item_title', array( 'Pbadge_Render', 'loop_before_title' ) ), 8 );
pb_same( 'the product page hook is registered', has_action( 'woocommerce_single_product_summary', array( 'Pbadge_Render', 'single_before_title' ) ), 3 );

$shortcode = do_shortcode( '[pbadge_badges id="' . $fresh->get_id() . '" context="loop"]' );
pb_check( 'the shortcode renders badges', false !== strpos( $shortcode, 'pbadge-list--loop' ), $shortcode );
pb_same( 'the shortcode with an unknown product renders nothing', do_shortcode( '[pbadge_badges id="999999"]' ), '' );

/* -------------------------------------------------------------------------
 * Cleanup
 * ---------------------------------------------------------------------- */

foreach ( array( $fresh, $old, $low, $unmanaged, $popular, $sale, $categorised, $pricey ) as $product ) {
	$product->delete( true );
}
if ( $category_id ) {
	wp_delete_term( $category_id, 'product_cat' );
}
delete_option( Pbadge_Rules::OPTION );

$summary = sprintf( '%d checks, %d failed', $GLOBALS['pb_checks'], $GLOBALS['pb_failed'] );
echo $summary . "\n";

if ( $GLOBALS['pb_failed'] > 0 && class_exists( 'WP_CLI' ) ) {
	WP_CLI::halt( 1 );
}
