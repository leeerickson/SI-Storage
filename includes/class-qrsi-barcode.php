<?php
/**
 * Product barcode lookup (UPC / EAN): turns a scanned barcode into a product name.
 *
 * Asks Open Food Facts (groceries and household products, free, no key) and then
 * UPCitemdb's free trial endpoint (general products, limited daily lookups).
 * Results — including "not found" — are cached for 30 days. Only the barcode number is sent.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class QRSI_Barcode {

	const OPTION_ENABLED = 'qrsi_barcode_lookup';

	public static function enabled() {
		return '0' !== (string) get_option( self::OPTION_ENABLED, '1' );
	}

	public static function clean( $code ) {
		return substr( preg_replace( '/[^0-9A-Za-z\-]/', '', (string) $code ), 0, 32 );
	}

	/**
	 * @return array { found: bool, name: string, brand: string, source: string }
	 */
	public static function lookup( $code ) {
		$code = self::clean( $code );
		$none = array( 'found' => false, 'name' => '', 'brand' => '', 'source' => '' );
		if ( ! self::enabled() || ! preg_match( '/^\d{8,14}$/', $code ) ) {
			return $none;
		}
		$key    = 'qrsi_bc_' . $code;
		$cached = get_transient( $key );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		$result = self::open_food_facts( $code );
		if ( ! $result['found'] ) {
			$result = self::upcitemdb( $code );
		}
		set_transient( $key, $result, $result['found'] ? 30 * DAY_IN_SECONDS : 7 * DAY_IN_SECONDS );
		return $result;
	}

	private static function get_json( $url ) {
		$res = wp_remote_get(
			$url,
			array(
				'timeout'    => 8,
				'user-agent' => 'SI Storage WordPress plugin/' . QRSI_VERSION,
				'headers'    => array( 'Accept' => 'application/json' ),
			)
		);
		if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
			return null;
		}
		return json_decode( wp_remote_retrieve_body( $res ), true );
	}

	private static function open_food_facts( $code ) {
		$data = self::get_json( 'https://world.openfoodfacts.org/api/v2/product/' . rawurlencode( $code ) . '.json?fields=product_name,brands,quantity' );
		if ( ! $data || empty( $data['product']['product_name'] ) ) {
			return array( 'found' => false, 'name' => '', 'brand' => '', 'source' => '' );
		}
		$p     = $data['product'];
		$brand = isset( $p['brands'] ) ? trim( explode( ',', $p['brands'] )[0] ) : '';
		$name  = trim( $p['product_name'] . ( ! empty( $p['quantity'] ) ? ' (' . $p['quantity'] . ')' : '' ) );
		return array( 'found' => true, 'name' => sanitize_text_field( $name ), 'brand' => sanitize_text_field( $brand ), 'source' => 'Open Food Facts' );
	}

	private static function upcitemdb( $code ) {
		$data = self::get_json( 'https://api.upcitemdb.com/prod/trial/lookup?upc=' . rawurlencode( $code ) );
		if ( ! $data || empty( $data['items'][0]['title'] ) ) {
			return array( 'found' => false, 'name' => '', 'brand' => '', 'source' => '' );
		}
		$i = $data['items'][0];
		return array( 'found' => true, 'name' => sanitize_text_field( $i['title'] ), 'brand' => sanitize_text_field( isset( $i['brand'] ) ? $i['brand'] : '' ), 'source' => 'UPCitemdb' );
	}
}
