<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class OA_Core {

	public function __construct() {
		// Bulk Action - Standard
		add_filter( 'bulk_actions-edit-shop_order', array( $this, 'register_bulk_action' ) );
		// Bulk Action - HPOS
		add_filter( 'bulk_actions-woocommerce_page_wc-orders', array( $this, 'register_bulk_action' ) );

		add_filter( 'handle_bulk_actions-edit-shop_order', array( $this, 'handle_bulk_action' ), 10, 3 );
		add_filter( 'handle_bulk_actions-woocommerce_page_wc-orders', array( $this, 'handle_bulk_action' ), 10, 3 );

		// Single Order Action
		add_filter( 'woocommerce_admin_order_actions', array( $this, 'register_single_action' ), 10, 2 );
		add_action( 'admin_action_oa_download_summary', array( $this, 'handle_single_action' ) );

		// Print Summary
		add_action( 'admin_post_oa_print_summary', array( $this, 'render_summary_page' ) );

		// Settings Menu
		add_action( 'admin_menu', array( $this, 'register_settings_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );

		// Admin Assets
		add_action( 'admin_head', array( $this, 'admin_assets' ) );
		add_action( 'admin_footer', array( $this, 'admin_footer_scripts' ) );
	}

	public function register_settings_menu() {
		add_submenu_page(
			OA_Dashboard::get_menu_slug(),
			__( 'CSV Settings', 'order-analytics' ),
			__( 'CSV Settings', 'order-analytics' ),
			'manage_options',
			'oa-settings',
			array( $this, 'render_settings_page' )
		);
	}

	public function register_settings() {
		register_setting( 'oa_settings_group', 'oa_visible_columns', array( 'default' => array() ) );
	}

	public function admin_assets() {
		?>
		<style>
			.wc-action-button-oa_download_summary::after {
				font-family: Dashicons !important;
				content: "\f495" !important;
			}
		</style>
		<?php
	}

	public function render_settings_page() {
		?>
		<div class="wrap oa-dashboard-wrap">
			<div class="oa-dash-header">
				<div class="oa-dash-header-content">
					<div class="oa-dash-header-left">
						<h1 class="oa-dash-title">
							<span class="oa-dash-icon">⚙️</span>
							<?php esc_html_e( 'CSV Settings', 'order-analytics' ); ?>
						</h1>
						<p class="oa-dash-subtitle"><?php esc_html_e( 'Customize your export layout with ease.', 'order-analytics' ); ?></p>
					</div>
					<div class="oa-dash-header-right">
						<span class="oa-version-badge">v<?php echo esc_html( OA_VERSION ); ?></span>
					</div>
				</div>
			</div>

			<div class="oa-settings-content">
				<form method="post" action="options.php">
					<?php settings_fields( 'oa_settings_group' ); ?>
					<?php do_settings_sections( 'oa_settings_group' ); ?>

					<div class="oa-settings-card">
						<h2 class="oa-section-title"><?php esc_html_e( 'Visible Columns', 'order-analytics' ); ?></h2>

						<div class="oa-grid">
							<?php
							$options = get_option( 'oa_visible_columns' );
							if ( ! $options ) {
								$options = array( 'sl', 'order_id', 'payment', 'name', 'mobile', 'address', 'product', 'sku', 'total', 'shipping', 'order_total', 'origin', 'remark' );
							}

							$columns = array(
								'sl'          => 'Sl. No',
								'order_id'    => 'Order ID',
								'payment'     => 'Payment Method',
								'name'        => 'Name',
								'mobile'      => 'Mobile',
								'address'     => 'Address',
								'product'     => 'Product Name',
								'sku'         => 'Product SKU',
								'total'       => 'Total Books',
								'shipping'    => 'Shipping Charge',
								'order_total' => 'Order Total',
								'origin'      => 'Order Origin',
								'remark'      => 'Remark',
							);

							foreach ( $columns as $key => $label ) {
								$checked = in_array( $key, $options, true ) ? 'checked="checked"' : '';
								?>
								<div class="oa-option-card">
									<span class="oa-label"><?php echo esc_html( $label ); ?></span>
									<label class="oa-toggle">
										<input type="checkbox" name="oa_visible_columns[]" value="<?php echo esc_attr( $key ); ?>" <?php echo $checked; ?>>
										<span class="oa-slider"></span>
									</label>
								</div>
								<?php
							}
							?>
						</div>

						<div class="oa-submit-wrap">
							<?php submit_button( __( 'Save Changes', 'order-analytics' ), 'primary', 'submit', false ); ?>
						</div>
					</div>
				</form>
			</div>
		</div>
		<?php
	}

	public function admin_footer_scripts() {
		$screen = get_current_screen();
		if ( $screen && ( $screen->id === 'edit-shop_order' || $screen->id === 'woocommerce_page_wc-orders' ) ) {
			?>
			<script>
			jQuery(document).ready(function($) {
				$('.wc-action-button-oa_download_summary').attr('target', '_blank');

				$('#doaction, #doaction2').on('click', function(e) {
					var selectId = $(this).attr('id') === 'doaction' ? '#bulk-action-selector-top' : '#bulk-action-selector-bottom';
					var action = $(selectId).val();

					if(action === 'oa_download_summary') {
						$(this).closest('form').attr('target', '_blank');
						var form = $(this).closest('form');
						setTimeout(function(){ form.attr('target', ''); }, 1000);
					} else {
						$(this).closest('form').attr('target', '');
					}
				});
			});
			</script>
			<?php
		}
	}

	public function register_bulk_action( $bulk_actions ) {
		$bulk_actions['oa_download_summary'] = __( 'Order Summary (CSV)', 'order-analytics' );
		return $bulk_actions;
	}

	public function handle_bulk_action( $redirect_to, $action, $post_ids ) {
		if ( $action !== 'oa_download_summary' ) {
			return $redirect_to;
		}

		$order_ids = array_map( 'intval', $post_ids );

		$url = add_query_arg(
			array(
				'action' => 'oa_print_summary',
				'orders' => implode( ',', $order_ids ),
			),
			admin_url( 'admin-post.php' )
		);

		return $url;
	}

	public function register_single_action( $actions, $order ) {
		if ( in_array( $order->get_status(), OA_Analytics::get_allowed_statuses(), true ) ) {
			$actions['oa_download_summary'] = array(
				'url'    => wp_nonce_url( admin_url( 'admin-post.php?action=oa_print_summary&orders=' . $order->get_id() ), 'oa_download_single' ),
				'name'   => __( 'Order Summary', 'order-analytics' ),
				'action' => 'oa_download_summary',
				'title'  => __( 'Order Summary', 'order-analytics' ),
				'target' => '_blank',
			);
		}
		return $actions;
	}

	public function handle_single_action() {
		if ( ! isset( $_GET['order_id'] ) ) {
			return;
		}
		$url = add_query_arg(
			array(
				'action' => 'oa_print_summary',
				'orders' => intval( $_GET['order_id'] ),
			),
			admin_url( 'admin-post.php' )
		);
		wp_redirect( $url );
		exit;
	}

	public function render_summary_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( 'Unauthorized' );
		}

		$orders_param = isset( $_GET['orders'] ) ? $_GET['orders'] : '';
		$order_ids    = array_filter( array_map( 'intval', explode( ',', $orders_param ) ) );

		if ( empty( $order_ids ) ) {
			wp_die( 'No orders selected.' );
		}

		$data = OA_Order_Processor::get_orders_data( $order_ids );

		include OA_PATH . 'templates/summary-view.php';
		exit;
	}
}
