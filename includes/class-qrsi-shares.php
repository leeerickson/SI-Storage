<?php
/**
 * Read-only share links that expire — for a family member, a mover or an insurer.
 * A link can cover one container, one place (and everything inside it), or everything.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class QRSI_Shares {

	const OPTION = 'qrsi_shares';

	private static function all() {
		$all = get_option( self::OPTION, array() );
		return is_array( $all ) ? $all : array();
	}

	private static function save( $all ) {
		update_option( self::OPTION, $all, false );
	}

	/**
	 * @param string $scope "container", "place" or "all".
	 * @param int    $id    Container or place id (ignored for "all").
	 * @param int    $days  Lifetime in days (1–365).
	 * @param string $label Optional note, e.g. "Movers".
	 */
	public static function create( $scope, $id, $days, $label = '' ) {
		$scope = in_array( $scope, array( 'container', 'place', 'all' ), true ) ? $scope : 'container';
		$token = strtolower( wp_generate_password( 24, false, false ) );
		$all   = self::prune( self::all() );
		$all[ $token ] = array(
			'scope'   => $scope,
			'id'      => 'all' === $scope ? 0 : (int) $id,
			'label'   => sanitize_text_field( $label ),
			'created' => time(),
			'expires' => time() + DAY_IN_SECONDS * max( 1, min( 365, (int) $days ) ),
			'user_id' => get_current_user_id(),
		);
		self::save( $all );
		return self::with_meta( $token, $all[ $token ] );
	}

	public static function revoke( $token ) {
		$all = self::all();
		if ( isset( $all[ $token ] ) && self::can_manage( $all[ $token ] ) ) {
			unset( $all[ $token ] );
			self::save( $all );
			return true;
		}
		return false;
	}

	/** Active share or null. */
	public static function get( $token ) {
		$token = sanitize_key( $token );
		$all   = self::all();
		if ( ! isset( $all[ $token ] ) || $all[ $token ]['expires'] < time() ) {
			return null;
		}
		return self::with_meta( $token, $all[ $token ] );
	}

	/** Whether the current user may list or turn off a share: not when it's for a box hidden from them. */
	public static function can_manage( $s ) {
		return 'container' !== $s['scope'] || ! get_post( $s['id'] ) || QRSI_Access::can_see( $s['id'] );
	}

	public static function list_active() {
		$out = array();
		foreach ( self::prune( self::all() ) as $token => $s ) {
			if ( ! self::can_manage( $s ) ) {
				continue;
			}
			$out[] = self::with_meta( $token, $s );
		}
		usort(
			$out,
			function ( $a, $b ) {
				return $b['created'] - $a['created'];
			}
		);
		return $out;
	}

	private static function prune( $all ) {
		return array_filter(
			$all,
			function ( $s ) {
				return $s['expires'] >= time();
			}
		);
	}

	private static function with_meta( $token, $s ) {
		if ( 'container' === $s['scope'] ) {
			$name = get_the_title( $s['id'] );
		} elseif ( 'place' === $s['scope'] ) {
			$name = QRSI_Locations::path( $s['id'] );
		} else {
			$name = __( 'Everything', 'qr-storage-inventory' );
		}
		return array_merge(
			$s,
			array(
				'token' => $token,
				'name'  => html_entity_decode( (string) $name, ENT_QUOTES, 'UTF-8' ),
				'url'   => self::url( $token ),
			)
		);
	}

	public static function url( $token ) {
		if ( get_option( 'permalink_structure' ) ) {
			return home_url( user_trailingslashit( QRSI_Container::url_base() . '/share/' . $token ) );
		}
		return add_query_arg( 'qrsi_share', $token, home_url( '/' ) );
	}

	/** Container ids a share covers (published only). */
	public static function container_ids( $share ) {
		$args = array(
			'post_type'      => QRSI_Container::POST_TYPE,
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'orderby'        => 'title',
			'order'          => 'ASC',
		);
		if ( 'container' === $share['scope'] ) {
			$args['post__in'] = array( (int) $share['id'] );
		} elseif ( 'place' === $share['scope'] ) {
			$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
				array(
					'taxonomy'         => QRSI_Locations::TAX,
					'terms'            => QRSI_Locations::with_descendants( $share['id'] ),
					'include_children' => false,
				),
			);
		}
		$ids = get_posts( $args );
		if ( 'container' === $share['scope'] ) {
			return $ids;
		}
		return array_values(
			array_filter(
				$ids,
				function ( $id ) {
					return QRSI_Access::can_see( $id, 0 ); // Only boxes a visitor could see anyway.
				}
			)
		);
	}
}
