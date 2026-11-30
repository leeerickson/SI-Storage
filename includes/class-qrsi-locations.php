<?php
/**
 * Places: a tree of locations (Garage › Shelf A › Top). Each container sits in one place,
 * and each place has its own QR code that lists everything stored there.
 *
 * The container's full path is also cached in the _qrsi_location meta, so search,
 * CSV and reports can keep treating location as a simple string.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class QRSI_Locations {

	const TAX       = 'qrsi_location';
	const META_CODE = '_qrsi_code';
	const SEP       = ' › ';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ), 5 );
		add_action( 'created_' . self::TAX, array( __CLASS__, 'ensure_code' ) );
		add_action( 'edited_' . self::TAX, array( __CLASS__, 'on_term_changed' ) );
		add_action( 'delete_' . self::TAX, array( __CLASS__, 'on_term_deleted' ), 10, 4 );
	}

	public static function register() {
		register_taxonomy(
			self::TAX,
			QRSI_Container::POST_TYPE,
			array(
				'labels'            => array(
					'name'              => __( 'Places', 'qr-storage-inventory' ),
					'singular_name'     => __( 'Place', 'qr-storage-inventory' ),
					'menu_name'         => __( 'Places', 'qr-storage-inventory' ),
					'all_items'         => __( 'All places', 'qr-storage-inventory' ),
					'edit_item'         => __( 'Edit place', 'qr-storage-inventory' ),
					'add_new_item'      => __( 'Add place', 'qr-storage-inventory' ),
					'new_item_name'     => __( 'New place name', 'qr-storage-inventory' ),
					'parent_item'       => __( 'Inside', 'qr-storage-inventory' ),
					'parent_item_colon' => __( 'Inside:', 'qr-storage-inventory' ),
					'search_items'      => __( 'Search places', 'qr-storage-inventory' ),
					'not_found'         => __( 'No places yet.', 'qr-storage-inventory' ),
				),
				'hierarchical'      => true,
				'public'            => false,
				'show_ui'           => true,
				'show_in_menu'      => false, // Linked from the SI Storage menu instead.
				'show_admin_column' => false,
				'show_in_rest'      => false,
				'meta_box_cb'       => false, // The Contents box has its own place picker.
				'rewrite'           => false,
				'query_var'         => false,
			)
		);
	}

	/* ---------------------------------------------------------------------
	 * Codes and URLs
	 * ------------------------------------------------------------------ */

	public static function ensure_code( $term_id ) {
		if ( ! get_term_meta( $term_id, self::META_CODE, true ) ) {
			update_term_meta( $term_id, self::META_CODE, QRSI_Container::generate_unique_code() );
		}
	}

	public static function get_code( $term_id ) {
		self::ensure_code( $term_id );
		return (string) get_term_meta( $term_id, self::META_CODE, true );
	}

	public static function find_by_code( $code ) {
		$code = sanitize_key( $code );
		if ( '' === $code ) {
			return null;
		}
		$terms = get_terms(
			array(
				'taxonomy'   => self::TAX,
				'hide_empty' => false,
				'number'     => 1,
				'meta_key'   => self::META_CODE,
				'meta_value' => $code,
			)
		);
		return ( $terms && ! is_wp_error( $terms ) ) ? $terms[0] : null;
	}

	public static function get_url( $term_id ) {
		$code = self::get_code( $term_id );
		if ( get_option( 'permalink_structure' ) ) {
			return home_url( user_trailingslashit( QRSI_Container::url_base() . '/' . $code ) );
		}
		return add_query_arg( QRSI_Frontend::QUERY_VAR, $code, home_url( '/' ) );
	}

	/* ---------------------------------------------------------------------
	 * Paths
	 * ------------------------------------------------------------------ */

	/** "Garage › Shelf A › Top" */
	public static function path( $term_id ) {
		$names = array();
		$term  = get_term( (int) $term_id, self::TAX );
		$guard = 0;
		while ( $term && ! is_wp_error( $term ) && $guard++ < 20 ) {
			array_unshift( $names, html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ) );
			$term = $term->parent ? get_term( $term->parent, self::TAX ) : null;
		}
		return implode( self::SEP, $names );
	}

	/** Split "Garage > Shelf A" or "Garage › Shelf A" into parts. */
	public static function split_path( $text ) {
		$parts = preg_split( '/\s*(?:›|>)\s*/u', (string) $text );
		return array_values( array_filter( array_map( 'trim', array_map( 'sanitize_text_field', $parts ) ), 'strlen' ) );
	}

	/**
	 * Find (or create) the place for a path string. Matching is case-insensitive at each level.
	 *
	 * @return int Term id, or 0 for an empty path.
	 */
	public static function ensure_path( $text, $create = true ) {
		$parent = 0;
		foreach ( self::split_path( $text ) as $name ) {
			$found = 0;
			$kids  = get_terms( array( 'taxonomy' => self::TAX, 'hide_empty' => false, 'parent' => $parent ) );
			foreach ( is_wp_error( $kids ) ? array() : $kids as $kid ) {
				if ( 0 === strcasecmp( html_entity_decode( $kid->name, ENT_QUOTES, 'UTF-8' ), $name ) ) {
					$found = (int) $kid->term_id;
					break;
				}
			}
			if ( ! $found ) {
				if ( ! $create ) {
					return 0;
				}
				$res = wp_insert_term( $name, self::TAX, array( 'parent' => $parent ) );
				if ( is_wp_error( $res ) ) {
					return 0;
				}
				$found = (int) $res['term_id'];
				self::ensure_code( $found );
			}
			$parent = $found;
		}
		return $parent;
	}

	/* ---------------------------------------------------------------------
	 * Containers ↔ places
	 * ------------------------------------------------------------------ */

	public static function container_term( $post_id ) {
		$ids = wp_get_object_terms( $post_id, self::TAX, array( 'fields' => 'ids' ) );
		return ( $ids && ! is_wp_error( $ids ) ) ? (int) $ids[0] : 0;
	}

	public static function assign( $post_id, $term_id ) {
		$term_id = (int) $term_id;
		wp_set_object_terms( $post_id, $term_id ? array( $term_id ) : array(), self::TAX, false );
		update_post_meta( $post_id, QRSI_Container::META_LOCATION, $term_id ? self::path( $term_id ) : '' );
	}

	/** Set a container's place from a path string (creating places as needed). */
	public static function assign_path( $post_id, $text ) {
		self::assign( $post_id, self::ensure_path( $text ) );
	}

	/** After a rename or move in the tree, refresh the cached path on affected containers. */
	public static function on_term_changed( $term_id ) {
		$ids = array_merge( array( (int) $term_id ), get_term_children( $term_id, self::TAX ) );
		foreach ( $ids as $tid ) {
			$posts = get_objects_in_term( $tid, self::TAX );
			foreach ( is_wp_error( $posts ) ? array() : $posts as $pid ) {
				update_post_meta( $pid, QRSI_Container::META_LOCATION, self::path( $tid ) );
			}
		}
	}

	public static function on_term_deleted( $term_id, $tt_id, $deleted, $object_ids ) {
		foreach ( (array) $object_ids as $pid ) {
			update_post_meta( $pid, QRSI_Container::META_LOCATION, '' );
		}
	}

	/**
	 * All places as a flat list in tree order, with depth and counts.
	 *
	 * @return array[] { id, name, parent, depth, path, code, url, containers }
	 */
	public static function tree() {
		$terms = get_terms( array( 'taxonomy' => self::TAX, 'hide_empty' => false, 'orderby' => 'name' ) );
		if ( is_wp_error( $terms ) ) {
			return array();
		}
		$by_parent = array();
		foreach ( $terms as $t ) {
			$by_parent[ (int) $t->parent ][] = $t;
		}
		$out  = array();
		$walk = function ( $parent, $depth, $prefix ) use ( &$walk, &$out, $by_parent ) {
			if ( empty( $by_parent[ $parent ] ) ) {
				return;
			}
			foreach ( $by_parent[ $parent ] as $t ) {
				$name  = html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' );
				$path  = $prefix ? $prefix . self::SEP . $name : $name;
				$out[] = array(
					'id'         => (int) $t->term_id,
					'name'       => $name,
					'parent'     => (int) $t->parent,
					'depth'      => $depth,
					'path'       => $path,
					'code'       => self::get_code( $t->term_id ),
					'url'        => self::get_url( $t->term_id ),
					'containers' => (int) $t->count,
				);
				$walk( (int) $t->term_id, $depth + 1, $path );
			}
		};
		$walk( 0, 0, '' );
		return $out;
	}

	/** Term id plus every descendant id. */
	public static function with_descendants( $term_id ) {
		$kids = get_term_children( (int) $term_id, self::TAX );
		return array_merge( array( (int) $term_id ), is_wp_error( $kids ) ? array() : array_map( 'intval', $kids ) );
	}

	/**
	 * One-time move from free-text locations to places. Safe to run repeatedly.
	 */
	public static function migrate() {
		$posts = get_posts(
			array(
				'post_type'      => QRSI_Container::POST_TYPE,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'posts_per_page' => -1,
				'fields'         => 'ids',
			)
		);
		foreach ( $posts as $pid ) {
			$text = (string) get_post_meta( $pid, QRSI_Container::META_LOCATION, true );
			if ( '' !== trim( $text ) && ! self::container_term( $pid ) ) {
				self::assign_path( $pid, $text );
			}
		}
	}
}
