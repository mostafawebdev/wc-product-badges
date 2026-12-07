<?php
/**
 * The rules screen, the rule form and the tester.
 *
 * The tester is the part worth having: it runs the shop's own evaluation for a
 * product and prints every rule's verdict, so "why does this product have no
 * badge" is a question with an answer.
 */

defined( 'ABSPATH' ) || exit;

final class Pbadge_Admin {

	const SLUG = 'product-badges';

	/**
	 * @return void
	 */
	public static function boot() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_pbadge_save_rule', array( __CLASS__, 'handle_save' ) );
		add_action( 'admin_post_pbadge_delete_rule', array( __CLASS__, 'handle_delete' ) );
		add_action( 'admin_post_pbadge_toggle_rule', array( __CLASS__, 'handle_toggle' ) );
		add_action( 'admin_post_pbadge_save_settings', array( __CLASS__, 'handle_settings' ) );
	}

	/**
	 * @return void
	 */
	public static function menu() {
		add_submenu_page(
			'woocommerce',
			__( 'Product badges', 'product-badges' ),
			__( 'Product badges', 'product-badges' ),
			'manage_woocommerce',
			self::SLUG,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * @param string $hook Current page.
	 * @return void
	 */
	public static function assets( $hook ) {
		if ( false === strpos( (string) $hook, self::SLUG ) ) {
			return;
		}

		wp_enqueue_style( 'pbadge-admin', plugins_url( 'assets/admin.css', PBADGE_FILE ), array(), PBADGE_VERSION );
		wp_enqueue_style( 'pbadge', plugins_url( 'assets/badges.css', PBADGE_FILE ), array(), PBADGE_VERSION );
	}

	/**
	 * @param array $args Query arguments.
	 * @return string
	 */
	public static function url( array $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => self::SLUG ), $args ), admin_url( 'admin.php' ) );
	}

	/**
	 * @param string $action admin-post action.
	 * @return string
	 */
	public static function form_url( $action ) {
		return add_query_arg( 'action', $action, admin_url( 'admin-post.php' ) );
	}

	/**
	 * @return void
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to manage badges.', 'product-badges' ) );
		}

		$view = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : 'rules';

		if ( 'edit' === $view || 'new' === $view ) {
			$id   = isset( $_GET['rule'] ) ? sanitize_key( wp_unslash( $_GET['rule'] ) ) : '';
			$rule = '' !== $id ? Pbadge_Rules::get( $id ) : null;
			self::view( 'rule-form', array( 'rule' => $rule, 'id' => $id ) );
			return;
		}

		if ( 'tester' === $view ) {
			$product_id = isset( $_GET['product'] ) ? absint( wp_unslash( $_GET['product'] ) ) : 0;
			self::view( 'tester', array( 'product_id' => $product_id ) );
			return;
		}

		self::view(
			'rules',
			array(
				'rules'    => Pbadge_Rules::rules(),
				'settings' => Pbadge_Rules::settings(),
			)
		);
	}

	/**
	 * @param string $name Template.
	 * @param array  $data Variables.
	 * @return void
	 */
	private static function view( $name, array $data = array() ) {
		$path = PBADGE_DIR . 'views/' . $name . '.php';
		if ( ! is_readable( $path ) ) {
			return;
		}

		// phpcs:ignore WordPress.PHP.DontExtract.extract_extract -- template scope.
		extract( $data, EXTR_SKIP );
		include $path;
	}

	/**
	 * @param string $action Action name.
	 * @return string
	 */
	public static function nonce( $action ) {
		return wp_nonce_field( $action, '_pbadge_nonce', true, false );
	}

	/**
	 * @return void
	 */
	public static function handle_save() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to manage badges.', 'product-badges' ), 403 );
		}

		check_admin_referer( 'pbadge_save_rule', '_pbadge_nonce' );

		$id   = isset( $_POST['rule_id'] ) ? sanitize_key( wp_unslash( $_POST['rule_id'] ) ) : '';
		$rule = Pbadge_Rules::save( wp_unslash( $_POST ), $id );

		wp_safe_redirect( self::url( array( 'saved' => $rule['id'] ) ) );
		exit;
	}

	/**
	 * @return void
	 */
	public static function handle_delete() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to manage badges.', 'product-badges' ), 403 );
		}

		check_admin_referer( 'pbadge_delete_rule', '_pbadge_nonce' );

		$id = isset( $_POST['rule_id'] ) ? sanitize_key( wp_unslash( $_POST['rule_id'] ) ) : '';
		Pbadge_Rules::delete( $id );

		wp_safe_redirect( self::url( array( 'deleted' => 1 ) ) );
		exit;
	}

	/**
	 * @return void
	 */
	public static function handle_toggle() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to manage badges.', 'product-badges' ), 403 );
		}

		check_admin_referer( 'pbadge_toggle_rule', '_pbadge_nonce' );

		$id      = isset( $_POST['rule_id'] ) ? sanitize_key( wp_unslash( $_POST['rule_id'] ) ) : '';
		$enabled = ! empty( $_POST['enabled'] );
		Pbadge_Rules::set_enabled( $id, $enabled );

		wp_safe_redirect( self::url() );
		exit;
	}

	/**
	 * @return void
	 */
	public static function handle_settings() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to manage badges.', 'product-badges' ), 403 );
		}

		check_admin_referer( 'pbadge_save_settings', '_pbadge_nonce' );

		$settings                    = Pbadge_Rules::settings();
		$settings['max_per_product'] = max( 1, min( 5, (int) ( $_POST['max_per_product'] ?? 2 ) ) );
		update_option( Pbadge_Rules::OPTION, $settings, false );

		wp_safe_redirect( self::url() );
		exit;
	}
}
