<?php
/**
 * Phone app shell. Available: $config (array).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$qrsi_v = '?ver=' . QRSI_VERSION;
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<meta name="robots" content="noindex, nofollow">
	<meta name="theme-color" content="#edf0f5" media="(prefers-color-scheme: light)">
	<meta name="theme-color" content="#0e1119" media="(prefers-color-scheme: dark)">
	<link rel="preload" href="<?php echo esc_url( QRSI_URL . 'assets/app/fonts/archivo-latin-wdth-normal.woff2' ); ?>" as="font" type="font/woff2" crossorigin>
	<link rel="preload" href="<?php echo esc_url( QRSI_URL . 'assets/app/fonts/inter.woff2' ); ?>" as="font" type="font/woff2" crossorigin>
	<meta name="color-scheme" content="light dark">
	<meta name="apple-mobile-web-app-capable" content="yes">
	<meta name="mobile-web-app-capable" content="yes">
	<meta name="apple-mobile-web-app-status-bar-style" content="default">
	<meta name="apple-mobile-web-app-title" content="SI Storage">
	<title>SI Storage</title>
	<link rel="manifest" href="<?php echo esc_url( QRSI_App::manifest_url() ); ?>">
	<link rel="icon" type="image/png" sizes="192x192" href="<?php echo esc_url( QRSI_URL . 'assets/app/icons/icon-192.png' ); ?>">
	<link rel="apple-touch-icon" href="<?php echo esc_url( QRSI_URL . 'assets/app/icons/apple-touch-icon.png' ); ?>">
	<link rel="stylesheet" href="<?php echo esc_url( QRSI_URL . 'assets/app/app.css' . $qrsi_v ); ?>">
	<link rel="stylesheet" href="<?php echo esc_url( QRSI_URL . 'assets/app/si-studio.css' . $qrsi_v ); ?>">
	<script>/* Light or dark before the first paint, so the start screen doesn't flash (app.js does the rest). */try{var a=JSON.parse(localStorage.getItem('si-appearance'))||{},m=a.v?a.mode:(a.mode&&a.mode!=='system'?a.mode:'dark');if(m&&m!=='system'){document.documentElement.dataset.mode=m;}if(a.v&&a.theme&&a.theme!=='show'){document.documentElement.dataset.theme=a.theme;}else{document.documentElement.classList.add('si-studio');}}catch(e){document.documentElement.dataset.mode='dark';}</script>
</head>
<body>
	<div id="app" class="app" aria-live="polite">
		<div class="boot">
			<span class="boot-mark"><?php echo QRSI_Container::tile_svg(); // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG. ?></span>
		</div>
	</div>
	<noscript><p style="padding:24px;font-family:sans-serif"><?php esc_html_e( 'SI Storage needs JavaScript turned on.', 'qr-storage-inventory' ); ?></p></noscript>
	<script>window.SI_CONFIG = <?php echo wp_json_encode( $config, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP ); ?>;</script>
	<script src="<?php echo esc_url( QRSI_URL . 'assets/vendor/qrcode.js' . $qrsi_v ); ?>"></script>
	<script src="<?php echo esc_url( QRSI_URL . 'assets/js/qr-render.js' . $qrsi_v ); ?>"></script>
	<script src="<?php echo esc_url( QRSI_URL . 'assets/vendor/jsQR.js' . $qrsi_v ); ?>" defer></script>
	<script src="<?php echo esc_url( QRSI_URL . 'assets/app/si-motion.js' . $qrsi_v ); ?>" defer></script>
	<script src="<?php echo esc_url( QRSI_URL . 'assets/app/app.js' . $qrsi_v ); ?>" defer></script>
</body>
</html>
