/**
 * Order Analytics Dashboard — JavaScript
 */
(function ($) {
	'use strict';

	let chartRevenue = null;
	let chartCod     = null;
	let chartPayment = null;
	let chartShipping = null;
	let currentData  = null;
	let allProducts  = [];
	let allCustomers = [];
	let showAllProducts  = false;
	let showAllCustomers = false;

	/* ── Helpers ────────────────────────────────────────────────────────── */

	function formatCurrency(amount) {
		const c = oaDashboard.currency;
		const formatted = parseFloat(amount).toLocaleString(undefined, {
			minimumFractionDigits: 2,
			maximumFractionDigits: 2,
		});
		switch (c.position) {
			case 'left':        return c.symbol + formatted;
			case 'right':       return formatted + c.symbol;
			case 'left_space':  return c.symbol + ' ' + formatted;
			case 'right_space': return formatted + ' ' + c.symbol;
			default:            return c.symbol + formatted;
		}
	}

	function formatDate(dateStr) {
		const d = new Date(dateStr);
		return d.toLocaleDateString(undefined, { month: 'short', day: 'numeric' });
	}

	function today() {
		return new Date().toISOString().split('T')[0];
	}

	function daysAgo(n) {
		const d = new Date();
		d.setDate(d.getDate() - n);
		return d.toISOString().split('T')[0];
	}

	function yearStart() {
		return new Date().getFullYear() + '-01-01';
	}

	function lastDayOfMonth(year, month) {
		return new Date(year, month, 0).getDate();
	}

	function animateNumber(el, target, prefix, suffix) {
		prefix = prefix || '';
		suffix = suffix || '';
		const duration = 800;
		const startTime = performance.now();

		function formatValue(val) {
			if (target % 1 === 0) {
				return prefix + Math.round(val).toLocaleString() + suffix;
			}
			return prefix + val.toLocaleString(undefined, {
				minimumFractionDigits: 2,
				maximumFractionDigits: 2,
			}) + suffix;
		}

		function step(now) {
			const elapsed = now - startTime;
			const progress = Math.min(elapsed / duration, 1);

			if (progress >= 1) {
				// Final frame — always show exact target value
				el.textContent = formatValue(target);
				return;
			}

			const eased = 1 - Math.pow(2, -10 * progress);
			el.textContent = formatValue(target * eased);
			requestAnimationFrame(step);
		}

		requestAnimationFrame(step);
	}

	function statusBadge(status) {
		const colors = {
			'Completed':  { bg: '#f0fdf4', color: '#16a34a', border: '#bbf7d0' },
			'Processing': { bg: '#eff6ff', color: '#2563eb', border: '#bfdbfe' },
			'On-hold':    { bg: '#fffbeb', color: '#d97706', border: '#fde68a' },
			'Pending':    { bg: '#fefce8', color: '#ca8a04', border: '#fef08a' },
			'Refunded':   { bg: '#faf5ff', color: '#9333ea', border: '#e9d5ff' },
		};
		const c = colors[status] || { bg: '#f1f5f9', color: '#475569', border: '#e2e8f0' };
		return '<span style="display:inline-block;padding:3px 10px;border-radius:20px;font-size:0.72rem;font-weight:600;' +
			'background:' + c.bg + ';color:' + c.color + ';border:1px solid ' + c.border + ';white-space:nowrap;">' +
			escapeHtml(status) + '</span>';
	}

	function showToast(message, type) {
		type = type || '';
		const $toast = $('#oa-toast');
		$toast.text(message).removeClass('error success').addClass(type).addClass('show').show();
		setTimeout(function () {
			$toast.removeClass('show');
			setTimeout(function () { $toast.hide(); }, 300);
		}, 3000);
	}

	function escapeHtml(str) {
		if (!str) return '';
		const div = document.createElement('div');
		div.appendChild(document.createTextNode(str));
		return div.innerHTML;
	}

	/* ── UI State ──────────────────────────────────────────────────────── */

	function showLoading() {
		$('#oa-loading').show();
		$('#oa-dashboard-content').hide();
		$('#oa-empty-state').hide();
	}

	function showDashboard() {
		$('#oa-loading').hide();
		$('#oa-dashboard-content').show();
		$('#oa-empty-state').hide();
		$('#oa-export-csv').prop('disabled', false);
	}

	function showEmpty() {
		$('#oa-loading').hide();
		$('#oa-dashboard-content').hide();
		$('#oa-empty-state').show();
		$('#oa-export-csv').prop('disabled', true);
	}

	/* ── Data Fetching ─────────────────────────────────────────────────── */

	function fetchAnalytics() {
		const dateFrom = $('#oa-date-from').val();
		const dateTo   = $('#oa-date-to').val();

		if (!dateFrom || !dateTo) {
			showToast('Please select both dates.', 'error');
			return;
		}

		if (dateFrom > dateTo) {
			showToast('Start date must be before end date.', 'error');
			return;
		}

		showLoading();

		$.ajax({
			url: oaDashboard.ajaxUrl,
			method: 'POST',
			data: {
				action: 'oa_fetch_analytics',
				nonce: oaDashboard.nonce,
				date_from: dateFrom,
				date_to: dateTo,
			},
			success: function (response) {
				if (response.success && response.data) {
					currentData = response.data;

					if (response.data.total_orders === 0) {
						showEmpty();
						return;
					}

					showAllProducts = false;
					showAllCustomers = false;

					showDashboard();
					renderDashboard(response.data);
				} else {
					showToast(response.data?.message || 'Failed to load analytics.', 'error');
					showEmpty();
				}
			},
			error: function () {
				showToast('Network error. Please try again.', 'error');
				showEmpty();
			},
		});
	}

	/* ── Render Dashboard ──────────────────────────────────────────────── */

	function renderDashboard(data) {
		renderKPIs(data.kpis, data.revenue_stats);
		renderRevenueChart(data.daily_breakdown);
		renderCodChart(data.cod_vs_paid);
		renderPaymentChart(data.payment_breakdown);
		renderTopProducts(data.top_products, false);
		renderTopCustomers(data.top_customers, false);
		renderCouponShipping(data.coupon_usage, data.shipping_stats, data.revenue_stats);
		renderShippingChart(data.shipping_stats);
		renderShippingTable(data.shipping_stats);
		renderOrdersTable(data.orders_table);
	}

	/* ── KPI Cards ─────────────────────────────────────────────────────── */

	function renderKPIs(kpis, revenueStats) {
		const c = oaDashboard.currency;
		animateNumber(document.getElementById('kpi-total-orders'), kpis.total_orders, '', '');
		animateNumber(document.getElementById('kpi-total-revenue'), revenueStats.net_revenue, c.symbol, '');
		animateNumber(document.getElementById('kpi-avg-order'), kpis.avg_order_value, c.symbol, '');
		animateNumber(document.getElementById('kpi-total-items'), kpis.total_items, '', '');
	}

	/* ── Revenue Chart (Line) ──────────────────────────────────────────── */

	function renderRevenueChart(dailyData) {
		const ctx = document.getElementById('oa-chart-revenue');
		if (!ctx) return;
		if (chartRevenue) chartRevenue.destroy();

		const labels  = dailyData.map(d => formatDate(d.date));
		const revenue = dailyData.map(d => d.revenue);
		const orders  = dailyData.map(d => d.orders);

		chartRevenue = new Chart(ctx, {
			type: 'line',
			data: {
				labels: labels,
				datasets: [
					{
						label: 'Revenue',
						data: revenue,
						borderColor: '#6366f1',
						backgroundColor: 'rgba(99, 102, 241, 0.08)',
						fill: true,
						tension: 0.4,
						borderWidth: 2.5,
						pointRadius: dailyData.length > 30 ? 0 : 4,
						pointBackgroundColor: '#6366f1',
						pointBorderColor: '#fff',
						pointBorderWidth: 2,
						pointHoverRadius: 6,
						yAxisID: 'y',
					},
					{
						label: 'Orders',
						data: orders,
						borderColor: '#94a3b8',
						backgroundColor: 'transparent',
						borderDash: [5, 5],
						borderWidth: 1.5,
						pointRadius: 0,
						yAxisID: 'y1',
					},
				],
			},
			options: {
				responsive: true,
				maintainAspectRatio: false,
				interaction: { mode: 'index', intersect: false },
				plugins: {
					legend: {
						position: 'top',
						labels: { usePointStyle: true, padding: 20, font: { size: 12, family: 'Inter' } },
					},
					tooltip: {
						backgroundColor: '#0f172a',
						titleFont: { family: 'Inter', weight: '600' },
						bodyFont: { family: 'Inter' },
						padding: 12,
						cornerRadius: 8,
						callbacks: {
							label: function (ctx) {
								if (ctx.datasetIndex === 0) return 'Revenue: ' + formatCurrency(ctx.parsed.y);
								return 'Orders: ' + ctx.parsed.y;
							},
						},
					},
				},
				scales: {
					x: {
						grid: { display: false },
						ticks: { font: { size: 11, family: 'Inter' }, color: '#94a3b8', maxTicksLimit: 15 },
					},
					y: {
						position: 'left',
						grid: { color: '#f1f5f9' },
						ticks: {
							font: { size: 11, family: 'Inter' },
							color: '#94a3b8',
							callback: function (v) { return formatCurrency(v); },
						},
					},
					y1: {
						position: 'right',
						grid: { drawOnChartArea: false },
						ticks: { font: { size: 11, family: 'Inter' }, color: '#94a3b8', stepSize: 1 },
					},
				},
			},
		});
	}

	/* ── COD vs Paid Chart (Doughnut) — with empty state fix ───────────── */

	function renderCodChart(codData) {
		const ctx = document.getElementById('oa-chart-cod');
		if (!ctx) return;
		if (chartCod) chartCod.destroy();

		const totalCount = codData.cod.count + codData.paid.count;
		const $container = $(ctx).closest('.oa-chart-doughnut-container');

		// Remove any previous empty state or stats
		$container.siblings('.oa-cod-empty, .oa-cod-stats').remove();

		if (totalCount === 0) {
			$(ctx).hide();
			$container.after(
				'<div class="oa-cod-empty">' +
				'<span class="dashicons dashicons-chart-pie"></span>' +
				'<p>No payment data for this period</p>' +
				'</div>'
			);
			return;
		}

		$(ctx).show();

		const labels = [codData.cod.label, codData.paid.label];
		const counts = [codData.cod.count, codData.paid.count];
		const colors = [codData.cod.color, codData.paid.color];

		chartCod = new Chart(ctx, {
			type: 'doughnut',
			data: {
				labels: labels,
				datasets: [{
					data: counts,
					backgroundColor: colors,
					borderWidth: 0,
					hoverOffset: 6,
				}],
			},
			options: {
				responsive: true,
				maintainAspectRatio: true,
				cutout: '65%',
				plugins: {
					legend: {
						position: 'bottom',
						labels: { usePointStyle: true, padding: 16, font: { size: 12, family: 'Inter' } },
					},
					tooltip: {
						backgroundColor: '#0f172a',
						titleFont: { family: 'Inter', weight: '600' },
						bodyFont: { family: 'Inter' },
						padding: 12,
						cornerRadius: 8,
						callbacks: {
							afterLabel: function (ctx) {
								const key = ctx.dataIndex === 0 ? 'cod' : 'paid';
								return 'Revenue: ' + formatCurrency(codData[key].revenue);
							},
						},
					},
				},
			},
		});

		// Add stats summary below chart
		$container.after(
			'<div class="oa-cod-stats">' +
			'<div class="oa-cod-stat">' +
			'<span class="oa-cod-stat-label">COD</span>' +
			'<span class="oa-cod-stat-value">' + codData.cod.count + ' orders</span>' +
			'</div>' +
			'<div class="oa-cod-stat">' +
			'<span class="oa-cod-stat-label">Paid Online</span>' +
			'<span class="oa-cod-stat-value">' + codData.paid.count + ' orders</span>' +
			'</div>' +
			'</div>'
		);
	}

	/* ── Payment Chart (Horizontal Bar) ────────────────────────────────── */

	function renderPaymentChart(paymentData) {
		const ctx = document.getElementById('oa-chart-payment');
		if (!ctx) return;
		if (chartPayment) chartPayment.destroy();

		const labels  = [];
		const counts  = [];
		const revenue = [];

		for (const key in paymentData) {
			labels.push(paymentData[key].title);
			counts.push(paymentData[key].count);
			revenue.push(paymentData[key].revenue);
		}

		const barColors = [
			'#6366f1', '#22c55e', '#f59e0b', '#0ea5e9', '#ec4899',
			'#8b5cf6', '#14b8a6', '#f97316', '#64748b', '#ef4444',
		];

		chartPayment = new Chart(ctx, {
			type: 'bar',
			data: {
				labels: labels,
				datasets: [{
					label: 'Orders',
					data: counts,
					backgroundColor: barColors.slice(0, labels.length),
					borderRadius: 6,
					barThickness: 24,
				}],
			},
			options: {
				indexAxis: 'y',
				responsive: true,
				maintainAspectRatio: false,
				plugins: {
					legend: { display: false },
					tooltip: {
						backgroundColor: '#0f172a',
						titleFont: { family: 'Inter', weight: '600' },
						bodyFont: { family: 'Inter' },
						padding: 12,
						cornerRadius: 8,
						callbacks: {
							afterLabel: function (ctx) {
								return 'Revenue: ' + formatCurrency(revenue[ctx.dataIndex]);
							},
						},
					},
				},
				scales: {
					x: {
						grid: { color: '#f1f5f9' },
						ticks: { font: { size: 11, family: 'Inter' }, color: '#94a3b8', stepSize: 1 },
					},
					y: {
						grid: { display: false },
						ticks: { font: { size: 12, family: 'Inter', weight: '500' }, color: '#334155' },
					},
				},
			},
		});
	}

	/* ── Shipping Methods Chart ────────────────────────────────────────── */

	function renderShippingChart(shippingStats) {
		const ctx = document.getElementById('oa-chart-shipping');
		if (!ctx) return;
		if (chartShipping) chartShipping.destroy();

		const labels  = [];
		const counts  = [];
		const revenue = [];

		if (shippingStats && shippingStats.methods) {
			shippingStats.methods.forEach(function (method) {
				labels.push(method.name);
				counts.push(method.count);
				revenue.push(method.revenue);
			});
		}

		const barColors = [
			'#0ea5e9', '#8b5cf6', '#f59e0b', '#22c55e', '#ec4899', '#6366f1'
		];

		chartShipping = new Chart(ctx, {
			type: 'bar',
			data: {
				labels: labels,
				datasets: [{
					label: 'Orders',
					data: counts,
					backgroundColor: barColors.slice(0, labels.length),
					borderRadius: 6,
					barThickness: 24,
				}],
			},
			options: {
				indexAxis: 'y',
				responsive: true,
				maintainAspectRatio: false,
				plugins: {
					legend: { display: false },
					tooltip: {
						backgroundColor: '#0f172a',
						titleFont: { family: 'Inter', weight: '600' },
						bodyFont: { family: 'Inter' },
						padding: 12,
						cornerRadius: 8,
						callbacks: {
							afterLabel: function (ctx) {
								return 'Revenue: ' + formatCurrency(revenue[ctx.dataIndex]);
							},
						},
					},
				},
				scales: {
					x: {
						grid: { color: '#f1f5f9' },
						ticks: { font: { size: 11, family: 'Inter' }, color: '#94a3b8', stepSize: 1 },
					},
					y: {
						grid: { display: false },
						ticks: { font: { size: 12, family: 'Inter', weight: '500' }, color: '#334155' },
					},
				},
			},
		});
	}

	/* ── Shipping Methods Table ────────────────────────────────────────── */

	function renderShippingTable(shippingStats) {
		const $tbody = $('#oa-shipping-methods-table tbody');
		$tbody.empty();

		let sl = 1;
		let methods = [];
		if (shippingStats && shippingStats.methods) {
			methods = shippingStats.methods;
		}

		methods.forEach(function (m) {
			$tbody.append(
				'<tr>' +
				'<td>' + sl++ + '</td>' +
				'<td>' + escapeHtml(m.name) + '</td>' +
				'<td><strong>' + m.count + '</strong></td>' +
				'<td>' + formatCurrency(m.revenue) + '</td>' +
				'</tr>'
			);
		});

		if (methods.length === 0) {
			$tbody.append('<tr><td colspan="4" style="text-align:center;color:#94a3b8;">No shipping methods found</td></tr>');
		}
	}

	/* ── Top Products Table ────────────────────────────────────────────── */

	function renderTopProducts(products, showAll) {
		allProducts = [];
		let i = 1;
		for (const id in products) {
			allProducts.push({ rank: i++, ...products[id] });
		}

		const display = showAll ? allProducts : allProducts.slice(0, 10);
		const $tbody = $('#oa-top-products-table tbody');
		$tbody.empty();

		display.forEach(function (p) {
			$tbody.append(
				'<tr>' +
				'<td>' + p.rank + '</td>' +
				'<td class="oa-product-name" title="' + escapeHtml(p.name) + '">' + escapeHtml(p.name) + '</td>' +
				'<td>' + escapeHtml(p.sku || '—') + '</td>' +
				'<td><strong>' + p.qty + '</strong></td>' +
				'<td>' + formatCurrency(p.revenue) + '</td>' +
				'</tr>'
			);
		});

		if (allProducts.length === 0) {
			$tbody.append('<tr><td colspan="5" style="text-align:center;color:#94a3b8;">No product data</td></tr>');
		}

		const $btn = $('#oa-toggle-products');
		if (allProducts.length > 10) {
			$btn.show().text(showAll ? 'Show Less' : 'View More (' + allProducts.length + ')');
		} else {
			$btn.hide();
		}
	}

	/* ── Top Customers Table ───────────────────────────────────────────── */

	function renderTopCustomers(customers, showAll) {
		allCustomers = [];
		let i = 1;
		for (const email in customers) {
			allCustomers.push({ rank: i++, ...customers[email] });
		}

		const display = showAll ? allCustomers : allCustomers.slice(0, 10);
		const $tbody = $('#oa-top-customers-table tbody');
		$tbody.empty();

		display.forEach(function (c) {
			$tbody.append(
				'<tr>' +
				'<td>' + c.rank + '</td>' +
				'<td>' + escapeHtml(c.name) + '</td>' +
				'<td>' + escapeHtml(c.email) + '</td>' +
				'<td><strong>' + c.order_count + '</strong></td>' +
				'<td>' + formatCurrency(c.total_spent) + '</td>' +
				'</tr>'
			);
		});

		if (allCustomers.length === 0) {
			$tbody.append('<tr><td colspan="5" style="text-align:center;color:#94a3b8;">No customer data</td></tr>');
		}

		const $btn = $('#oa-toggle-customers');
		if (allCustomers.length > 10) {
			$btn.show().text(showAll ? 'Show Less' : 'View More (' + allCustomers.length + ')');
		} else {
			$btn.hide();
		}
	}

	/* ── Coupon & Shipping Summary + Net Profit ────────────────────────── */

	function renderCouponShipping(coupon, shipping, revenue) {
		$('#summary-total-discount').text(formatCurrency(coupon.total_discount));
		$('#summary-coupon-orders').text(coupon.orders_with_coupons);
		$('#summary-total-shipping').text(formatCurrency(shipping.total_shipping));
		$('#summary-gross-revenue').text(formatCurrency(revenue.gross_revenue));
		$('#summary-total-refunds').text(formatCurrency(revenue.total_refunds));
		$('#summary-net-revenue').text(formatCurrency(revenue.net_revenue));

		// Force KPI card to show the exact same Net Revenue value
		$('#kpi-total-revenue').text(formatCurrency(revenue.net_revenue));

		// Net Profit = Net Revenue - Shipping - Coupons
		var netProfit = revenue.net_revenue - shipping.total_shipping - coupon.total_discount;
		$('#summary-net-profit').text(formatCurrency(netProfit));
		$('#summary-net-profit-formula').text(
			formatCurrency(revenue.net_revenue) + ' − ' +
			formatCurrency(shipping.total_shipping) + ' (shipping) − ' +
			formatCurrency(coupon.total_discount) + ' (coupons)'
		);
	}

	/* ── Detailed Orders Table ─────────────────────────────────────────── */

	function renderOrdersTable(orders) {
		const $tbody = $('#oa-orders-table tbody');
		$tbody.empty();

		$('#oa-order-count').text(orders.length + ' orders');

		orders.forEach(function (row) {
			$tbody.append(
				'<tr>' +
				'<td><strong>#' + escapeHtml(String(row.order_id)) + '</strong></td>' +
				'<td>' + escapeHtml(row.date) + '</td>' +
				'<td>' + statusBadge(row.status || 'Completed') + '</td>' +
				'<td>' + escapeHtml(row.customer) + '</td>' +
				'<td class="oa-product-name" title="' + escapeHtml(row.products) + '">' + escapeHtml(row.products) + '</td>' +
				'<td style="text-align:center;">' + row.items_count + '</td>' +
				'<td><strong>' + formatCurrency(row.total) + '</strong></td>' +
				'<td>' + escapeHtml(row.payment_method) + '</td>' +
				'</tr>'
			);
		});

		if (orders.length === 0) {
			$tbody.append('<tr><td colspan="8" style="text-align:center;color:#94a3b8;">No orders found</td></tr>');
		}
	}

	/* ── CSV Export Preview Modal ───────────────────────────────────────── */

	function openCsvPreview() {
		if (!currentData) {
			showToast('Please apply a filter first.', 'error');
			return;
		}

		var data = currentData;
		var c = oaDashboard.currency;

		// Date range
		$('#oa-modal-date-range').text(
			$('#oa-date-from').val() + '  →  ' + $('#oa-date-to').val()
		);

		// KPIs — use the exact same values displayed on the dashboard
		var totalOrders  = data.kpis.total_orders;
		var totalRevenue = data.revenue_stats.net_revenue;
		var totalItems   = data.kpis.total_items;
		var avgOrder     = data.kpis.avg_order_value;

		$('#oa-modal-kpis').html(
			'<div class="oa-modal-kpi-item"><span class="oa-modal-kpi-label">Total Orders</span><span class="oa-modal-kpi-value">' + totalOrders.toLocaleString() + '</span></div>' +
			'<div class="oa-modal-kpi-item"><span class="oa-modal-kpi-label">Net Revenue</span><span class="oa-modal-kpi-value">' + formatCurrency(totalRevenue) + '</span></div>' +
			'<div class="oa-modal-kpi-item"><span class="oa-modal-kpi-label">Avg. Order</span><span class="oa-modal-kpi-value">' + formatCurrency(avgOrder) + '</span></div>' +
			'<div class="oa-modal-kpi-item"><span class="oa-modal-kpi-label">Items Sold</span><span class="oa-modal-kpi-value">' + totalItems.toLocaleString() + '</span></div>'
		);

		// Table body
		var $tbody = $('#oa-modal-table tbody');
		$tbody.empty();
		var sl = 1;
		var sumItems = 0, sumSubtotal = 0, sumShipping = 0, sumDiscount = 0, sumTotal = 0;

		data.orders_table.forEach(function (row) {
			sumItems    += parseInt(row.items_count) || 0;
			sumSubtotal += parseFloat(row.subtotal) || 0;
			sumShipping += parseFloat(row.shipping) || 0;
			sumDiscount += parseFloat(row.discount) || 0;
			sumTotal    += parseFloat(row.total) || 0;

			$tbody.append(
				'<tr>' +
				'<td>' + sl++ + '</td>' +
				'<td><strong>#' + escapeHtml(String(row.order_id)) + '</strong></td>' +
				'<td>' + escapeHtml(row.date) + '</td>' +
				'<td>' + statusBadge(row.status || 'Completed') + '</td>' +
				'<td>' + escapeHtml(row.customer) + '</td>' +
				'<td>' + escapeHtml(row.phone) + '</td>' +
				'<td class="oa-product-name" title="' + escapeHtml(row.products) + '">' + escapeHtml(row.products) + '</td>' +
				'<td style="text-align:center;">' + row.items_count + '</td>' +
				'<td>' + formatCurrency(row.subtotal) + '</td>' +
				'<td>' + formatCurrency(row.shipping) + '</td>' +
				'<td>' + formatCurrency(row.discount) + '</td>' +
				'<td><strong>' + formatCurrency(row.total) + '</strong></td>' +
				'<td>' + escapeHtml(row.payment_method) + '</td>' +
				'</tr>'
			);
		});

		// Totals footer — computed from the same orders_table data
		$('#oa-modal-totals').html(
			'<tr>' +
			'<td colspan="7" style="text-align:right;">TOTALS →</td>' +
			'<td style="text-align:center;"><strong>' + sumItems.toLocaleString() + '</strong></td>' +
			'<td><strong>' + formatCurrency(sumSubtotal) + '</strong></td>' +
			'<td><strong>' + formatCurrency(sumShipping) + '</strong></td>' +
			'<td><strong>' + formatCurrency(sumDiscount) + '</strong></td>' +
			'<td><strong>' + formatCurrency(sumTotal) + '</strong></td>' +
			'<td></td>' +
			'</tr>'
		);

		$('#oa-csv-modal').fadeIn(200);
		$('body').css('overflow', 'hidden');
	}

	function closeCsvPreview() {
		$('#oa-csv-modal').fadeOut(200);
		$('body').css('overflow', '');
	}

	function downloadCsv() {
		const dateFrom = $('#oa-date-from').val();
		const dateTo   = $('#oa-date-to').val();

		if (!dateFrom || !dateTo) {
			showToast('No date range set.', 'error');
			return;
		}

		const url = oaDashboard.exportUrl +
			'&nonce=' + encodeURIComponent(oaDashboard.nonce) +
			'&date_from=' + encodeURIComponent(dateFrom) +
			'&date_to=' + encodeURIComponent(dateTo);

		const iframe = document.createElement('iframe');
		iframe.style.display = 'none';
		iframe.src = url;
		document.body.appendChild(iframe);

		showToast('CSV download started...', 'success');

		setTimeout(function () {
			document.body.removeChild(iframe);
		}, 10000);
	}

	/* ── Date Range Helpers ─────────────────────────────────────────────── */

	function setDateRange(from, to) {
		$('#oa-date-from').val(from);
		$('#oa-date-to').val(to);
	}

	function clearMonthYear() {
		$('#oa-month').val('');
		$('#oa-year').val('');
	}

	function clearPills() {
		$('.oa-pill').removeClass('active');
	}

	/* ── Event Bindings ────────────────────────────────────────────────── */

	$(document).ready(function () {

		setDateRange(today(), today());

		$('.oa-pill').on('click', function () {
			clearPills();
			$(this).addClass('active');
			clearMonthYear();

			const range = $(this).data('range');
			switch (range) {
				case 'today': setDateRange(today(), today()); break;
				case '7d':    setDateRange(daysAgo(7), today()); break;
				case '30d':   setDateRange(daysAgo(30), today()); break;
				case '90d':   setDateRange(daysAgo(90), today()); break;
				case 'year':  setDateRange(yearStart(), today()); break;
			}

			fetchAnalytics();
		});

		$('#oa-date-from, #oa-date-to').on('change', function () {
			clearPills();
			clearMonthYear();
		});

		$('#oa-month, #oa-year').on('change', function () {
			const month = parseInt($('#oa-month').val(), 10);
			const year  = parseInt($('#oa-year').val(), 10);

			if (month && year) {
				clearPills();
				const lastDay = lastDayOfMonth(year, month);
				const from = year + '-' + String(month).padStart(2, '0') + '-01';
				const to   = year + '-' + String(month).padStart(2, '0') + '-' + String(lastDay).padStart(2, '0');
				setDateRange(from, to);
				fetchAnalytics();
			}
		});

		$('#oa-apply-filter').on('click', function () {
			fetchAnalytics();
		});

		// Export CSV → Open preview modal
		$('#oa-export-csv').on('click', function () {
			openCsvPreview();
		});

		// Modal close handlers
		$('#oa-modal-close').on('click', closeCsvPreview);
		$('#oa-csv-modal').on('click', function (e) {
			if ($(e.target).hasClass('oa-modal-overlay')) {
				closeCsvPreview();
			}
		});
		$(document).on('keydown', function (e) {
			if (e.key === 'Escape' && $('#oa-csv-modal').is(':visible')) {
				closeCsvPreview();
			}
		});

		// Modal download button
		$('#oa-modal-download').on('click', function () {
			downloadCsv();
		});

		// View More — Products
		$('#oa-toggle-products').on('click', function () {
			showAllProducts = !showAllProducts;
			if (currentData) {
				renderTopProducts(currentData.top_products, showAllProducts);
			}
		});

		// View More — Customers
		$('#oa-toggle-customers').on('click', function () {
			showAllCustomers = !showAllCustomers;
			if (currentData) {
				renderTopCustomers(currentData.top_customers, showAllCustomers);
			}
		});

		fetchAnalytics();
	});

})(jQuery);
