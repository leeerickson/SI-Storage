<?php
/**
 * QR codes made on the server with chillerlan/php-qrcode (MIT, bundled in lib/).
 *
 * Printed labels and reports get a finished SVG in the page itself, so they print the same
 * whether or not the browser runs JavaScript, and a sheet of 100 labels doesn't have to be
 * drawn in the browser first. If the library can't run on a host (no mbstring, or another
 * plugin loaded an incompatible copy), svg() returns '' and qr-render.js draws the code instead.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class QRSI_QR {

	/** @var bool|null Whether the library is usable on this host. */
	private static $ready = null;

	/** @var array Per-request cache: the same URL can appear on a page more than once. */
	private static $cache = array();

	private static function ready() {
		if ( null !== self::$ready ) {
			return self::$ready;
		}
		self::$ready = false;
		if ( ! extension_loaded( 'mbstring' ) ) {
			return false;
		}
		spl_autoload_register(
			function ( $class ) {
				$map = array(
					'chillerlan\\QRCode\\'   => QRSI_DIR . 'lib/php-qrcode/src/',
					'chillerlan\\Settings\\' => QRSI_DIR . 'lib/php-settings-container/src/',
				);
				foreach ( $map as $prefix => $dir ) {
					if ( 0 === strpos( $class, $prefix ) ) {
						$file = $dir . str_replace( '\\', '/', substr( $class, strlen( $prefix ) ) ) . '.php';
						if ( is_readable( $file ) ) {
							require $file;
						}
						return;
					}
				}
			}
		);
		self::$ready = class_exists( '\\chillerlan\\QRCode\\QRCode' ) && class_exists( '\\chillerlan\\QRCode\\QROptions' );
		return self::$ready;
	}

	/**
	 * An SVG QR code for a URL, matching what qr-render.js draws: medium error correction
	 * (survives scuffs), a 4-module quiet zone, black on white. Returns '' if it can't be made.
	 *
	 * @param string $url The address the code opens.
	 * @return string SVG markup, or ''.
	 */
	public static function svg( $url ) {
		$url = (string) $url;
		if ( '' === $url || ! self::ready() ) {
			return '';
		}
		if ( isset( self::$cache[ $url ] ) ) {
			return self::$cache[ $url ];
		}
		try {
			$options = new \chillerlan\QRCode\QROptions(
				array(
					'outputType'          => \chillerlan\QRCode\Output\QROutputInterface::MARKUP_SVG,
					'eccLevel'            => \chillerlan\QRCode\Common\EccLevel::M,
					'addQuietzone'        => true,
					'quietzoneSize'       => 4,
					'outputBase64'        => false,
					'svgAddXmlHeader'     => false,
					'connectPaths'        => true,
					'drawLightModules'    => false,
					'svgUseFillAttributes' => true,
					'markupDark'          => '#000',
					'cssClass'            => 'qrsi-qr-svg',
				)
			);
			$svg = ( new \chillerlan\QRCode\QRCode( $options ) )->render( $url );
		} catch ( \Throwable $e ) {
			self::$ready = false;
			return '';
		}
		// White background so the code scans on any label stock, and a label for screen readers.
		$svg = preg_replace( '/<svg\b/', '<svg role="img" aria-label="QR code" shape-rendering="crispEdges"', $svg, 1 );
		$svg = preg_replace( '/(<svg\b[^>]*>)/', '$1<rect width="100%" height="100%" fill="#fff"/>', $svg, 1 );
		self::$cache[ $url ] = $svg;
		return $svg;
	}

	/**
	 * The inner HTML and attributes for a QR placeholder element: the finished SVG when the server
	 * can make it (marked done, so qr-render.js leaves it alone), otherwise empty for the script.
	 *
	 * @param string $url The address the code opens.
	 * @return array{attrs:string,html:string}
	 */
	public static function placeholder( $url ) {
		$svg   = self::svg( $url );
		$attrs = 'data-qrsi-qr="' . esc_attr( $url ) . '"' . ( '' !== $svg ? ' data-qrsi-done="1"' : '' );
		return array( 'attrs' => $attrs, 'html' => $svg );
	}
}
