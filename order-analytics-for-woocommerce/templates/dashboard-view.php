<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap oa-dashboard-wrap">

	<!-- Dashboard Header -->
	<div class="oa-dash-header">
		<div class="oa-dash-header-content">
			<div class="oa-dash-header-left">
				<h1 class="oa-dash-title">
					<span class="oa-dash-icon">📊</span>
					<?php esc_html_e( 'Order Analytics', 'order-analytics' ); ?>
				</h1>
				<p class="oa-dash-subtitle"><?php esc_html_e( 'Analytics for processing, completed & refunded orders.', 'order-analytics' ); ?></p>
			</div>
			<div class="oa-dash-header-right">
				<span class="oa-version-badge">v<?php echo esc_html( OA_VERSION ); ?></span>
			</div>
		</div>
	</div>

	<!-- Filter Bar -->
	<div class="oa-filter-bar" id="oa-filter-bar">
		<div class="oa-filter-row">
			<!-- Date Inputs -->
			<div class="oa-date-inputs">
				<div class="oa-date-field">
					<label for="oa-date-from"><?php esc_html_e( 'From', 'order-analytics' ); ?></label>
					<input type="date" id="oa-date-from" class="oa-date-input" />
				</div>
				<span class="oa-date-separator">→</span>
				<div class="oa-date-field">
					<label for="oa-date-to"><?php esc_html_e( 'To', 'order-analytics' ); ?></label>
					<input type="date" id="oa-date-to" class="oa-date-input" />
				</div>
			</div>

			<!-- Month / Year Selectors -->
			<div class="oa-month-year-inputs">
				<span class="oa-or-separator"><?php esc_html_e( 'or', 'order-analytics' ); ?></span>
				<div class="oa-date-field">
					<label for="oa-month"><?php esc_html_e( 'Month', 'order-analytics' ); ?></label>
					<select id="oa-month" class="oa-select-input">
						<option value=""><?php esc_html_e( 'Select Month', 'order-analytics' ); ?></option>
						<option value="1"><?php esc_html_e( 'January', 'order-analytics' ); ?></option>
						<option value="2"><?php esc_html_e( 'February', 'order-analytics' ); ?></option>
						<option value="3"><?php esc_html_e( 'March', 'order-analytics' ); ?></option>
						<option value="4"><?php esc_html_e( 'April', 'order-analytics' ); ?></option>
						<option value="5"><?php esc_html_e( 'May', 'order-analytics' ); ?></option>
						<option value="6"><?php esc_html_e( 'June', 'order-analytics' ); ?></option>
						<option value="7"><?php esc_html_e( 'July', 'order-analytics' ); ?></option>
						<option value="8"><?php esc_html_e( 'August', 'order-analytics' ); ?></option>
						<option value="9"><?php esc_html_e( 'September', 'order-analytics' ); ?></option>
						<option value="10"><?php esc_html_e( 'October', 'order-analytics' ); ?></option>
						<option value="11"><?php esc_html_e( 'November', 'order-analytics' ); ?></option>
						<option value="12"><?php esc_html_e( 'December', 'order-analytics' ); ?></option>
					</select>
				</div>
				<div class="oa-date-field">
					<label for="oa-year"><?php esc_html_e( 'Year', 'order-analytics' ); ?></label>
					<select id="oa-year" class="oa-select-input">
						<option value=""><?php esc_html_e( 'Select Year', 'order-analytics' ); ?></option>
						<?php
						$current_year = (int) date( 'Y' );
						for ( $y = $current_year; $y >= $current_year - 5; $y-- ) {
							echo '<option value="' . esc_attr( $y ) . '">' . esc_html( $y ) . '</option>';
						}
						?>
					</select>
				</div>
			</div>

			<!-- Quick Filters -->
			<div class="oa-quick-filters">
				<button type="button" class="oa-pill active" data-range="today"><?php esc_html_e( 'Today', 'order-analytics' ); ?></button>
				<button type="button" class="oa-pill" data-range="7d"><?php esc_html_e( '7 Days', 'order-analytics' ); ?></button>
				<button type="button" class="oa-pill" data-range="30d"><?php esc_html_e( '30 Days', 'order-analytics' ); ?></button>
				<button type="button" class="oa-pill" data-range="90d"><?php esc_html_e( '90 Days', 'order-analytics' ); ?></button>
				<button type="button" class="oa-pill" data-range="year"><?php esc_html_e( 'This Year', 'order-analytics' ); ?></button>
			</div>

			<!-- Actions -->
			<div class="oa-filter-actions">
				<button type="button" id="oa-apply-filter" class="oa-btn-primary">
					<span class="dashicons dashicons-search"></span>
					<?php esc_html_e( 'Apply Filter', 'order-analytics' ); ?>
				</button>
				<button type="button" id="oa-export-csv" class="oa-btn-secondary" disabled>
					<span class="dashicons dashicons-download"></span>
					<?php esc_html_e( 'Export CSV', 'order-analytics' ); ?>
				</button>
			</div>
		</div>
	</div>

	<!-- Loading -->
	<div id="oa-loading" class="oa-loading" style="display:none;">
		<div class="oa-loading-spinner"></div>
		<p><?php esc_html_e( 'Fetching analytics data...', 'order-analytics' ); ?></p>
	</div>

	<!-- Empty State -->
	<div id="oa-empty-state" class="oa-empty-state" style="display:none;">
		<div class="oa-empty-icon">📭</div>
		<h3><?php esc_html_e( 'No Orders Found', 'order-analytics' ); ?></h3>
		<p><?php esc_html_e( 'No eligible orders were found for the selected date range. Try adjusting your filters.', 'order-analytics' ); ?></p>
	</div>

	<!-- Dashboard Content -->
	<div id="oa-dashboard-content" class="oa-dashboard-content" style="display:none;">

		<!-- KPI Cards -->
		<div class="oa-kpi-grid" id="oa-kpi-grid">
			<div class="oa-kpi-card oa-kpi-orders">
				<div class="oa-kpi-icon"><span class="dashicons dashicons-cart"></span></div>
				<div class="oa-kpi-data">
					<span class="oa-kpi-value" id="kpi-total-orders">0</span>
					<span class="oa-kpi-label"><?php esc_html_e( 'Total Orders', 'order-analytics' ); ?></span>
				</div>
			</div>
			<div class="oa-kpi-card oa-kpi-revenue">
				<div class="oa-kpi-icon"><span class="dashicons dashicons-money-alt"></span></div>
				<div class="oa-kpi-data">
					<span class="oa-kpi-value" id="kpi-total-revenue">0</span>
					<span class="oa-kpi-label"><?php esc_html_e( 'Net Revenue', 'order-analytics' ); ?></span>
				</div>
			</div>
			<div class="oa-kpi-card oa-kpi-aov">
				<div class="oa-kpi-icon"><span class="dashicons dashicons-chart-line"></span></div>
				<div class="oa-kpi-data">
					<span class="oa-kpi-value" id="kpi-avg-order">0</span>
					<span class="oa-kpi-label"><?php esc_html_e( 'Avg. Order Value', 'order-analytics' ); ?></span>
				</div>
			</div>
			<div class="oa-kpi-card oa-kpi-items">
				<div class="oa-kpi-icon"><span class="dashicons dashicons-archive"></span></div>
				<div class="oa-kpi-data">
					<span class="oa-kpi-value" id="kpi-total-items">0</span>
					<span class="oa-kpi-label"><?php esc_html_e( 'Items Sold', 'order-analytics' ); ?></span>
				</div>
			</div>
		</div>

		<!-- Charts Row 1: Revenue + COD vs Paid -->
		<div class="oa-charts-grid">
			<div class="oa-card oa-chart-card oa-chart-revenue">
				<h3 class="oa-card-title"><?php esc_html_e( 'Revenue Over Time', 'order-analytics' ); ?></h3>
				<div class="oa-chart-container">
					<canvas id="oa-chart-revenue"></canvas>
				</div>
			</div>
			<div class="oa-card oa-chart-card oa-chart-cod">
				<h3 class="oa-card-title"><?php esc_html_e( 'COD vs Paid Online', 'order-analytics' ); ?></h3>
				<div class="oa-chart-container oa-chart-doughnut-container">
					<canvas id="oa-chart-cod"></canvas>
				</div>
			</div>
		</div>

		<!-- Charts Row 2: Payment Methods + Top Products -->
		<div class="oa-charts-grid">
			<div class="oa-card oa-chart-card">
				<h3 class="oa-card-title"><?php esc_html_e( 'Payment Methods', 'order-analytics' ); ?></h3>
				<div class="oa-chart-container">
					<canvas id="oa-chart-payment"></canvas>
				</div>
			</div>
			<div class="oa-card">
				<div class="oa-card-header">
					<h3 class="oa-card-title"><?php esc_html_e( 'Top Products', 'order-analytics' ); ?></h3>
					<button type="button" class="oa-view-more-btn" id="oa-toggle-products" style="display:none;">
						<?php esc_html_e( 'View More', 'order-analytics' ); ?>
					</button>
				</div>
				<div class="oa-table-scroll">
					<table class="oa-data-table" id="oa-top-products-table">
						<thead>
							<tr>
								<th>#</th>
								<th><?php esc_html_e( 'Product', 'order-analytics' ); ?></th>
								<th><?php esc_html_e( 'SKU', 'order-analytics' ); ?></th>
								<th><?php esc_html_e( 'Qty Sold', 'order-analytics' ); ?></th>
								<th><?php esc_html_e( 'Revenue', 'order-analytics' ); ?></th>
							</tr>
						</thead>
						<tbody></tbody>
					</table>
				</div>
			</div>
		</div>

		<!-- Row 3: Customers + Coupons/Shipping -->
		<div class="oa-charts-grid">
			<div class="oa-card">
				<div class="oa-card-header">
					<h3 class="oa-card-title"><?php esc_html_e( 'Top Customers', 'order-analytics' ); ?></h3>
					<button type="button" class="oa-view-more-btn" id="oa-toggle-customers" style="display:none;">
						<?php esc_html_e( 'View More', 'order-analytics' ); ?>
					</button>
				</div>
				<div class="oa-table-scroll">
					<table class="oa-data-table" id="oa-top-customers-table">
						<thead>
							<tr>
								<th>#</th>
								<th><?php esc_html_e( 'Customer', 'order-analytics' ); ?></th>
								<th><?php esc_html_e( 'Email', 'order-analytics' ); ?></th>
								<th><?php esc_html_e( 'Orders', 'order-analytics' ); ?></th>
								<th><?php esc_html_e( 'Total Spent', 'order-analytics' ); ?></th>
							</tr>
						</thead>
						<tbody></tbody>
					</table>
				</div>
			</div>
			<div class="oa-card">
				<h3 class="oa-card-title"><?php esc_html_e( 'Coupon & Shipping Summary', 'order-analytics' ); ?></h3>
				<div class="oa-summary-grid" id="oa-coupon-shipping-summary">
					<div class="oa-summary-item">
						<span class="oa-summary-label"><?php esc_html_e( 'Total Discounts', 'order-analytics' ); ?></span>
						<span class="oa-summary-value" id="summary-total-discount">—</span>
						<span class="oa-summary-hint"><?php esc_html_e( 'Sum of all coupon discounts applied', 'order-analytics' ); ?></span>
					</div>
					<div class="oa-summary-item">
						<span class="oa-summary-label"><?php esc_html_e( 'Orders with Coupons', 'order-analytics' ); ?></span>
						<span class="oa-summary-value" id="summary-coupon-orders">—</span>
						<span class="oa-summary-hint"><?php esc_html_e( 'Number of orders that used a coupon code', 'order-analytics' ); ?></span>
					</div>
					<div class="oa-summary-item">
						<span class="oa-summary-label"><?php esc_html_e( 'Total Shipping', 'order-analytics' ); ?></span>
						<span class="oa-summary-value" id="summary-total-shipping">—</span>
						<span class="oa-summary-hint"><?php esc_html_e( 'Sum of all shipping charges collected', 'order-analytics' ); ?></span>
					</div>
					<div class="oa-summary-item">
						<span class="oa-summary-label"><?php esc_html_e( 'Gross Revenue', 'order-analytics' ); ?></span>
						<span class="oa-summary-value" id="summary-gross-revenue">—</span>
						<span class="oa-summary-hint"><?php esc_html_e( 'Total Revenue minus shipping charges', 'order-analytics' ); ?></span>
					</div>
					<div class="oa-summary-item">
						<span class="oa-summary-label"><?php esc_html_e( 'Total Refunds', 'order-analytics' ); ?></span>
						<span class="oa-summary-value" id="summary-total-refunds">—</span>
						<span class="oa-summary-hint"><?php esc_html_e( 'Sum of all partial & full refunds issued', 'order-analytics' ); ?></span>
					</div>
					<div class="oa-summary-item">
						<span class="oa-summary-label"><?php esc_html_e( 'Net Revenue', 'order-analytics' ); ?></span>
						<span class="oa-summary-value oa-highlight" id="summary-net-revenue">—</span>
						<span class="oa-summary-hint"><?php esc_html_e( 'Total Revenue minus refunds', 'order-analytics' ); ?></span>
					</div>
					<div class="oa-summary-item oa-summary-net-profit">
						<span class="oa-summary-label"><?php esc_html_e( 'Net Profit', 'order-analytics' ); ?></span>
						<span class="oa-summary-value oa-highlight-profit" id="summary-net-profit">—</span>
						<span class="oa-summary-formula" id="summary-net-profit-formula"></span>
					</div>
				</div>
			</div>
		</div>

		<!-- Row 4: Shipping Methods Breakdown -->
		<div class="oa-charts-grid">
			<div class="oa-card oa-chart-card">
				<h3 class="oa-card-title"><?php esc_html_e( 'Shipping Methods Overview', 'order-analytics' ); ?></h3>
				<div class="oa-chart-container">
					<canvas id="oa-chart-shipping"></canvas>
				</div>
			</div>
			<div class="oa-card">
				<div class="oa-card-header">
					<h3 class="oa-card-title"><?php esc_html_e( 'Shipping Breakdown', 'order-analytics' ); ?></h3>
				</div>
				<div class="oa-table-scroll">
					<table class="oa-data-table" id="oa-shipping-methods-table">
						<thead>
							<tr>
								<th>#</th>
								<th><?php esc_html_e( 'Method', 'order-analytics' ); ?></th>
								<th><?php esc_html_e( 'Orders', 'order-analytics' ); ?></th>
								<th><?php esc_html_e( 'Revenue', 'order-analytics' ); ?></th>
							</tr>
						</thead>
						<tbody></tbody>
					</table>
				</div>
			</div>
		</div>

		<!-- Detailed Orders Table -->
		<div class="oa-card oa-full-width">
			<div class="oa-card-header">
				<h3 class="oa-card-title"><?php esc_html_e( 'All Orders', 'order-analytics' ); ?></h3>
				<span class="oa-order-count" id="oa-order-count"></span>
			</div>
			<div class="oa-table-scroll">
				<table class="oa-data-table oa-orders-table" id="oa-orders-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Order', 'order-analytics' ); ?></th>
							<th><?php esc_html_e( 'Date', 'order-analytics' ); ?></th>
							<th><?php esc_html_e( 'Status', 'order-analytics' ); ?></th>
							<th><?php esc_html_e( 'Customer', 'order-analytics' ); ?></th>
							<th><?php esc_html_e( 'Products', 'order-analytics' ); ?></th>
							<th><?php esc_html_e( 'Items', 'order-analytics' ); ?></th>
							<th><?php esc_html_e( 'Total', 'order-analytics' ); ?></th>
							<th><?php esc_html_e( 'Payment', 'order-analytics' ); ?></th>
						</tr>
					</thead>
					<tbody></tbody>
				</table>
			</div>
		</div>

	</div>

	<!-- CSV Preview Modal -->
	<div id="oa-csv-modal" class="oa-modal-overlay" style="display:none;">
		<div class="oa-modal-container">
			<div class="oa-modal-header">
				<div class="oa-modal-header-left">
					<h2 class="oa-modal-title">
						<span class="dashicons dashicons-media-spreadsheet"></span>
						<?php esc_html_e( 'CSV Export Preview', 'order-analytics' ); ?>
					</h2>
					<span class="oa-modal-date-range" id="oa-modal-date-range"></span>
				</div>
				<button type="button" id="oa-modal-close" class="oa-modal-close-btn">
					<span class="dashicons dashicons-no-alt"></span>
				</button>
			</div>
			<div class="oa-modal-kpis" id="oa-modal-kpis"></div>
			<div class="oa-modal-body">
				<div class="oa-table-scroll">
					<table class="oa-data-table oa-modal-table" id="oa-modal-table">
						<thead>
							<tr>
								<th>#</th>
								<th><?php esc_html_e( 'Order ID', 'order-analytics' ); ?></th>
								<th><?php esc_html_e( 'Date', 'order-analytics' ); ?></th>
								<th><?php esc_html_e( 'Status', 'order-analytics' ); ?></th>
								<th><?php esc_html_e( 'Customer', 'order-analytics' ); ?></th>
								<th><?php esc_html_e( 'Phone', 'order-analytics' ); ?></th>
								<th><?php esc_html_e( 'Products', 'order-analytics' ); ?></th>
								<th><?php esc_html_e( 'Items', 'order-analytics' ); ?></th>
								<th><?php esc_html_e( 'Subtotal', 'order-analytics' ); ?></th>
								<th><?php esc_html_e( 'Shipping', 'order-analytics' ); ?></th>
								<th><?php esc_html_e( 'Discount', 'order-analytics' ); ?></th>
								<th><?php esc_html_e( 'Total', 'order-analytics' ); ?></th>
								<th><?php esc_html_e( 'Payment', 'order-analytics' ); ?></th>
							</tr>
						</thead>
						<tbody></tbody>
						<tfoot id="oa-modal-totals"></tfoot>
					</table>
				</div>
			</div>
			<div class="oa-modal-footer">
				<button type="button" id="oa-modal-download" class="oa-btn-primary">
					<span class="dashicons dashicons-download"></span>
					<?php esc_html_e( 'Download CSV', 'order-analytics' ); ?>
				</button>
			</div>
		</div>
	</div>

	<!-- Toast -->
	<div id="oa-toast" class="oa-toast" style="display:none;"></div>

</div>
