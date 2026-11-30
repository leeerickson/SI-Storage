<?php
/**
 * Read-only shared view. Available: $share (array), $containers (array).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$qrsi_title = $share['name'];
$qrsi_code  = '';
$qrsi_total = 0;
foreach ( $containers as $qrsi_c ) {
	$qrsi_total += count( $qrsi_c['items'] );
}
include __DIR__ . '/parts/page-start.php';
?>
	<header class="qrsi-header">
		<p class="qrsi-eyebrow"><?php esc_html_e( 'Shared with you', 'qr-storage-inventory' ); ?></p>
		<h1><?php echo esc_html( $share['name'] ); ?></h1>
		<p class="qrsi-location">
			<?php
			echo esc_html(
				sprintf(
					/* translators: 1: containers, 2: items, 3: date */
					__( '%1$s · %2$s · link expires %3$s', 'qr-storage-inventory' ),
					sprintf( _n( '%d container', '%d containers', count( $containers ), 'qr-storage-inventory' ), count( $containers ) ),
					sprintf( _n( '%d item', '%d items', $qrsi_total, 'qr-storage-inventory' ), $qrsi_total ),
					wp_date( get_option( 'date_format' ), $share['expires'] )
				)
			);
			?>
		</p>
	</header>
	<?php if ( $qrsi_total > 8 ) : ?>
		<input type="search" class="qrsi-filter" placeholder="<?php esc_attr_e( 'Find an item…', 'qr-storage-inventory' ); ?>" aria-label="<?php esc_attr_e( 'Filter items', 'qr-storage-inventory' ); ?>">
	<?php endif; ?>
	<?php if ( ! $containers ) : ?>
		<section class="qrsi-card qrsi-notice"><p><?php esc_html_e( 'There’s nothing to show here right now.', 'qr-storage-inventory' ); ?></p></section>
	<?php endif; ?>
	<?php foreach ( $containers as $qrsi_c ) : ?>
		<section class="qrsi-card qrsi-box">
			<div class="qrsi-items-head">
				<h3><?php echo esc_html( ( $qrsi_c['number'] ? '#' . $qrsi_c['number'] . ' · ' : '' ) . $qrsi_c['title'] ); ?></h3>
				<span class="qrsi-count"><?php echo esc_html( count( $qrsi_c['items'] ) ); ?></span>
			</div>
			<?php if ( $qrsi_c['location'] ) : ?>
				<p class="qrsi-sub"><?php echo esc_html( $qrsi_c['location'] ); ?></p>
			<?php endif; ?>
			<?php
			$qrsi_items = $qrsi_c['items'];
			if ( $qrsi_items ) {
				include __DIR__ . '/parts/items.php';
			} else {
				echo '<p class="qrsi-empty">' . esc_html__( 'Empty', 'qr-storage-inventory' ) . '</p>';
			}
			?>
		</section>
	<?php endforeach; ?>
	<p class="qrsi-no-match" hidden><?php esc_html_e( 'No items match.', 'qr-storage-inventory' ); ?></p>
	<?php include __DIR__ . '/parts/filter-script.php'; ?>
<?php
include __DIR__ . '/parts/page-end.php';
