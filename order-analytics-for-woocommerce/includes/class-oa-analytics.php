<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * OA_Analytics — WooCommerce Order Analytics Data Engine
 *
 * Queries value-adding order statuses by date range.
 * Excludes cancelled and failed orders.
 * Bundle-aware: skips parent bundle items for product/item counting.
 */
class OA_Analytics {

	/**
	 * Master method — returns all analytics for a date range.
	 *
	 * @param string $date_from Y-m-d format.
	 * @param string $date_to   Y-m-d format.
	 * @return array
	 */
	public static function get_analytics( $date_from, $date_to ) {
		$orders = self::get_orders_by_date( $date_from, $date_to );

		// Compute revenue_stats FIRST — this is the single source of truth for net_revenue
		$revenue_stats = self::get_revenue_stats( $orders );
		$kpis          = self::get_kpi_stats( $orders );

		// Force KPI values to use revenue_stats as single source of truth
		$kpis['total_revenue']   = $revenue_stats['net_revenue'];
		$kpis['avg_order_value'] = $kpis['total_orders'] > 0
			? round( $revenue_stats['net_revenue'] / $kpis['total_orders'], 2 )
			: 0;

		return array(
			'kpis'              => $kpis,
			'revenue_stats'     => $revenue_stats,
			'payment_breakdown' => self::get_payment_method_breakdown( $orders ),
			'cod_vs_paid'       => self::get_cod_vs_paid( $orders ),
			'top_products'      => self::get_top_products( $orders ),
			'top_customers'     => self::get_top_customers( $orders ),
			'coupon_usage'      => self::get_coupon_usage( $orders ),
			'shipping_stats'    => self::get_shipping_stats( $orders ),
			'daily_breakdown'   => self::get_daily_breakdown( $orders ),
			'orders_table'      => self::get_orders_table_data( $orders ),
			'date_from'         => $date_from,
			'date_to'           => $date_to,
			'total_orders'      => count( $orders ),
		);
	}

	/**
	 * Get allowed order statuses for analytics.
	 * Includes all value-adding statuses; excludes cancelled and failed.
	 *
	 * @return array
	 */
	public static function get_allowed_statuses() {
		return array( 'processing', 'completed', 'refunded' );
	}

	/**
	 * Query WooCommerce orders by date range — value-adding statuses only.
	 *
	 * @param string $date_from Y-m-d.
	 * @param string $date_to   Y-m-d.
	 * @return WC_Order[]
	 */
	public static function get_orders_by_date( $date_from, $date_to ) {
		$args = array(
			'limit'        => -1,
			'status'       => self::get_allowed_statuses(),
			'date_created' => $date_from . '...' . $date_to . ' 23:59:59',
			'orderby'      => 'date',
			'order'        => 'DESC',
			'return'       => 'objects',
		);

		return wc_get_orders( $args );
	}

	/**
	 * KPI stats: total orders, revenue, AOV, items sold (bundle-aware).
	 * Revenue uses order subtotal (product line totals) for accuracy.
	 *
	 * @param WC_Order[] $orders
	 * @return array
	 */
	public static function get_kpi_stats( $orders ) {
		$total_orders  = count( $orders );
		$total_revenue = 0;
		$total_refunds = 0;
		$total_items   = 0;

		foreach ( $orders as $order ) {
			// Sum of all order totals (products + shipping)
			$total_revenue += (float) $order->get_total();

			// Subtract refunds so KPI matches Net Revenue
			foreach ( $order->get_refunds() as $refund ) {
				$total_refunds += abs( (float) $refund->get_total() );
			}

			// Bundle-aware item counting
			$parent_ids = OA_Order_Processor::get_bundle_parent_ids( $order );
			foreach ( $order->get_items() as $item_id => $item ) {
				if ( in_array( $item_id, $parent_ids, true ) ) {
					continue;
				}
				$total_items += $item->get_quantity();
			}
		}

		// Net Revenue = total collected - refunds
		$net_revenue     = $total_revenue - $total_refunds;
		$avg_order_value = $total_orders > 0 ? $net_revenue / $total_orders : 0;

		return array(
			'total_orders'    => $total_orders,
			'total_revenue'   => round( $net_revenue, 2 ),
			'avg_order_value' => round( $avg_order_value, 2 ),
			'total_items'     => $total_items,
		);
	}

