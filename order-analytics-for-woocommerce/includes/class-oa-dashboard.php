<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * OA_Dashboard — Registers the analytics dashboard page and manages assets.
 */
class OA_Dashboard {

	const MENU_SLUG = 'oa-analytics';

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ), 9 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'in_admin_header', array( $this, 'suppress_admin_notices' ) );
	}

	/**
	 * Register top-level menu and dashboard submenu.
	 */
	public function register_menu() {
		add_menu_page(
			__( 'Order Analytics', 'order-analytics' ),
			__( 'Order Analytics', 'order-analytics' ),
			'manage_woocommerce',
			self::MENU_SLUG,
			array( $this, 'render_dashboard' ),
			'dashicons-chart-area',
			56
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Dashboard', 'order-analytics' ),
			__( 'Dashboard', 'order-analytics' ),
			'manage_woocommerce',
			self::MENU_SLUG,
			array( $this, 'render_dashboard' )
		);
	}

	public static function get_menu_slug() {
		return self::MENU_SLUG;
	}

	/**
	 * Suppress all admin notices on the dashboard page.
	 */
	public function suppress_admin_notices() {
		$screen = get_current_screen();
		if ( $screen && ( $screen->id === 'toplevel_page_' . self::MENU_SLUG || $screen->id === 'order-analytics_page_oa-settings' ) ) {
			remove_all_actions( 'admin_notices' );
			remove_all_actions( 'all_admin_notices' );
		}
	}

	/**
	 * Enqueue dashboard-specific CSS and JS.
	 */
	public function enqueue_assets( $hook_suffix ) {
		$is_dashboard = ( $hook_suffix === 'toplevel_page_' . self::MENU_SLUG );
		$is_settings  = ( $hook_suffix === 'order-analytics_page_oa-settings' );

		if ( ! $is_dashboard && ! $is_settings ) {
			return;
		}

		// Google Fonts — shared
		wp_enqueue_style(
			'oa-google-fonts',
			'https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap',
			array(),
			null
		);

		// Dashboard CSS — shared
		wp_enqueue_style(
			'oa-dashboard-css',
			OA_URL . 'assets/css/oa-dashboard.css',
			array(),
			OA_VERSION . '.' . filemtime( OA_PATH . 'assets/css/oa-dashboard.css' )
		);

		if ( ! $is_dashboard ) {
			return;
		}

		// Chart.js
		wp_enqueue_script(
			'chartjs',
			'https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js',
			array(),
			'4.4.4',
			true
		);

		// Dashboard JS
		wp_enqueue_script(
			'oa-dashboard-js',
			OA_URL . 'assets/js/oa-dashboard.js',
			array( 'jquery', 'chartjs' ),
			OA_VERSION . '.' . filemtime( OA_PATH . 'assets/js/oa-dashboard.js' ),
			true
		);

		wp_localize_script( 'oa-dashboard-js', 'oaDashboard', array(
			'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
			'nonce'     => wp_create_nonce( 'oa_dashboard_nonce' ),
			'exportUrl' => admin_url( 'admin-ajax.php?action=oa_export_csv' ),
			'currency'  => array(
				'symbol'   => html_entity_decode( get_woocommerce_currency_symbol() ),
				'code'     => get_woocommerce_currency(),
				'position' => get_option( 'woocommerce_currency_pos', 'left' ),
			),
		) );
	}

	/**
	 * Render the dashboard page.
	 */
	public function render_dashboard() {
		include OA_PATH . 'templates/dashboard-view.php';
	}
}
