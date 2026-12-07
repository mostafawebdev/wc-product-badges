<?php
/**
 * The rules screen.
 *
 * @package Product_Badges
 * @var array $rules    Rules, ordered by priority.
 * @var array $settings Settings.
 */

defined( 'ABSPATH' ) || exit;

$types = Pbadge_Rules::types();
?>
<div class="wrap pbadge">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Product badges', 'product-badges' ); ?></h1>
	<a href="<?php echo esc_url( Pbadge_Admin::url( array( 'view' => 'new' ) ) ); ?>" class="page-title-action"><?php esc_html_e( 'Add rule', 'product-badges' ); ?></a>
	<a href="<?php echo esc_url( Pbadge_Admin::url( array( 'view' => 'tester' ) ) ); ?>" class="page-title-action"><?php esc_html_e( 'Rule tester', 'product-badges' ); ?></a>
	<hr class="wp-header-end" />

	<?php if ( isset( $_GET['saved'] ) ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Rule saved.', 'product-badges' ); ?></p></div>
	<?php endif; ?>
	<?php if ( isset( $_GET['deleted'] ) ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Rule removed.', 'product-badges' ); ?></p></div>
	<?php endif; ?>

	<p class="pbadge-intro">
		<?php esc_html_e( 'Rules are checked in priority order on every product, in the shop loop and on the product page. The first rules that match win, up to the limit below.', 'product-badges' ); ?>
	</p>

	<?php if ( empty( $rules ) ) : ?>
		<p class="pbadge-empty"><?php esc_html_e( 'No rules yet. A rule is a label plus the conditions that earn it: published this month, three left in stock, sold more than fifty times.', 'product-badges' ); ?></p>
	<?php else : ?>
		<table class="wp-list-table widefat fixed striped pbadge-table">
			<thead>
				<tr>
					<th scope="col" class="pbadge-col-status"><?php esc_html_e( 'On', 'product-badges' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Label', 'product-badges' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Type', 'product-badges' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Where', 'product-badges' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Priority', 'product-badges' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Conditions', 'product-badges' ); ?></th>
					<th scope="col" class="pbadge-col-actions"><?php esc_html_e( 'Actions', 'product-badges' ); ?></th>
				</tr>
			</thead>
			<tbody>
			<?php foreach ( $rules as $rule ) : ?>
				<?php $conditions = isset( $rule['conditions'] ) ? $rule['conditions'] : array(); ?>
				<tr>
					<td>
						<form method="post" action="<?php echo esc_url( Pbadge_Admin::form_url( 'pbadge_toggle_rule' ) ); ?>">
							<?php echo Pbadge_Admin::nonce( 'pbadge_toggle_rule' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<input type="hidden" name="rule_id" value="<?php echo esc_attr( $rule['id'] ); ?>" />
							<input type="hidden" name="enabled" value="<?php echo $rule['enabled'] ? '0' : '1'; ?>" />
							<button type="submit" class="pbadge-switch <?php echo $rule['enabled'] ? 'is-on' : ''; ?>" aria-label="<?php esc_attr_e( 'Toggle rule', 'product-badges' ); ?>">
								<span></span>
							</button>
						</form>
					</td>
					<td>
						<strong><?php echo esc_html( '' !== $rule['label'] ? $rule['label'] : __( '(no label)', 'product-badges' ) ); ?></strong>
						<div class="pbadge-muted"><code><?php echo esc_html( $rule['id'] ); ?></code> · <?php echo esc_html( $rule['style'] ); ?></div>
					</td>
					<td><?php echo esc_html( isset( $types[ $rule['type'] ] ) ? $types[ $rule['type'] ]['label'] : $rule['type'] ); ?></td>
					<td>
						<?php
						$where = array(
							'loop'   => __( 'Shop', 'product-badges' ),
							'single' => __( 'Product page', 'product-badges' ),
							'both'   => __( 'Both', 'product-badges' ),
						);
						echo esc_html( $where[ $rule['placement'] ] );
						echo '<div class="pbadge-muted">' . esc_html( 'after_title' === $rule['position'] ? __( 'under the title', 'product-badges' ) : __( 'above the title', 'product-badges' ) ) . '</div>';
						?>
					</td>
					<td><?php echo esc_html( (string) $rule['priority'] ); ?></td>
					<td>
						<?php
						$parts = array();
						if ( isset( $conditions['days'] ) ) {
							/* translators: %d: days. */
							$parts[] = sprintf( __( 'newer than %d days', 'product-badges' ), $conditions['days'] );
						}
						if ( isset( $conditions['stock_max'] ) ) {
							/* translators: %d: units. */
							$parts[] = sprintf( __( 'stock at or below %d', 'product-badges' ), $conditions['stock_max'] );
						}
						if ( isset( $conditions['sales_min'] ) ) {
							/* translators: %d: sales. */
							$parts[] = sprintf( __( 'at least %d sales', 'product-badges' ), $conditions['sales_min'] );
						}
						if ( ! empty( $conditions['categories'] ) ) {
							$names = array();
							foreach ( $conditions['categories'] as $term_id ) {
								$term = get_term( $term_id, 'product_cat' );
								if ( $term && ! is_wp_error( $term ) ) {
									$names[] = $term->name;
								}
							}
							$parts[] = sprintf( /* translators: %s: categories. */ __( 'in %s', 'product-badges' ), implode( ', ', $names ) );
						}
						if ( isset( $conditions['on_sale'] ) ) {
							$parts[] = $conditions['on_sale'] ? __( 'on sale', 'product-badges' ) : __( 'full price', 'product-badges' );
						}
						echo esc_html( empty( $parts ) ? __( 'any product', 'product-badges' ) : implode( ', ', $parts ) );
						?>
					</td>
					<td class="pbadge-col-actions">
						<a class="button button-small" href="<?php echo esc_url( Pbadge_Admin::url( array( 'view' => 'edit', 'rule' => $rule['id'] ) ) ); ?>"><?php esc_html_e( 'Edit', 'product-badges' ); ?></a>
						<form method="post" action="<?php echo esc_url( Pbadge_Admin::form_url( 'pbadge_delete_rule' ) ); ?>" class="pbadge-inline" onsubmit="return confirm('<?php echo esc_js( __( 'Delete this rule?', 'product-badges' ) ); ?>');">
							<?php echo Pbadge_Admin::nonce( 'pbadge_delete_rule' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<input type="hidden" name="rule_id" value="<?php echo esc_attr( $rule['id'] ); ?>" />
							<button type="submit" class="button button-small pbadge-danger"><?php esc_html_e( 'Delete', 'product-badges' ); ?></button>
						</form>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>

	<h2><?php esc_html_e( 'Display', 'product-badges' ); ?></h2>
	<form method="post" action="<?php echo esc_url( Pbadge_Admin::form_url( 'pbadge_save_settings' ) ); ?>">
		<?php echo Pbadge_Admin::nonce( 'pbadge_save_settings' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<label for="pbadge-max"><?php esc_html_e( 'Most badges on one product:', 'product-badges' ); ?></label>
		<input id="pbadge-max" name="max_per_product" type="number" min="1" max="5" value="<?php echo esc_attr( (string) $settings['max_per_product'] ); ?>" class="small-text" />
		<?php submit_button( __( 'Save', 'product-badges' ), 'secondary', 'submit', false ); ?>
	</form>
</div>
