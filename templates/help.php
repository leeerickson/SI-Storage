<?php
/**
 * Help & user guide as a standalone page (opened from the phone app or shared with helpers).
 * Available: $from_app (bool).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$in_admin = false;
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<meta name="robots" content="noindex, nofollow">
	<meta name="color-scheme" content="light dark">
	<meta name="theme-color" content="#0e1119">
	<title><?php esc_html_e( 'SI Storage Help', 'qr-storage-inventory' ); ?></title>
	<link rel="icon" type="image/png" sizes="192x192" href="<?php echo esc_url( QRSI_URL . 'assets/app/icons/icon-192.png' ); ?>">
	<link rel="stylesheet" href="<?php echo esc_url( QRSI_URL . 'assets/css/help.css?ver=' . QRSI_VERSION ); ?>">
</head>
<body class="qrsi-help-page">
	<header class="hp-top">
		<div class="hp-top-in">
			<?php if ( $from_app ) : ?>
				<a class="hp-back" href="<?php echo esc_url( QRSI_App::url() ); ?>">
					<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>
					<?php esc_html_e( 'Back to the app', 'qr-storage-inventory' ); ?>
				</a>
			<?php endif; ?>
			<span class="hp-brand"><span class="hp-mark"><?php echo QRSI_Container::tile_svg(); // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG. ?></span>SI Storage Help</span>
		</div>
	</header>
	<?php include QRSI_DIR . 'templates/help-content.php'; ?>
</body>
</html>
