<?php
/**
 * The page shown when a container's QR code is scanned.
 *
 * Available: $container (array|null) or $notice (array with title/message).
 * Themes can override this by placing qr-storage-inventory/container.php in the theme folder.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$qrsi_override = locate_template( 'qr-storage-inventory/container.php' );
if ( $qrsi_override && __FILE__ !== $qrsi_override ) {
	include $qrsi_override;
	return;
}

$qrsi_page_title = $container ? $container['title'] : $notice['title'];
$qrsi_item_count = $container ? count( $container['items'] ) : 0;
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex, nofollow">
	<meta name="theme-color" content="#0b1220">
	<title><?php echo esc_html( $qrsi_page_title . ' – ' . get_bloginfo( 'name' ) ); ?></title>
	<link rel="stylesheet" href="<?php echo esc_url( QRSI_URL . 'assets/css/public.css?ver=' . QRSI_VERSION ); ?>">
</head>
<body class="qrsi-page">
<div class="qrsi-bar">
	<div class="qrsi-bar-inner">
		<span class="qrsi-bar-mark"><?php echo QRSI_Container::logo_svg(); // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG. ?></span>
		<span class="qrsi-bar-site"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></span>
		<?php if ( $container && $container['code'] ) : ?>
			<span class="qrsi-bar-code"><?php echo esc_html( $container['code'] ); ?></span>
		<?php endif; ?>
	</div>
</div>
<main class="qrsi-wrap">

<?php if ( ! $container ) : ?>
	<section class="qrsi-card qrsi-notice">
		<h1><?php echo esc_html( $notice['title'] ); ?></h1>
		<p><?php echo esc_html( $notice['message'] ); ?></p>
		<?php if ( ! empty( $notice['action'] ) ) : ?>
			<p style="margin-top:18px"><a class="qrsi-button" href="<?php echo esc_url( $notice['action']['url'] ); ?>"><?php echo esc_html( $notice['action']['label'] ); ?></a></p>
		<?php endif; ?>
	</section>
<?php else : ?>

	<header class="qrsi-header">
		<p class="qrsi-eyebrow"><?php echo esc_html( ! empty( $container['number'] ) ? sprintf( __( 'Container #%d', 'qr-storage-inventory' ), $container['number'] ) : __( 'Storage container', 'qr-storage-inventory' ) ); ?></p>
		<h1><?php echo esc_html( $container['title'] ); ?></h1>
		<?php if ( $container['location'] ) : ?>
			<p class="qrsi-location">
				<svg aria-hidden="true" viewBox="0 0 24 24" width="16" height="16"><path fill="currentColor" d="M12 2a7 7 0 0 0-7 7c0 5.25 7 13 7 13s7-7.75 7-13a7 7 0 0 0-7-7Zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5Z"/></svg>
				<?php echo esc_html( $container['location'] ); ?>
			</p>
		<?php endif; ?>
		<?php if ( 'publish' !== $container['post']->post_status ) : ?>
			<p class="qrsi-draft"><?php esc_html_e( 'Not published — only editors can see this page.', 'qr-storage-inventory' ); ?></p>
		<?php endif; ?>
	</header>

	<?php if ( $container['photo_id'] ) : ?>
		<figure class="qrsi-photo">
			<?php echo wp_get_attachment_image( $container['photo_id'], 'large', false, array( 'alt' => esc_attr( $container['title'] ) ) ); ?>
		</figure>
	<?php endif; ?>

	<?php if ( $container['description'] ) : ?>
		<section class="qrsi-card qrsi-description">
			<?php echo wp_kses_post( wpautop( $container['description'] ) ); ?>
		</section>
	<?php endif; ?>

	<section class="qrsi-card">
		<div class="qrsi-items-head">
			<h2><?php esc_html_e( 'Contents', 'qr-storage-inventory' ); ?></h2>
			<span class="qrsi-count">
				<?php
				/* translators: %d: number of items */
				echo esc_html( sprintf( _n( '%d item', '%d items', $qrsi_item_count, 'qr-storage-inventory' ), $qrsi_item_count ) );
				?>
			</span>
		</div>

		<?php if ( ! $container['items'] ) : ?>
			<p class="qrsi-empty"><?php esc_html_e( 'Nothing has been added to this container yet.', 'qr-storage-inventory' ); ?></p>
		<?php else : ?>
			<?php if ( $qrsi_item_count > 8 ) : ?>
				<input type="search" class="qrsi-filter" placeholder="<?php esc_attr_e( 'Filter items…', 'qr-storage-inventory' ); ?>" aria-label="<?php esc_attr_e( 'Filter items', 'qr-storage-inventory' ); ?>">
			<?php endif; ?>
			<?php
			$qrsi_items = $container['items'];
			include QRSI_DIR . 'templates/parts/items.php';
			?>
			<p class="qrsi-no-match" hidden><?php esc_html_e( 'No items match.', 'qr-storage-inventory' ); ?></p>
		<?php endif; ?>
	</section>

	<footer class="qrsi-footer">
		<span>
			<?php
			/* translators: %s: date */
			echo esc_html( sprintf( __( 'Updated %s', 'qr-storage-inventory' ), $container['updated'] ) );
			?>
		</span>
		<?php if ( $container['edit_url'] ) : ?>
			<span class="qrsi-footer-actions">
				<a class="qrsi-button is-secondary" href="<?php echo esc_url( $container['edit_url'] ); ?>"><?php esc_html_e( 'Edit in WordPress', 'qr-storage-inventory' ); ?></a>
				<a class="qrsi-button" href="<?php echo esc_url( $container['app_url'] ); ?>"><?php esc_html_e( 'Open in app', 'qr-storage-inventory' ); ?></a>
			</span>
		<?php endif; ?>
	</footer>

	<?php include QRSI_DIR . 'templates/parts/filter-script.php'; ?>

<?php endif; ?>
</main>
</body>
</html>
