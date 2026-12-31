<?php
/**
 * Who can see which box: collections (shared with chosen people) and private boxes.
 *
 * - A private box is visible only to its owner (the post author) and administrators.
 * - A box in a restricted collection is visible only to that collection's members,
 *   the box's owner and administrators. Unrestricted collections are just a way to group boxes.
 * - Everything else follows the normal visibility setting.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class QRSI_Access {

	const TAX          = 'qrsi_collection';
	const META_PRIVATE = '_qrsi_private';
	const TERM_MEMBERS = 'qrsi_members';
	const TERM_LOCKED  = 'qrsi_restricted';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ), 5 );
		add_action( 'pre_get_posts', array( __CLASS__, 'filter_admin_list' ) );
		add_filter( 'map_meta_cap', array( __CLASS__, 'deny_hidden' ), 10, 4 );
		add_action( self::TAX . '_add_form_fields', array( __CLASS__, 'term_fields_new' ) );
		add_action( self::TAX . '_edit_form_fields', array( __CLASS__, 'term_fields_edit' ) );
		add_action( 'created_' . self::TAX, array( __CLASS__, 'save_term_fields' ) );
		add_action( 'edited_' . self::TAX, array( __CLASS__, 'save_term_fields' ) );
	}

	public static function register() {
		register_taxonomy(
			self::TAX,
			QRSI_Container::POST_TYPE,
			array(
				'labels'            => array(
					'name'          => __( 'Collections', 'qr-storage-inventory' ),
					'singular_name' => __( 'Collection', 'qr-storage-inventory' ),
					'menu_name'     => __( 'Collections', 'qr-storage-inventory' ),
					'add_new_item'  => __( 'Add collection', 'qr-storage-inventory' ),
					'edit_item'     => __( 'Edit collection', 'qr-storage-inventory' ),
					'all_items'     => __( 'All collections', 'qr-storage-inventory' ),
					'not_found'     => __( 'No collections yet.', 'qr-storage-inventory' ),
				),
				'hierarchical'      => false,
				'public'            => false,
				'show_ui'           => true,
				'show_in_menu'      => false,
				'show_in_rest'      => false,
				'meta_box_cb'       => false,
				'show_admin_column' => false,
				'rewrite'           => false,
				'query_var'         => false,
			)
		);
	}

	/* ---------------------------------------------------------------------
	 * Visibility
	 * ------------------------------------------------------------------ */

	public static function is_private( $post_id ) {
		return (bool) get_post_meta( $post_id, self::META_PRIVATE, true );
	}

	public static function collection_of( $post_id ) {
		$ids = wp_get_object_terms( $post_id, self::TAX, array( 'fields' => 'ids' ) );
		return ( $ids && ! is_wp_error( $ids ) ) ? (int) $ids[0] : 0;
	}

	public static function members( $term_id ) {
		$m = get_term_meta( $term_id, self::TERM_MEMBERS, true );
		return array_map( 'intval', is_array( $m ) ? $m : array() );
	}

	public static function is_restricted( $term_id ) {
		return (bool) get_term_meta( $term_id, self::TERM_LOCKED, true );
	}

	public static function can_see_collection( $term_id, $user_id = null ) {
		$user_id = null === $user_id ? get_current_user_id() : (int) $user_id;
		if ( ! $term_id || ! self::is_restricted( $term_id ) || user_can( $user_id, 'manage_options' ) ) {
			return true;
		}
		return $user_id && in_array( $user_id, self::members( $term_id ), true );
	}

	/** Whether a user (default: current; 0 = visitor) may see a box at all. */
	public static function can_see( $post_id, $user_id = null ) {
		$user_id = null === $user_id ? get_current_user_id() : (int) $user_id;
		if ( $user_id && user_can( $user_id, 'manage_options' ) ) {
			return true;
		}
		$owner = (int) get_post_field( 'post_author', $post_id );
		if ( self::is_private( $post_id ) ) {
			return $user_id && $owner === $user_id;
		}
		$collection = self::collection_of( $post_id );
		if ( $collection && self::is_restricted( $collection ) ) {
			return $user_id && ( $owner === $user_id || in_array( $user_id, self::members( $collection ), true ) );
		}
		return true;
	}

	/** Nobody can open, edit or delete a box they can't see, wherever WordPress asks (edit screen, import, trash). */
	public static function deny_hidden( $caps, $cap, $user_id, $args ) {
		if ( ! in_array( $cap, array( 'read_post', 'edit_post', 'delete_post', 'publish_post' ), true ) || empty( $args[0] ) ) {
			return $caps;
		}
		$post = get_post( $args[0] );
		if ( $post && QRSI_Container::POST_TYPE === $post->post_type && ! self::can_see( $post->ID, $user_id ) ) {
			return array( 'do_not_allow' );
		}
		return $caps;
	}

	/** Keep only the box ids the current user may see. */
	public static function filter_ids( $ids ) {
		return array_values(
			array_filter(
				array_map( 'intval', (array) $ids ),
				function ( $id ) {
					return self::can_see( $id );
				}
			)
		);
	}

	/** Hide boxes people can't see from the WordPress list screens. */
	public static function filter_admin_list( $query ) {
		if ( ! is_admin() || ! $query->is_main_query() || current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( QRSI_Container::POST_TYPE !== $query->get( 'post_type' ) ) {
			return;
		}
		$hidden = self::hidden_ids();
		if ( $hidden ) {
			$query->set( 'post__not_in', array_merge( (array) $query->get( 'post__not_in' ), $hidden ) );
		}
	}

	/** Box ids hidden from the current user. */
	public static function hidden_ids() {
		if ( current_user_can( 'manage_options' ) ) {
			return array();
		}
		$all = get_posts(
			array(
				'post_type'      => QRSI_Container::POST_TYPE,
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'suppress_filters' => true,
			)
		);
		return array_values(
			array_filter(
				$all,
				function ( $id ) {
					return ! self::can_see( $id );
				}
			)
		);
	}

	/* ---------------------------------------------------------------------
	 * Changing collection, privacy and owner
	 * ------------------------------------------------------------------ */

	public static function set_collection( $post_id, $term_id ) {
		$term_id = (int) $term_id;
		if ( $term_id && ( ! term_exists( $term_id, self::TAX ) || ! self::can_see_collection( $term_id ) ) ) {
			return false;
		}
		wp_set_object_terms( $post_id, $term_id ? array( $term_id ) : array(), self::TAX, false );
		return true;
	}

	public static function set_private( $post_id, $private ) {
		if ( $private ) {
			update_post_meta( $post_id, self::META_PRIVATE, 1 );
		} else {
			delete_post_meta( $post_id, self::META_PRIVATE );
		}
	}

	/** Give a box to another person (they become its owner). */
	public static function set_owner( $post_id, $user_id ) {
		$user = get_userdata( (int) $user_id );
		if ( ! $user || ! user_can( $user, 'edit_posts' ) || ! current_user_can( 'edit_others_posts' ) ) {
			return false;
		}
		wp_update_post( array( 'ID' => $post_id, 'post_author' => $user->ID ) );
		return true;
	}

	/* ---------------------------------------------------------------------
	 * Collections as data
	 * ------------------------------------------------------------------ */

	public static function collection_array( $term ) {
		$term = is_object( $term ) ? $term : get_term( (int) $term, self::TAX );
		return array(
			'id'         => (int) $term->term_id,
			'name'       => html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ),
			'restricted' => self::is_restricted( $term->term_id ),
			'members'    => self::members( $term->term_id ),
			'count'      => (int) $term->count,
		);
	}

	/** Collections the current user may see. */
	public static function collections() {
		$terms = get_terms( array( 'taxonomy' => self::TAX, 'hide_empty' => false, 'orderby' => 'name' ) );
		$out   = array();
		foreach ( is_wp_error( $terms ) ? array() : $terms as $t ) {
			if ( self::can_see_collection( $t->term_id ) ) {
				$out[] = self::collection_array( $t );
			}
		}
		return $out;
	}

	public static function save_collection( $term_id, $name, $members, $restricted ) {
		if ( $term_id ) {
			$res = wp_update_term( $term_id, self::TAX, array( 'name' => $name ) );
		} else {
			$res = wp_insert_term( $name, self::TAX );
		}
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$term_id = (int) $res['term_id'];
		$members = array_values( array_unique( array_filter( array_map( 'intval', (array) $members ) ) ) );
		// The person saving a restricted collection always stays a member, so they can't lock themselves out.
		if ( $restricted && ! in_array( get_current_user_id(), $members, true ) ) {
			$members[] = get_current_user_id();
		}
		update_term_meta( $term_id, self::TERM_MEMBERS, $members );
		update_term_meta( $term_id, self::TERM_LOCKED, $restricted ? 1 : 0 );
		return $term_id;
	}

	/** People who can use SI Storage (shown when choosing collection members or a new owner). */
	public static function people() {
		$users = get_users( array( 'capability' => 'edit_posts', 'fields' => array( 'ID', 'display_name' ), 'number' => 200 ) );
		$out   = array();
		foreach ( $users as $u ) {
			$out[] = array( 'id' => (int) $u->ID, 'name' => $u->display_name, 'avatar' => get_avatar_url( $u->ID, array( 'size' => 64 ) ) );
		}
		return $out;
	}

	/* ---------------------------------------------------------------------
	 * Admin term screen: members + restricted
	 * ------------------------------------------------------------------ */

	private static function member_checkboxes( $selected ) {
		foreach ( self::people() as $p ) {
			printf(
				'<label style="display:block;margin:2px 0"><input type="checkbox" name="qrsi_members[]" value="%1$d"%2$s> %3$s</label>',
				(int) $p['id'],
				checked( in_array( $p['id'], $selected, true ), true, false ),
				esc_html( $p['name'] )
			);
		}
	}

	public static function term_fields_new() {
		wp_nonce_field( 'qrsi_collection', 'qrsi_collection_nonce' );
		echo '<div class="form-field"><label><input type="checkbox" name="qrsi_restricted" value="1"> ' . esc_html__( 'Only members can see boxes in this collection', 'qr-storage-inventory' ) . '</label></div>';
		echo '<div class="form-field"><label>' . esc_html__( 'Members', 'qr-storage-inventory' ) . '</label>';
		self::member_checkboxes( array( get_current_user_id() ) );
		echo '</div>';
	}

	public static function term_fields_edit( $term ) {
		wp_nonce_field( 'qrsi_collection', 'qrsi_collection_nonce' );
		echo '<tr class="form-field"><th>' . esc_html__( 'Privacy', 'qr-storage-inventory' ) . '</th><td><label><input type="checkbox" name="qrsi_restricted" value="1"' . checked( self::is_restricted( $term->term_id ), true, false ) . '> ' . esc_html__( 'Only members can see boxes in this collection', 'qr-storage-inventory' ) . '</label></td></tr>';
		echo '<tr class="form-field"><th>' . esc_html__( 'Members', 'qr-storage-inventory' ) . '</th><td>';
		self::member_checkboxes( self::members( $term->term_id ) );
		echo '</td></tr>';
	}

	public static function save_term_fields( $term_id ) {
		if ( ! isset( $_POST['qrsi_collection_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['qrsi_collection_nonce'] ) ), 'qrsi_collection' ) || ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		$members    = isset( $_POST['qrsi_members'] ) ? array_map( 'intval', (array) $_POST['qrsi_members'] ) : array();
		$restricted = ! empty( $_POST['qrsi_restricted'] );
		if ( $restricted && ! in_array( get_current_user_id(), $members, true ) ) {
			$members[] = get_current_user_id();
		}
		update_term_meta( $term_id, self::TERM_MEMBERS, $members );
		update_term_meta( $term_id, self::TERM_LOCKED, $restricted ? 1 : 0 );
	}
}
