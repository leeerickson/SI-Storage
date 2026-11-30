<?php
/**
 * Public side: the page a QR code opens, plus the [qr_storage_search] shortcode.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class QRSI_Frontend {

	const QUERY_VAR = 'qrsi_code';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'add_rewrite_rule' ) );
		add_filter( 'query_vars', array( __CLASS__, 'query_vars' ) );
		add_action( 'template_redirect', array( __CLASS__, 'maybe_render_container' ) );
		add_shortcode( 'qr_storage_search', array( __CLASS__, 'search_shortcode' ) );
		add_filter( 'pre_handle_404', array( __CLASS__, 'skip_404' ), 10, 2 );
	}

	public static function skip_404( $handled, $wp_query ) {
		return ( $wp_query->get( self::QUERY_VAR ) || $wp_query->get( 'qrsi_share' ) ) ? true : $handled;
	}

	public static function add_rewrite_rule() {
		add_rewrite_rule(
			'^' . preg_quote( QRSI_Container::url_base(), '/' ) . '/share/([a-z0-9]+)/?$',
			'index.php?qrsi_share=$matches[1]',
			'top'
		);
		add_rewrite_rule(
			'^' . preg_quote( QRSI_Container::url_base(), '/' ) . '/([a-z0-9]+)/?$',
			'index.php?' . self::QUERY_VAR . '=$matches[1]',
			'top'
		);
	}

	public static function query_vars( $vars ) {
		$vars[] = self::QUERY_VAR;
		$vars[] = 'qrsi_share';
		return $vars;
	}

	/** Data for one container, as the public templates use it. */
	public static function container_data( $post, $with_links = true ) {
		$can_edit = $with_links && current_user_can( 'edit_post', $post->ID );
		$items    = QRSI_Container::get_items( $post->ID );
		return array(
			'post'        => $post,
			'title'       => get_the_title( $post ),
			'location'    => (string) get_post_meta( $post->ID, QRSI_Container::META_LOCATION, true ),
			'description' => (string) get_post_meta( $post->ID, QRSI_Container::META_DESCRIPTION, true ),
			'items'       => $items,
			'value'       => QRSI_Container::items_value( $items ),
			'number'      => QRSI_Container::get_number( $post->ID ),
			'photo_id'    => get_post_thumbnail_id( $post ),
			'edit_url'    => $can_edit ? get_edit_post_link( $post->ID, 'raw' ) : '',
			'app_url'     => $can_edit ? QRSI_App::url() . '#/c/' . $post->ID : '',
			'code'        => QRSI_Container::format_code( QRSI_Container::get_code( $post->ID ) ),
			'updated'     => get_the_modified_date( '', $post ),
		);
	}

	public static function maybe_render_container() {
		$share = get_query_var( 'qrsi_share' );
		if ( $share ) {
			self::render_share( $share );
		}
		$code = get_query_var( self::QUERY_VAR );
		if ( ! $code ) {
			return;
		}

		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow', true );

		if ( ! QRSI_Container::current_user_can_view() ) {
			if ( ! is_user_logged_in() ) {
				wp_safe_redirect( wp_login_url( self::current_url() ) );
				exit;
			}
			self::render_message(
				__( 'Access restricted', 'qr-storage-inventory' ),
				__( 'Your account does not have permission to view storage containers.', 'qr-storage-inventory' ),
				403
			);
		}

		// Editors can preview drafts; everyone else only sees published containers.
		$post = QRSI_Container::find_by_code( $code, current_user_can( 'edit_posts' ) ? array( 'publish', 'draft', 'pending', 'private' ) : 'publish' );

		if ( ! $post ) {
			$term = QRSI_Locations::find_by_code( $code );
			if ( $term ) {
				self::render_place( $term );
			}
			if ( QRSI_Blank::is_blank( $code ) ) {
				self::render_blank( $code );
			}
			self::render_message(
				__( 'Label not found', 'qr-storage-inventory' ),
				__( 'This QR code is not linked to a container or place. It may have been removed or its label replaced.', 'qr-storage-inventory' ),
				404
			);
		}

		if ( ! QRSI_Access::can_see( $post->ID ) ) {
			if ( ! is_user_logged_in() ) {
				wp_safe_redirect( wp_login_url( self::current_url() ) );
				exit;
			}
			self::render_message(
				__( 'This box is private', 'qr-storage-inventory' ),
				__( 'Only its owner and the people it’s shared with can see what’s inside.', 'qr-storage-inventory' ),
				403
			);
		}

		status_header( 200 );
		$container = self::container_data( $post );
		include QRSI_DIR . 'templates/container.php';
		exit;
	}

	/** Everything stored in a place and the places inside it. */
	private static function render_place( $term ) {
		status_header( 200 );
		$ids      = QRSI_Locations::with_descendants( $term->term_id );
		$statuses = current_user_can( 'edit_posts' ) ? array( 'publish', 'draft', 'pending', 'private' ) : array( 'publish' );
		$posts    = get_posts(
			array(
				'post_type'      => QRSI_Container::POST_TYPE,
				'post_status'    => $statuses,
				'posts_per_page' => -1,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array( 'taxonomy' => QRSI_Locations::TAX, 'terms' => $ids, 'include_children' => false ),
				),
			)
		);
		$place = array(
			'name'       => html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ),
			'path'       => QRSI_Locations::path( $term->term_id ),
			'code'       => QRSI_Container::format_code( QRSI_Locations::get_code( $term->term_id ) ),
			'children'   => array(),
			'containers' => array(),
			'app_url'    => current_user_can( 'edit_posts' ) ? QRSI_App::url() . '#/places/' . $term->term_id : '',
		);
		foreach ( get_terms( array( 'taxonomy' => QRSI_Locations::TAX, 'parent' => $term->term_id, 'hide_empty' => false ) ) as $child ) {
			$place['children'][] = array( 'name' => html_entity_decode( $child->name, ENT_QUOTES, 'UTF-8' ), 'url' => QRSI_Locations::get_url( $child->term_id ) );
		}
		foreach ( $posts as $p ) {
			if ( ! QRSI_Access::can_see( $p->ID ) ) {
				continue;
			}
			$c                     = self::container_data( $p );
			$c['url']              = QRSI_Container::get_url( $p->ID );
			$place['containers'][] = $c;
		}
		include QRSI_DIR . 'templates/place.php';
		exit;
	}

	/** A pre-printed label that hasn't been given to a box yet. */
	private static function render_blank( $code ) {
		status_header( 200 );
		$can = current_user_can( 'edit_posts' );
		$container = null;
		$notice    = array(
			'title'   => __( 'New label', 'qr-storage-inventory' ),
			'message' => $can
				? __( 'This label isn’t attached to a box yet. Open it in the app to create a box with it, or to replace a damaged label.', 'qr-storage-inventory' )
				: __( 'This label hasn’t been set up yet.', 'qr-storage-inventory' ),
			'action'  => $can ? array( 'label' => __( 'Set up in app', 'qr-storage-inventory' ), 'url' => QRSI_App::url() . '#/claim/' . $code ) : null,
		);
		include QRSI_DIR . 'templates/container.php';
		exit;
	}

	/** Read-only share link: works without logging in until it expires. */
	private static function render_share( $token ) {
		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow', true );
		$share = QRSI_Shares::get( $token );
		if ( ! $share ) {
			self::render_message(
				__( 'This link has expired', 'qr-storage-inventory' ),
				__( 'Ask the person who shared it to send a new one.', 'qr-storage-inventory' ),
				410
			);
		}
		status_header( 200 );
		$containers = array();
		foreach ( QRSI_Shares::container_ids( $share ) as $pid ) {
			$containers[] = self::container_data( get_post( $pid ), false );
		}
		include QRSI_DIR . 'templates/share.php';
		exit;
	}

	private static function current_url() {
		$path = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/';
		return home_url( $path );
	}

	private static function render_message( $title, $message, $status ) {
		status_header( $status );
		$container = null;
		$notice    = array(
			'title'   => $title,
			'message' => $message,
		);
		include QRSI_DIR . 'templates/container.php';
		exit;
	}

	/**
	 * [qr_storage_search] — a search box that finds which container holds an item.
	 */
	public static function search_shortcode( $atts ) {
		$atts = shortcode_atts( array( 'placeholder' => __( 'What are you looking for?', 'qr-storage-inventory' ) ), $atts, 'qr_storage_search' );

		if ( ! QRSI_Container::current_user_can_view() ) {
			if ( ! is_user_logged_in() ) {
				return '<p class="qrsi-search-denied">' . sprintf(
					/* translators: %s: login URL */
					wp_kses_post( __( 'Please <a href="%s">log in</a> to search storage.', 'qr-storage-inventory' ) ),
					esc_url( wp_login_url( get_permalink() ) )
				) . '</p>';
			}
			return '<p class="qrsi-search-denied">' . esc_html__( 'You do not have permission to search storage.', 'qr-storage-inventory' ) . '</p>';
		}

		wp_enqueue_style( 'qrsi-public', QRSI_URL . 'assets/css/public.css', array(), QRSI_VERSION );

		$term = isset( $_GET['qrsi_q'] ) ? sanitize_text_field( wp_unslash( $_GET['qrsi_q'] ) ) : '';

		ob_start();
		?>
		<div class="qrsi-search">
			<form method="get" class="qrsi-search-form" role="search">
				<?php
				// Keep other query args (e.g. ?page_id=12 on sites without pretty permalinks).
				foreach ( $_GET as $key => $value ) {
					if ( 'qrsi_q' === $key || is_array( $value ) ) {
						continue;
					}
					printf( '<input type="hidden" name="%s" value="%s">', esc_attr( sanitize_key( $key ) ), esc_attr( sanitize_text_field( wp_unslash( $value ) ) ) );
				}
				?>
				<input type="search" name="qrsi_q" value="<?php echo esc_attr( $term ); ?>" placeholder="<?php echo esc_attr( $atts['placeholder'] ); ?>" aria-label="<?php esc_attr_e( 'Search storage', 'qr-storage-inventory' ); ?>">
				<button type="submit"><?php esc_html_e( 'Search', 'qr-storage-inventory' ); ?></button>
			</form>
			<?php if ( '' !== $term ) : ?>
				<?php $results = self::search( $term ); ?>
				<?php if ( ! $results ) : ?>
					<p class="qrsi-search-empty"><?php printf( esc_html__( 'Nothing found for “%s”.', 'qr-storage-inventory' ), esc_html( $term ) ); ?></p>
				<?php else : ?>
					<ul class="qrsi-search-results">
						<?php foreach ( $results as $result ) : ?>
							<li>
								<a href="<?php echo esc_url( QRSI_Container::get_url( $result['post']->ID ) ); ?>"><strong><?php echo esc_html( get_the_title( $result['post'] ) ); ?></strong></a>
								<?php if ( $result['location'] ) : ?>
									<span class="qrsi-search-location">— <?php echo esc_html( $result['location'] ); ?></span>
								<?php endif; ?>
								<?php if ( $result['matches'] ) : ?>
									<ul>
										<?php foreach ( $result['matches'] as $item ) : ?>
											<li><?php echo esc_html( $item['name'] ); ?><?php echo '' !== $item['qty'] ? ' <span class="qrsi-qty">×' . esc_html( $item['qty'] ) . '</span>' : ''; ?></li>
										<?php endforeach; ?>
									</ul>
								<?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			<?php endif; ?>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Find containers whose name, location, description or items match the term.
	 */
	public static function search( $term ) {
		$posts = get_posts(
			array(
				'post_type'      => QRSI_Container::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'no_found_rows'  => true,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);

		$tag_only = 0 === strpos( trim( $term ), '#' );
		$term     = $tag_only ? ltrim( trim( $term ), '#' ) : $term;
		$needle   = function_exists( 'mb_strtolower' ) ? mb_strtolower( $term ) : strtolower( $term );
		$matches = function ( $haystack ) use ( $needle ) {
			$haystack = function_exists( 'mb_strtolower' ) ? mb_strtolower( $haystack ) : strtolower( $haystack );
			return false !== strpos( $haystack, $needle );
		};

		$results = array();
		foreach ( $posts as $post ) {
			if ( ! QRSI_Access::can_see( $post->ID ) ) {
				continue;
			}
			$location    = (string) get_post_meta( $post->ID, QRSI_Container::META_LOCATION, true );
			$description = (string) get_post_meta( $post->ID, QRSI_Container::META_DESCRIPTION, true );
			$items       = array_values(
				array_filter(
					QRSI_Container::get_items( $post->ID ),
					function ( $item ) use ( $matches, $tag_only, $needle ) {
						if ( $tag_only ) {
							return in_array( $needle, $item['tags'], true );
						}
						return $matches( $item['name'] . ' ' . $item['notes'] . ' ' . implode( ' ', $item['tags'] ) );
					}
				)
			);
			if ( $items || ( ! $tag_only && $matches( $post->post_title . ' ' . $location . ' ' . $description ) ) ) {
				$results[] = array(
					'post'     => $post,
					'location' => $location,
					'matches'  => $items,
				);
			}
		}
		return $results;
	}
}