	/**
	 * Revenue stats: gross, net, refunds, tax, discounts.
	 *
	 * @param WC_Order[] $orders
	 * @return array
	 */
	public static function get_revenue_stats( $orders ) {
		$total_subtotal  = 0;
		$total_shipping  = 0;
		$total_refunds   = 0;
		$total_tax       = 0;
		$total_discount  = 0;

		foreach ( $orders as $order ) {
			// Product subtotals (before shipping)
			$total_subtotal  += (float) $order->get_subtotal();
			// Shipping charges
			$total_shipping  += (float) $order->get_shipping_total();
			$total_tax       += (float) $order->get_total_tax();
			$total_discount  += (float) $order->get_total_discount();

			// Refunds
			foreach ( $order->get_refunds() as $refund ) {
				$total_refunds += abs( (float) $refund->get_total() );
			}
		}

		// Gross Revenue = product subtotals only
		$gross_revenue   = $total_subtotal;
		// Total Revenue = products + shipping
		$total_revenue   = $total_subtotal + $total_shipping;
		// Net Revenue   = total revenue - refunds
		$net_revenue     = $total_revenue - $total_refunds;

		return array(
			'gross_revenue'   => round( $gross_revenue, 2 ),
			'total_collected' => round( $total_revenue, 2 ),
			'net_revenue'     => round( $net_revenue, 2 ),
			'total_refunds'   => round( $total_refunds, 2 ),
			'total_tax'       => round( $total_tax, 2 ),
			'total_discount'  => round( $total_discount, 2 ),
		);
	}

	/**
	 * COD vs Paid breakdown (replaces status chart).
	 *
	 * @param WC_Order[] $orders
	 * @return array
	 */
	public static function get_cod_vs_paid( $orders ) {
		$cod_count     = 0;
		$cod_revenue   = 0;
		$paid_count    = 0;
		$paid_revenue  = 0;

		foreach ( $orders as $order ) {
			$method = $order->get_payment_method();
			$total  = (float) $order->get_total();

			if ( in_array( $method, array( 'cod', 'cash_on_delivery' ), true ) ) {
				$cod_count++;
				$cod_revenue += $total;
			} else {
				$paid_count++;
				$paid_revenue += $total;
			}
		}

		return array(
			'cod'  => array(
				'label'   => __( 'Cash on Delivery', 'order-analytics' ),
				'count'   => $cod_count,
				'revenue' => round( $cod_revenue, 2 ),
				'color'   => '#f59e0b',
			),
			'paid' => array(
				'label'   => __( 'Paid Online', 'order-analytics' ),
				'count'   => $paid_count,
				'revenue' => round( $paid_revenue, 2 ),
				'color'   => '#22c55e',
			),
		);
	}

	/**
	 * Payment method breakdown.
	 *
	 * @param WC_Order[] $orders
	 * @return array
	 */
	public static function get_payment_method_breakdown( $orders ) {
		$breakdown = array();

		foreach ( $orders as $order ) {
			$method = $order->get_payment_method();
			$title  = $order->get_payment_method_title();

			if ( empty( $method ) ) {
				$method = 'unknown';
				$title  = __( 'Unknown', 'order-analytics' );
			}

			if ( ! isset( $breakdown[ $method ] ) ) {
				$breakdown[ $method ] = array(
					'title'   => $title,
					'count'   => 0,
					'revenue' => 0,
				);
			}

			$breakdown[ $method ]['count']++;
			$breakdown[ $method ]['revenue'] += (float) $order->get_total();
		}

		uasort( $breakdown, function( $a, $b ) {
			return $b['count'] - $a['count'];
		} );

		return $breakdown;
	}

