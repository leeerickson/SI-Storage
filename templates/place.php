<?php
/**
 * Page shown when a place's QR label is scanned. Available: $place (array).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$qrsi_title = $place['name'];
$qrsi_code  = $place['code'];
$qrsi_total = 0;
foreach ( $place['containers'] as $qrsi_c ) {
	$qrsi_total += count( $qrsi_c['items'] );
}
include __DIR__ . '/parts/page-start.php';
?>
	<header class="qrsi-header">
		<p class="qrsi-eyebrow"><?php esc_html_e( 'Place', 'qr-storage-inventory' ); ?></p>
		<h1><?php echo esc_html( $place['name'] ); ?></h1>
		<?php if ( $place['path'] !== $place['name'] ) : ?>
			<p class="qrsi-location"><?php echo esc_html( $place['path'] ); ?></p>
		<?php endif; ?>
		<p class="qrsi-location">
			<?php
			/* translators: 1: number of containers, 2: number of items */
			echo esc_html( sprintf( __( '%1$s · %2$s', 'qr-storage-inventory' ), sprintf( _n( '%d container', '%d containers', count( $place['containers'] ), 'qr-storage-inventory' ), count( $place['containers'] ) ), sprintf( _n( '%d item', '%d items', $qrsi_total, 'qr-storage-inventory' ), $qrsi_total ) ) );
			?>
		</p>
	</header>

	<?php if ( $place['children'] ) : ?>
		<section class="qrsi-card">
			<h2><?php esc_html_e( 'Places inside', 'qr-storage-inventory' ); ?></h2>
			<ul class="qrsi-links">
				<?php foreach ( $place['children'] as $qrsi_child ) : ?>
					<li><a href="<?php echo esc_url( $qrsi_child['url'] ); ?>"><?php echo esc_html( $qrsi_child['name'] ); ?> <span aria-hidden="true">→</span></a></li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endif; ?>

	<?php if ( ! $place['containers'] ) : ?>
		<section class="qrsi-card qrsi-notice"><p><?php esc_html_e( 'Nothing is stored here yet.', 'qr-storage-inventory' ); ?></p></section>
	<?php endif; ?>

	<?php if ( $qrsi_total > 8 ) : ?>
		<input type="search" class="qrsi-filter" placeholder="<?php esc_attr_e( 'Find an item here…', 'qr-storage-inventory' ); ?>" aria-label="<?php esc_attr_e( 'Filter items', 'qr-storage-inventory' ); ?>">
	<?php endif; ?>

	<?php foreach ( $place['containers'] as $qrsi_c ) : ?>
		<section class="qrsi-card qrsi-box">
			<div class="qrsi-items-head">
				<h3><a href="<?php echo esc_url( $qrsi_c['url'] ); ?>"><?php echo esc_html( ( $qrsi_c['number'] ? '#' . $qrsi_c['number'] . ' · ' : '' ) . $qrsi_c['title'] ); ?></a></h3>
				<span class="qrsi-count"><?php echo esc_html( count( $qrsi_c['items'] ) ); ?></span>
			</div>
			<?php if ( $qrsi_c['location'] !== $place['path'] ) : ?>
				<p class="qrsi-sub"><?php echo esc_html( $qrsi_c['location'] ); ?></p>
			<?php endif; ?>
			<?php
			$qrsi_items = $qrsi_c['items'];
			include __DIR__ . '/parts/items.php';
			?>
		</section>
	<?php endforeach; ?>
	<p class="qrsi-no-match" hidden><?php esc_html_e( 'No items match.', 'qr-storage-inventory' ); ?></p>

	<?php if ( $place['app_url'] ) : ?>
		<footer class="qrsi-footer"><span></span><a class="qrsi-button" href="<?php echo esc_url( $place['app_url'] ); ?>"><?php esc_html_e( 'Open in app', 'qr-storage-inventory' ); ?></a></footer>
	<?php endif; ?>
	<?php include __DIR__ . '/parts/filter-script.php'; ?>
<?php
include __DIR__ . '/parts/page-end.php';
