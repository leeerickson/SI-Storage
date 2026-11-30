<?php
/**
 * Blank labels: QR codes printed in advance and turned into a box when first scanned.
 * Unclaimed codes are kept in an option until they're used.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class QRSI_Blank {

	const OPTION = 'qrsi_blank_codes';

	private static function all() {
		$all = get_option( self::OPTION, array() );
		return is_array( $all ) ? $all : array();
	}

	public static function is_blank( $code ) {
		$all = self::all();
		return isset( $all[ sanitize_key( $code ) ] );
	}

	public static function count() {
		return count( self::all() );
	}

	/** Create $n new unclaimed codes and return them. */
	public static function generate( $n ) {
		$n     = max( 1, min( 300, (int) $n ) );
		$all   = self::all();
		$codes = array();
		for ( $i = 0; $i < $n; $i++ ) {
			do {
				$code = QRSI_Container::generate_unique_code();
			} while ( isset( $all[ $code ] ) || QRSI_Locations::find_by_code( $code ) );
			$all[ $code ] = time();
			$codes[]      = $code;
		}
		update_option( self::OPTION, $all, false );
		return $codes;
	}

	/** Codes printed but not yet used, newest first. */
	public static function unclaimed( $limit = 300 ) {
		$all = self::all();
		arsort( $all );
		return array_slice( array_keys( $all ), 0, $limit );
	}

	/** Remove a code from the blank list (it now belongs to a box). */
	public static function claim( $code ) {
		$code = sanitize_key( $code );
		$all  = self::all();
		if ( ! isset( $all[ $code ] ) ) {
			return false;
		}
		unset( $all[ $code ] );
		update_option( self::OPTION, $all, false );
		return true;
	}

	/**
	 * Point a blank label at an existing box. Its old label stops working.
	 */
	public static function relabel( $post_id, $code ) {
		if ( ! self::claim( $code ) ) {
			return false;
		}
		update_post_meta( $post_id, QRSI_Container::META_CODE, sanitize_key( $code ) );
		return true;
	}

	public static function url( $code ) {
		if ( get_option( 'permalink_structure' ) ) {
			return home_url( user_trailingslashit( QRSI_Container::url_base() . '/' . $code ) );
		}
		return add_query_arg( QRSI_Frontend::QUERY_VAR, $code, home_url( '/' ) );
	}
}