	/**
	 * Top products by quantity sold (bundle-aware, returns ALL — JS limits display).
	 *
	 * @param WC_Order[] $orders
	 * @return array
	 */
	public static function get_top_products( $orders ) {
		$products = array();

		foreach ( $orders as $order ) {
			$parent_ids = OA_Order_Processor::get_bundle_parent_ids( $order );

			foreach ( $order->get_items() as $item_id => $item ) {
				// Skip bundle parents
				if ( in_array( $item_id, $parent_ids, true ) ) {
					continue;
				}

				$product    = $item->get_product();
				$product_id = $item->get_product_id();
				$name       = $product ? $product->get_name() : $item->get_name();
				$sku        = $product ? $product->get_sku() : '';

				if ( ! isset( $products[ $product_id ] ) ) {
					$products[ $product_id ] = array(
						'name'    => $name,
						'sku'     => $sku,
						'qty'     => 0,
						'revenue' => 0,
					);
				}

				$products[ $product_id ]['qty']     += $item->get_quantity();
				$products[ $product_id ]['revenue'] += (float) $item->get_total();
			}
		}

		// Sort by quantity descending
		uasort( $products, function( $a, $b ) {
			return $b['qty'] - $a['qty'];
		} );

		return $products;
	}

	/**
	 * Top customers by total spend (returns ALL — JS limits display).
	 *
	 * @param WC_Order[] $orders
	 * @return array
	 */
	public static function get_top_customers( $orders ) {
		$customers = array();

		foreach ( $orders as $order ) {
			$email = $order->get_billing_email();
			$name  = $order->get_formatted_billing_full_name();

			if ( empty( $email ) ) {
				continue;
			}

			if ( ! isset( $customers[ $email ] ) ) {
				$customers[ $email ] = array(
					'name'        => $name,
					'email'       => $email,
					'total_spent' => 0,
					'order_count' => 0,
				);
			}

			$customers[ $email ]['total_spent'] += (float) $order->get_total();
			$customers[ $email ]['order_count']++;
		}

		uasort( $customers, function( $a, $b ) {
			return $b['total_spent'] <=> $a['total_spent'];
		} );

		return $customers;
	}

	/**
	 * Coupon usage statistics.
	 *
	 * @param WC_Order[] $orders
	 * @return array
	 */
	public static function get_coupon_usage( $orders ) {
		$coupons             = array();
		$total_discount      = 0;
		$orders_with_coupons = 0;

		foreach ( $orders as $order ) {
			$order_coupons = $order->get_coupon_codes();

			if ( ! empty( $order_coupons ) ) {
				$orders_with_coupons++;
				$total_discount += (float) $order->get_total_discount();

				foreach ( $order_coupons as $code ) {
					if ( ! isset( $coupons[ $code ] ) ) {
						$coupons[ $code ] = array(
							'code'     => $code,
							'usage'    => 0,
							'discount' => 0,
						);
					}
					$coupons[ $code ]['usage']++;
				}

				foreach ( $order->get_items( 'coupon' ) as $coupon_item ) {
					$code = $coupon_item->get_code();
					if ( isset( $coupons[ $code ] ) ) {
						$coupons[ $code ]['discount'] += (float) $coupon_item->get_discount();
					}
				}
			}
		}

		uasort( $coupons, function( $a, $b ) {
			return $b['usage'] - $a['usage'];
		} );

		return array(
			'total_discount'      => round( $total_discount, 2 ),
			'orders_with_coupons' => $orders_with_coupons,
			'coupons'             => array_values( $coupons ),
		);
	}

	/**
	 * Shipping statistics.
	 *
	 * @param WC_Order[] $orders
	 * @return array
	 */
	public static function get_shipping_stats( $orders ) {
		$total_shipping = 0;
		$methods        = array();

		foreach ( $orders as $order ) {
			$total_shipping += (float) $order->get_shipping_total();

			foreach ( $order->get_shipping_methods() as $method ) {
				$name = $method->get_method_title();
				if ( empty( $name ) ) {
					$name = __( 'Unknown', 'order-analytics' );
				}

				if ( ! isset( $methods[ $name ] ) ) {
					$methods[ $name ] = array(
						'name'    => $name,
						'count'   => 0,
						'revenue' => 0,
					);
				}

				$methods[ $name ]['count']++;
				$methods[ $name ]['revenue'] += (float) $method->get_total();
			}
		}

		return array(
			'total_shipping' => round( $total_shipping, 2 ),
			'methods'        => array_values( $methods ),
		);
	}

