<?php
/**
 * Removes plugin settings on uninstall. Containers (and their items) are kept
 * so an accidental uninstall doesn't wipe your inventory; delete them from
 * Storage → All Containers first if you want them gone.
 */
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}
delete_option( 'qrsi_visibility' );
delete_option( 'qrsi_url_base' );
delete_option( 'qrsi_flush_rewrite' );
delete_option( 'qrsi_version' );
delete_option( 'qrsi_activity_db' );
delete_option( 'qrsi_shares' );
delete_option( 'qrsi_ai_key' );
delete_option( 'qrsi_ai_model' );
delete_option( 'qrsi_move' );
delete_option( 'qrsi_currency' );
delete_option( 'qrsi_blank_codes' );
delete_option( 'qrsi_barcode_lookup' );
// The activity history table is removed; containers, items and places are kept.
global $wpdb;
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}qrsi_activity" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
