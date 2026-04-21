<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * OA_Ajax — Handles AJAX requests for the analytics dashboard.
 */
class OA_Ajax {

	public function __construct() {
		add_action( 'wp_ajax_oa_fetch_analytics', array( $this, 'fetch_analytics' ) );
		add_action( 'wp_ajax_oa_export_csv', array( $this, 'export_csv' ) );
	}

	/**
	 * AJAX: Fetch analytics data for the dashboard.
	 */
	public function fetch_analytics() {
		check_ajax_referer( 'oa_dashboard_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized access.', 'order-analytics' ) ), 403 );
		}

		$date_from = isset( $_POST['date_from'] ) ? sanitize_text_field( $_POST['date_from'] ) : '';
		$date_to   = isset( $_POST['date_to'] ) ? sanitize_text_field( $_POST['date_to'] ) : '';

		if ( ! $this->validate_date( $date_from ) || ! $this->validate_date( $date_to ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid date format. Use Y-m-d.', 'order-analytics' ) ), 400 );
		}

		if ( strtotime( $date_from ) > strtotime( $date_to ) ) {
			wp_send_json_error( array( 'message' => __( 'Start date must be before end date.', 'order-analytics' ) ), 400 );
		}

		$analytics = OA_Analytics::get_analytics( $date_from, $date_to );

		$analytics['currency'] = array(
			'symbol'   => html_entity_decode( get_woocommerce_currency_symbol() ),
			'code'     => get_woocommerce_currency(),
			'position' => get_option( 'woocommerce_currency_pos', 'left' ),
		);

		wp_send_json_success( $analytics );
	}

	/**
	 * AJAX: Export filtered orders as CSV download.
	 */
	public function export_csv() {
		if ( ! isset( $_GET['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( $_GET['nonce'] ), 'oa_dashboard_nonce' ) ) {
			wp_die( __( 'Security check failed.', 'order-analytics' ), 403 );
		}

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( __( 'Unauthorized access.', 'order-analytics' ), 403 );
		}

		$date_from = isset( $_GET['date_from'] ) ? sanitize_text_field( $_GET['date_from'] ) : '';
		$date_to   = isset( $_GET['date_to'] ) ? sanitize_text_field( $_GET['date_to'] ) : '';

		if ( ! $this->validate_date( $date_from ) || ! $this->validate_date( $date_to ) ) {
			wp_die( __( 'Invalid date parameters.', 'order-analytics' ), 400 );
		}

		$orders          = OA_Analytics::get_orders_by_date( $date_from, $date_to );
		$table           = OA_Analytics::get_orders_table_data( $orders );
		$kpis            = OA_Analytics::get_kpi_stats( $orders );
		$revenue_stats   = OA_Analytics::get_revenue_stats( $orders );
		$shipping_stats  = OA_Analytics::get_shipping_stats( $orders );
		$coupon_usage    = OA_Analytics::get_coupon_usage( $orders );
		$currency_symbol = html_entity_decode( get_woocommerce_currency_symbol() );

		$filename = sprintf( 'Order_Analytics_%s_to_%s.csv', $date_from, $date_to );

		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		header( 'Pragma: no-cache' );
		header( 'Expires: 0' );

		$output = fopen( 'php://output', 'w' );

		// BOM for Excel UTF-8
		fprintf( $output, chr( 0xEF ) . chr( 0xBB ) . chr( 0xBF ) );

		// Report Title
		fputcsv( $output, array( '' ) );
		fputcsv( $output, array( '', '', '', 'ORDER ANALYTICS REPORT' ) );
		fputcsv( $output, array( '' ) );

		// Summary KPIs
		fputcsv( $output, array( '', 'REPORT SUMMARY' ) );
		fputcsv( $output, array( '' ) );
		fputcsv( $output, array( '', 'Date Range', '', $date_from . ' to ' . $date_to ) );
		fputcsv( $output, array( '', 'Total Orders', '', $kpis['total_orders'] ) );
		fputcsv( $output, array( '', 'Total Revenue', '', $kpis['total_revenue'] ) );
		fputcsv( $output, array( '', 'Average Order Value', '', $kpis['avg_order_value'] ) );
		fputcsv( $output, array( '', 'Total Items Sold', '', $kpis['total_items'] ) );
		fputcsv( $output, array( '' ) );

		// Revenue Breakdown
		fputcsv( $output, array( '', 'REVENUE BREAKDOWN' ) );
		fputcsv( $output, array( '' ) );
		fputcsv( $output, array( '', 'Gross Revenue (Subtotals)', '', $revenue_stats['gross_revenue'] ) );
		fputcsv( $output, array( '', 'Total Collected', '', $revenue_stats['total_collected'] ) );
		fputcsv( $output, array( '', 'Total Refunds', '', $revenue_stats['total_refunds'] ) );
		fputcsv( $output, array( '', 'Net Revenue', '', $revenue_stats['net_revenue'] ) );
		fputcsv( $output, array( '', 'Total Tax', '', $revenue_stats['total_tax'] ) );
		fputcsv( $output, array( '', 'Total Discounts', '', $revenue_stats['total_discount'] ) );
		fputcsv( $output, array( '', 'Total Shipping', '', $shipping_stats['total_shipping'] ) );

		// Net Profit
		$net_profit = $revenue_stats['net_revenue'] - $shipping_stats['total_shipping'] - $coupon_usage['total_discount'];
		fputcsv( $output, array( '', 'Net Profit', '', round( $net_profit, 2 ) ) );
		fputcsv( $output, array( '', '  (Net Revenue - Shipping - Coupons)' ) );
		fputcsv( $output, array( '' ) );
		fputcsv( $output, array( '' ) );

		// Order Detail Headers
		fputcsv( $output, array( '', 'ORDER DETAILS' ) );
		fputcsv( $output, array( '' ) );

		fputcsv( $output, array(
			'#',
			'Order ID',
			'Date',
			'Status',
			'Customer Name',
			'Email Address',
			'Phone Number',
			'Products Ordered',
			'Items Count',
			'Subtotal (' . $currency_symbol . ')',
			'Shipping (' . $currency_symbol . ')',
			'Discount (' . $currency_symbol . ')',
			'Order Total (' . $currency_symbol . ')',
			'Payment Method',
			'Coupons Used',
			'Order Origin',
		) );

		// Data rows — raw numbers for Excel/Sheets calculation
		$sl             = 1;
		$sum_items      = 0;
		$sum_subtotal   = 0;
		$sum_shipping   = 0;
		$sum_discount   = 0;
		$sum_total      = 0;

		foreach ( $table as $row ) {
			$sum_items    += (int) $row['items_count'];
			$sum_subtotal += (float) $row['subtotal'];
			$sum_shipping += (float) $row['shipping'];
			$sum_discount += (float) $row['discount'];
			$sum_total    += (float) $row['total'];

			fputcsv( $output, array(
				$sl++,
				'#' . $row['order_id'],
				$row['date'],
				isset( $row['status'] ) ? $row['status'] : '',
				$row['customer'],
				$row['email'],
				$row['phone'],
				$row['products'],
				$row['items_count'],
				$row['subtotal'],
				$row['shipping'],
				$row['discount'],
				$row['total'],
				$row['payment_method'],
				$row['coupons'],
				$row['origin'],
			) );
		}

		// Totals Footer
		fputcsv( $output, array( '' ) );
		fputcsv( $output, array(
			'',
			'',
			'',
			'',
			'',
			'',
			'',
			'TOTALS',
			$sum_items,
			round( $sum_subtotal, 2 ),
			round( $sum_shipping, 2 ),
			round( $sum_discount, 2 ),
			round( $sum_total, 2 ),
			'',
			'',
			'',
		) );
		fputcsv( $output, array( '' ) );
		fputcsv( $output, array( '', 'Generated on: ' . date( 'Y-m-d H:i:s' ) . '  |  Order Analytics for WooCommerce' ) );

		fclose( $output );
		exit;
	}

	/**
	 * Validate Y-m-d date format.
	 */
	private function validate_date( $date ) {
		if ( empty( $date ) ) {
			return false;
		}
		$d = DateTime::createFromFormat( 'Y-m-d', $date );
		return $d && $d->format( 'Y-m-d' ) === $date;
	}
}
