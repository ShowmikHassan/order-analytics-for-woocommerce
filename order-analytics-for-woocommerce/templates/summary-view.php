<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Order Summary View</title>
	<link rel="stylesheet" href="<?php echo OA_URL . 'assets/css/oa-style.css?v=' . time(); ?>">
</head>
<body>

	<div class="oa-container">
		<?php
		$options = get_option( 'oa_visible_columns' );
		if ( ! $options ) {
			$options = array( 'sl', 'order_id', 'payment', 'name', 'mobile', 'address', 'product', 'sku', 'total', 'shipping', 'order_total', 'remark' );
		}
		?>
		<table id="summary-table">
			<thead>
				<tr>
					<?php if ( in_array( 'sl', $options, true ) ) : ?><th class="sl">Sl.</th><?php endif; ?>
					<?php if ( in_array( 'order_id', $options, true ) ) : ?><th>Order ID</th><?php endif; ?>
					<?php if ( in_array( 'payment', $options, true ) ) : ?><th>Payment Method</th><?php endif; ?>
					<?php if ( in_array( 'name', $options, true ) ) : ?><th>Name</th><?php endif; ?>
					<?php if ( in_array( 'mobile', $options, true ) ) : ?><th>Mobile Number</th><?php endif; ?>
					<?php if ( in_array( 'address', $options, true ) ) : ?><th>Address</th><?php endif; ?>
					<?php if ( in_array( 'product', $options, true ) ) : ?><th>Product Name</th><?php endif; ?>
					<?php if ( in_array( 'sku', $options, true ) ) : ?><th>Product SKU</th><?php endif; ?>
					<?php if ( in_array( 'total', $options, true ) ) : ?><th>Total No of Books</th><?php endif; ?>
					<?php if ( in_array( 'shipping', $options, true ) ) : ?><th>Shipping Charge</th><?php endif; ?>
					<?php if ( in_array( 'order_total', $options, true ) ) : ?><th>Order Total</th><?php endif; ?>
					<?php if ( in_array( 'origin', $options, true ) ) : ?><th>Order Origin</th><?php endif; ?>
					<?php if ( in_array( 'remark', $options, true ) ) : ?><th class="remark">Remark</th><?php endif; ?>
				</tr>
			</thead>
			<tbody>
				<?php if ( ! empty( $data ) ) : ?>
					<?php foreach ( $data as $row ) : ?>
						<tr>
							<?php if ( in_array( 'sl', $options, true ) ) : ?><td class="sl"><?php echo esc_html( $row['sl'] ); ?></td><?php endif; ?>
							<?php if ( in_array( 'order_id', $options, true ) ) : ?><td><?php echo esc_html( $row['order_id'] ); ?></td><?php endif; ?>
							<?php if ( in_array( 'payment', $options, true ) ) : ?><td><?php echo esc_html( $row['payment_method'] ); ?></td><?php endif; ?>
							<?php if ( in_array( 'name', $options, true ) ) : ?><td><?php echo esc_html( $row['name'] ); ?></td><?php endif; ?>
							<?php if ( in_array( 'mobile', $options, true ) ) : ?><td><?php echo esc_html( $row['mobile'] ); ?></td><?php endif; ?>
							<?php if ( in_array( 'address', $options, true ) ) : ?><td><?php echo esc_html( $row['address'] ); ?></td><?php endif; ?>
							<?php if ( in_array( 'product', $options, true ) ) : ?><td><?php echo esc_html( $row['product_name'] ); ?></td><?php endif; ?>
							<?php if ( in_array( 'sku', $options, true ) ) : ?><td><?php echo esc_html( $row['product_sku'] ); ?></td><?php endif; ?>
							<?php if ( in_array( 'total', $options, true ) ) : ?><td style="text-align:center;"><?php echo esc_html( $row['total_books'] ); ?></td><?php endif; ?>
							<?php if ( in_array( 'shipping', $options, true ) ) : ?><td style="text-align:right;"><?php echo esc_html( $row['shipping_total'] ); ?></td><?php endif; ?>
							<?php if ( in_array( 'order_total', $options, true ) ) : ?><td style="text-align:right;"><?php echo esc_html( $row['order_total'] ); ?></td><?php endif; ?>
							<?php if ( in_array( 'origin', $options, true ) ) : ?><td><?php echo esc_html( $row['origin'] ); ?></td><?php endif; ?>
							<?php if ( in_array( 'remark', $options, true ) ) : ?>
							<td class="remark">
								<div class="remark-box"></div>
							</td>
							<?php endif; ?>
						</tr>
					<?php endforeach; ?>
				<?php else : ?>
					<tr>
						<td colspan="12" style="text-align:center;">No eligible orders found.</td>
					</tr>
				<?php endif; ?>
			</tbody>
		</table>
	</div>

	<!-- Sticky Footer -->
	<div class="oa-footer">
		<button id="download-btn" class="oa-btn">Download CSV</button>
	</div>

	<script src="<?php echo OA_URL . 'assets/js/oa-script.js?v=' . time(); ?>"></script>
</body>
</html>
