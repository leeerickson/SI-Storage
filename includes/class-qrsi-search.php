<?php
/**
 * SI Storage → Search: one search for items, boxes and places, like the phone app's search screen.
 * Searching happens in the browser as you type, over the boxes this person is allowed to see.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class QRSI_Search {

	const PAGE = 'qrsi-search';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 6 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
	}

	public static function url( $args = array() ) {
		return QRSI_Admin_UI::url( self::PAGE, $args );
	}

	public static function menu() {
		add_submenu_page( QRSI_Admin_UI::MENU, __( 'Search', 'qr-storage-inventory' ), __( 'Search', 'qr-storage-inventory' ), 'edit_posts', self::PAGE, array( __CLASS__, 'render' ) );
	}

	public static function enqueue() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || false === strpos( (string) $screen->id, self::PAGE ) ) {
			return;
		}
		wp_enqueue_script( 'qrsi-admin-search', QRSI_URL . 'assets/js/admin-search.js', array(), QRSI_VERSION, true );
		wp_add_inline_script( 'qrsi-admin-search', 'window.QRSI_SEARCH = ' . wp_json_encode( self::data(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . ';', 'before' );
	}

	/** Just what searching and showing results needs. */
	private static function data() {
		$boxes = array();
		foreach ( QRSI_REST::all_containers() as $c ) {
			$items = array();
			foreach ( $c['items'] as $it ) {
				$items[] = array(
					'id'      => $it['id'],
					'name'    => $it['name'],
					'qty'     => $it['qty'],
					'notes'   => $it['notes'],
					'tags'    => $it['tags'],
					'serial'  => $it['serial'],
					'barcode' => isset( $it['barcode'] ) ? $it['barcode'] : '',
					'thumb'   => $it['thumb'],
					'out'     => $it['out'] ? array( 'by' => $it['out']['by'] ) : null,
					'low'     => ! empty( $it['low'] ),
				);
			}
			$boxes[] = array(
				'id'          => $c['id'],
				'title'       => $c['title'],
				'number'      => $c['number'],
				'code'        => $c['code'],
				'url'         => $c['url'],
				'location'    => $c['location'],
				'location_id' => $c['location_id'],
				'description' => $c['description'],
				'status'      => $c['status'],
				'private'     => ! empty( $c['private'] ),
				'thumb'       => $c['thumb'],
				'can_edit'    => ! empty( $c['can_edit'] ),
				'items'       => $items,
			);
		}
		$places = array();
		foreach ( QRSI_Locations::tree() as $p ) {
			$places[] = array(
				'id'     => $p['id'],
				'name'   => $p['name'],
				'parent' => $p['parent'],
				'path'   => $p['path'],
				'url'    => $p['url'],
			);
		}
		return array(
			'boxes'     => $boxes,
			'places'    => $places,
			'canPlaces' => current_user_can( 'manage_categories' ),
			'links'     => array(
				'edit'      => admin_url( 'post.php?action=edit&post=' ),
				'print'     => wp_nonce_url( admin_url( 'admin-post.php?action=qrsi_print' ), 'qrsi_print' ) . '&ids=',
				'app'       => QRSI_App::url(),
				'editPlace' => admin_url( 'term.php?taxonomy=' . QRSI_Locations::TAX . '&post_type=' . QRSI_Container::POST_TYPE . '&tag_ID=' ),
				'newBox'    => admin_url( 'post-new.php?post_type=' . QRSI_Container::POST_TYPE ),
			),
		);
	}

	public static function render() {
		$q     = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$scope = isset( $_GET['in'] ) ? sanitize_key( $_GET['in'] ) : 'all'; // phpcs:ignore WordPress.Security.NonceVerification
		$tabs  = array(
			'all'    => __( 'All', 'qr-storage-inventory' ),
			'items'  => __( 'Items', 'qr-storage-inventory' ),
			'boxes'  => __( 'Boxes', 'qr-storage-inventory' ),
			'places' => __( 'Places', 'qr-storage-inventory' ),
		);
		if ( ! isset( $tabs[ $scope ] ) ) {
			$scope = 'all';
		}
		?>
		<div class="wrap qrsi-wrap qrsi-search-page">
			<?php QRSI_Admin_UI::page_header( __( 'Search', 'qr-storage-inventory' ), __( 'Find any item, box or place. Results appear as you type.', 'qr-storage-inventory' ) ); ?>

			<div class="qrsi-sp-head">
				<div class="qrsi-sp-field">
					<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
					<input type="search" id="qrsi-sq" value="<?php echo esc_attr( $q ); ?>" placeholder="<?php esc_attr_e( 'Search items, boxes, places, tags, serial numbers, barcodes…', 'qr-storage-inventory' ); ?>" autocomplete="off" aria-label="<?php esc_attr_e( 'Search', 'qr-storage-inventory' ); ?>" autofocus>
					<button type="button" class="qrsi-sp-clear" id="qrsi-sq-clear" aria-label="<?php esc_attr_e( 'Clear search', 'qr-storage-inventory' ); ?>"<?php echo $q ? '' : ' hidden'; ?>>
						<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
					</button>
					<kbd class="qrsi-sp-kbd" title="<?php esc_attr_e( 'Press / to search from anywhere on this page', 'qr-storage-inventory' ); ?>">/</kbd>
				</div>
				<div class="qrsi-sp-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Search in', 'qr-storage-inventory' ); ?>">
					<?php foreach ( $tabs as $key => $label ) : ?>
						<button type="button" role="tab" data-scope="<?php echo esc_attr( $key ); ?>" aria-selected="<?php echo $key === $scope ? 'true' : 'false'; ?>">
							<?php echo esc_html( $label ); ?> <b class="qrsi-sp-n" data-n="<?php echo esc_attr( $key ); ?>"></b>
						</button>
					<?php endforeach; ?>
				</div>
			</div>

			<div id="qrsi-sp-results" class="qrsi-sp-results" aria-live="polite" data-scope="<?php echo esc_attr( $scope ); ?>">
				<p class="qrsi-sp-loading"><?php esc_html_e( 'Loading…', 'qr-storage-inventory' ); ?></p>
			</div>
			<noscript><p><?php esc_html_e( 'Search needs JavaScript turned on.', 'qr-storage-inventory' ); ?></p></noscript>
		</div>
		<?php
	}
}