	/**
	 * Daily breakdown for charts.
	 *
	 * @param WC_Order[] $orders
	 * @return array
	 */
	public static function get_daily_breakdown( $orders ) {
		$daily = array();

		foreach ( $orders as $order ) {
			$date = $order->get_date_created()->date( 'Y-m-d' );

			if ( ! isset( $daily[ $date ] ) ) {
				$daily[ $date ] = array(
					'date'    => $date,
					'orders'  => 0,
					'revenue' => 0,
				);
			}

			$daily[ $date ]['orders']++;
			$daily[ $date ]['revenue'] += (float) $order->get_total();
		}

		ksort( $daily );
		return array_values( $daily );
	}

	/**
	 * Flat order table data for display and CSV export (bundle-aware).
	 * Includes order status for dashboard display.
	 *
	 * @param WC_Order[] $orders
	 * @return array
	 */
	public static function get_orders_table_data( $orders ) {
		$table = array();

		foreach ( $orders as $order ) {
			$items      = array();
			$total_qty  = 0;
			$parent_ids = OA_Order_Processor::get_bundle_parent_ids( $order );

			foreach ( $order->get_items() as $item_id => $item ) {
				if ( in_array( $item_id, $parent_ids, true ) ) {
					continue;
				}

				$product    = $item->get_product();
				$name       = $product ? $product->get_name() : $item->get_name();
				$qty        = $item->get_quantity();
				$total_qty += $qty;
				$items[]    = $name . ' × ' . $qty;
			}

			$table[] = array(
				'order_id'       => $order->get_order_number(),
				'date'           => $order->get_date_created()->date( 'Y-m-d H:i' ),
				'status'         => ucfirst( $order->get_status() ),
				'customer'       => $order->get_formatted_billing_full_name(),
				'email'          => $order->get_billing_email(),
				'phone'          => $order->get_billing_phone(),
				'products'       => implode( ', ', $items ),
				'items_count'    => $total_qty,
				'subtotal'       => round( (float) $order->get_subtotal(), 2 ),
				'shipping'       => round( (float) $order->get_shipping_total(), 2 ),
				'discount'       => round( (float) $order->get_total_discount(), 2 ),
				'total'          => round( (float) $order->get_total(), 2 ),
				'payment_method' => $order->get_payment_method_title(),
				'coupons'        => implode( ', ', $order->get_coupon_codes() ),
				'origin'         => self::get_order_origin( $order ),
			);
		}

		return $table;
	}

	/**
	 * Determine the origin/source of the order.
	 *
	 * @param WC_Order $order
	 * @return string
	 */
	public static function get_order_origin( $order ) {
		// 1. Check WooCommerce 8.5+ Order Attribution UTM Source
		$utm_source = $order->get_meta( '_wc_order_attribution_utm_source' );
		if ( ! empty( $utm_source ) ) {
			return ucfirst( $utm_source );
		}

		// 2. Check Order Attribution Source Type
		$source_type = $order->get_meta( '_wc_order_attribution_source_type' );
		if ( ! empty( $source_type ) ) {
			if ( $source_type === 'typein' ) {
				return 'Direct';
			}
			return ucfirst( $source_type );
		}

		// 3. Fallback to created_via (e.g. admin, checkout, rest-api)
		$created_via = $order->get_created_via();
		if ( ! empty( $created_via ) ) {
			if ( $created_via === 'admin' ) {
				return 'Manual Entry';
			} elseif ( $created_via === 'checkout' ) {
				return 'Web (Checkout)';
			}
			return ucfirst( $created_via );
		}

		return 'Unknown';
	}
}
