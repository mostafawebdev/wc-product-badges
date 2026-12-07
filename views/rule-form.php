<?php
/**
 * Add or edit a rule.
 *
 * @package Product_Badges
 * @var array|null $rule Stored rule, null for a new one.
 * @var string     $id   Rule ID when editing.
 */

defined( 'ABSPATH' ) || exit;

$rule = wp_parse_args(
	is_array( $rule ) ? $rule : array(),
	array(
		'id'         => '',
		'label'      => '',
		'type'       => 'new',
		'enabled'    => true,
		'placement'  => 'both',
		'position'   => 'before_title',
		'priority'   => 10,
		'style'      => 'new',
		'conditions' => array(),
	)
);

$conditions = wp_parse_args(
	$rule['conditions'],
	array(
		'days'       => 30,
		'stock_max'  => 5,
		'sales_min'  => 50,
		'categories' => array(),
		'tags'       => array(),
		'on_sale'    => '',
	)
);

$types      = Pbadge_Rules::types();
$categories = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) );
$tags       = get_terms( array( 'taxonomy' => 'product_tag', 'hide_empty' => false ) );
?>
<div class="wrap pbadge">
	<h1><?php echo '' === $id ? esc_html__( 'Add badge rule', 'product-badges' ) : esc_html__( 'Edit badge rule', 'product-badges' ); ?></h1>

	<form method="post" action="<?php echo esc_url( Pbadge_Admin::form_url( 'pbadge_save_rule' ) ); ?>" class="pbadge-form">
		<?php echo Pbadge_Admin::nonce( 'pbadge_save_rule' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<input type="hidden" name="rule_id" value="<?php echo esc_attr( $rule['id'] ); ?>" />

		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="pbadge-label"><?php esc_html_e( 'Label', 'product-badges' ); ?></label></th>
				<td>
					<input name="label" id="pbadge-label" type="text" class="regular-text" value="<?php echo esc_attr( $rule['label'] ); ?>" placeholder="<?php esc_attr_e( 'Only 3 left', 'product-badges' ); ?>" />
					<p class="description"><?php esc_html_e( 'Placeholders: {stock}, {sales}, {price}. Leave empty to use the type name.', 'product-badges' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="pbadge-type"><?php esc_html_e( 'Type', 'product-badges' ); ?></label></th>
				<td>
					<select name="type" id="pbadge-type">
						<?php foreach ( $types as $key => $type ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $rule['type'], $key ); ?>><?php echo esc_html( $type['label'] ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description"><?php esc_html_e( 'The type decides which condition below is used. The rest of the conditions apply to every type.', 'product-badges' ); ?></p>
				</td>
			</tr>
			<tr data-pbadge-for="new">
				<th scope="row"><label for="pbadge-days"><?php esc_html_e( 'New for', 'product-badges' ); ?></label></th>
				<td><input name="days" id="pbadge-days" type="number" min="1" max="365" value="<?php echo esc_attr( (string) $conditions['days'] ); ?>" class="small-text" /> <?php esc_html_e( 'days after publishing', 'product-badges' ); ?></td>
			</tr>
			<tr data-pbadge-for="low_stock">
				<th scope="row"><label for="pbadge-stock"><?php esc_html_e( 'Low stock at', 'product-badges' ); ?></label></th>
				<td><input name="stock_max" id="pbadge-stock" type="number" min="0" value="<?php echo esc_attr( (string) $conditions['stock_max'] ); ?>" class="small-text" /> <?php esc_html_e( 'units or fewer', 'product-badges' ); ?></td>
			</tr>
			<tr data-pbadge-for="bestseller">
				<th scope="row"><label for="pbadge-sales"><?php esc_html_e( 'Bestseller at', 'product-badges' ); ?></label></th>
				<td><input name="sales_min" id="pbadge-sales" type="number" min="0" value="<?php echo esc_attr( (string) $conditions['sales_min'] ); ?>" class="small-text" /> <?php esc_html_e( 'total sales or more', 'product-badges' ); ?></td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Also require', 'product-badges' ); ?></th>
				<td>
					<p>
						<label for="pbadge-categories"><?php esc_html_e( 'Categories', 'product-badges' ); ?></label><br />
						<select name="categories[]" id="pbadge-categories" multiple size="4" class="pbadge-multi">
							<?php if ( ! is_wp_error( $categories ) ) : ?>
								<?php foreach ( $categories as $term ) : ?>
									<option value="<?php echo esc_attr( (string) $term->term_id ); ?>" <?php echo in_array( $term->term_id, (array) $conditions['categories'], true ) ? 'selected' : ''; ?>><?php echo esc_html( $term->name ); ?></option>
								<?php endforeach; ?>
							<?php endif; ?>
						</select>
					</p>
					<p>
						<label for="pbadge-tags"><?php esc_html_e( 'Tags', 'product-badges' ); ?></label><br />
						<select name="tags[]" id="pbadge-tags" multiple size="3" class="pbadge-multi">
							<?php if ( ! is_wp_error( $tags ) ) : ?>
								<?php foreach ( $tags as $term ) : ?>
									<option value="<?php echo esc_attr( (string) $term->term_id ); ?>" <?php echo in_array( $term->term_id, (array) $conditions['tags'], true ) ? 'selected' : ''; ?>><?php echo esc_html( $term->name ); ?></option>
								<?php endforeach; ?>
							<?php endif; ?>
						</select>
					</p>
					<p>
						<label for="pbadge-on-sale"><?php esc_html_e( 'Sale state', 'product-badges' ); ?></label>
						<select name="on_sale" id="pbadge-on-sale">
							<option value="" <?php selected( $conditions['on_sale'], '' ); ?>><?php esc_html_e( 'Any', 'product-badges' ); ?></option>
							<option value="yes" <?php selected( $conditions['on_sale'], true ); ?>><?php esc_html_e( 'On sale only', 'product-badges' ); ?></option>
							<option value="no" <?php selected( $conditions['on_sale'], false ); ?>><?php esc_html_e( 'Full price only', 'product-badges' ); ?></option>
						</select>
					</p>
					<p>
						<label><?php esc_html_e( 'Price between', 'product-badges' ); ?>
							<input name="price_min" type="number" step="0.01" min="0" class="small-text" value="<?php echo esc_attr( isset( $conditions['price_min'] ) ? (string) $conditions['price_min'] : '' ); ?>" />
							<?php esc_html_e( 'and', 'product-badges' ); ?>
							<input name="price_max" type="number" step="0.01" min="0" class="small-text" value="<?php echo esc_attr( isset( $conditions['price_max'] ) ? (string) $conditions['price_max'] : '' ); ?>" />
						</label>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Where', 'product-badges' ); ?></th>
				<td>
					<select name="placement">
						<option value="both" <?php selected( $rule['placement'], 'both' ); ?>><?php esc_html_e( 'Shop and product page', 'product-badges' ); ?></option>
						<option value="loop" <?php selected( $rule['placement'], 'loop' ); ?>><?php esc_html_e( 'Shop loop only', 'product-badges' ); ?></option>
						<option value="single" <?php selected( $rule['placement'], 'single' ); ?>><?php esc_html_e( 'Product page only', 'product-badges' ); ?></option>
					</select>
					<select name="position">
						<option value="before_title" <?php selected( $rule['position'], 'before_title' ); ?>><?php esc_html_e( 'Above the title', 'product-badges' ); ?></option>
						<option value="after_title" <?php selected( $rule['position'], 'after_title' ); ?>><?php esc_html_e( 'Under the title', 'product-badges' ); ?></option>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="pbadge-style"><?php esc_html_e( 'Look', 'product-badges' ); ?></label></th>
				<td>
					<select name="style" id="pbadge-style">
						<option value="new" <?php selected( $rule['style'], 'new' ); ?>><?php esc_html_e( 'New (dark)', 'product-badges' ); ?></option>
						<option value="sale" <?php selected( $rule['style'], 'sale' ); ?>><?php esc_html_e( 'Sale (red)', 'product-badges' ); ?></option>
						<option value="low" <?php selected( $rule['style'], 'low' ); ?>><?php esc_html_e( 'Low stock (amber)', 'product-badges' ); ?></option>
						<option value="dark" <?php selected( $rule['style'], 'dark' ); ?>><?php esc_html_e( 'Quiet (grey)', 'product-badges' ); ?></option>
						<option value="custom" <?php selected( $rule['style'], 'custom' ); ?>><?php esc_html_e( 'Outline', 'product-badges' ); ?></option>
					</select>
					<p class="description"><?php esc_html_e( 'Each look is a class on the badge: pbadge--sale, pbadge--low, and so on.', 'product-badges' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="pbadge-priority"><?php esc_html_e( 'Priority', 'product-badges' ); ?></label></th>
				<td>
					<input name="priority" id="pbadge-priority" type="number" min="1" max="99" value="<?php echo esc_attr( (string) $rule['priority'] ); ?>" class="small-text" />
					<p class="description"><?php esc_html_e( 'Lower runs first, which matters when a product earns more badges than the limit allows.', 'product-badges' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Status', 'product-badges' ); ?></th>
				<td><label><input type="checkbox" name="enabled" value="1" <?php checked( $rule['enabled'] ); ?> /> <?php esc_html_e( 'Rule is active', 'product-badges' ); ?></label></td>
			</tr>
		</table>

		<p class="submit">
			<button type="submit" class="button button-primary"><?php echo '' === $id ? esc_html__( 'Create rule', 'product-badges' ) : esc_html__( 'Save rule', 'product-badges' ); ?></button>
			<a class="button" href="<?php echo esc_url( Pbadge_Admin::url() ); ?>"><?php esc_html_e( 'Cancel', 'product-badges' ); ?></a>
		</p>
	</form>
</div>

<script>
( function () {
	var type = document.getElementById( 'pbadge-type' );
	if ( ! type ) {
		return;
	}

	function refresh() {
		document.querySelectorAll( '[data-pbadge-for]' ).forEach( function ( row ) {
			row.style.display = row.getAttribute( 'data-pbadge-for' ) === type.value ? '' : 'none';
		} );
	}

	type.addEventListener( 'change', refresh );
	refresh();
} )();
</script>
