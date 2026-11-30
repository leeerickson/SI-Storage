<?php
/**
 * Activity history: who added, removed, moved, checked out or changed what, and when.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class QRSI_Activity {

	const DB_VERSION = 1;

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'qrsi_activity';
	}

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table   = self::table();
		$charset = $wpdb->get_charset_collate();
		dbDelta(
			"CREATE TABLE {$table} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				created datetime NOT NULL,
				user_id bigint(20) unsigned NOT NULL DEFAULT 0,
				user_name varchar(100) NOT NULL DEFAULT '',
				container_id bigint(20) unsigned NOT NULL DEFAULT 0,
				container_title varchar(200) NOT NULL DEFAULT '',
				action varchar(20) NOT NULL DEFAULT '',
				item varchar(200) NOT NULL DEFAULT '',
				detail varchar(255) NOT NULL DEFAULT '',
				PRIMARY KEY  (id),
				KEY created (created),
				KEY container_id (container_id)
			) {$charset};"
		);
		update_option( 'qrsi_activity_db', self::DB_VERSION );
	}

	public static function maybe_install() {
		if ( (int) get_option( 'qrsi_activity_db' ) !== self::DB_VERSION ) {
			self::install();
		}
	}

	/**
	 * Record events for a container. Each event: { action, item, detail }.
	 */
	public static function log( $container_id, $events ) {
		global $wpdb;
		if ( ! $events ) {
			return;
		}
		$user  = wp_get_current_user();
		$title = get_the_title( $container_id );
		foreach ( $events as $e ) {
			$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				self::table(),
				array(
					'created'         => current_time( 'mysql', true ),
					'user_id'         => (int) $user->ID,
					'user_name'       => $user->ID ? substr( $user->display_name, 0, 100 ) : __( 'Import', 'qr-storage-inventory' ),
					'container_id'    => (int) $container_id,
					'container_title' => substr( (string) $title, 0, 200 ),
					'action'          => substr( (string) $e['action'], 0, 20 ),
					'item'            => substr( (string) ( isset( $e['item'] ) ? $e['item'] : '' ), 0, 200 ),
					'detail'          => substr( (string) ( isset( $e['detail'] ) ? $e['detail'] : '' ), 0, 255 ),
				)
			);
		}
	}

	/**
	 * Most recent events, newest first.
	 *
	 * @return array[]
	 */
	public static function recent( $limit = 50, $container_id = 0, $before_id = 0 ) {
		global $wpdb;
		$table = self::table();
		$where = '1=1';
		$args  = array();
		if ( $container_id ) {
			$where .= ' AND container_id = %d';
			$args[] = (int) $container_id;
		}
		if ( $before_id ) {
			$where .= ' AND id < %d';
			$args[] = (int) $before_id;
		}
		$args[] = max( 1, min( 200, (int) $limit ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE {$where} ORDER BY id DESC LIMIT %d", $args ), ARRAY_A );
		$out  = array();
		foreach ( (array) $rows as $r ) {
			$out[] = array(
				'id'           => (int) $r['id'],
				'at'           => strtotime( $r['created'] . ' UTC' ),
				'user'         => $r['user_name'],
				'container_id' => (int) $r['container_id'],
				'container'    => $r['container_title'],
				'action'       => $r['action'],
				'item'         => $r['item'],
				'detail'       => $r['detail'],
			);
		}
		return $out;
	}

	/** One-line, human description of an event. */
	public static function describe( $e ) {
		$item = $e['item'];
		switch ( $e['action'] ) {
			case 'add':
				return sprintf( __( 'added %1$s %2$s', 'qr-storage-inventory' ), $item, $e['detail'] );
			case 'remove':
				return sprintf( __( 'removed %s', 'qr-storage-inventory' ), $item );
			case 'qty':
				return sprintf( __( 'changed %1$s quantity %2$s', 'qr-storage-inventory' ), $item, $e['detail'] );
			case 'rename':
				return sprintf( __( 'renamed %s', 'qr-storage-inventory' ), $e['detail'] );
			case 'edit':
				return sprintf( __( 'edited %s', 'qr-storage-inventory' ), $item );
			case 'checkout':
				return sprintf( __( 'checked out %1$s (%2$s)', 'qr-storage-inventory' ), $item, $e['detail'] );
			case 'checkin':
				return sprintf( __( 'returned %s', 'qr-storage-inventory' ), $item );
			case 'move_out':
				return sprintf( __( 'moved %1$s to %2$s', 'qr-storage-inventory' ), $item, $e['detail'] );
			case 'move_in':
				return sprintf( __( 'moved %1$s here from %2$s', 'qr-storage-inventory' ), $item, $e['detail'] );
			case 'created':
				return __( 'created this container', 'qr-storage-inventory' );
			default:
				return trim( $e['action'] . ' ' . $item );
		}
	}
}
