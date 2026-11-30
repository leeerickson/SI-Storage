<?php
/**
 * Shared document start for public pages. Expects $qrsi_title (string) and optional $qrsi_code.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex, nofollow">
	<meta name="theme-color" content="#0b1220">
	<title><?php echo esc_html( $qrsi_title . ' – ' . get_bloginfo( 'name' ) ); ?></title>
	<link rel="stylesheet" href="<?php echo esc_url( QRSI_URL . 'assets/css/public.css?ver=' . QRSI_VERSION ); ?>">
</head>
<body class="qrsi-page">
<div class="qrsi-bar">
	<div class="qrsi-bar-inner">
		<span class="qrsi-bar-mark"><?php echo QRSI_Container::logo_svg(); // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG. ?></span>
		<span class="qrsi-bar-site"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></span>
		<?php if ( ! empty( $qrsi_code ) ) : ?>
			<span class="qrsi-bar-code"><?php echo esc_html( $qrsi_code ); ?></span>
		<?php endif; ?>
	</div>
</div>
<main class="qrsi-wrap">
