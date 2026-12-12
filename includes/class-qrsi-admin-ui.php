<?php
/**
 * Admin shell: the SI Storage menu, branded header with navigation, and the Dashboard page.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class QRSI_Admin_UI {

	const MENU = 'qrsi-dashboard';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 5 );
		add_action( 'admin_menu', array( __CLASS__, 'order_menu' ), 999 );
		add_action( 'in_admin_header', array( __CLASS__, 'brand_bar' ) );
		add_filter( 'admin_body_class', array( __CLASS__, 'body_class' ) );
		add_filter( 'admin_footer_text', array( __CLASS__, 'footer_text' ) );
	}

	public static function url( $page = self::MENU, $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => $page ), $args ), admin_url( 'admin.php' ) );
	}

	/** Whether the current admin screen belongs to SI Storage. */
	public static function is_plugin_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen ) {
			return false;
		}
		return QRSI_Container::POST_TYPE === $screen->post_type || false !== strpos( (string) $screen->id, 'qrsi-' );
	}

	public static function menu() {
		add_menu_page(
			__( 'SI Storage', 'qr-storage-inventory' ),
			__( 'SI Storage', 'qr-storage-inventory' ),
			'edit_posts',
			self::MENU,
			array( __CLASS__, 'render_dashboard' ),
			QRSI_Container::menu_icon(),
			25
		);
		add_submenu_page( self::MENU, __( 'Dashboard', 'qr-storage-inventory' ), __( 'Dashboard', 'qr-storage-inventory' ), 'edit_posts', self::MENU, array( __CLASS__, 'render_dashboard' ) );
		add_submenu_page( self::MENU, __( 'Add Container', 'qr-storage-inventory' ), __( 'Add Container', 'qr-storage-inventory' ), 'edit_posts', 'post-new.php?post_type=' . QRSI_Container::POST_TYPE );
		add_submenu_page( self::MENU, __( 'Places', 'qr-storage-inventory' ), __( 'Places', 'qr-storage-inventory' ), 'edit_posts', 'edit-tags.php?taxonomy=' . QRSI_Locations::TAX . '&post_type=' . QRSI_Container::POST_TYPE );
		add_submenu_page( self::MENU, __( 'Collections', 'qr-storage-inventory' ), __( 'Collections', 'qr-storage-inventory' ), 'edit_posts', 'edit-tags.php?taxonomy=' . QRSI_Access::TAX . '&post_type=' . QRSI_Container::POST_TYPE );
		add_submenu_page( self::MENU, __( 'Help & User Guide', 'qr-storage-inventory' ), __( 'Help', 'qr-storage-inventory' ), 'edit_posts', 'qrsi-help', array( __CLASS__, 'render_help' ) );
	}

	/** Help & user guide, inside WordPress. */
	public static function render_help() {
		wp_enqueue_style( 'qrsi-help', QRSI_URL . 'assets/css/help.css', array(), QRSI_VERSION );
		echo '<div class="wrap qrsi-help-wrap">';
		echo '<h1 class="screen-reader-text">' . esc_html__( 'Help & User Guide', 'qr-storage-inventory' ) . '</h1>';
		$in_admin = true;
		include QRSI_DIR . 'templates/help-content.php';
		echo '</div>';
	}

	/**
	 * Put the submenu in a sensible order. WordPress adds the container list on its own,
	 * so the order otherwise depends on hook timing.
	 */
	public static function order_menu() {
		global $submenu;
		if ( empty( $submenu[ self::MENU ] ) ) {
			return;
		}
		$order = array(
			self::MENU,
			'qrsi-search',
			'edit.php?post_type=' . QRSI_Container::POST_TYPE,
			'post-new.php?post_type=' . QRSI_Container::POST_TYPE,
			'edit-tags.php?taxonomy=' . QRSI_Locations::TAX . '&post_type=' . QRSI_Container::POST_TYPE,
			'edit-tags.php?taxonomy=' . QRSI_Access::TAX . '&post_type=' . QRSI_Container::POST_TYPE,
			'qrsi-print',
			'qrsi-report',
			'qrsi-import-export',
			'qrsi-settings',
			'qrsi-help',
		);
		usort(
			$submenu[ self::MENU ],
			function ( $a, $b ) use ( $order ) {
				$ia = array_search( $a[2], $order, true );
				$ib = array_search( $b[2], $order, true );
				return ( false === $ia ? 99 : $ia ) - ( false === $ib ? 99 : $ib );
			}
		);
	}

	public static function body_class( $classes ) {
		return self::is_plugin_screen() ? $classes . ' qrsi-screen' : $classes;
	}

	public static function footer_text( $text ) {
		return self::is_plugin_screen() ? esc_html__( 'SI Storage — know what’s in every box.', 'qr-storage-inventory' ) : $text;
	}

	/**
	 * Branded header with section navigation, shown on every SI Storage screen.
	 */
	public static function brand_bar() {
		if ( ! self::is_plugin_screen() ) {
			return;
		}
		$screen  = get_current_screen();
		$page    = isset( $_GET['page'] ) ? sanitize_key( $_GET['page'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$current = $page ? $page : ( in_array( $screen->base, array( 'edit-tags', 'term' ), true ) ? 'places' : ( in_array( $screen->base, array( 'edit', 'post' ), true ) ? 'containers' : '' ) );

		$tabs = array(
			self::MENU           => array( __( 'Dashboard', 'qr-storage-inventory' ), self::url() ),
			'qrsi-search'        => array( __( 'Search', 'qr-storage-inventory' ), self::url( 'qrsi-search' ) ),
			'containers'         => array( __( 'Containers', 'qr-storage-inventory' ), admin_url( 'edit.php?post_type=' . QRSI_Container::POST_TYPE ) ),
			'places'             => array( __( 'Places', 'qr-storage-inventory' ), admin_url( 'edit-tags.php?taxonomy=' . QRSI_Locations::TAX . '&post_type=' . QRSI_Container::POST_TYPE ) ),
			'qrsi-print'         => array( __( 'Labels', 'qr-storage-inventory' ), self::url( 'qrsi-print' ) ),
			'qrsi-report'        => array( __( 'Report', 'qr-storage-inventory' ), self::url( 'qrsi-report' ) ),
			'qrsi-import-export' => array( __( 'Import / Export', 'qr-storage-inventory' ), self::url( 'qrsi-import-export' ) ),
		);
		if ( current_user_can( 'manage_options' ) ) {
			$tabs['qrsi-settings'] = array( __( 'Settings', 'qr-storage-inventory' ), self::url( 'qrsi-settings' ) );
		}
		$tabs['qrsi-help'] = array( __( 'Help', 'qr-storage-inventory' ), self::url( 'qrsi-help' ) );
		?>
		<div class="qrsi-brandbar">
			<div class="qrsi-brandbar-inner">
				<a class="qrsi-brand" href="<?php echo esc_url( self::url() ); ?>">
					<span class="qrsi-brand-mark"><?php echo QRSI_Container::tile_svg(); // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG. ?></span>
					<span class="qrsi-brand-name">SI Storage</span>
				</a>
				<nav class="qrsi-nav" aria-label="<?php esc_attr_e( 'SI Storage sections', 'qr-storage-inventory' ); ?>">
					<?php foreach ( $tabs as $key => $tab ) : ?>
						<a href="<?php echo esc_url( $tab[1] ); ?>"<?php echo $key === $current ? ' class="is-active" aria-current="page"' : ''; ?>><?php echo esc_html( $tab[0] ); ?></a>
					<?php endforeach; ?>
				</nav>
				<?php if ( 'qrsi-search' !== $current ) : ?>
					<form class="qrsi-bb-search" method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" role="search">
						<input type="hidden" name="page" value="qrsi-search">
						<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
						<input type="search" name="q" placeholder="<?php esc_attr_e( 'Search storage…', 'qr-storage-inventory' ); ?>" aria-label="<?php esc_attr_e( 'Search items, boxes and places', 'qr-storage-inventory' ); ?>">
					</form>
				<?php endif; ?>
				<div class="qrsi-brandbar-actions">
					<a class="qrsi-bb-btn" href="<?php echo esc_url( QRSI_App::url() ); ?>" target="_blank" rel="noopener">
						<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="7" y="3" width="10" height="18" rx="2"/><path d="M11 18h2"/></svg>
						<?php esc_html_e( 'Phone app', 'qr-storage-inventory' ); ?>
					</a>
					<a class="qrsi-bb-btn is-primary" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=' . QRSI_Container::POST_TYPE ) ); ?>">
						<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
						<?php esc_html_e( 'Add container', 'qr-storage-inventory' ); ?>
					</a>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Page title block used at the top of SI Storage pages.
	 */
	public static function page_header( $title, $subtitle = '', $actions = '' ) {
		?>
		<div class="qrsi-page-header">
			<div>
				<h1><?php echo esc_html( $title ); ?></h1>
				<?php if ( $subtitle ) : ?>
					<p><?php echo esc_html( $subtitle ); ?></p>
				<?php endif; ?>
			</div>
			<?php if ( $actions ) : ?>
				<div class="qrsi-page-actions"><?php echo $actions; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts by callers. ?></div>
			<?php endif; ?>
		</div>
		<hr class="wp-header-end">
		<?php
	}

	/* ---------------------------------------------------------------------
	 * Dashboard
	 * ------------------------------------------------------------------ */

	public static function render_dashboard() {
		$all = get_posts(
			array(
				'post_type'      => QRSI_Container::POST_TYPE,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'posts_per_page' => -1,
				'orderby'        => 'modified',
				'order'          => 'DESC',
			)
		);
		$all = array_values(
			array_filter(
				$all,
				function ( $p ) {
					return QRSI_Access::can_see( $p->ID );
				}
			)
		);

		$items     = 0;
		$locations = array();
		$drafts    = 0;
		$empty     = 0;
		foreach ( $all as $post ) {
			$count  = count( QRSI_Container::get_items( $post->ID ) );
			$items += $count;
			$empty += $count ? 0 : 1;
			$drafts += 'publish' === $post->post_status ? 0 : 1;
			$loc    = get_post_meta( $post->ID, QRSI_Container::META_LOCATION, true );
			if ( $loc ) {
				$locations[ $loc ] = ( isset( $locations[ $loc ] ) ? $locations[ $loc ] : 0 ) + 1;
			}
		}
		arsort( $locations );
		$recent   = array_slice( $all, 0, 8 );
		$insights = QRSI_Insights::compute();
		$activity = array_slice(
			array_values(
				array_filter(
					QRSI_Activity::recent( 30 ),
					function ( $e ) {
						return ! $e['container_id'] || ! get_post( $e['container_id'] ) || QRSI_Access::can_see( $e['container_id'] );
					}
				)
			),
			0,
			8
		);
		$app_url = QRSI_App::url();
		$new_url = admin_url( 'post-new.php?post_type=' . QRSI_Container::POST_TYPE );
		?>
		<div class="wrap qrsi-wrap">
			<?php
			self::page_header(
				__( 'Dashboard', 'qr-storage-inventory' ),
				__( 'An overview of everything you’ve stored.', 'qr-storage-inventory' )
			);
			self::environment_notices();
			?>

			<div class="qrsi-stats">
				<?php
				self::stat( __( 'Containers', 'qr-storage-inventory' ), count( $all ), admin_url( 'edit.php?post_type=' . QRSI_Container::POST_TYPE ) );
				self::stat( __( 'Items tracked', 'qr-storage-inventory' ), $items );
				self::stat( __( 'Places', 'qr-storage-inventory' ), count( $locations ), admin_url( 'edit-tags.php?taxonomy=' . QRSI_Locations::TAX . '&post_type=' . QRSI_Container::POST_TYPE ) );
				self::stat( __( 'Total value', 'qr-storage-inventory' ), $insights['value'], '', true );
				?>
			</div>

			<div class="qrsi-grid">
				<div class="qrsi-col-main">
					<section class="qrsi-card">
						<header class="qrsi-card-head">
							<h2><?php esc_html_e( 'Recently updated', 'qr-storage-inventory' ); ?></h2>
							<?php if ( $all ) : ?>
								<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . QRSI_Container::POST_TYPE ) ); ?>"><?php esc_html_e( 'View all', 'qr-storage-inventory' ); ?> →</a>
							<?php endif; ?>
						</header>
						<?php if ( ! $all ) : ?>
							<div class="qrsi-empty">
								<span class="qrsi-empty-mark"><?php echo QRSI_Container::logo_svg(); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
								<h3><?php esc_html_e( 'Add your first container', 'qr-storage-inventory' ); ?></h3>
								<p><?php esc_html_e( 'Name a box, list what’s inside, then print its QR label. Scanning the label shows its contents.', 'qr-storage-inventory' ); ?></p>
								<p>
									<a class="button button-primary button-large" href="<?php echo esc_url( $new_url ); ?>"><?php esc_html_e( 'Add container', 'qr-storage-inventory' ); ?></a>
									<a class="button button-large" href="<?php echo esc_url( self::url( 'qrsi-import-export' ) ); ?>"><?php esc_html_e( 'Import from CSV', 'qr-storage-inventory' ); ?></a>
								</p>
							</div>
						<?php else : ?>
							<table class="qrsi-table">
								<thead><tr>
									<th><?php esc_html_e( 'Container', 'qr-storage-inventory' ); ?></th>
									<th><?php esc_html_e( 'Location', 'qr-storage-inventory' ); ?></th>
									<th class="num"><?php esc_html_e( 'Items', 'qr-storage-inventory' ); ?></th>
									<th><?php esc_html_e( 'Updated', 'qr-storage-inventory' ); ?></th>
									<th class="qrsi-actions-col"><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'qr-storage-inventory' ); ?></span></th>
								</tr></thead>
								<tbody>
								<?php foreach ( $recent as $post ) : ?>
									<tr>
										<td>
											<a class="qrsi-strong" href="<?php echo esc_url( get_edit_post_link( $post->ID ) ); ?>"><?php echo esc_html( get_the_title( $post ) ); ?></a>
											<?php if ( 'publish' !== $post->post_status ) : ?>
												<span class="qrsi-pill is-warn"><?php echo esc_html( get_post_status_object( $post->post_status )->label ); ?></span>
											<?php endif; ?>
										</td>
										<td class="qrsi-muted"><?php echo esc_html( get_post_meta( $post->ID, QRSI_Container::META_LOCATION, true ) ); ?></td>
										<td class="num"><?php echo esc_html( count( QRSI_Container::get_items( $post->ID ) ) ); ?></td>
										<td class="qrsi-muted"><?php echo esc_html( sprintf( __( '%s ago', 'qr-storage-inventory' ), human_time_diff( get_post_modified_time( 'U', true, $post ), time() ) ) ); ?></td>
										<td class="qrsi-actions-col">
											<a href="<?php echo esc_url( QRSI_Container::get_url( $post->ID ) ); ?>" target="_blank"><?php esc_html_e( 'View', 'qr-storage-inventory' ); ?></a>
											<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=qrsi_print&ids=' . $post->ID ), 'qrsi_print' ) ); ?>" target="_blank"><?php esc_html_e( 'Label', 'qr-storage-inventory' ); ?></a>
										</td>
									</tr>
								<?php endforeach; ?>
								</tbody>
							</table>
						<?php endif; ?>
					</section>

					<?php if ( $locations ) : ?>
						<section class="qrsi-card">
							<header class="qrsi-card-head"><h2><?php esc_html_e( 'By location', 'qr-storage-inventory' ); ?></h2></header>
							<ul class="qrsi-bars">
								<?php
								$max = max( $locations );
								foreach ( array_slice( $locations, 0, 8, true ) as $loc => $n ) :
									?>
									<li>
										<span class="qrsi-bar-label"><?php echo esc_html( $loc ); ?></span>
										<span class="qrsi-bar-track"><span class="qrsi-bar-fill" style="width:<?php echo esc_attr( max( 4, round( $n / $max * 100 ) ) ); ?>%"></span></span>
										<span class="qrsi-bar-value"><?php echo esc_html( $n ); ?></span>
									</li>
								<?php endforeach; ?>
							</ul>
							<?php if ( $empty ) : ?>
								<p class="qrsi-muted qrsi-card-foot">
									<?php
									/* translators: %d: number of empty containers */
									echo esc_html( sprintf( _n( '%d container has no items listed yet.', '%d containers have no items listed yet.', $empty, 'qr-storage-inventory' ), $empty ) );
									?>
								</p>
							<?php endif; ?>
						</section>
					<?php endif; ?>

					<?php self::insight_cards( $insights ); ?>
				</div>

				<div class="qrsi-col-side">
					<?php if ( $activity ) : ?>
						<section class="qrsi-card">
							<header class="qrsi-card-head"><h2><?php esc_html_e( 'Recent activity', 'qr-storage-inventory' ); ?></h2></header>
							<ul class="qrsi-feed">
								<?php foreach ( $activity as $e ) : ?>
									<li>
										<span class="qrsi-feed-text"><strong><?php echo esc_html( $e['user'] ); ?></strong> <?php echo esc_html( QRSI_Activity::describe( $e ) ); ?>
											<?php if ( $e['container'] ) : ?>
												<span class="qrsi-muted">· <a href="<?php echo esc_url( get_edit_post_link( $e['container_id'] ) ); ?>"><?php echo esc_html( $e['container'] ); ?></a></span>
											<?php endif; ?>
										</span>
										<span class="qrsi-feed-time"><?php echo esc_html( human_time_diff( $e['at'] ) ); ?></span>
									</li>
								<?php endforeach; ?>
							</ul>
						</section>
					<?php endif; ?>
					<section class="qrsi-card qrsi-app-card">
						<header class="qrsi-card-head"><h2><?php esc_html_e( 'Phone app', 'qr-storage-inventory' ); ?></h2></header>
						<p><?php esc_html_e( 'Scan labels, search for items and update contents from your phone.', 'qr-storage-inventory' ); ?></p>
						<div class="qrsi-app-qr">
							<div class="qrsi-qr" data-qrsi-qr="<?php echo esc_attr( $app_url ); ?>"></div>
						</div>
						<ol class="qrsi-steps">
							<li><?php esc_html_e( 'Scan this code with your phone’s camera.', 'qr-storage-inventory' ); ?></li>
							<li><?php esc_html_e( 'Log in with your WordPress account.', 'qr-storage-inventory' ); ?></li>
							<li><?php esc_html_e( 'Add it to your home screen (iPhone: Share → Add to Home Screen; Android: Install app).', 'qr-storage-inventory' ); ?></li>
						</ol>
						<p class="qrsi-app-url"><a href="<?php echo esc_url( $app_url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( preg_replace( '#^https?://#', '', $app_url ) ); ?></a></p>
						<?php self::install_check(); ?>
					</section>

					<section class="qrsi-card">
						<header class="qrsi-card-head"><h2><?php esc_html_e( 'Quick actions', 'qr-storage-inventory' ); ?></h2></header>
						<div class="qrsi-quick">
							<?php
							self::quick( self::url( 'qrsi-search' ), __( 'Search everything', 'qr-storage-inventory' ), '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>' );
							self::quick( $new_url, __( 'Add a container', 'qr-storage-inventory' ), '<path d="M12 5v14M5 12h14"/>' );
							self::quick( self::url( 'qrsi-print' ), __( 'Print QR labels', 'qr-storage-inventory' ), '<path d="M7 9V4h10v5"/><rect x="4" y="9" width="16" height="8" rx="2"/><path d="M7 14h10v6H7z"/>' );
							self::quick( self::url( 'qrsi-report' ), __( 'Contents report', 'qr-storage-inventory' ), '<path d="M6 3h8l4 4v14H6z"/><path d="M14 3v4h4M9 12h6M9 16h6"/>' );
							self::quick( self::url( 'qrsi-import-export' ), __( 'Import or export CSV', 'qr-storage-inventory' ), '<path d="M7 4v13M4 14l3 3 3-3M17 20V7M14 10l3-3 3 3"/>' );
							?>
						</div>
					</section>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Checks what Android needs before it offers "Install app": HTTPS, a readable manifest
	 * with icons, and a service worker served as JavaScript with a success status.
	 */
	private static function install_check() {
		$checks = array(
			'https'    => __( 'Secure (HTTPS) site', 'qr-storage-inventory' ),
			'manifest' => __( 'App manifest loads', 'qr-storage-inventory' ),
			'icons'    => __( 'App icons load', 'qr-storage-inventory' ),
			'sw'       => __( 'Offline service worker loads', 'qr-storage-inventory' ),
		);
		?>
		<div class="qrsi-install-check" data-manifest="<?php echo esc_attr( QRSI_App::manifest_url() ); ?>" data-sw="<?php echo esc_attr( QRSI_App::pretty() ? QRSI_App::sw_url() : '' ); ?>">
			<p class="qrsi-install-title"><?php esc_html_e( 'Install check', 'qr-storage-inventory' ); ?></p>
			<ul>
				<?php foreach ( $checks as $key => $label ) : ?>
					<li data-check="<?php echo esc_attr( $key ); ?>"><span class="qrsi-ic">…</span><span><?php echo esc_html( $label ); ?></span><small></small></li>
				<?php endforeach; ?>
			</ul>
		</div>
		<script>
		(function () {
			var box = document.querySelector('.qrsi-install-check');
			if (!box || !window.fetch) { return; }
			function mark(key, ok, note) {
				var li = box.querySelector('[data-check="' + key + '"]');
				li.className = ok ? 'is-ok' : 'is-bad';
				li.querySelector('.qrsi-ic').textContent = ok ? '✓' : '✗';
				li.querySelector('small').textContent = note || '';
			}
			mark('https', location.protocol === 'https:', location.protocol === 'https:' ? '' : <?php echo wp_json_encode( __( 'Phones only install apps from https:// sites.', 'qr-storage-inventory' ) ); ?>);
			fetch(box.dataset.manifest, { cache: 'no-store', credentials: 'omit' }).then(function (r) {
				if (!r.ok) { throw new Error('HTTP ' + r.status); }
				return r.json();
			}).then(function (m) {
				mark('manifest', true);
				var icons = (m.icons || []).filter(function (i) { return /192|512/.test(i.sizes); });
				return Promise.all(icons.map(function (i) { return fetch(i.src, { cache: 'no-store' }).then(function (r) { return r.ok; }); })).then(function (res) {
					mark('icons', res.length >= 2 && res.every(Boolean), res.every(Boolean) ? '' : <?php echo wp_json_encode( __( 'An icon file is missing — re-upload the plugin.', 'qr-storage-inventory' ) ); ?>);
				});
			}).catch(function (e) {
				mark('manifest', false, e.message + ' — ' + <?php echo wp_json_encode( __( 'clear any page cache, then re-save Settings → Permalinks.', 'qr-storage-inventory' ) ); ?>);
				mark('icons', false);
			});
			if (!box.dataset.sw) {
				mark('sw', false, <?php echo wp_json_encode( __( 'Turn on pretty permalinks (Settings → Permalinks, anything but “Plain”).', 'qr-storage-inventory' ) ); ?>);
			} else {
				fetch(box.dataset.sw, { cache: 'no-store' }).then(function (r) {
					var js = /javascript/.test(r.headers.get('content-type') || '');
					mark('sw', r.ok && js, r.ok ? (js ? '' : <?php echo wp_json_encode( __( 'Served with the wrong type — a cache or security plugin may be changing it.', 'qr-storage-inventory' ) ); ?>) : 'HTTP ' + r.status + ' — ' + <?php echo wp_json_encode( __( 'clear any page cache, then re-save Settings → Permalinks.', 'qr-storage-inventory' ) ); ?>);
				}).catch(function () { mark('sw', false); });
			}
		})();
		</script>
		<?php
	}

	private static function stat( $label, $value, $link = '', $money = false ) {
		$tag = $link ? 'a' : 'div';
		printf(
			'<%1$s class="qrsi-stat"%2$s><span class="qrsi-stat-value">%3$s</span><span class="qrsi-stat-label">%4$s</span></%1$s>',
			$tag, // phpcs:ignore WordPress.Security.EscapeOutput -- fixed tag name.
			$link ? ' href="' . esc_url( $link ) . '"' : '',
			esc_html( $money ? QRSI_Container::currency() . number_format_i18n( $value, 0 ) : number_format_i18n( $value ) ),
			esc_html( $label )
		);
	}

	/** Restock, checked-out and duplicate cards (only those with something to show). */
	private static function insight_cards( $insights ) {
		$edit = function ( $ref ) {
			return '<a href="' . esc_url( get_edit_post_link( $ref['container_id'] ) ) . '">' . esc_html( $ref['container'] ) . '</a>';
		};
		if ( $insights['low'] ) {
			echo '<section class="qrsi-card"><header class="qrsi-card-head"><h2>' . esc_html__( 'Needs restocking', 'qr-storage-inventory' ) . '</h2><span class="qrsi-pill is-danger">' . count( $insights['low'] ) . '</span></header><table class="qrsi-table"><tbody>';
			foreach ( array_slice( $insights['low'], 0, 10 ) as $ref ) {
				echo '<tr><td class="qrsi-strong">' . esc_html( $ref['item']['name'] ) . '</td><td class="qrsi-muted">' . $edit( $ref ) . '</td><td class="num">' . esc_html( sprintf( __( '%1$s of %2$s', 'qr-storage-inventory' ), '' === $ref['item']['qty'] ? '1' : $ref['item']['qty'], $ref['item']['min_qty'] ) ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			echo '</tbody></table></section>';
		}
		if ( $insights['out'] ) {
			echo '<section class="qrsi-card"><header class="qrsi-card-head"><h2>' . esc_html__( 'Checked out', 'qr-storage-inventory' ) . '</h2><span class="qrsi-pill is-warn">' . count( $insights['out'] ) . '</span></header><table class="qrsi-table"><tbody>';
			foreach ( array_slice( $insights['out'], 0, 10 ) as $ref ) {
				$o = $ref['item']['out'];
				echo '<tr><td class="qrsi-strong">' . esc_html( $ref['item']['name'] ) . '</td><td>' . esc_html( $o['by'] ) . ( $o['note'] ? ' <span class="qrsi-muted">— ' . esc_html( $o['note'] ) . '</span>' : '' ) . '</td><td class="qrsi-muted">' . $edit( $ref ) . '</td><td class="num qrsi-muted">' . esc_html( human_time_diff( $o['at'] ) ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			echo '</tbody></table></section>';
		}
		if ( $insights['duplicates'] ) {
			echo '<section class="qrsi-card"><header class="qrsi-card-head"><h2>' . esc_html__( 'Possible duplicates', 'qr-storage-inventory' ) . '</h2><span class="qrsi-muted">' . esc_html__( 'Same thing in more than one box', 'qr-storage-inventory' ) . '</span></header><ul class="qrsi-dupes">';
			foreach ( array_slice( $insights['duplicates'], 0, 8 ) as $d ) {
				// One entry per box, adding up quantities when a box holds the item more than once.
				$boxes = array();
				foreach ( $d['refs'] as $ref ) {
					$n = QRSI_Items::qty_number( $ref['item']['qty'] );
					if ( ! isset( $boxes[ $ref['container_id'] ] ) ) {
						$boxes[ $ref['container_id'] ] = array( 'ref' => $ref, 'qty' => 0 );
					}
					$boxes[ $ref['container_id'] ]['qty'] += null === $n ? 1 : $n;
				}
				$where = array();
				foreach ( $boxes as $b ) {
					$where[] = $edit( $b['ref'] ) . ' <span class="qrsi-muted">×' . esc_html( $b['qty'] ) . '</span>';
				}
				echo '<li><strong>' . esc_html( $d['name'] ) . '</strong><span>' . implode( ', ', $where ) . '</span></li>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			echo '</ul></section>';
		}
	}

	private static function quick( $url, $label, $svg ) {
		printf(
			'<a class="qrsi-quick-link" href="%s"><span class="qrsi-quick-icon"><svg viewBox="0 0 24 24" aria-hidden="true">%s</svg></span><span>%s</span><span class="qrsi-quick-arrow" aria-hidden="true">→</span></a>',
			esc_url( $url ),
			$svg, // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG paths.
			esc_html( $label )
		);
	}

	/**
	 * Warn about setups that stop labels or the phone app from working well.
	 */
	public static function environment_notices() {
		if ( ! get_option( 'permalink_structure' ) ) {
			echo '<div class="qrsi-notice is-warn"><strong>' . esc_html__( 'Turn on pretty permalinks for the best experience.', 'qr-storage-inventory' ) . '</strong> ' .
				sprintf(
					/* translators: %s: link to permalink settings */
					esc_html__( 'Labels and the phone app work best with short addresses. Choose any option except “Plain” in %s.', 'qr-storage-inventory' ),
					'<a href="' . esc_url( admin_url( 'options-permalink.php' ) ) . '">' . esc_html__( 'Settings → Permalinks', 'qr-storage-inventory' ) . '</a>'
				) . '</div>';
		}
		if ( ! is_ssl() && 0 !== strpos( home_url(), 'https://' ) ) {
			echo '<div class="qrsi-notice is-warn"><strong>' . esc_html__( 'Your site isn’t using HTTPS.', 'qr-storage-inventory' ) . '</strong> ' .
				esc_html__( 'Phones only allow the camera — and app installation — on secure (https://) sites. Ask your host to enable a free SSL certificate.', 'qr-storage-inventory' ) . '</div>';
		}
	}
}
