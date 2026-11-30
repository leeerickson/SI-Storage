<?php
/**
 * REST API used by the phone app. Namespace: qrsi/v1.
 *
 * Authentication is the normal WordPress login cookie plus a REST nonce, so the app
 * only works for people who can log in to this site and edit content.
 *
 * Item changes are sent as operations (see QRSI_Items::apply_ops) that name items by id,
 * so edits from several devices — including ones queued while offline — merge cleanly.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class QRSI_REST {

	const NS = 'qrsi/v1';

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		// Lets the app swap an expired nonce for a fresh one while the login cookie is still valid.
		add_action( 'wp_ajax_qrsi_app_nonce', array( __CLASS__, 'ajax_nonce' ) );
		add_action( 'wp_ajax_nopriv_qrsi_app_nonce', array( __CLASS__, 'ajax_nonce' ) );
	}

	public static function ajax_nonce() {
		nocache_headers();
		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'code' => 'logged_out' ), 401 );
		}
		wp_send_json_success( array( 'nonce' => wp_create_nonce( 'wp_rest' ) ) );
	}

	private static function route( $path, $methods, $callback, $permission = 'can_use_app' ) {
		register_rest_route(
			self::NS,
			$path,
			array(
				'methods'             => $methods,
				'callback'            => array( __CLASS__, $callback ),
				'permission_callback' => array( __CLASS__, $permission ),
			)
		);
	}

	public static function routes() {
		$r = WP_REST_Server::READABLE;
		$c = WP_REST_Server::CREATABLE;
		$d = WP_REST_Server::DELETABLE;

		self::route( '/bootstrap', $r, 'bootstrap' );
		self::route( '/containers', $r, 'list_containers' );
		self::route( '/containers', $c, 'create_container' );
		self::route( '/containers/(?P<id>\d+)', $r, 'get_container', 'can_edit_container' );
		self::route( '/containers/(?P<id>\d+)', $c, 'update_container', 'can_edit_container' );
		self::route( '/containers/(?P<id>\d+)', $d, 'delete_container', 'can_delete_container' );
		self::route( '/containers/(?P<id>\d+)/ops', $c, 'container_ops', 'can_edit_container' );
		self::route( '/containers/(?P<id>\d+)/move-item', $c, 'move_item', 'can_edit_container' );
		self::route( '/lookup', $r, 'lookup' );
		self::route( '/places', $r, 'list_places' );
		self::route( '/places', $c, 'create_place', 'can_manage_places' );
		self::route( '/places/(?P<id>\d+)', $c, 'update_place', 'can_manage_places' );
		self::route( '/activity', $r, 'activity' );
		self::route( '/shares', $r, 'list_shares' );
		self::route( '/shares', $c, 'create_share' );
		self::route( '/shares/(?P<token>[a-z0-9]+)', $d, 'revoke_share' );
		self::route( '/moving', $c, 'set_moving' );
		self::route( '/ai/suggest', $c, 'ai_suggest' );
		self::route( '/barcode', $r, 'barcode_lookup' );
		self::route( '/bulk', $c, 'bulk' );
		self::route( '/containers/(?P<id>\d+)/relabel', $c, 'relabel', 'can_edit_container' );
		self::route( '/collections', $r, 'list_collections' );
		self::route( '/collections', $c, 'save_collection' );
		self::route( '/collections/(?P<id>\d+)', $c, 'save_collection' );
		self::route( '/people', $r, 'people' );
	}

	/* ---------------------------------------------------------------------
	 * Permissions
	 * ------------------------------------------------------------------ */

	public static function can_use_app() {
		return current_user_can( 'edit_posts' );
	}

	public static function can_manage_places() {
		return current_user_can( 'edit_posts' );
	}

	private static function container_or_null( $id ) {
		$post = get_post( (int) $id );
		return ( $post && QRSI_Container::POST_TYPE === $post->post_type && 'trash' !== $post->post_status ) ? $post : null;
	}

	public static function can_edit_container( WP_REST_Request $request ) {
		$post = self::container_or_null( $request['id'] );
		if ( ! $post || ! QRSI_Access::can_see( $post->ID ) ) {
			return new WP_Error( 'qrsi_not_found', __( 'Container not found.', 'qr-storage-inventory' ), array( 'status' => 404 ) );
		}
		return current_user_can( 'edit_post', $post->ID );
	}

	public static function can_delete_container( WP_REST_Request $request ) {
		$post = self::container_or_null( $request['id'] );
		return $post && QRSI_Access::can_see( $post->ID ) && current_user_can( 'delete_post', $post->ID );
	}

	/* ---------------------------------------------------------------------
	 * Reading
	 * ------------------------------------------------------------------ */

	public static function all_containers() {
		$posts = get_posts(
			array(
				'post_type'      => QRSI_Container::POST_TYPE,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'posts_per_page' => -1,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);
		$out = array();
		foreach ( $posts as $post ) {
			if ( current_user_can( 'read_post', $post->ID ) && QRSI_Access::can_see( $post->ID ) ) {
				$out[] = QRSI_Container::to_array( $post );
			}
		}
		return $out;
	}

	public static function settings() {
		return array(
			'currency' => QRSI_Container::currency(),
			'moving'   => QRSI_Container::moving(),
			'ai'       => QRSI_AI::enabled(),
			'barcode'  => QRSI_Barcode::enabled(),
			'version'  => QRSI_VERSION,
			'manage'   => current_user_can( 'edit_others_posts' ),
			'me'       => get_current_user_id(),
		);
	}

	/** Everything the app needs in one request. */
	public static function bootstrap() {
		return rest_ensure_response(
			array(
				'containers' => self::all_containers(),
				'places'     => QRSI_Locations::tree(),
				'collections' => QRSI_Access::collections(),
				'settings'   => self::settings(),
				'time'       => time(),
			)
		);
	}

	public static function list_containers() {
		return rest_ensure_response( self::all_containers() );
	}

	public static function get_container( WP_REST_Request $request ) {
		return rest_ensure_response( QRSI_Container::to_array( $request['id'] ) );
	}

	/** Resolve a scanned code to a container or a place. */
	public static function lookup( WP_REST_Request $request ) {
		$code = sanitize_key( (string) $request->get_param( 'code' ) );
		$post = $code ? QRSI_Container::find_by_code( $code, array( 'publish', 'draft', 'pending', 'private' ) ) : null;
		if ( $post && current_user_can( 'read_post', $post->ID ) && QRSI_Access::can_see( $post->ID ) ) {
			return rest_ensure_response( array( 'type' => 'container', 'container' => QRSI_Container::to_array( $post ) ) );
		}
		if ( $code && QRSI_Blank::is_blank( $code ) ) {
			return rest_ensure_response( array( 'type' => 'blank', 'code' => $code ) );
		}
		$term = $code ? QRSI_Locations::find_by_code( $code ) : null;
		if ( $term ) {
			return rest_ensure_response( array( 'type' => 'place', 'place_id' => (int) $term->term_id ) );
		}
		return new WP_Error( 'qrsi_not_found', __( 'No container or place uses this QR code.', 'qr-storage-inventory' ), array( 'status' => 404 ) );
	}

	public static function activity( WP_REST_Request $request ) {
		$container = absint( $request->get_param( 'container' ) );
		if ( $container && ! current_user_can( 'edit_post', $container ) ) {
			return new WP_Error( 'qrsi_forbidden', __( 'Not allowed.', 'qr-storage-inventory' ), array( 'status' => 403 ) );
		}
		$events = array_values(
			array_filter(
				QRSI_Activity::recent( 80, $container, absint( $request->get_param( 'before' ) ) ),
				function ( $e ) {
					return ! $e['container_id'] || ! get_post( $e['container_id'] ) || QRSI_Access::can_see( $e['container_id'] );
				}
			)
		);
		return rest_ensure_response( array_slice( $events, 0, 60 ) );
	}

	/* ---------------------------------------------------------------------
	 * Containers
	 * ------------------------------------------------------------------ */

	public static function create_container( WP_REST_Request $request ) {
		$title = sanitize_text_field( (string) $request->get_param( 'title' ) );
		if ( '' === $title ) {
			return new WP_Error( 'qrsi_title_required', __( 'Give the container a name.', 'qr-storage-inventory' ), array( 'status' => 400 ) );
		}
		$post_id = wp_insert_post(
			array(
				'post_type'   => QRSI_Container::POST_TYPE,
				'post_title'  => $title,
				'post_status' => current_user_can( 'publish_posts' ) ? 'publish' : 'pending',
			),
			true
		);
		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}
		$code = sanitize_key( (string) $request->get_param( 'code' ) );
		if ( $code && QRSI_Blank::claim( $code ) ) {
			update_post_meta( $post_id, QRSI_Container::META_CODE, $code ); // Use the pre-printed label.
		}
		QRSI_Container::ensure_code( $post_id );
		self::apply_fields( $post_id, $request );
		QRSI_Activity::log( $post_id, array( array( 'action' => 'created', 'item' => '', 'detail' => '' ) ) );
		if ( is_array( $request->get_param( 'items' ) ) ) {
			QRSI_Container::save_items( $post_id, (array) $request->get_param( 'items' ) );
		}
		$response = rest_ensure_response( QRSI_Container::to_array( $post_id ) );
		$response->set_status( 201 );
		return $response;
	}

	/** Container details (not items). Last write wins; item changes go through /ops. */
	public static function update_container( WP_REST_Request $request ) {
		$post_id = (int) $request['id'];
		$update  = array( 'ID' => $post_id );
		if ( $request->has_param( 'title' ) ) {
			$title = sanitize_text_field( (string) $request->get_param( 'title' ) );
			if ( '' === $title ) {
				return new WP_Error( 'qrsi_title_required', __( 'Give the container a name.', 'qr-storage-inventory' ), array( 'status' => 400 ) );
			}
			$update['post_title'] = $title;
		}
		if ( $request->has_param( 'status' ) ) {
			$status = sanitize_key( (string) $request->get_param( 'status' ) );
			if ( in_array( $status, array( 'publish', 'draft', 'private' ), true ) && ( 'publish' !== $status || current_user_can( 'publish_post', $post_id ) ) ) {
				$update['post_status'] = $status;
			}
		}
		wp_update_post( $update ); // Also refreshes the modified date.
		self::apply_fields( $post_id, $request );
		QRSI_Container::bump_rev( $post_id );
		return rest_ensure_response( QRSI_Container::to_array( $post_id ) );
	}

	private static function apply_fields( $post_id, WP_REST_Request $request ) {
		if ( $request->has_param( 'location_id' ) ) {
			$tid = absint( $request->get_param( 'location_id' ) );
			QRSI_Locations::assign( $post_id, ( $tid && term_exists( $tid, QRSI_Locations::TAX ) ) ? $tid : 0 );
		} elseif ( $request->has_param( 'location' ) ) {
			QRSI_Locations::assign_path( $post_id, sanitize_text_field( (string) $request->get_param( 'location' ) ) );
		}
		if ( $request->has_param( 'description' ) ) {
			update_post_meta( $post_id, QRSI_Container::META_DESCRIPTION, sanitize_textarea_field( (string) $request->get_param( 'description' ) ) );
		}
		if ( $request->has_param( 'dest' ) ) {
			update_post_meta( $post_id, QRSI_Container::META_DEST, sanitize_text_field( (string) $request->get_param( 'dest' ) ) );
		}
		if ( $request->has_param( 'move_status' ) ) {
			$s = sanitize_key( (string) $request->get_param( 'move_status' ) );
			update_post_meta( $post_id, QRSI_Container::META_MOVE_STATUS, in_array( $s, QRSI_Container::MOVE_STATUSES, true ) ? $s : '' );
		}
		if ( $request->has_param( 'collection_id' ) ) {
			QRSI_Access::set_collection( $post_id, absint( $request->get_param( 'collection_id' ) ) );
		}
		if ( $request->has_param( 'private' ) ) {
			QRSI_Access::set_private( $post_id, (bool) $request->get_param( 'private' ) );
		}
		if ( $request->has_param( 'owner' ) && absint( $request->get_param( 'owner' ) ) ) {
			QRSI_Access::set_owner( $post_id, absint( $request->get_param( 'owner' ) ) );
		}
		if ( $request->has_param( 'photo_id' ) ) {
			$photo_id = absint( $request->get_param( 'photo_id' ) );
			if ( $photo_id && wp_attachment_is_image( $photo_id ) ) {
				set_post_thumbnail( $post_id, $photo_id );
			} elseif ( ! $photo_id ) {
				delete_post_thumbnail( $post_id );
			}
		}
	}

	public static function container_ops( WP_REST_Request $request ) {
		$post_id = (int) $request['id'];
		$ops     = $request->get_param( 'ops' );
		if ( ! is_array( $ops ) || ! $ops ) {
			return new WP_Error( 'qrsi_bad_ops', __( 'No changes sent.', 'qr-storage-inventory' ), array( 'status' => 400 ) );
		}
		// Only accept photos and receipts that are real images in the media library.
		foreach ( $ops as &$op ) {
			foreach ( array( 'item', 'fields' ) as $k ) {
				if ( isset( $op[ $k ] ) && is_array( $op[ $k ] ) ) {
					foreach ( array( 'photo_id', 'receipt_id' ) as $f ) {
						if ( ! empty( $op[ $k ][ $f ] ) && ! wp_attachment_is_image( absint( $op[ $k ][ $f ] ) ) ) {
							$op[ $k ][ $f ] = 0;
						}
					}
					if ( isset( $op[ $k ]['gallery'] ) ) {
						$op[ $k ]['gallery'] = array_values( array_filter( array_map( 'absint', (array) $op[ $k ]['gallery'] ), 'wp_attachment_is_image' ) );
					}
				}
			}
		}
		unset( $op );
		$result = QRSI_Container::apply_ops( $post_id, array_slice( $ops, 0, 200 ) );
		if ( $result['applied'] ) {
			wp_update_post( array( 'ID' => $post_id ) );
		}
		return rest_ensure_response(
			array(
				'container' => QRSI_Container::to_array( $post_id ),
				'applied'   => $result['applied'],
				'skipped'   => $result['skipped'],
			)
		);
	}

	public static function delete_container( WP_REST_Request $request ) {
		$post_id = (int) $request['id'];
		wp_trash_post( $post_id );
		return rest_ensure_response( array( 'deleted' => true, 'id' => $post_id ) );
	}

	/** Move one item (by id) to another container. */
	public static function move_item( WP_REST_Request $request ) {
		$from_id = (int) $request['id'];
		$to      = self::container_or_null( $request->get_param( 'to' ) );
		$item_id = strtolower( (string) $request->get_param( 'item' ) );

		if ( ! $to || $to->ID === $from_id || ! current_user_can( 'edit_post', $to->ID ) || ! QRSI_Access::can_see( $to->ID ) ) {
			return new WP_Error( 'qrsi_bad_target', __( 'Choose a different container to move the item to.', 'qr-storage-inventory' ), array( 'status' => 400 ) );
		}
		$items = QRSI_Container::get_items( $from_id );
		$found = null;
		foreach ( $items as $i => $item ) {
			if ( $item['id'] === $item_id ) {
				$found = $item;
				array_splice( $items, $i, 1 );
				break;
			}
		}
		if ( ! $found ) {
			return new WP_Error( 'qrsi_gone', __( 'That item has already been moved or removed.', 'qr-storage-inventory' ), array( 'status' => 409, 'container' => QRSI_Container::to_array( $from_id ) ) );
		}
		$from_title = get_the_title( $from_id );
		QRSI_Container::save_items( $from_id, $items, array( array( 'action' => 'move_out', 'item' => $found['name'], 'detail' => get_the_title( $to->ID ) ) ) );
		$target   = QRSI_Container::get_items( $to->ID );
		$target[] = $found;
		QRSI_Container::save_items( $to->ID, $target, array( array( 'action' => 'move_in', 'item' => $found['name'], 'detail' => $from_title ) ) );
		wp_update_post( array( 'ID' => $from_id ) );
		wp_update_post( array( 'ID' => $to->ID ) );

		return rest_ensure_response(
			array(
				'from' => QRSI_Container::to_array( $from_id ),
				'to'   => QRSI_Container::to_array( $to->ID ),
			)
		);
	}

	/* ---------------------------------------------------------------------
	 * Places
	 * ------------------------------------------------------------------ */

	public static function list_places() {
		return rest_ensure_response( QRSI_Locations::tree() );
	}

	public static function create_place( WP_REST_Request $request ) {
		$name   = sanitize_text_field( (string) $request->get_param( 'name' ) );
		$parent = absint( $request->get_param( 'parent' ) );
		if ( '' === $name ) {
			return new WP_Error( 'qrsi_name_required', __( 'Give the place a name.', 'qr-storage-inventory' ), array( 'status' => 400 ) );
		}
		$res = wp_insert_term( $name, QRSI_Locations::TAX, array( 'parent' => $parent ) );
		if ( is_wp_error( $res ) ) {
			$existing = $res->get_error_data( 'term_exists' );
			if ( ! $existing ) {
				return new WP_Error( 'qrsi_place', $res->get_error_message(), array( 'status' => 400 ) );
			}
			$res = array( 'term_id' => (int) $existing );
		}
		QRSI_Locations::ensure_code( $res['term_id'] );
		return rest_ensure_response( array( 'id' => (int) $res['term_id'], 'places' => QRSI_Locations::tree() ) );
	}

	public static function update_place( WP_REST_Request $request ) {
		$id   = (int) $request['id'];
		$args = array();
		if ( $request->has_param( 'name' ) ) {
			$args['name'] = sanitize_text_field( (string) $request->get_param( 'name' ) );
		}
		if ( $request->has_param( 'parent' ) ) {
			$parent = absint( $request->get_param( 'parent' ) );
			if ( $parent && in_array( $parent, QRSI_Locations::with_descendants( $id ), true ) ) {
				return new WP_Error( 'qrsi_place_loop', __( 'A place can’t be inside itself.', 'qr-storage-inventory' ), array( 'status' => 400 ) );
			}
			$args['parent'] = $parent;
		}
		$res = wp_update_term( $id, QRSI_Locations::TAX, $args );
		if ( is_wp_error( $res ) ) {
			return new WP_Error( 'qrsi_place', $res->get_error_message(), array( 'status' => 400 ) );
		}
		return rest_ensure_response( array( 'places' => QRSI_Locations::tree(), 'containers' => self::all_containers() ) );
	}

	/* ---------------------------------------------------------------------
	 * Sharing, moving, AI
	 * ------------------------------------------------------------------ */

	public static function list_shares() {
		return rest_ensure_response( QRSI_Shares::list_active() );
	}

	public static function create_share( WP_REST_Request $request ) {
		$scope = sanitize_key( (string) $request->get_param( 'scope' ) );
		$id    = absint( $request->get_param( 'id' ) );
		if ( 'container' === $scope && ( ! current_user_can( 'edit_post', $id ) || ! QRSI_Access::can_see( $id ) ) ) {
			return new WP_Error( 'qrsi_forbidden', __( 'Not allowed.', 'qr-storage-inventory' ), array( 'status' => 403 ) );
		}
		$share = QRSI_Shares::create( $scope, $id, absint( $request->get_param( 'days' ) ), (string) $request->get_param( 'label' ) );
		return rest_ensure_response( $share );
	}

	public static function revoke_share( WP_REST_Request $request ) {
		QRSI_Shares::revoke( sanitize_key( $request['token'] ) );
		return rest_ensure_response( QRSI_Shares::list_active() );
	}

	public static function set_moving( WP_REST_Request $request ) {
		$current = QRSI_Container::moving();
		$active  = $request->has_param( 'active' ) ? (bool) $request->get_param( 'active' ) : $current['active'];
		$name    = $request->has_param( 'name' ) ? sanitize_text_field( (string) $request->get_param( 'name' ) ) : $current['name'];
		update_option( QRSI_Container::OPTION_MOVE, array( 'active' => $active, 'name' => $name ) );
		if ( $request->get_param( 'reset' ) ) {
			// Start a fresh move: clear every box's packed / loaded / unloaded status.
			foreach ( get_posts( array( 'post_type' => QRSI_Container::POST_TYPE, 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids' ) ) as $pid ) {
				delete_post_meta( $pid, QRSI_Container::META_MOVE_STATUS );
			}
		}
		return rest_ensure_response( self::settings() );
	}

	/** Look up a product name for a barcode (the app finds matching boxes itself). */
	public static function barcode_lookup( WP_REST_Request $request ) {
		$code = QRSI_Barcode::clean( $request->get_param( 'code' ) );
		return rest_ensure_response( array_merge( array( 'code' => $code ), QRSI_Barcode::lookup( $code ) ) );
	}

	/** Point a pre-printed blank label at an existing box (replacing its old label). */
	public static function relabel( WP_REST_Request $request ) {
		$post_id = (int) $request['id'];
		if ( ! QRSI_Blank::relabel( $post_id, (string) $request->get_param( 'code' ) ) ) {
			return new WP_Error( 'qrsi_not_blank', __( 'That label is already in use.', 'qr-storage-inventory' ), array( 'status' => 409 ) );
		}
		QRSI_Container::bump_rev( $post_id );
		return rest_ensure_response( QRSI_Container::to_array( $post_id ) );
	}

	/**
	 * Change several boxes at once: place, collection, privacy, visibility or owner — or delete them.
	 */
	public static function bulk( WP_REST_Request $request ) {
		$ids  = array_slice( array_map( 'absint', (array) $request->get_param( 'ids' ) ), 0, 500 );
		$set  = (array) $request->get_param( 'set' );
		$done = array();
		$skip = 0;
		foreach ( $ids as $id ) {
			$post = self::container_or_null( $id );
			if ( ! $post || ! current_user_can( 'edit_post', $id ) || ! QRSI_Access::can_see( $id ) ) {
				$skip++;
				continue;
			}
			if ( $request->get_param( 'delete' ) ) {
				if ( current_user_can( 'delete_post', $id ) ) {
					wp_trash_post( $id );
					$done[] = $id;
				} else {
					$skip++;
				}
				continue;
			}
			if ( ! empty( $set['location'] ) ) {
				$set['location_id'] = QRSI_Locations::ensure_path( sanitize_text_field( $set['location'] ) ); // Creates nested places as needed.
				unset( $set['location'] );
			}
			if ( array_key_exists( 'location_id', $set ) ) {
				$tid = absint( $set['location_id'] );
				QRSI_Locations::assign( $id, ( $tid && term_exists( $tid, QRSI_Locations::TAX ) ) ? $tid : 0 );
			}
			if ( array_key_exists( 'collection_id', $set ) ) {
				QRSI_Access::set_collection( $id, absint( $set['collection_id'] ) );
			}
			if ( array_key_exists( 'private', $set ) ) {
				QRSI_Access::set_private( $id, (bool) $set['private'] );
			}
			if ( ! empty( $set['owner'] ) ) {
				QRSI_Access::set_owner( $id, absint( $set['owner'] ) );
			}
			if ( ! empty( $set['status'] ) && in_array( $set['status'], array( 'publish', 'draft' ), true ) && ( 'publish' !== $set['status'] || current_user_can( 'publish_post', $id ) ) ) {
				wp_update_post( array( 'ID' => $id, 'post_status' => $set['status'] ) );
			}
			if ( array_key_exists( 'move_status', $set ) ) {
				$st = sanitize_key( (string) $set['move_status'] );
				update_post_meta( $id, QRSI_Container::META_MOVE_STATUS, in_array( $st, QRSI_Container::MOVE_STATUSES, true ) ? $st : '' );
			}
			QRSI_Container::bump_rev( $id );
			$done[] = $id;
		}
		return rest_ensure_response( array( 'done' => $done, 'skipped' => $skip, 'containers' => self::all_containers(), 'places' => QRSI_Locations::tree() ) );
	}

	public static function list_collections() {
		return rest_ensure_response( QRSI_Access::collections() );
	}

	public static function save_collection( WP_REST_Request $request ) {
		$id   = isset( $request['id'] ) ? (int) $request['id'] : 0;
		$name = sanitize_text_field( (string) $request->get_param( 'name' ) );
		if ( '' === $name ) {
			return new WP_Error( 'qrsi_name_required', __( 'Give the collection a name.', 'qr-storage-inventory' ), array( 'status' => 400 ) );
		}
		if ( $id && ! QRSI_Access::can_see_collection( $id ) ) {
			return new WP_Error( 'qrsi_forbidden', __( 'Not allowed.', 'qr-storage-inventory' ), array( 'status' => 403 ) );
		}
		$res = QRSI_Access::save_collection( $id, $name, (array) $request->get_param( 'members' ), (bool) $request->get_param( 'restricted' ) );
		if ( is_wp_error( $res ) ) {
			return new WP_Error( 'qrsi_collection', $res->get_error_message(), array( 'status' => 400 ) );
		}
		return rest_ensure_response( array( 'id' => $res, 'collections' => QRSI_Access::collections(), 'containers' => self::all_containers() ) );
	}

	public static function people() {
		return rest_ensure_response( QRSI_Access::people() );
	}

	public static function ai_suggest( WP_REST_Request $request ) {
		$photo = absint( $request->get_param( 'photo_id' ) );
		$items = QRSI_AI::suggest_items( $photo, (string) $request->get_param( 'context' ) );
		if ( is_wp_error( $items ) ) {
			return $items;
		}
		return rest_ensure_response( array( 'items' => $items ) );
	}
}
