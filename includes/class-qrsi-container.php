<?php
/**
 * Storage container post type and data helpers.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class QRSI_Container {

	const POST_TYPE = 'qrsi_container';

	const META_CODE        = '_qrsi_code';
	const META_LOCATION    = '_qrsi_location';
	const META_DESCRIPTION = '_qrsi_description';
	const META_ITEMS       = '_qrsi_items';
	const META_REV         = '_qrsi_rev';
	const META_NUMBER      = '_qrsi_number';
	const META_DEST        = '_qrsi_dest';
	const META_MOVE_STATUS = '_qrsi_move_status';

	const OPTION_VISIBILITY = 'qrsi_visibility';
	const OPTION_BASE       = 'qrsi_url_base';
	const OPTION_CURRENCY   = 'qrsi_currency';
	const OPTION_MOVE       = 'qrsi_move';

	const MOVE_STATUSES = array( 'packed', 'loaded', 'unloaded' );

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_post_type' ) );
		// Every container needs a code before it can have a QR label.
		add_action( 'save_post_' . self::POST_TYPE, array( __CLASS__, 'ensure_code' ), 5 );
	}

	public static function register_post_type() {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'             => array(
					'name'               => __( 'Storage Containers', 'qr-storage-inventory' ),
					'singular_name'      => __( 'Storage Container', 'qr-storage-inventory' ),
					'menu_name'          => __( 'SI Storage', 'qr-storage-inventory' ),
					'add_new'            => __( 'Add Container', 'qr-storage-inventory' ),
					'add_new_item'       => __( 'Add New Container', 'qr-storage-inventory' ),
					'edit_item'          => __( 'Edit Container', 'qr-storage-inventory' ),
					'new_item'           => __( 'New Container', 'qr-storage-inventory' ),
					'view_item'          => __( 'View Container', 'qr-storage-inventory' ),
					'search_items'       => __( 'Search Containers', 'qr-storage-inventory' ),
					'not_found'          => __( 'No containers found.', 'qr-storage-inventory' ),
					'not_found_in_trash' => __( 'No containers found in Trash.', 'qr-storage-inventory' ),
					'all_items'          => __( 'All Containers', 'qr-storage-inventory' ),
				),
				// Container pages are served only through their unguessable QR URL
				// (see QRSI_Frontend), never through normal post permalinks or archives.
				'public'             => false,
				'publicly_queryable' => false,
				'exclude_from_search'=> true,
				'show_ui'            => true,
				'show_in_menu'       => 'qrsi-dashboard', // Listed under the SI Storage menu.
				'show_in_rest'       => false,
				'supports'           => array( 'title', 'thumbnail' ),
				'capability_type'    => 'post',
				'map_meta_cap'       => true,
			)
		);
	}

	/**
	 * Give a container a random, URL-safe code if it doesn't have one.
	 */
	public static function ensure_code( $post_id ) {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		if ( ! get_post_meta( $post_id, self::META_CODE, true ) ) {
			update_post_meta( $post_id, self::META_CODE, self::generate_unique_code() );
		}
		if ( ! get_post_meta( $post_id, self::META_NUMBER, true ) && 'auto-draft' !== get_post_status( $post_id ) ) {
			self::assign_number( $post_id );
		}
	}

	/** Box numbers (#1, #2 …) make moving day and shelf labels easier. */
	public static function assign_number( $post_id ) {
		$next = max( 1, (int) get_option( 'qrsi_next_number', 1 ) );
		update_post_meta( $post_id, self::META_NUMBER, $next );
		update_option( 'qrsi_next_number', $next + 1, false );
		return $next;
	}

	public static function get_number( $post_id ) {
		return (int) get_post_meta( $post_id, self::META_NUMBER, true );
	}

	public static function moving() {
		$m = get_option( self::OPTION_MOVE, array() );
		return array(
			'active' => ! empty( $m['active'] ),
			'name'   => isset( $m['name'] ) ? (string) $m['name'] : '',
		);
	}

	public static function currency() {
		$c = (string) get_option( self::OPTION_CURRENCY, '$' );
		return '' === $c ? '$' : $c;
	}

	public static function format_money( $amount ) {
		return self::currency() . number_format_i18n( (float) $amount, 2 );
	}

	public static function generate_unique_code() {
		$alphabet = 'abcdefghjkmnpqrstuvwxyz23456789'; // No look-alike characters.
		do {
			$code = '';
			for ( $i = 0; $i < 10; $i++ ) {
				$code .= $alphabet[ random_int( 0, strlen( $alphabet ) - 1 ) ];
			}
		} while ( self::find_by_code( $code, 'any' ) || ( class_exists( 'QRSI_Blank' ) && QRSI_Blank::is_blank( $code ) ) );
		return $code;
	}

	public static function regenerate_code( $post_id ) {
		$code = self::generate_unique_code();
		update_post_meta( $post_id, self::META_CODE, $code );
		return $code;
	}

	/**
	 * @return WP_Post|null
	 */
	public static function find_by_code( $code, $status = 'publish' ) {
		$code = sanitize_key( $code );
		if ( '' === $code ) {
			return null;
		}
		$posts = get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => $status,
				'posts_per_page' => 1,
				'no_found_rows'  => true,
				'meta_key'       => self::META_CODE,
				'meta_value'     => $code,
			)
		);
		return $posts ? $posts[0] : null;
	}

	public static function get_code( $post_id ) {
		return (string) get_post_meta( $post_id, self::META_CODE, true );
	}

	/** Code formatted for people to read and type, e.g. "K7M2P Q9XRA". */
	public static function format_code( $code ) {
		return trim( chunk_split( strtoupper( $code ), 5, ' ' ) );
	}

	public static function url_base() {
		$base = get_option( self::OPTION_BASE, 'storage' );
		$base = trim( sanitize_title( $base ), '/' );
		return $base ? $base : 'storage';
	}

	/**
	 * The URL encoded in the container's QR code.
	 */
	public static function get_url( $post_id ) {
		$code = self::get_code( $post_id );
		if ( ! $code ) {
			return '';
		}
		if ( get_option( 'permalink_structure' ) ) {
			return home_url( user_trailingslashit( self::url_base() . '/' . $code ) );
		}
		return add_query_arg( QRSI_Frontend::QUERY_VAR, $code, home_url( '/' ) );
	}

	/**
	 * Items in full shape (see QRSI_Items). Items saved by older versions get permanent ids here.
	 */
	public static function get_items( $post_id ) {
		$raw = get_post_meta( $post_id, self::META_ITEMS, true );
		if ( ! is_array( $raw ) || ! $raw ) {
			return array();
		}
		$items = QRSI_Items::normalize_list( $raw );
		$needs = false;
		foreach ( $raw as $r ) {
			if ( ! is_array( $r ) || empty( $r['id'] ) || ! array_key_exists( 'tags', $r ) ) {
				$needs = true;
				break;
			}
		}
		if ( $needs ) {
			update_post_meta( $post_id, self::META_ITEMS, $items ); // Persist ids so they stay stable.
		}
		return $items;
	}

	/** Clean submitted items (expects slashed input, like $_POST). */
	public static function sanitize_items( $raw ) {
		return QRSI_Items::normalize_list( is_array( $raw ) ? wp_unslash( $raw ) : array() );
	}

	/**
	 * Replace a container's items, log what changed, and bump its revision.
	 *
	 * @param array      $items  New items.
	 * @param array|null $events Activity events; computed from the difference when null.
	 */
	public static function save_items( $post_id, $items, $events = null ) {
		$items = QRSI_Items::normalize_list( $items );
		if ( null === $events ) {
			$events = QRSI_Items::diff( self::get_items( $post_id ), $items );
		}
		update_post_meta( $post_id, self::META_ITEMS, $items );
		self::bump_rev( $post_id );
		QRSI_Activity::log( $post_id, $events );
	}

	/**
	 * Apply change operations (see QRSI_Items::apply_ops) to a container and save.
	 */
	public static function apply_ops( $post_id, $ops ) {
		$user   = wp_get_current_user();
		$result = QRSI_Items::apply_ops( self::get_items( $post_id ), $ops, array( 'id' => $user->ID, 'name' => $user->display_name ) );
		if ( $result['applied'] ) {
			self::save_items( $post_id, $result['items'], $result['events'] );
		}
		return $result;
	}

	/** Total replacement value of a list of items (value × numeric quantity). */
	public static function items_value( $items ) {
		$total = 0.0;
		foreach ( $items as $item ) {
			if ( '' !== $item['value'] ) {
				$n      = QRSI_Items::qty_number( $item['qty'] );
				$total += (float) $item['value'] * ( null === $n ? 1 : $n );
			}
		}
		return $total;
	}

	public static function bump_rev( $post_id ) {
		update_post_meta( $post_id, self::META_REV, self::get_rev( $post_id ) + 1 );
	}

	public static function get_rev( $post_id ) {
		return (int) get_post_meta( $post_id, self::META_REV, true );
	}

	/**
	 * A container as plain data, used by the phone app's REST API.
	 */
	public static function to_array( $post ) {
		$post  = get_post( $post );
		$items = array();
		$raw   = self::get_items( $post->ID );
		foreach ( $raw as $item ) {
			$photo_id   = (int) $item['photo_id'];
			$receipt_id = (int) $item['receipt_id'];
			$items[]    = array_merge(
				$item,
				array(
					'thumb'   => $photo_id ? (string) wp_get_attachment_image_url( $photo_id, 'thumbnail' ) : '',
					'photo'   => $photo_id ? (string) wp_get_attachment_image_url( $photo_id, 'large' ) : '',
					'receipt' => $receipt_id ? (string) wp_get_attachment_image_url( $receipt_id, 'large' ) : '',
					'low'     => QRSI_Items::is_low( $item ),
					'photos'  => array_values(
						array_filter(
							array_map(
								function ( $gid ) {
									$thumb = wp_get_attachment_image_url( $gid, 'thumbnail' );
									return $thumb ? array( 'id' => $gid, 'thumb' => $thumb, 'full' => (string) wp_get_attachment_image_url( $gid, 'large' ) ) : null;
								},
								$item['gallery']
							)
						)
					),
				)
			);
		}
		$photo_id = (int) get_post_thumbnail_id( $post );
		return array(
			'id'          => $post->ID,
			'title'       => html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ),
			'code'        => self::get_code( $post->ID ),
			'url'         => self::get_url( $post->ID ),
			'location'    => (string) get_post_meta( $post->ID, self::META_LOCATION, true ),
			'location_id' => QRSI_Locations::container_term( $post->ID ),
			'description' => (string) get_post_meta( $post->ID, self::META_DESCRIPTION, true ),
			'status'      => $post->post_status,
			'number'      => self::get_number( $post->ID ),
			'dest'        => (string) get_post_meta( $post->ID, self::META_DEST, true ),
			'move_status' => (string) get_post_meta( $post->ID, self::META_MOVE_STATUS, true ),
			'value'       => self::items_value( $raw ),
			'items'       => $items,
			'photo_id'    => $photo_id,
			'photo'       => $photo_id ? (string) wp_get_attachment_image_url( $photo_id, 'large' ) : '',
			'thumb'       => $photo_id ? (string) wp_get_attachment_image_url( $photo_id, 'medium' ) : '',
			'rev'         => self::get_rev( $post->ID ),
			'modified'    => get_post_modified_time( 'c', true, $post ),
			'can_edit'    => current_user_can( 'edit_post', $post->ID ),
			'collection_id' => QRSI_Access::collection_of( $post->ID ),
			'private'     => QRSI_Access::is_private( $post->ID ),
			'owner_id'    => (int) $post->post_author,
			'owner'       => (string) get_the_author_meta( 'display_name', $post->post_author ),
		);
	}

	/**
	 * Brand mark: a box with a QR finder corner. Used for the admin menu and the app.
	 */
	public static function logo_svg( $color = 'currentColor' ) {
		return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="' . $color . '" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true">'
			. '<path d="M3.5 7.5 12 3l8.5 4.5v9L12 21l-8.5-4.5z"/><path d="M3.5 7.5 12 12l8.5-4.5M12 12v9"/>'
			. '<rect x="14.6" y="12.9" width="3.4" height="3.4" rx=".6" fill="' . $color . '" stroke="none"/></svg>';
	}

	/**
	 * The app icon in colour: the studio family tile (tools/studio-icons.js) with an orange lead strip and a QR corner. Used as the
	 * brand mark on screen; printed labels and the admin menu keep the single-colour box (logo_svg).
	 */
	public static function tile_svg() {
		return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512" aria-hidden="true"><rect x="16" y="16" width="480" height="480" rx="100" fill="#1A1F33"/><radialGradient id="glow-storage"><stop offset="0" stop-color="#F07B24" stop-opacity=".55"/><stop offset="1" stop-color="#F07B24" stop-opacity="0"/></radialGradient><circle cx="392" cy="138" r="92" fill="url(#glow-storage)"/><g transform="rotate(-5 256 256)"><rect x="92" y="142" width="248" height="58" rx="9" fill="#F07B24"/><rect x="158" y="232" width="262" height="58" rx="9" fill="#F4C200"/><rect x="110" y="322" width="246" height="58" rx="9" fill="#1BA8BC"/></g><rect x="352" y="98" width="80" height="80" rx="14" fill="#F2F3F8"/><rect x="368" y="114" width="48" height="48" rx="6" fill="#1A1F33"/><rect x="379" y="125" width="26" height="26" rx="4" fill="#F2F3F8"/></svg>';
	}

	public static function menu_icon() {
		// WordPress recolours data-URI SVG menu icons to match the admin colour scheme.
		return 'data:image/svg+xml;base64,' . base64_encode( self::logo_svg( '#a7aaad' ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
	}

	/**
	 * Turn an "ids" request value ("12,15,40" or "all") into container IDs the current user may edit.
	 *
	 * @param string $raw     Comma-separated IDs, or "all".
	 * @param string $orderby "title" or "location".
	 * @return int[]
	 */
	public static function resolve_ids( $raw, $orderby = 'title' ) {
		$raw  = trim( (string) $raw );
		$args = array(
			'post_type'      => self::POST_TYPE,
			'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'orderby'        => 'title',
			'order'          => 'ASC',
		);
		if ( 'all' !== $raw ) {
			$ids = array_filter( array_map( 'absint', explode( ',', $raw ) ) );
			if ( ! $ids ) {
				return array();
			}
			$args['post__in'] = $ids;
		}
		$ids = get_posts( $args );

		if ( 'location' === $orderby ) {
			// Group by location, then name, so a report reads like a walk through the space.
			$keyed = array();
			foreach ( $ids as $id ) {
				$keyed[ $id ] = strtolower( get_post_meta( $id, self::META_LOCATION, true ) . "\0" . get_the_title( $id ) );
			}
			asort( $keyed, SORT_NATURAL );
			$ids = array_keys( $keyed );
		}

		return array_values(
			array_filter(
				$ids,
				function ( $id ) {
					return current_user_can( 'edit_post', $id ) && QRSI_Access::can_see( $id );
				}
			)
		);
	}

	/**
	 * Whether the current visitor may see container contents, based on the plugin setting.
	 */
	public static function current_user_can_view() {
		switch ( get_option( self::OPTION_VISIBILITY, 'public' ) ) {
			case 'logged_in':
				return is_user_logged_in();
			case 'editors':
				return current_user_can( 'edit_posts' );
			case 'public':
			default:
				return true;
		}
	}
}
