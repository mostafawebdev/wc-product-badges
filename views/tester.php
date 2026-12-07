<?php
/**
 * The rule tester.
 *
 * @package Product_Badges
 * @var int $product_id Product being tested, 0 for none.
 */

defined( 'ABSPATH' ) || exit;

$product = $product_id ? wc_get_product( $product_id ) : null;
$rules   = Pbadge_Rules::rules();
?>
<div class="wrap pbadge">
	<h1><?php esc_html_e( 'Rule tester', 'product-badges' ); ?></h1>
	<p class="pbadge-intro"><?php esc_html_e( 'Every rule is evaluated against one product, in priority order, with the reason it did or did not match. This runs the same code the shop page runs.', 'product-badges' ); ?></p>

	<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="pbadge-tester">
		<input type="hidden" name="page" value="<?php echo esc_attr( Pbadge_Admin::SLUG ); ?>" />
		<input type="hidden" name="view" value="tester" />
		<label for="pbadge-product"><?php esc_html_e( 'Product ID', 'product-badges' ); ?></label>
		<input id="pbadge-product" name="product" type="number" min="1" value="<?php echo esc_attr( $product_id ? (string) $product_id : '' ); ?>" class="small-text" />
		<?php submit_button( __( 'Test', 'product-badges' ), 'secondary', 'submit', false ); ?>
	</form>

	<?php if ( $product_id && ! $product ) : ?>
		<div class="notice notice-error"><p><?php esc_html_e( 'No product with that ID.', 'product-badges' ); ?></p></div>
	<?php endif; ?>

	<?php if ( $product ) : ?>
		<h2><?php echo esc_html( $product->get_name() ); ?> <span class="pbadge-muted">#<?php echo esc_html( (string) $product->get_id() ); ?></span></h2>

		<table class="wp-list-table widefat fixed striped pbadge-table">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Rule', 'product-badges' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Priority', 'product-badges' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Verdict', 'product-badges' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Why', 'product-badges' ); ?></th>
				</tr>
			</thead>
			<tbody>
			<?php foreach ( $rules as $rule ) : ?>
				<?php $result = Pbadge_Rules::evaluate( $rule, $product ); ?>
				<tr>
					<td><?php echo esc_html( '' !== $rule['label'] ? $rule['label'] : $rule['type'] ); ?> <span class="pbadge-muted"><code><?php echo esc_html( $rule['id'] ); ?></code></span></td>
					<td><?php echo esc_html( (string) $rule['priority'] ); ?></td>
					<td>
						<?php if ( $result['matches'] ) : ?>
							<span class="pbadge-verdict pbadge-verdict--yes"><?php esc_html_e( 'Matches', 'product-badges' ); ?></span>
						<?php else : ?>
							<span class="pbadge-verdict pbadge-verdict--no"><?php esc_html_e( 'No', 'product-badges' ); ?></span>
						<?php endif; ?>
					</td>
					<td><?php echo esc_html( $result['reason'] ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>

		<h2><?php esc_html_e( 'What the shop shows', 'product-badges' ); ?></h2>
		<div class="pbadge-preview">
			<div class="pbadge-preview__product">
				<span class="pbadge-preview__title"><?php echo esc_html( $product->get_name() ); ?></span>
				<?php echo Pbadge_Render::html( $product, 'single', 'any' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in html(). ?>
				<span class="pbadge-preview__price"><?php echo wp_kses_post( $product->get_price_html() ); ?></span>
			</div>
		</div>
	<?php endif; ?>
</div>
