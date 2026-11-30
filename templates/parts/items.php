<?php
/**
 * Read-only item list. Expects $qrsi_items (array).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<ul class="qrsi-items">
	<?php foreach ( $qrsi_items as $qrsi_item ) : ?>
		<?php $qrsi_item = array_merge( array( 'name' => '', 'qty' => '', 'notes' => '', 'photo_id' => 0, 'tags' => array(), 'out' => null ), (array) $qrsi_item ); ?>
		<li class="qrsi-item" data-search="<?php echo esc_attr( strtolower( $qrsi_item['name'] . ' ' . $qrsi_item['notes'] . ' ' . implode( ' ', $qrsi_item['tags'] ) ) ); ?>">
			<?php if ( ! empty( $qrsi_item['photo_id'] ) ) : ?>
				<a class="qrsi-item-photo" href="<?php echo esc_url( wp_get_attachment_image_url( $qrsi_item['photo_id'], 'large' ) ); ?>">
					<?php echo wp_get_attachment_image( $qrsi_item['photo_id'], 'thumbnail', false, array( 'alt' => esc_attr( $qrsi_item['name'] ) ) ); ?>
				</a>
			<?php endif; ?>
			<div class="qrsi-item-body">
				<span class="qrsi-item-name"><?php echo esc_html( $qrsi_item['name'] ); ?></span>
				<?php if ( '' !== $qrsi_item['notes'] ) : ?>
					<span class="qrsi-item-notes"><?php echo esc_html( $qrsi_item['notes'] ); ?></span>
				<?php endif; ?>
				<?php if ( ! empty( $qrsi_item['out'] ) ) : ?>
					<span class="qrsi-out">
						<?php
						/* translators: 1: person, 2: time ago */
						echo esc_html( sprintf( __( 'Checked out by %1$s · %2$s ago', 'qr-storage-inventory' ), $qrsi_item['out']['by'], human_time_diff( $qrsi_item['out']['at'] ) ) );
						?>
					</span>
				<?php endif; ?>
				<?php if ( $qrsi_item['tags'] ) : ?>
					<span class="qrsi-tags">
						<?php foreach ( $qrsi_item['tags'] as $qrsi_tag ) : ?>
							<span class="qrsi-tag">#<?php echo esc_html( $qrsi_tag ); ?></span>
						<?php endforeach; ?>
					</span>
				<?php endif; ?>
			</div>
			<?php if ( '' !== $qrsi_item['qty'] ) : ?>
				<span class="qrsi-qty">×<?php echo esc_html( $qrsi_item['qty'] ); ?></span>
			<?php endif; ?>
		</li>
	<?php endforeach; ?>
</ul>
