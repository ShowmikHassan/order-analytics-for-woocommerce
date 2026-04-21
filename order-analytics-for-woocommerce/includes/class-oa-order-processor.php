<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * OA_Order_Processor — Processes WooCommerce orders for summary CSV export.
 * Bundle-aware: skips parent bundle items, counts only individual products.
 */
class OA_Order_Processor {

	/**
	 * Get formatted data for a list of order IDs.
	 * Uses same status filter as analytics dashboard (excludes cancelled/failed).
	 *
	 * @param array $order_ids List of Order IDs.
	 * @return array Formatted data rows.
	 */
	public static function get_orders_data( $order_ids ) {
		$data = array();
		$sl   = 1;

		$allowed_statuses = OA_Analytics::get_allowed_statuses();

		foreach ( $order_ids as $order_id ) {
			$order = wc_get_order( $order_id );

			if ( ! $order ) {
				continue;
			}

			// Only value-adding statuses (excludes cancelled, failed)
			if ( ! in_array( $order->get_status(), $allowed_statuses, true ) ) {
				continue;
			}

			$data[] = array(
				'sl'              => $sl++,
				'order_id'        => $order->get_order_number(),
				'payment_method'  => self::get_payment_method_label( $order ),
				'name'            => $order->get_formatted_billing_full_name(),
				'mobile'          => $order->get_billing_phone(),
				'address'         => self::get_formatted_address( $order ),
				'product_name'    => self::get_formatted_products( $order ),
				'product_sku'     => self::get_formatted_skus( $order ),
				'total_books'     => self::get_total_books( $order ),
				'shipping_total'  => $order->get_shipping_total(),
				'order_total'     => $order->get_total(),
				'origin'          => OA_Analytics::get_order_origin( $order ),
				'remark'          => '',
			);
		}

		return $data;
	}

	/**
	 * Get Payment Method Label (Paid/COD).
	 */
	private static function get_payment_method_label( $order ) {
		$method = $order->get_payment_method();
		if ( in_array( $method, array( 'cod', 'cash_on_delivery' ), true ) ) {
			return 'Cash on Delivery';
		}
		return 'Paid';
	}

	/**
	 * Get formatted single line address.
	 */
	private static function get_formatted_address( $order ) {
		$address = $order->get_address( 'billing' );
		$parts = array_filter( array(
			$address['address_1'],
			$address['address_2'],
			$address['city'],
			$address['state'],
			$address['postcode'],
		) );
		return implode( ', ', $parts );
	}

	/**
	 * Get all Parent Bundle Item IDs from the order.
	 * Supports: Official WC Bundles, WPC Product Bundles.
	 *
	 * @param WC_Order $order
	 * @return array Item IDs that are bundle parents.
	 */
	public static function get_bundle_parent_ids( $order ) {
		$parent_ids = array();
		foreach ( $order->get_items() as $item_id => $item ) {
			// Check Child -> Parent links
			$bundled_by = $item->get_meta( '_bundled_by' );
			if ( ! empty( $bundled_by ) ) {
				$parent_ids[] = $bundled_by;
			}

			$wpc_parent = $item->get_meta( '_woosb_parent_id' );
			if ( ! empty( $wpc_parent ) ) {
				$parent_ids[] = $wpc_parent;
			}

			// Check Self-Identification (Parent Item)
			if ( $item->get_meta( '_bundled_items' ) ) {
				$parent_ids[] = $item_id;
			}
			if ( $item->get_meta( '_woosb_ids' ) ) {
				$parent_ids[] = $item_id;
			}

			// Check Product Type
			$product = $item->get_product();
			if ( $product && ( $product->is_type( 'bundle' ) || $product->is_type( 'woosb' ) ) ) {
				$parent_ids[] = $item_id;
			}
		}
		return array_unique( $parent_ids );
	}

	/**
	 * Get formatted product names string (bundle-aware).
	 */
	private static function get_formatted_products( $order ) {
		$items_strings = array();
		$parent_ids    = self::get_bundle_parent_ids( $order );

		foreach ( $order->get_items() as $item_id => $item ) {
			if ( in_array( $item_id, $parent_ids, true ) ) {
				continue;
			}

			$product = $item->get_product();
			$qty     = $item->get_quantity();
			$name    = $product ? $product->get_name() : $item->get_name();
			$items_strings[] = $name . ' x ' . $qty;
		}
		return implode( ', ', $items_strings );
	}

	/**
	 * Get formatted SKUs string (bundle-aware).
	 */
	private static function get_formatted_skus( $order ) {
		$sku_strings = array();
		$parent_ids  = self::get_bundle_parent_ids( $order );

		foreach ( $order->get_items() as $item_id => $item ) {
			if ( in_array( $item_id, $parent_ids, true ) ) {
				continue;
			}

			$product = $item->get_product();
			if ( $product && $product->get_sku() ) {
				$sku_strings[] = $product->get_sku() . ' x ' . $item->get_quantity();
			}
		}
		return implode( ', ', $sku_strings );
	}

	/**
	 * Total Books count (bundle-aware — individual items only).
	 */
	private static function get_total_books( $order ) {
		$count      = 0;
		$parent_ids = self::get_bundle_parent_ids( $order );

		foreach ( $order->get_items() as $item_id => $item ) {
			if ( in_array( $item_id, $parent_ids, true ) ) {
				continue;
			}
			$count += $item->get_quantity();
		}
		return $count;
	}
}
