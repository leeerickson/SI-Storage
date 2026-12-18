<?php
/**
 * The phone app: an installable web app (PWA) served from /storage-app/.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class QRSI_App {

	const QUERY_VAR = 'qrsi_app';
	const SLUG      = 'storage-app';
	const APP_ID    = 'si-storage-2';

	/** Bundled Workbox version (assets/vendor/workbox/). */
	const WORKBOX_VERSION = '7.4.1';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'add_rewrite_rules' ) );
		add_filter( 'query_vars', array( __CLASS__, 'query_vars' ) );
		add_action( 'template_redirect', array( __CLASS__, 'serve' ), 5 );
		// These addresses aren't posts, so stop WordPress from treating them as "not found".
		add_filter( 'pre_handle_404', array( __CLASS__, 'skip_404' ), 10, 2 );
	}

	public static function skip_404( $handled, $wp_query ) {
		return $wp_query->get( self::QUERY_VAR ) ? true : $handled;
	}

	public static function add_rewrite_rules() {
		$slug = preg_quote( self::SLUG, '/' );
		add_rewrite_rule( '^' . $slug . '/?$', 'index.php?' . self::QUERY_VAR . '=shell', 'top' );
		add_rewrite_rule( '^' . $slug . '/sw\.js$', 'index.php?' . self::QUERY_VAR . '=sw', 'top' );
		add_rewrite_rule( '^' . $slug . '/manifest\.webmanifest$', 'index.php?' . self::QUERY_VAR . '=manifest', 'top' );
	}

	public static function query_vars( $vars ) {
		$vars[] = self::QUERY_VAR;
		return $vars;
	}

	public static function pretty() {
		return (bool) get_option( 'permalink_structure' );
	}

	public static function url( $file = '' ) {
		if ( self::pretty() ) {
			return home_url( '/' . self::SLUG . '/' . $file );
		}
		$map = array( '' => 'shell', 'sw.js' => 'sw', 'manifest.webmanifest' => 'manifest' );
		return add_query_arg( self::QUERY_VAR, $map[ $file ], home_url( '/' ) );
	}

	/**
	 * The service worker's address. Not ".../sw.js": many hosts answer any address ending in .js
	 * themselves (with a 404) before WordPress sees it. The script still lives under /storage-app/,
	 * so it can control the app.
	 */
	public static function sw_url() {
		return add_query_arg( self::QUERY_VAR, 'sw', self::url() );
	}

	/**
	 * The manifest's address. The ?app= part matches the app's identity, so changing the identity
	 * also gets past any copy a phone or host cached under the old address.
	 */
	public static function manifest_url() {
		return add_query_arg( 'app', self::APP_ID, self::url( 'manifest.webmanifest' ) );
	}

	/** The Help & user guide page (readable on a phone or a computer). */
	public static function help_url( $from_app = false ) {
		$url = add_query_arg( self::QUERY_VAR, 'help', self::url() );
		return $from_app ? add_query_arg( 'from', 'app', $url ) : $url;
	}

	public static function serve() {
		$what = get_query_var( self::QUERY_VAR );
		if ( ! $what ) {
			return;
		}
		// Browsers refuse a manifest or service worker sent with an error status, which
		// silently stops Android from offering "Install app".
		status_header( 200 );
		switch ( $what ) {
			case 'manifest':
				self::manifest();
				break;
			case 'sw':
				self::service_worker();
				break;
			case 'help':
				self::help();
				break;
			default:
				self::shell();
		}
		exit;
	}

	private static function shell() {
		// The page holds a per-user login token and the current app version, so it must never be cached.
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true ); // WP Super Cache, W3 Total Cache, WP Rocket, LiteSpeed.
		}
		nocache_headers();
		header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0, private', true );
		header( 'X-LiteSpeed-Cache-Control: no-cache', true );
		header( 'CDN-Cache-Control: no-store', true );
		header( 'X-Robots-Tag: noindex, nofollow', true );

		if ( ! is_user_logged_in() ) {
			// Keep the Home-screen marker through the login page so the app still knows it's installed.
			$back = isset( $_GET['source'] ) && 'homescreen' === $_GET['source'] ? self::launch_url() : self::url(); // phpcs:ignore WordPress.Security.NonceVerification
			wp_safe_redirect( wp_login_url( $back ) );
			exit;
		}

		$user   = wp_get_current_user();
		$config = array(
			'version'  => QRSI_VERSION,
			'siteName' => html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' ),
			'appUrl'   => self::url(),
			'swUrl'    => self::pretty() ? self::sw_url() : '',
			'api'      => rest_url( 'qrsi/v1/' ),
			'mediaApi' => rest_url( 'wp/v2/media' ),
			'nonce'    => wp_create_nonce( 'wp_rest' ),
			'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
			'urlBase'  => QRSI_Container::url_base(),
			'zxingUrl' => QRSI_URL . 'assets/vendor/zxing.min.js?ver=0.21.3',
			'user'     => array(
				'name'   => $user->display_name,
				'avatar' => get_avatar_url( $user->ID, array( 'size' => 96 ) ),
			),
			'caps'     => array(
				'use'     => current_user_can( 'edit_posts' ),
				'upload'  => current_user_can( 'upload_files' ),
				'publish' => current_user_can( 'publish_posts' ),
				'delete'  => current_user_can( 'delete_posts' ),
			),
			'links'    => array(
				'admin'     => QRSI_Admin_UI::url(),
				'edit'      => admin_url( 'post.php?action=edit&post=' ),
				'print'     => wp_nonce_url( admin_url( 'admin-post.php?action=qrsi_print' ), 'qrsi_print' ),
				'report'    => QRSI_Admin_UI::url( 'qrsi-report' ),
				'importExp' => QRSI_Admin_UI::url( 'qrsi-import-export' ),
				'labels'    => QRSI_Admin_UI::url( 'qrsi-print' ),
				'reportPrint' => wp_nonce_url( admin_url( 'admin-post.php?action=qrsi_report&summary=1&sort=title' ), 'qrsi_report' ),
				'logout'    => wp_logout_url( self::url() ),
				'help'      => self::help_url( true ),
			),
		);

		include QRSI_DIR . 'templates/app.php';
	}

	/** Where the Home-screen icon opens. The marker lets the app tell its own window from another app's. */
	public static function launch_url() {
		return add_query_arg( 'source', 'homescreen', self::url() );
	}

	private static function help() {
		header( 'X-Robots-Tag: noindex, nofollow', true );
		$from_app = isset( $_GET['from'] ) && 'app' === $_GET['from']; // phpcs:ignore WordPress.Security.NonceVerification
		include QRSI_DIR . 'templates/help.php';
	}

	private static function manifest() {
		header( 'Content-Type: application/manifest+json; charset=utf-8' );
		// Phones must see a changed manifest right away (some hosts add a one-day cache otherwise).
		header( 'Cache-Control: no-cache, must-revalidate, max-age=0', true );
		$icons = QRSI_URL . 'assets/app/icons/';
		echo wp_json_encode(
			array(
				// The app's identity on the phone. Changed in 1.4.7 so Chrome stops matching an old,
				// already-removed install ("This app is already installed") and offers a fresh one.
				'id'               => add_query_arg( 'app', self::APP_ID, self::url() ),
				'name'             => 'SI Storage',
				'short_name'       => 'SI Storage',
				'description'      => __( 'Scan QR labels and manage what’s in your storage containers.', 'qr-storage-inventory' ),
				'start_url'        => self::launch_url(),
				'scope'            => self::pretty() ? self::url() : home_url( '/' ),
				'display'          => 'standalone',
				'orientation'      => 'portrait',
				'background_color' => '#0e1119',
				'theme_color'      => '#0e1119',
				'categories'       => array( 'productivity', 'utilities' ),
				// Lets the app ask Chrome "is SI Storage itself installed on this phone?".
				'related_applications' => array( array( 'platform' => 'webapp', 'url' => self::manifest_url() ) ),
				'icons'            => array(
					array( 'src' => $icons . 'icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any' ),
					array( 'src' => $icons . 'icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any' ),
					array( 'src' => $icons . 'maskable-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable' ),
				),
				'shortcuts'        => array(
					array( 'name' => __( 'Scan a label', 'qr-storage-inventory' ), 'url' => self::launch_url() . '#/scan' ),
					array( 'name' => __( 'Search', 'qr-storage-inventory' ), 'url' => self::launch_url() . '#/search' ),
					array( 'name' => __( 'New container', 'qr-storage-inventory' ), 'url' => self::launch_url() . '#/new' ),
				),
			),
			JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
		);
	}

	private static function service_worker() {
		header( 'Content-Type: application/javascript; charset=utf-8' );
		header( 'Service-Worker-Allowed: ' . wp_parse_url( self::url(), PHP_URL_PATH ) );
		header( 'Cache-Control: no-cache' );

		$assets = array();
		foreach ( self::asset_urls() as $url ) {
			$assets[] = $url;
		}
		$workbox = array();
		foreach ( array( 'core', 'routing', 'strategies', 'expiration', 'cacheable-response', 'navigation-preload' ) as $module ) {
			$workbox[] = QRSI_URL . 'assets/vendor/workbox/workbox-' . $module . '.prod.js?ver=' . self::WORKBOX_VERSION;
		}
		$config = array(
			'cache'    => 'si-storage-' . QRSI_VERSION,
			'shell'    => self::url(),
			'assets'   => $assets,
			'prefix'   => QRSI_URL . 'assets/',
			'workbox'  => $workbox,
			// Seconds to wait for the app page before opening the stored copy.
			'timeout'  => (int) apply_filters( 'qrsi_app_network_timeout', 5 ),
			// Photos kept on the phone for offline use; the oldest are dropped past this.
			'mediaMax' => (int) apply_filters( 'qrsi_app_media_cache_max', 800 ),
		);
		echo 'self.SI_CONFIG = ' . wp_json_encode( $config, JSON_UNESCAPED_SLASHES ) . ";\n";
		readfile( QRSI_DIR . 'assets/app/sw.js' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}

	public static function asset_urls() {
		$v = '?ver=' . QRSI_VERSION;
		return array(
			QRSI_URL . 'assets/app/app.css' . $v,
			QRSI_URL . 'assets/app/si-studio.css' . $v,
			QRSI_URL . 'assets/app/si-motion.js' . $v,
			QRSI_URL . 'assets/app/app.js' . $v,
			QRSI_URL . 'assets/vendor/qrcode.js' . $v,
			QRSI_URL . 'assets/vendor/jsQR.js' . $v,
			QRSI_URL . 'assets/js/qr-render.js' . $v,
			QRSI_URL . 'assets/app/icons/icon-192.png',
			QRSI_URL . 'assets/app/icons/apple-touch-icon.png',
			QRSI_URL . 'assets/app/fonts/archivo-latin-wdth-normal.woff2',
			QRSI_URL . 'assets/app/fonts/inter.woff2',
		);
	}
}
