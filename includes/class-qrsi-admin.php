<?php
/**
 * Admin screens: container editor, QR panel, list columns, label printing and settings.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class QRSI_Admin {

	public static function init() {
		add_action( 'add_meta_boxes_' . QRSI_Container::POST_TYPE, array( __CLASS__, 'add_meta_boxes' ) );
		add_action( 'save_post_' . QRSI_Container::POST_TYPE, array( __CLASS__, 'save' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );

		add_filter( 'manage_' . QRSI_Container::POST_TYPE . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . QRSI_Container::POST_TYPE . '_posts_custom_column', array( __CLASS__, 'column_content' ), 10, 2 );
		add_filter( 'bulk_actions-edit-' . QRSI_Container::POST_TYPE, array( __CLASS__, 'bulk_actions' ) );
		add_filter( 'handle_bulk_actions-edit-' . QRSI_Container::POST_TYPE, array( __CLASS__, 'handle_bulk_action' ), 10, 3 );
		add_filter( 'post_row_actions', array( __CLASS__, 'row_actions' ), 10, 2 );
		add_filter( 'enter_title_here', array( __CLASS__, 'title_placeholder' ), 10, 2 );

		add_action( 'admin_post_qrsi_print', array( __CLASS__, 'render_print_page' ) );
		add_action( 'admin_post_qrsi_print_blank', array( __CLASS__, 'render_blank_print_page' ) );
		add_action( 'admin_post_qrsi_regenerate', array( __CLASS__, 'handle_regenerate' ) );
		add_action( 'admin_post_qrsi_revoke_share', array( __CLASS__, 'handle_revoke_share' ) );

		// Places screen: code column, label printing.
		add_filter( 'manage_edit-' . QRSI_Locations::TAX . '_columns', array( __CLASS__, 'place_columns' ) );
		add_filter( 'manage_' . QRSI_Locations::TAX . '_custom_column', array( __CLASS__, 'place_column_content' ), 10, 3 );
		add_filter( QRSI_Locations::TAX . '_row_actions', array( __CLASS__, 'place_row_actions' ), 10, 2 );
		add_filter( 'bulk_actions-edit-' . QRSI_Locations::TAX, array( __CLASS__, 'place_bulk_actions' ) );
		add_filter( 'handle_bulk_actions-edit-' . QRSI_Locations::TAX, array( __CLASS__, 'handle_place_bulk_action' ), 10, 3 );
		add_action( 'admin_notices', array( __CLASS__, 'notices' ) );

		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_menu', array( __CLASS__, 'settings_menu' ), 30 ); // Keep Settings last in the menu.
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'update_option_' . QRSI_Container::OPTION_BASE, array( __CLASS__, 'schedule_flush' ) );
		add_action( 'admin_init', array( __CLASS__, 'maybe_flush' ) );
	}

	/* ---------------------------------------------------------------------
	 * Editor
	 * ------------------------------------------------------------------ */

	public static function title_placeholder( $text, $post ) {
		return QRSI_Container::POST_TYPE === $post->post_type ? __( 'Container name, e.g. “Christmas decorations #2”', 'qr-storage-inventory' ) : $text;
	}

	public static function add_meta_boxes() {
		add_meta_box( 'qrsi_contents', __( 'Contents', 'qr-storage-inventory' ), array( __CLASS__, 'render_contents_box' ), null, 'normal', 'high' );
		add_meta_box( 'qrsi_qr', __( 'QR Code Label', 'qr-storage-inventory' ), array( __CLASS__, 'render_qr_box' ), null, 'side', 'high' );
		// Rename the featured image box so its purpose is obvious.
		remove_meta_box( 'postimagediv', QRSI_Container::POST_TYPE, 'side' );
		add_meta_box( 'postimagediv', __( 'Container Photo', 'qr-storage-inventory' ), 'post_thumbnail_meta_box', null, 'side', 'low' );
	}

	public static function render_contents_box( $post ) {
		wp_nonce_field( 'qrsi_save', 'qrsi_nonce' );
		$location    = get_post_meta( $post->ID, QRSI_Container::META_LOCATION, true );
		$description = get_post_meta( $post->ID, QRSI_Container::META_DESCRIPTION, true );
		$items       = QRSI_Container::get_items( $post->ID );
		$moving      = QRSI_Container::moving();
		?>
		<div class="qrsi-fields">
			<p>
				<label for="qrsi_location"><strong><?php esc_html_e( 'Place', 'qr-storage-inventory' ); ?></strong></label>
				<input type="text" id="qrsi_location" name="qrsi_location" class="widefat" list="qrsi-places" value="<?php echo esc_attr( $location ); ?>" placeholder="<?php esc_attr_e( 'e.g. Garage › Shelf A', 'qr-storage-inventory' ); ?>" autocomplete="off">
				<datalist id="qrsi-places">
					<?php foreach ( QRSI_Locations::tree() as $place ) : ?>
						<option value="<?php echo esc_attr( $place['path'] ); ?>"></option>
					<?php endforeach; ?>
				</datalist>
				<span class="description">
					<?php esc_html_e( 'Pick a place or type a new one. Use › or > for places inside places.', 'qr-storage-inventory' ); ?>
					<a href="<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=' . QRSI_Locations::TAX . '&post_type=' . QRSI_Container::POST_TYPE ) ); ?>"><?php esc_html_e( 'Manage places', 'qr-storage-inventory' ); ?></a>
				</span>
			</p>
			<p>
				<label for="qrsi_description"><strong><?php esc_html_e( 'Notes', 'qr-storage-inventory' ); ?></strong></label>
				<textarea id="qrsi_description" name="qrsi_description" class="widefat" rows="2" placeholder="<?php esc_attr_e( 'Optional notes about this container', 'qr-storage-inventory' ); ?>"><?php echo esc_textarea( $description ); ?></textarea>
			</p>
			<p>
				<label for="qrsi_collection"><strong><?php esc_html_e( 'Collection', 'qr-storage-inventory' ); ?></strong></label>
				<?php $qrsi_cur = QRSI_Access::collection_of( $post->ID ); ?>
				<select id="qrsi_collection" name="qrsi_collection" class="widefat">
					<option value="0"><?php esc_html_e( 'None', 'qr-storage-inventory' ); ?></option>
					<?php foreach ( QRSI_Access::collections() as $qrsi_col ) : ?>
						<option value="<?php echo esc_attr( $qrsi_col['id'] ); ?>"<?php selected( $qrsi_cur, $qrsi_col['id'] ); ?>><?php echo esc_html( $qrsi_col['name'] . ( $qrsi_col['restricted'] ? ' 🔒' : '' ) ); ?></option>
					<?php endforeach; ?>
				</select>
				<label style="display:block;margin-top:8px"><input type="checkbox" name="qrsi_private" value="1"<?php checked( QRSI_Access::is_private( $post->ID ) ); ?>> <?php esc_html_e( 'Private — only I (and administrators) can see this box', 'qr-storage-inventory' ); ?></label>
				<span class="description"><a href="<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=' . QRSI_Access::TAX . '&post_type=' . QRSI_Container::POST_TYPE ) ); ?>"><?php esc_html_e( 'Manage collections', 'qr-storage-inventory' ); ?></a></span>
			</p>
			<?php if ( current_user_can( 'edit_others_posts' ) ) : ?>
				<p>
					<label for="qrsi_owner"><strong><?php esc_html_e( 'Owner', 'qr-storage-inventory' ); ?></strong></label>
					<select id="qrsi_owner" name="qrsi_owner" class="widefat">
						<?php foreach ( QRSI_Access::people() as $qrsi_person ) : ?>
							<option value="<?php echo esc_attr( $qrsi_person['id'] ); ?>"<?php selected( (int) $post->post_author, $qrsi_person['id'] ); ?>><?php echo esc_html( $qrsi_person['name'] ); ?></option>
						<?php endforeach; ?>
					</select>
				</p>
			<?php endif; ?>
			<?php if ( $moving['active'] ) : ?>
				<p>
					<label for="qrsi_dest"><strong><?php esc_html_e( 'Destination room (moving)', 'qr-storage-inventory' ); ?></strong></label>
					<input type="text" id="qrsi_dest" name="qrsi_dest" class="widefat" value="<?php echo esc_attr( get_post_meta( $post->ID, QRSI_Container::META_DEST, true ) ); ?>" placeholder="<?php esc_attr_e( 'e.g. Kitchen', 'qr-storage-inventory' ); ?>">
				</p>
			<?php endif; ?>
		</div>

		<h4 class="qrsi-items-title"><?php esc_html_e( 'Items in this container', 'qr-storage-inventory' ); ?></h4>
		<table class="qrsi-items-table widefat" id="qrsi-items-table">
			<thead>
				<tr>
					<th class="qrsi-col-handle" aria-label="<?php esc_attr_e( 'Reorder', 'qr-storage-inventory' ); ?>"></th>
					<th class="qrsi-col-photo"><?php esc_html_e( 'Photo', 'qr-storage-inventory' ); ?></th>
					<th class="qrsi-col-name"><?php esc_html_e( 'Item', 'qr-storage-inventory' ); ?></th>
					<th class="qrsi-col-qty"><?php esc_html_e( 'Qty', 'qr-storage-inventory' ); ?></th>
					<th class="qrsi-col-notes"><?php esc_html_e( 'Notes', 'qr-storage-inventory' ); ?></th>
					<th class="qrsi-col-remove" aria-label="<?php esc_attr_e( 'Actions', 'qr-storage-inventory' ); ?>"></th>
				</tr>
			</thead>
			<?php
			foreach ( $items as $i => $item ) {
				self::render_item_row( $i, $item );
			}
			?>
		</table>
		<p class="qrsi-items-actions">
			<button type="button" class="button button-secondary" id="qrsi-add-item"><span class="dashicons dashicons-plus-alt2"></span> <?php esc_html_e( 'Add item', 'qr-storage-inventory' ); ?></button>
			<span class="description"><?php esc_html_e( 'Enter in the last row adds another. Drag ≡ to reorder. Open “Details” for tags, value, serial number, receipt and restock level.', 'qr-storage-inventory' ); ?></span>
		</p>
		<script type="text/html" id="tmpl-qrsi-item-row">
			<?php self::render_item_row( '{{INDEX}}', array() ); ?>
		</script>
		<?php
	}

	private static function render_item_row( $index, $item ) {
		$item    = wp_parse_args(
			$item,
			array( 'id' => '', 'name' => '', 'qty' => '', 'notes' => '', 'photo_id' => 0, 'tags' => array(), 'value' => '', 'serial' => '', 'receipt_id' => 0, 'min_qty' => '', 'out' => null, 'barcode' => '', 'gallery' => array() )
		);
		$name    = 'qrsi_items[' . $index . ']';
		$thumb   = $item['photo_id'] ? wp_get_attachment_image_url( $item['photo_id'], 'thumbnail' ) : '';
		$receipt = $item['receipt_id'] ? wp_get_attachment_image_url( $item['receipt_id'], 'thumbnail' ) : '';
		$has_detail = $item['tags'] || '' !== $item['value'] || '' !== $item['serial'] || $item['receipt_id'] || '' !== $item['min_qty'];
		$low     = $item['name'] && QRSI_Items::is_low( QRSI_Items::normalize( $item ) );
		?>
		<tbody class="qrsi-item">
		<tr class="qrsi-item-row">
			<td class="qrsi-col-handle"><span class="dashicons dashicons-menu qrsi-handle" title="<?php esc_attr_e( 'Drag to reorder', 'qr-storage-inventory' ); ?>"></span></td>
			<td class="qrsi-col-photo">
				<input type="hidden" name="<?php echo esc_attr( $name ); ?>[id]" value="<?php echo esc_attr( $item['id'] ); ?>">
				<input type="hidden" class="qrsi-photo-id" name="<?php echo esc_attr( $name ); ?>[photo_id]" value="<?php echo esc_attr( $item['photo_id'] ); ?>">
				<button type="button" class="qrsi-photo-button<?php echo $thumb ? ' has-photo' : ''; ?>" data-target=".qrsi-photo-id" title="<?php esc_attr_e( 'Choose photo', 'qr-storage-inventory' ); ?>"<?php echo $thumb ? ' style="background-image:url(' . esc_url( $thumb ) . ')"' : ''; ?>>
					<span class="dashicons dashicons-camera"></span>
				</button>
			</td>
			<td class="qrsi-col-name">
				<input type="text" class="widefat qrsi-item-name" name="<?php echo esc_attr( $name ); ?>[name]" value="<?php echo esc_attr( $item['name'] ); ?>" placeholder="<?php esc_attr_e( 'Item name', 'qr-storage-inventory' ); ?>">
				<span class="qrsi-row-badges">
					<?php if ( $item['out'] ) : ?>
						<span class="qrsi-pill is-warn"><?php echo esc_html( sprintf( __( 'Out with %s', 'qr-storage-inventory' ), $item['out']['by'] ) ); ?></span>
					<?php endif; ?>
					<?php if ( $low ) : ?>
						<span class="qrsi-pill is-danger"><?php esc_html_e( 'Low', 'qr-storage-inventory' ); ?></span>
					<?php endif; ?>
					<?php foreach ( $item['tags'] as $tag ) : ?>
						<span class="qrsi-pill">#<?php echo esc_html( $tag ); ?></span>
					<?php endforeach; ?>
				</span>
			</td>
			<td class="qrsi-col-qty"><input type="text" class="widefat" name="<?php echo esc_attr( $name ); ?>[qty]" value="<?php echo esc_attr( $item['qty'] ); ?>" placeholder="1"></td>
			<td class="qrsi-col-notes"><input type="text" class="widefat" name="<?php echo esc_attr( $name ); ?>[notes]" value="<?php echo esc_attr( $item['notes'] ); ?>"></td>
			<td class="qrsi-col-remove">
				<button type="button" class="button-link qrsi-toggle-details<?php echo $has_detail ? ' has-detail' : ''; ?>" aria-expanded="false" title="<?php esc_attr_e( 'Details', 'qr-storage-inventory' ); ?>"><span class="dashicons dashicons-ellipsis"></span><span class="screen-reader-text"><?php esc_html_e( 'Details', 'qr-storage-inventory' ); ?></span></button>
				<button type="button" class="button-link qrsi-remove" aria-label="<?php esc_attr_e( 'Remove item', 'qr-storage-inventory' ); ?>"><span class="dashicons dashicons-trash"></span></button>
			</td>
		</tr>
		<tr class="qrsi-item-details" hidden>
			<td colspan="2"></td>
			<td colspan="4">
				<div class="qrsi-detail-grid">
					<label><span><?php esc_html_e( 'Tags', 'qr-storage-inventory' ); ?></span>
						<input type="text" name="<?php echo esc_attr( $name ); ?>[tags]" value="<?php echo esc_attr( implode( ', ', $item['tags'] ) ); ?>" placeholder="<?php esc_attr_e( 'camping, winter', 'qr-storage-inventory' ); ?>"></label>
					<label><span><?php echo esc_html( sprintf( __( 'Value each (%s)', 'qr-storage-inventory' ), QRSI_Container::currency() ) ); ?></span>
						<input type="text" inputmode="decimal" name="<?php echo esc_attr( $name ); ?>[value]" value="<?php echo esc_attr( $item['value'] ); ?>" placeholder="0.00"></label>
					<label><span><?php esc_html_e( 'Serial / model', 'qr-storage-inventory' ); ?></span>
						<input type="text" name="<?php echo esc_attr( $name ); ?>[serial]" value="<?php echo esc_attr( $item['serial'] ); ?>"></label>
					<label><span><?php esc_html_e( 'Restock below', 'qr-storage-inventory' ); ?></span>
						<input type="number" min="0" step="1" name="<?php echo esc_attr( $name ); ?>[min_qty]" value="<?php echo esc_attr( $item['min_qty'] ); ?>" placeholder="—"></label>
					<label><span><?php esc_html_e( 'Barcode', 'qr-storage-inventory' ); ?></span>
						<input type="text" inputmode="numeric" name="<?php echo esc_attr( $name ); ?>[barcode]" value="<?php echo esc_attr( $item['barcode'] ); ?>" placeholder="UPC / EAN"></label>
					<div class="qrsi-gallery"><span><?php esc_html_e( 'More photos', 'qr-storage-inventory' ); ?></span>
						<input type="hidden" class="qrsi-gallery-ids" name="<?php echo esc_attr( $name ); ?>[gallery]" value="<?php echo esc_attr( implode( ',', $item['gallery'] ) ); ?>">
						<span class="qrsi-gallery-thumbs"><?php foreach ( $item['gallery'] as $qrsi_gid ) { $qrsi_gt = wp_get_attachment_image_url( $qrsi_gid, 'thumbnail' ); if ( $qrsi_gt ) { echo '<img src="' . esc_url( $qrsi_gt ) . '" alt="">'; } } ?></span>
						<button type="button" class="button button-small qrsi-gallery-button"><?php esc_html_e( 'Choose…', 'qr-storage-inventory' ); ?></button>
					</div>
					<div class="qrsi-receipt"><span><?php esc_html_e( 'Receipt', 'qr-storage-inventory' ); ?></span>
						<input type="hidden" class="qrsi-receipt-id" name="<?php echo esc_attr( $name ); ?>[receipt_id]" value="<?php echo esc_attr( $item['receipt_id'] ); ?>">
						<button type="button" class="qrsi-photo-button<?php echo $receipt ? ' has-photo' : ''; ?>" data-target=".qrsi-receipt-id" title="<?php esc_attr_e( 'Choose receipt photo', 'qr-storage-inventory' ); ?>"<?php echo $receipt ? ' style="background-image:url(' . esc_url( $receipt ) . ')"' : ''; ?>><span class="dashicons dashicons-media-text"></span></button>
					</div>
					<?php if ( $item['out'] ) : ?>
						<label class="qrsi-checkin"><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[checkin]" value="1">
							<?php
							/* translators: 1: person, 2: date */
							echo esc_html( sprintf( __( 'Returned (checked out by %1$s on %2$s)', 'qr-storage-inventory' ), $item['out']['by'], wp_date( get_option( 'date_format' ), $item['out']['at'] ) ) );
							?>
						</label>
					<?php endif; ?>
				</div>
			</td>
		</tr>
		</tbody>
		<?php
	}

	public static function render_qr_box( $post ) {
		$url = QRSI_Container::get_url( $post->ID );
		if ( ! $url ) {
			echo '<p>' . esc_html__( 'Save this container to generate its QR code.', 'qr-storage-inventory' ) . '</p>';
			return;
		}
		$print_url = wp_nonce_url( admin_url( 'admin-post.php?action=qrsi_print&ids=' . $post->ID ), 'qrsi_print' );
		$regen_url = wp_nonce_url( admin_url( 'admin-post.php?action=qrsi_regenerate&post=' . $post->ID ), 'qrsi_regenerate_' . $post->ID );
		?>
		<div class="qrsi-qr-box">
			<div class="qrsi-qr" data-qrsi-qr="<?php echo esc_attr( $url ); ?>"></div>
			<p class="qrsi-qr-code"><?php echo esc_html( QRSI_Container::format_code( QRSI_Container::get_code( $post->ID ) ) ); ?></p>
			<p class="qrsi-qr-url"><a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $url ); ?></a></p>
			<?php if ( 'publish' !== $post->post_status ) : ?>
				<p class="qrsi-warning"><?php esc_html_e( 'Publish this container so the QR code works for everyone.', 'qr-storage-inventory' ); ?></p>
			<?php endif; ?>
			<p class="qrsi-qr-actions">
				<a class="button button-primary" href="<?php echo esc_url( $print_url ); ?>" target="_blank"><?php esc_html_e( 'Print label', 'qr-storage-inventory' ); ?></a>
				<button type="button" class="button qrsi-download" data-url="<?php echo esc_attr( $url ); ?>" data-filename="<?php echo esc_attr( sanitize_file_name( 'qr-' . ( $post->post_title ? $post->post_title : $post->ID ) ) ); ?>.png"><?php esc_html_e( 'Download PNG', 'qr-storage-inventory' ); ?></button>
			</p>
			<p class="qrsi-regenerate">
				<a href="<?php echo esc_url( $regen_url ); ?>" class="qrsi-regenerate-link"><?php esc_html_e( 'Replace QR code…', 'qr-storage-inventory' ); ?></a>
			</p>
		</div>
		<?php
	}

	public static function save( $post_id, $post ) {
		if ( ! isset( $_POST['qrsi_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['qrsi_nonce'] ) ), 'qrsi_save' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		QRSI_Locations::assign_path( $post_id, isset( $_POST['qrsi_location'] ) ? sanitize_text_field( wp_unslash( $_POST['qrsi_location'] ) ) : '' );
		update_post_meta( $post_id, QRSI_Container::META_DESCRIPTION, isset( $_POST['qrsi_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['qrsi_description'] ) ) : '' );
		if ( isset( $_POST['qrsi_collection'] ) ) {
			QRSI_Access::set_collection( $post_id, absint( $_POST['qrsi_collection'] ) );
		}
		QRSI_Access::set_private( $post_id, ! empty( $_POST['qrsi_private'] ) );
		if ( ! empty( $_POST['qrsi_owner'] ) && (int) $_POST['qrsi_owner'] !== (int) $post->post_author ) {
			remove_action( 'save_post_' . QRSI_Container::POST_TYPE, array( __CLASS__, 'save' ), 10 );
			QRSI_Access::set_owner( $post_id, absint( $_POST['qrsi_owner'] ) );
			add_action( 'save_post_' . QRSI_Container::POST_TYPE, array( __CLASS__, 'save' ), 10, 2 );
		}
		if ( isset( $_POST['qrsi_dest'] ) ) {
			update_post_meta( $post_id, QRSI_Container::META_DEST, sanitize_text_field( wp_unslash( $_POST['qrsi_dest'] ) ) );
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitized field-by-field in sanitize_items().
		$raw   = isset( $_POST['qrsi_items'] ) ? (array) $_POST['qrsi_items'] : array();
		$items = QRSI_Container::sanitize_items( $raw );

		// The form doesn't carry check-out state, so keep it from the saved copy unless marked returned.
		$old_out = array();
		foreach ( QRSI_Container::get_items( $post_id ) as $old ) {
			$old_out[ $old['id'] ] = $old['out'];
		}
		$returned = array();
		foreach ( $raw as $r ) {
			if ( ! empty( $r['checkin'] ) && ! empty( $r['id'] ) ) {
				$returned[ strtolower( sanitize_text_field( wp_unslash( $r['id'] ) ) ) ] = true;
			}
		}
		$events = array();
		foreach ( $items as &$item ) {
			if ( isset( $old_out[ $item['id'] ] ) && $old_out[ $item['id'] ] ) {
				if ( isset( $returned[ $item['id'] ] ) ) {
					$events[] = array( 'action' => 'checkin', 'item' => $item['name'], 'detail' => '' );
				} else {
					$item['out'] = $old_out[ $item['id'] ];
				}
			}
		}
		unset( $item );
		$events = array_merge( QRSI_Items::diff( QRSI_Container::get_items( $post_id ), $items ), $events );
		QRSI_Container::save_items( $post_id, $items, $events );
	}

	public static function handle_regenerate() {
		$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		check_admin_referer( 'qrsi_regenerate_' . $post_id );
		if ( ! $post_id || QRSI_Container::POST_TYPE !== get_post_type( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'qr-storage-inventory' ), 403 );
		}
		QRSI_Container::regenerate_code( $post_id );
		wp_safe_redirect( add_query_arg( 'qrsi_regenerated', 1, get_edit_post_link( $post_id, 'raw' ) ) );
		exit;
	}

	public static function notices() {
		if ( isset( $_GET['qrsi_regenerated'] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'New QR code created. The old label no longer works — print and attach the new one.', 'qr-storage-inventory' ) . '</p></div>';
		}
	}

	/* ---------------------------------------------------------------------
	 * List table
	 * ------------------------------------------------------------------ */

	public static function columns( $columns ) {
		$new = array();
		foreach ( $columns as $key => $label ) {
			$new[ $key ] = $label;
			if ( 'title' === $key ) {
				$new['qrsi_location'] = __( 'Location', 'qr-storage-inventory' );
				$new['qrsi_items']    = __( 'Items', 'qr-storage-inventory' );
				$new['qrsi_qr']       = __( 'QR', 'qr-storage-inventory' );
			}
		}
		return $new;
	}

	public static function column_content( $column, $post_id ) {
		switch ( $column ) {
			case 'qrsi_location':
				echo esc_html( get_post_meta( $post_id, QRSI_Container::META_LOCATION, true ) );
				break;
			case 'qrsi_items':
				$items = QRSI_Container::get_items( $post_id );
				echo '<strong>' . esc_html( count( $items ) ) . '</strong>';
				if ( $items ) {
					$names = wp_list_pluck( array_slice( $items, 0, 4 ), 'name' );
					echo '<br><span class="qrsi-item-preview">' . esc_html( implode( ', ', $names ) . ( count( $items ) > 4 ? '…' : '' ) ) . '</span>';
				}
				break;
			case 'qrsi_qr':
				$url = QRSI_Container::get_url( $post_id );
				if ( $url ) {
					echo '<div class="qrsi-qr qrsi-qr-mini" data-qrsi-qr="' . esc_attr( $url ) . '"></div>';
				}
				break;
		}
	}

	public static function row_actions( $actions, $post ) {
		if ( QRSI_Container::POST_TYPE !== $post->post_type ) {
			return $actions;
		}
		$url = QRSI_Container::get_url( $post->ID );
		if ( $url ) {
			$actions['qrsi_view']  = '<a href="' . esc_url( $url ) . '" target="_blank">' . esc_html__( 'View page', 'qr-storage-inventory' ) . '</a>';
			$actions['qrsi_print'] = '<a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=qrsi_print&ids=' . $post->ID ), 'qrsi_print' ) ) . '" target="_blank">' . esc_html__( 'Print label', 'qr-storage-inventory' ) . '</a>';
		}
		return $actions;
	}

	public static function bulk_actions( $actions ) {
		$actions['qrsi_print']  = __( 'Print QR labels', 'qr-storage-inventory' );
		$actions['qrsi_report'] = __( 'Print contents report', 'qr-storage-inventory' );
		$actions['qrsi_export'] = __( 'Export to CSV', 'qr-storage-inventory' );
		return $actions;
	}

	public static function handle_bulk_action( $redirect, $action, $post_ids ) {
		if ( ! in_array( $action, array( 'qrsi_print', 'qrsi_report', 'qrsi_export' ), true ) || ! $post_ids ) {
			return $redirect;
		}
		return wp_nonce_url( admin_url( 'admin-post.php?action=' . $action . '&ids=' . implode( ',', array_map( 'absint', $post_ids ) ) ), $action );
	}

	/* ---------------------------------------------------------------------
	 * Places screen
	 * ------------------------------------------------------------------ */

	public static function place_columns( $columns ) {
		unset( $columns['description'], $columns['slug'] );
		$columns['posts']     = __( 'Containers', 'qr-storage-inventory' );
		$columns['qrsi_code'] = __( 'Label code', 'qr-storage-inventory' );
		return $columns;
	}

	public static function place_column_content( $content, $column, $term_id ) {
		if ( 'qrsi_code' === $column ) {
			return '<code>' . esc_html( QRSI_Container::format_code( QRSI_Locations::get_code( $term_id ) ) ) . '</code>';
		}
		return $content;
	}

	public static function place_row_actions( $actions, $term ) {
		$actions['qrsi_view']  = '<a href="' . esc_url( QRSI_Locations::get_url( $term->term_id ) ) . '" target="_blank">' . esc_html__( 'View page', 'qr-storage-inventory' ) . '</a>';
		$actions['qrsi_print'] = '<a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=qrsi_print&places=' . $term->term_id ), 'qrsi_print' ) ) . '" target="_blank">' . esc_html__( 'Print label', 'qr-storage-inventory' ) . '</a>';
		return $actions;
	}

	public static function place_bulk_actions( $actions ) {
		$actions['qrsi_print_places'] = __( 'Print QR labels', 'qr-storage-inventory' );
		return $actions;
	}

	public static function handle_place_bulk_action( $redirect, $action, $term_ids ) {
		if ( 'qrsi_print_places' !== $action || ! $term_ids ) {
			return $redirect;
		}
		return wp_nonce_url( admin_url( 'admin-post.php?action=qrsi_print&places=' . implode( ',', array_map( 'absint', $term_ids ) ) ), 'qrsi_print' );
	}

	public static function handle_revoke_share() {
		$token = isset( $_GET['token'] ) ? sanitize_key( $_GET['token'] ) : '';
		check_admin_referer( 'qrsi_revoke_' . $token );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'qr-storage-inventory' ), 403 );
		}
		QRSI_Shares::revoke( $token );
		wp_safe_redirect( QRSI_Admin_UI::url( 'qrsi-settings', array( 'revoked' => 1 ) ) );
		exit;
	}

	/* ---------------------------------------------------------------------
	 * Printable labels
	 * ------------------------------------------------------------------ */

	public static function render_print_page() {
		check_admin_referer( 'qrsi_print' );
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'qr-storage-inventory' ), 403 );
		}

		$ids    = QRSI_Container::resolve_ids( isset( $_GET['ids'] ) ? sanitize_text_field( wp_unslash( $_GET['ids'] ) ) : '' );
		$moving = QRSI_Container::moving();
		$labels = array();
		foreach ( $ids as $id ) {
			QRSI_Container::ensure_code( $id );
			$labels[] = array(
				'kind'     => 'container',
				'title'    => get_the_title( $id ),
				'location' => (string) get_post_meta( $id, QRSI_Container::META_LOCATION, true ),
				'url'      => QRSI_Container::get_url( $id ),
				'code'     => QRSI_Container::format_code( QRSI_Container::get_code( $id ) ),
				'number'   => QRSI_Container::get_number( $id ),
				'dest'     => $moving['active'] ? (string) get_post_meta( $id, QRSI_Container::META_DEST, true ) : '',
			);
		}

		// Place labels (for shelves, rooms and cupboards).
		$raw_places = isset( $_GET['places'] ) ? sanitize_text_field( wp_unslash( $_GET['places'] ) ) : '';
		if ( '' !== $raw_places ) {
			$tree = QRSI_Locations::tree();
			$want = 'all' === $raw_places ? wp_list_pluck( $tree, 'id' ) : array_map( 'absint', explode( ',', $raw_places ) );
			foreach ( $tree as $place ) {
				if ( in_array( $place['id'], $want, true ) ) {
					$labels[] = array(
						'kind'     => 'place',
						'title'    => $place['name'],
						'location' => $place['path'] !== $place['name'] ? $place['path'] : '',
						'url'      => $place['url'],
						'code'     => QRSI_Container::format_code( $place['code'] ),
						'number'   => 0,
						'dest'     => '',
					);
				}
			}
		}

		include QRSI_DIR . 'templates/print.php';
		exit;
	}

	public static function render_blank_print_page() {
		check_admin_referer( 'qrsi_print_blank' );
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'qr-storage-inventory' ), 403 );
		}
		// Reprint unused codes, or make new ones. Re-opening the page (e.g. a layout change) keeps the same codes.
		if ( ! empty( $_GET['reprint'] ) ) {
			$codes = QRSI_Blank::unclaimed();
		} elseif ( ! empty( $_GET['batch'] ) ) {
			$codes = array_filter( explode( ',', sanitize_text_field( wp_unslash( $_GET['batch'] ) ) ), array( 'QRSI_Blank', 'is_blank' ) );
		} else {
			// Make the codes once, then reload with them in the address so refreshing doesn't make more.
			$codes = QRSI_Blank::generate( isset( $_GET['count'] ) ? absint( $_GET['count'] ) : 30 );
			wp_safe_redirect(
				add_query_arg(
					array(
						'action'   => 'qrsi_print_blank',
						'batch'    => implode( ',', $codes ),
						'layout'   => isset( $_GET['layout'] ) ? sanitize_key( $_GET['layout'] ) : 'avery5160',
						'_wpnonce' => wp_create_nonce( 'qrsi_print_blank' ),
					),
					admin_url( 'admin-post.php' )
				)
			);
			exit;
		}
		$labels = array();
		foreach ( $codes as $code ) {
			$labels[] = array(
				'kind'     => 'blank',
				'title'    => '',
				'location' => '',
				'url'      => QRSI_Blank::url( $code ),
				'code'     => QRSI_Container::format_code( $code ),
				'number'   => 0,
				'dest'     => '',
			);
		}
		include QRSI_DIR . 'templates/print.php';
		exit;
	}

	/* ---------------------------------------------------------------------
	 * Assets
	 * ------------------------------------------------------------------ */

	public static function enqueue( $hook ) {
		if ( ! QRSI_Admin_UI::is_plugin_screen() ) {
			return;
		}
		wp_enqueue_style( 'qrsi-admin', QRSI_URL . 'assets/css/admin.css', array(), QRSI_VERSION );
		wp_enqueue_script( 'qrsi-qrcode', QRSI_URL . 'assets/vendor/qrcode.js', array(), '1.4.4', true );
		wp_enqueue_script( 'qrsi-qr-render', QRSI_URL . 'assets/js/qr-render.js', array( 'qrsi-qrcode' ), QRSI_VERSION, true );

		if ( in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			wp_enqueue_media();
			wp_enqueue_script( 'qrsi-admin', QRSI_URL . 'assets/js/admin.js', array( 'jquery', 'jquery-ui-sortable', 'qrsi-qr-render' ), QRSI_VERSION, true );
			wp_localize_script(
				'qrsi-admin',
				'qrsiAdmin',
				array(
					'choosePhoto'    => __( 'Choose item photo', 'qr-storage-inventory' ),
					'usePhoto'       => __( 'Use this photo', 'qr-storage-inventory' ),
					'removePhoto'    => __( 'Remove photo?', 'qr-storage-inventory' ),
					'confirmReplace' => __( 'Replace this QR code? Any label already printed for this container will stop working.', 'qr-storage-inventory' ),
				)
			);
		}
	}

	/* ---------------------------------------------------------------------
	 * Settings
	 * ------------------------------------------------------------------ */

	public static function menu() {
		add_submenu_page(
			QRSI_Admin_UI::MENU,
			__( 'Print Labels', 'qr-storage-inventory' ),
			__( 'Print Labels', 'qr-storage-inventory' ),
			'edit_posts',
			'qrsi-print',
			array( __CLASS__, 'render_print_menu_page' )
		);
	}

	public static function settings_menu() {
		add_submenu_page(
			QRSI_Admin_UI::MENU,
			__( 'Storage Settings', 'qr-storage-inventory' ),
			__( 'Settings', 'qr-storage-inventory' ),
			'manage_options',
			'qrsi-settings',
			array( __CLASS__, 'render_settings_page' )
		);
	}

	public static function render_print_menu_page() {
		?>
		<div class="wrap qrsi-wrap">
			<?php QRSI_Admin_UI::page_header( __( 'Print QR labels', 'qr-storage-inventory' ), __( 'Choose containers and a label size, then print on regular paper or sticker sheets.', 'qr-storage-inventory' ) ); ?>
			<form class="qrsi-card qrsi-blank-card" method="get" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" target="_blank">
				<input type="hidden" name="action" value="qrsi_print_blank">
				<?php wp_nonce_field( 'qrsi_print_blank', '_wpnonce', false ); ?>
				<h2><?php esc_html_e( 'Blank labels', 'qr-storage-inventory' ); ?></h2>
				<p class="qrsi-muted"><?php esc_html_e( 'Print labels before you have boxes. Stick one on any box, scan it with the phone app, and it becomes a new box — or use it to replace a damaged label.', 'qr-storage-inventory' ); ?></p>
				<p class="qrsi-blank-row">
					<label><?php esc_html_e( 'How many', 'qr-storage-inventory' ); ?>
						<select name="count"><?php foreach ( array( 10, 30, 60, 90, 150 ) as $qrsi_n ) { echo '<option value="' . (int) $qrsi_n . '"' . selected( 30, $qrsi_n, false ) . '>' . (int) $qrsi_n . '</option>'; } ?></select></label>
					<label><?php esc_html_e( 'Paper', 'qr-storage-inventory' ); ?>
						<select name="layout"><?php foreach ( self::label_layouts() as $qrsi_k => $qrsi_l ) { echo '<option value="' . esc_attr( $qrsi_k ) . '"' . selected( 'avery5160', $qrsi_k, false ) . '>' . esc_html( $qrsi_l['label'] ) . '</option>'; } ?></select></label>
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Print new blank labels', 'qr-storage-inventory' ); ?></button>
					<?php if ( QRSI_Blank::count() ) : ?>
						<button type="submit" name="reprint" value="1" class="button"><?php echo esc_html( sprintf( _n( 'Reprint %d unused label', 'Reprint %d unused labels', QRSI_Blank::count(), 'qr-storage-inventory' ), QRSI_Blank::count() ) ); ?></button>
					<?php endif; ?>
				</p>
			</form>
			<?php
			self::render_container_picker(
				'qrsi_print',
				__( 'Open printable labels', 'qr-storage-inventory' ),
				function () {
					?>
					<p>
						<label for="qrsi-layout"><strong><?php esc_html_e( 'Paper', 'qr-storage-inventory' ); ?></strong></label>
						<select name="layout" id="qrsi-layout">
							<?php foreach ( self::label_layouts() as $key => $layout ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>"<?php selected( 'cut-medium', $key ); ?>><?php echo esc_html( $layout['label'] ); ?></option>
							<?php endforeach; ?>
						</select>
						<span class="description"><?php esc_html_e( 'Sticker sheets print in exact positions — try one sheet on plain paper first and hold it against a label sheet to check alignment.', 'qr-storage-inventory' ); ?></span>
					</p>
					<?php if ( QRSI_Locations::tree() ) : ?>
						<p><label><input type="checkbox" name="places" value="all"> <?php esc_html_e( 'Also print a label for every place (shelves, rooms, cupboards)', 'qr-storage-inventory' ); ?></label></p>
					<?php endif; ?>
					<?php
				}
			);
			?>
		</div>
		<?php
	}

	/**
	 * Label layouts. Sticker sheets use the manufacturer's published dimensions (inches or mm).
	 */
	public static function label_layouts() {
		return array(
			'cut-small'  => array( 'label' => __( 'Plain paper, cut out — small (2 in / 5 cm)', 'qr-storage-inventory' ), 'type' => 'cut', 'size' => '2in' ),
			'cut-medium' => array( 'label' => __( 'Plain paper, cut out — medium (3 in / 7.5 cm)', 'qr-storage-inventory' ), 'type' => 'cut', 'size' => '3in' ),
			'cut-large'  => array( 'label' => __( 'Plain paper, cut out — large (4 in / 10 cm)', 'qr-storage-inventory' ), 'type' => 'cut', 'size' => '4in' ),
			'avery5160'  => array( 'label' => __( 'Avery 5160 / 8160 — 1 × 2⅝ in, 30 per Letter sheet', 'qr-storage-inventory' ), 'type' => 'sheet', 'page' => 'letter', 'unit' => 'in', 'w' => 2.625, 'h' => 1, 'cols' => 3, 'rows' => 10, 'top' => 0.5, 'left' => 0.1875, 'gx' => 0.125, 'gy' => 0 ),
			'avery5163'  => array( 'label' => __( 'Avery 5163 / 8163 — 2 × 4 in, 10 per Letter sheet', 'qr-storage-inventory' ), 'type' => 'sheet', 'page' => 'letter', 'unit' => 'in', 'w' => 4, 'h' => 2, 'cols' => 2, 'rows' => 5, 'top' => 0.5, 'left' => 0.15625, 'gx' => 0.1875, 'gy' => 0 ),
			'avery5164'  => array( 'label' => __( 'Avery 5164 / 8164 — 3⅓ × 4 in, 6 per Letter sheet', 'qr-storage-inventory' ), 'type' => 'sheet', 'page' => 'letter', 'unit' => 'in', 'w' => 4, 'h' => 3.3333, 'cols' => 2, 'rows' => 3, 'top' => 0.5, 'left' => 0.15625, 'gx' => 0.1875, 'gy' => 0 ),
			'l7163'      => array( 'label' => __( 'Avery L7163 — 99.1 × 38.1 mm, 14 per A4 sheet', 'qr-storage-inventory' ), 'type' => 'sheet', 'page' => 'A4', 'unit' => 'mm', 'w' => 99.1, 'h' => 38.1, 'cols' => 2, 'rows' => 7, 'top' => 15.15, 'left' => 4.65, 'gx' => 2.5, 'gy' => 0 ),
		);
	}

	/**
	 * A form listing every container with checkboxes. Submits the selected IDs as a
	 * comma-separated "ids" value to admin-post.php?action=$action in a new tab.
	 *
	 * @param string   $action        admin-post action; also used as the nonce action.
	 * @param string   $submit_label  Button text.
	 * @param callable $render_fields Prints extra form fields shown above the list.
	 */
	public static function render_container_picker( $action, $submit_label, $render_fields = null ) {
		$containers = get_posts(
			array(
				'post_type'      => QRSI_Container::POST_TYPE,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'posts_per_page' => -1,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);
		if ( ! $containers ) {
			echo '<p>' . esc_html__( 'Add a container first, then come back here.', 'qr-storage-inventory' ) . '</p>';
			return;
		}
		$form_id = 'qrsi-picker-' . sanitize_html_class( $action );
		?>
		<form method="get" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" target="_blank" id="<?php echo esc_attr( $form_id ); ?>" class="qrsi-picker">
			<input type="hidden" name="action" value="<?php echo esc_attr( $action ); ?>">
			<input type="hidden" name="ids" class="qrsi-picker-ids" value="">
			<?php wp_nonce_field( $action, '_wpnonce', false ); ?>
			<?php
			if ( $render_fields ) {
				call_user_func( $render_fields );
			}
			?>
			<table class="widefat striped qrsi-print-table">
				<thead><tr>
					<td class="check-column"><input type="checkbox" class="qrsi-picker-all" checked aria-label="<?php esc_attr_e( 'Select all', 'qr-storage-inventory' ); ?>"></td>
					<th><?php esc_html_e( 'Container', 'qr-storage-inventory' ); ?></th>
					<th><?php esc_html_e( 'Location', 'qr-storage-inventory' ); ?></th>
					<th><?php esc_html_e( 'Items', 'qr-storage-inventory' ); ?></th>
				</tr></thead>
				<tbody>
				<?php foreach ( $containers as $c ) : ?>
					<tr>
						<th class="check-column"><input type="checkbox" class="qrsi-picker-check" value="<?php echo esc_attr( $c->ID ); ?>" checked></th>
						<td><?php echo esc_html( get_the_title( $c ) ); ?><?php echo 'publish' !== $c->post_status ? ' <em>(' . esc_html( get_post_status_object( $c->post_status )->label ) . ')</em>' : ''; ?></td>
						<td><?php echo esc_html( get_post_meta( $c->ID, QRSI_Container::META_LOCATION, true ) ); ?></td>
						<td><?php echo esc_html( count( QRSI_Container::get_items( $c->ID ) ) ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<p><button type="submit" class="button button-primary button-hero"><?php echo esc_html( $submit_label ); ?></button></p>
		</form>
		<script>
		(function () {
			var form = document.getElementById(<?php echo wp_json_encode( $form_id ); ?>);
			var all = form.querySelector('.qrsi-picker-all');
			var boxes = form.querySelectorAll('.qrsi-picker-check');
			all.addEventListener('change', function () { boxes.forEach(function (b) { b.checked = all.checked; }); });
			form.addEventListener('submit', function (e) {
				var ids = Array.prototype.filter.call(boxes, function (b) { return b.checked; }).map(function (b) { return b.value; });
				if (!ids.length) { e.preventDefault(); alert(<?php echo wp_json_encode( __( 'Select at least one container.', 'qr-storage-inventory' ) ); ?>); return; }
				// Everything selected: send "all" so long lists don't produce an overly long URL.
				form.querySelector('.qrsi-picker-ids').value = ids.length === boxes.length ? 'all' : ids.join(',');
			});
		})();
		</script>
		<?php
	}

	public static function register_settings() {
		register_setting(
			'qrsi_settings',
			QRSI_Container::OPTION_CURRENCY,
			array(
				'type'              => 'string',
				'default'           => '$',
				'sanitize_callback' => function ( $v ) {
					$v = substr( sanitize_text_field( $v ), 0, 4 );
					return '' === $v ? '$' : $v;
				},
			)
		);
		register_setting(
			'qrsi_settings',
			QRSI_AI::OPTION_KEY,
			array(
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => function ( $v ) {
					$v = trim( sanitize_text_field( $v ) );
					// The field shows a mask; keep the saved key unless a new one was typed (or "clear").
					if ( '' === $v || false !== strpos( $v, '•' ) ) {
						return get_option( QRSI_AI::OPTION_KEY, '' );
					}
					return 'clear' === strtolower( $v ) ? '' : $v;
				},
			)
		);
		register_setting(
			'qrsi_settings',
			QRSI_Barcode::OPTION_ENABLED,
			array(
				'type'              => 'string',
				'default'           => '1',
				'sanitize_callback' => function ( $v ) {
					return $v ? '1' : '0';
				},
			)
		);
		register_setting(
			'qrsi_settings',
			QRSI_AI::OPTION_MODEL,
			array(
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => function ( $v ) {
					return preg_replace( '/[^a-z0-9.\-]/', '', strtolower( (string) $v ) );
				},
			)
		);
		register_setting(
			'qrsi_settings',
			QRSI_Container::OPTION_MOVE,
			array(
				'type'              => 'array',
				'default'           => array(),
				'sanitize_callback' => function ( $v ) {
					$v = is_array( $v ) ? $v : array();
					return array(
						'active' => ! empty( $v['active'] ),
						'name'   => isset( $v['name'] ) ? sanitize_text_field( $v['name'] ) : '',
					);
				},
			)
		);
		register_setting(
			'qrsi_settings',
			QRSI_Container::OPTION_VISIBILITY,
			array(
				'type'              => 'string',
				'default'           => 'public',
				'sanitize_callback' => function ( $value ) {
					return in_array( $value, array( 'public', 'logged_in', 'editors' ), true ) ? $value : 'public';
				},
			)
		);
		register_setting(
			'qrsi_settings',
			QRSI_Container::OPTION_BASE,
			array(
				'type'              => 'string',
				'default'           => 'storage',
				'sanitize_callback' => function ( $value ) {
					$value = sanitize_title( $value );
					return $value ? $value : 'storage';
				},
			)
		);
	}

	public static function render_settings_page() {
		$visibility = get_option( QRSI_Container::OPTION_VISIBILITY, 'public' );
		?>
		<div class="wrap qrsi-wrap">
			<?php QRSI_Admin_UI::page_header( __( 'Settings', 'qr-storage-inventory' ), __( 'Control who can see container contents and how label addresses look.', 'qr-storage-inventory' ) ); ?>
			<form method="post" action="options.php">
				<?php settings_fields( 'qrsi_settings' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Who can see container contents?', 'qr-storage-inventory' ); ?></th>
						<td>
							<fieldset>
								<label><input type="radio" name="<?php echo esc_attr( QRSI_Container::OPTION_VISIBILITY ); ?>" value="public" <?php checked( $visibility, 'public' ); ?>> <?php esc_html_e( 'Anyone who scans the QR code', 'qr-storage-inventory' ); ?></label><br>
								<label><input type="radio" name="<?php echo esc_attr( QRSI_Container::OPTION_VISIBILITY ); ?>" value="logged_in" <?php checked( $visibility, 'logged_in' ); ?>> <?php esc_html_e( 'Only logged-in users', 'qr-storage-inventory' ); ?></label><br>
								<label><input type="radio" name="<?php echo esc_attr( QRSI_Container::OPTION_VISIBILITY ); ?>" value="editors" <?php checked( $visibility, 'editors' ); ?>> <?php esc_html_e( 'Only users who can edit content (Contributors and up)', 'qr-storage-inventory' ); ?></label>
								<p class="description"><?php esc_html_e( 'Each QR code links to a random, unguessable address and pages are hidden from search engines, but anyone holding a label can open it when set to “Anyone”.', 'qr-storage-inventory' ); ?></p>
							</fieldset>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="qrsi_url_base"><?php esc_html_e( 'URL prefix', 'qr-storage-inventory' ); ?></label></th>
						<td>
							<code><?php echo esc_html( trailingslashit( home_url() ) ); ?></code><input type="text" id="qrsi_url_base" name="<?php echo esc_attr( QRSI_Container::OPTION_BASE ); ?>" value="<?php echo esc_attr( QRSI_Container::url_base() ); ?>" class="regular-text" style="width:10em"><code>/abc123xyz</code>
							<p class="description"><strong><?php esc_html_e( 'Changing this breaks every label you have already printed.', 'qr-storage-inventory' ); ?></strong></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="qrsi_currency"><?php esc_html_e( 'Currency symbol', 'qr-storage-inventory' ); ?></label></th>
						<td><input type="text" id="qrsi_currency" name="<?php echo esc_attr( QRSI_Container::OPTION_CURRENCY ); ?>" value="<?php echo esc_attr( QRSI_Container::currency() ); ?>" style="width:5em">
							<p class="description"><?php esc_html_e( 'Used for item values and the insurance totals in the contents report.', 'qr-storage-inventory' ); ?></p></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Moving mode', 'qr-storage-inventory' ); ?></th>
						<td>
							<?php $qrsi_move = QRSI_Container::moving(); ?>
							<label><input type="checkbox" name="<?php echo esc_attr( QRSI_Container::OPTION_MOVE ); ?>[active]" value="1" <?php checked( $qrsi_move['active'] ); ?>> <?php esc_html_e( 'I’m moving — show box numbers, destination rooms and the packing checklist', 'qr-storage-inventory' ); ?></label>
							<p><input type="text" class="regular-text" name="<?php echo esc_attr( QRSI_Container::OPTION_MOVE ); ?>[name]" value="<?php echo esc_attr( $qrsi_move['name'] ); ?>" placeholder="<?php esc_attr_e( 'Move name, e.g. “To Oak Avenue”', 'qr-storage-inventory' ); ?>"></p>
							<p class="description"><?php esc_html_e( 'Labels then show each box’s number and destination room. Track packed → loaded → unloaded in the phone app.', 'qr-storage-inventory' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Product barcodes', 'qr-storage-inventory' ); ?></th>
						<td>
							<input type="hidden" name="<?php echo esc_attr( QRSI_Barcode::OPTION_ENABLED ); ?>" value="0">
							<label><input type="checkbox" name="<?php echo esc_attr( QRSI_Barcode::OPTION_ENABLED ); ?>" value="1" <?php checked( QRSI_Barcode::enabled() ); ?>> <?php esc_html_e( 'Look up product names when you scan an item’s barcode', 'qr-storage-inventory' ); ?></label>
							<p class="description"><?php esc_html_e( 'Only the barcode number is sent — to Open Food Facts and UPCitemdb (free services). Answers are remembered for 30 days. Scanning still saves the barcode when this is off.', 'qr-storage-inventory' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="qrsi_ai_key"><?php esc_html_e( 'AI photo suggestions', 'qr-storage-inventory' ); ?></label></th>
						<td>
							<?php $qrsi_key = get_option( QRSI_AI::OPTION_KEY, '' ); ?>
							<input type="password" id="qrsi_ai_key" class="regular-text" name="<?php echo esc_attr( QRSI_AI::OPTION_KEY ); ?>" value="<?php echo $qrsi_key ? esc_attr( str_repeat( '•', 12 ) . substr( $qrsi_key, -4 ) ) : ''; ?>" placeholder="<?php esc_attr_e( 'Claude API key (sk-ant-…)', 'qr-storage-inventory' ); ?>" autocomplete="off">
							<p class="description">
								<?php esc_html_e( 'Optional. With a key, the phone app can look at a photo of an open box and suggest the items inside. Photos are sent to Anthropic’s API for analysis; usage is billed to your API account. Type “clear” to remove the key.', 'qr-storage-inventory' ); ?>
								<?php if ( defined( 'QRSI_ANTHROPIC_API_KEY' ) ) : ?>
									<br><strong><?php esc_html_e( 'A key is set in wp-config.php (QRSI_ANTHROPIC_API_KEY) and is used instead.', 'qr-storage-inventory' ); ?></strong>
								<?php endif; ?>
							</p>
							<p><label><?php esc_html_e( 'Model', 'qr-storage-inventory' ); ?> <input type="text" name="<?php echo esc_attr( QRSI_AI::OPTION_MODEL ); ?>" value="<?php echo esc_attr( get_option( QRSI_AI::OPTION_MODEL, '' ) ); ?>" placeholder="<?php echo esc_attr( QRSI_AI::DEFAULT_MODEL ); ?>" style="width:14em"></label></p>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
			<?php $qrsi_shares = QRSI_Shares::list_active(); ?>
			<h2><?php esc_html_e( 'Active share links', 'qr-storage-inventory' ); ?></h2>
			<?php if ( isset( $_GET['revoked'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
				<div class="notice notice-success inline"><p><?php esc_html_e( 'Link turned off.', 'qr-storage-inventory' ); ?></p></div>
			<?php endif; ?>
			<?php if ( ! $qrsi_shares ) : ?>
				<p class="description"><?php esc_html_e( 'None. Create read-only links that expire from the phone app (container menu → Share, or Account → Share everything).', 'qr-storage-inventory' ); ?></p>
			<?php else : ?>
				<table class="widefat striped" style="max-width:900px">
					<thead><tr><th><?php esc_html_e( 'Shows', 'qr-storage-inventory' ); ?></th><th><?php esc_html_e( 'Note', 'qr-storage-inventory' ); ?></th><th><?php esc_html_e( 'Expires', 'qr-storage-inventory' ); ?></th><th></th></tr></thead>
					<tbody>
					<?php foreach ( $qrsi_shares as $qrsi_s ) : ?>
						<tr>
							<td><a href="<?php echo esc_url( $qrsi_s['url'] ); ?>" target="_blank"><?php echo esc_html( $qrsi_s['name'] ); ?></a></td>
							<td><?php echo esc_html( $qrsi_s['label'] ); ?></td>
							<td><?php echo esc_html( wp_date( get_option( 'date_format' ), $qrsi_s['expires'] ) ); ?></td>
							<td><a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=qrsi_revoke_share&token=' . $qrsi_s['token'] ), 'qrsi_revoke_' . $qrsi_s['token'] ) ); ?>"><?php esc_html_e( 'Turn off', 'qr-storage-inventory' ); ?></a></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
			<h2><?php esc_html_e( 'Find things fast', 'qr-storage-inventory' ); ?></h2>
			<p><?php printf( esc_html__( 'Add the shortcode %s to any page to get a search box that tells you which container an item is in.', 'qr-storage-inventory' ), '<code>[qr_storage_search]</code>' ); ?></p>
		</div>
		<?php
	}

	public static function schedule_flush() {
		update_option( 'qrsi_flush_rewrite', 1 );
	}

	/**
	 * Flush on the request after the URL prefix changes, once the new rule is registered.
	 */
	public static function maybe_flush() {
		if ( get_option( 'qrsi_flush_rewrite' ) ) {
			delete_option( 'qrsi_flush_rewrite' );
			flush_rewrite_rules();
		}
	}
}
