<?php
/**
 * CSV import / export and the printable contents report.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class QRSI_Tools {

	const PAGE_SLUG = 'qrsi-import-export';

	/** CSV columns, in export order. Keys are internal field names. */
	const COLUMNS = array(
		'code'            => 'Container Code',
		'container'       => 'Container',
		'location'        => 'Location',
		'container_notes' => 'Container Notes',
		'status'          => 'Status',
		'item'            => 'Item',
		'qty'             => 'Qty',
		'item_notes'      => 'Item Notes',
		'tags'            => 'Tags',
		'value'           => 'Value Each',
		'serial'          => 'Serial',
		'min_qty'         => 'Restock Below',
		'barcode'         => 'Barcode',
		'number'          => 'Box #',
	);

	/** Accepted header spellings (after normalising to lower_snake_case). */
	const HEADER_ALIASES = array(
		'code'            => array( 'code', 'container_code', 'qr_code', 'qr', 'label_code' ),
		'container'       => array( 'container', 'container_name', 'box_name', 'bin', 'tote' ),
		'location'        => array( 'location', 'container_location', 'where', 'place' ),
		'container_notes' => array( 'container_notes', 'container_description', 'description', 'container_note' ),
		'status'          => array( 'status', 'post_status' ),
		'item'            => array( 'item', 'item_name', 'items', 'contents', 'thing' ),
		'qty'             => array( 'qty', 'quantity', 'count', 'amount', 'number' ),
		'item_notes'      => array( 'item_notes', 'notes', 'item_note', 'note', 'item_description' ),
		'tags'            => array( 'tags', 'tag', 'category', 'categories', 'labels' ),
		'value'           => array( 'value_each', 'value', 'price', 'cost', 'replacement_value', 'unit_value' ),
		'serial'          => array( 'serial', 'serial_number', 'serial_no', 'model', 'model_number' ),
		'min_qty'         => array( 'restock_below', 'min_qty', 'minimum', 'min_quantity', 'reorder_level', 'low_stock' ),
		'barcode'         => array( 'barcode', 'upc', 'ean', 'gtin', 'item_barcode' ),
		'number'          => array( 'box', 'box_number', 'box_no', 'number' ),
	);

	const STATUSES = array( 'publish', 'draft', 'pending', 'private' );

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 20 );
		add_action( 'admin_post_qrsi_export', array( __CLASS__, 'handle_export' ) );
		add_action( 'admin_post_qrsi_export_template', array( __CLASS__, 'handle_template' ) );
		add_action( 'admin_post_qrsi_import_upload', array( __CLASS__, 'handle_upload' ) );
		add_action( 'admin_post_qrsi_import_confirm', array( __CLASS__, 'handle_confirm' ) );
		add_action( 'admin_post_qrsi_report', array( __CLASS__, 'render_report' ) );
	}

	public static function menu() {
		$parent = QRSI_Admin_UI::MENU;
		add_submenu_page( $parent, __( 'Contents Report', 'qr-storage-inventory' ), __( 'Contents Report', 'qr-storage-inventory' ), 'edit_posts', 'qrsi-report', array( __CLASS__, 'render_report_menu_page' ) );
		add_submenu_page( $parent, __( 'Import / Export', 'qr-storage-inventory' ), __( 'Import / Export', 'qr-storage-inventory' ), 'edit_posts', self::PAGE_SLUG, array( __CLASS__, 'render_page' ) );
	}

	private static function page_url( $args = array() ) {
		return QRSI_Admin_UI::url( self::PAGE_SLUG, $args );
	}

	private static function require_cap() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'qr-storage-inventory' ), 403 );
		}
	}

	/* =====================================================================
	 * Export
	 * ================================================================== */

	public static function handle_export() {
		check_admin_referer( 'qrsi_export' );
		self::require_cap();

		$ids = QRSI_Container::resolve_ids( isset( $_GET['ids'] ) ? sanitize_text_field( wp_unslash( $_GET['ids'] ) ) : 'all' );

		$rows = array();
		foreach ( $ids as $id ) {
			$base  = array(
				'code'            => QRSI_Container::get_code( $id ),
				'container'       => get_the_title( $id ),
				'location'        => (string) get_post_meta( $id, QRSI_Container::META_LOCATION, true ),
				'container_notes' => (string) get_post_meta( $id, QRSI_Container::META_DESCRIPTION, true ),
				'status'          => get_post_status( $id ),
				'number'          => QRSI_Container::get_number( $id ) ? QRSI_Container::get_number( $id ) : '',
			);
			$items = QRSI_Container::get_items( $id );
			if ( ! $items ) {
				// Keep empty containers in the file so a re-import recreates them.
				$rows[] = $base + array( 'item' => '', 'qty' => '', 'item_notes' => '' );
			}
			foreach ( $items as $item ) {
				$rows[] = $base + array(
					'item'       => $item['name'],
					'qty'        => $item['qty'],
					'item_notes' => $item['notes'],
					'tags'       => implode( ', ', $item['tags'] ),
					'value'      => $item['value'],
					'serial'     => $item['serial'],
					'min_qty'    => $item['min_qty'],
					'barcode'    => $item['barcode'],
				);
			}
		}

		self::send_csv( 'storage-inventory-' . gmdate( 'Y-m-d' ) . '.csv', $rows );
	}

	public static function handle_template() {
		check_admin_referer( 'qrsi_export_template' );
		self::require_cap();
		self::send_csv(
			'storage-inventory-template.csv',
			array(
				array( 'code' => '', 'container' => 'Camping gear', 'location' => 'Basement › Back wall', 'container_notes' => 'Blue tote', 'status' => '', 'item' => 'Tent (4-person)', 'qty' => '1', 'item_notes' => 'Includes stakes', 'tags' => 'camping', 'value' => '249.00', 'serial' => 'TX-4400' ),
				array( 'code' => '', 'container' => 'Camping gear', 'location' => '', 'container_notes' => '', 'status' => '', 'item' => 'Sleeping bag', 'qty' => '2', 'item_notes' => '' ),
				array( 'code' => '', 'container' => 'Camping gear', 'location' => '', 'container_notes' => '', 'status' => '', 'item' => 'Headlamp', 'qty' => '3', 'item_notes' => 'Needs AAA batteries', 'tags' => 'camping, lighting', 'min_qty' => '2' ),
				array( 'code' => '', 'container' => 'Kitchen overflow', 'location' => 'Garage › Shelf 2', 'container_notes' => '', 'status' => '', 'item' => 'Slow cooker', 'qty' => '1', 'item_notes' => '' ),
			)
		);
	}

	private static function send_csv( $filename, $rows ) {
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $filename ) . '"' );

		$out = fopen( 'php://output', 'w' );
		fwrite( $out, "\xEF\xBB\xBF" ); // UTF-8 BOM so Excel shows accents correctly.
		fputcsv( $out, array_values( self::COLUMNS ), ',', '"', '\\' );
		foreach ( $rows as $row ) {
			$line = array();
			foreach ( array_keys( self::COLUMNS ) as $key ) {
				$line[] = self::escape_cell( isset( $row[ $key ] ) ? (string) $row[ $key ] : '' );
			}
			fputcsv( $out, $line, ',', '"', '\\' );
		}
		fclose( $out );
		exit;
	}

	/**
	 * Stop spreadsheet apps treating a cell as a formula (CSV injection).
	 * The leading apostrophe is stripped again on import.
	 */
	public static function escape_cell( $value ) {
		// Leading apostrophes are included so values that already look escaped round-trip exactly.
		return preg_match( "/^'*[=+\\-@\\t\\r]/", $value ) ? "'" . $value : $value;
	}

	public static function unescape_cell( $value ) {
		if ( strlen( $value ) < 2 || "'" !== $value[0] ) {
			return $value;
		}
		$rest = substr( $value, 1 );
		// Strip the apostrophe only if escape_cell() would have added it.
		return self::escape_cell( $rest ) === $value ? $rest : $value;
	}

	/* =====================================================================
	 * Import — parsing (no database access, so it can be previewed safely)
	 * ================================================================== */

	/**
	 * Read a CSV file into normalised rows.
	 *
	 * @return array{rows: array, columns: string[], error: string}
	 */
	public static function parse_csv_file( $path ) {
		$result = array( 'rows' => array(), 'columns' => array(), 'error' => '' );

		$handle = fopen( $path, 'r' );
		if ( ! $handle ) {
			$result['error'] = __( 'The file could not be read.', 'qr-storage-inventory' );
			return $result;
		}

		$first = fgets( $handle );
		if ( false === $first ) {
			fclose( $handle );
			$result['error'] = __( 'The file is empty.', 'qr-storage-inventory' );
			return $result;
		}
		$first = preg_replace( '/^\xEF\xBB\xBF/', '', $first );

		// Excel in many European locales saves with semicolons; tabs for TSV exports.
		$delimiter = ',';
		$best      = substr_count( $first, ',' );
		foreach ( array( ';', "\t" ) as $candidate ) {
			if ( substr_count( $first, $candidate ) > $best ) {
				$best      = substr_count( $first, $candidate );
				$delimiter = $candidate;
			}
		}

		$header = str_getcsv( trim( $first, "\r\n" ), $delimiter, '"', '\\' );
		$map    = array(); // column index => field.
		foreach ( $header as $index => $label ) {
			$field = self::field_for_header( $label );
			if ( $field && ! in_array( $field, $map, true ) ) {
				$map[ $index ] = $field;
			}
		}
		if ( ! in_array( 'container', $map, true ) && ! in_array( 'code', $map, true ) ) {
			fclose( $handle );
			$result['error'] = __( 'No “Container” column found. The first row must be a header row — download the template to see the expected format.', 'qr-storage-inventory' );
			return $result;
		}
		$result['columns'] = array_values( $map );

		$line = 1;
		while ( false !== ( $cells = fgetcsv( $handle, 0, $delimiter, '"', '\\' ) ) ) {
			$line++;
			if ( array( null ) === $cells ) {
				continue; // Blank line.
			}
			$row = array( 'line' => $line );
			foreach ( $map as $index => $field ) {
				$value         = isset( $cells[ $index ] ) ? self::unescape_cell( trim( (string) $cells[ $index ] ) ) : '';
				$row[ $field ] = self::to_utf8( $value );
			}
			if ( '' === implode( '', array_diff_key( $row, array( 'line' => 1 ) ) ) ) {
				continue; // Row with only empty cells.
			}
			$result['rows'][] = $row;
		}
		fclose( $handle );

		if ( ! $result['rows'] ) {
			$result['error'] = __( 'The file has a header row but no data.', 'qr-storage-inventory' );
		}
		return $result;
	}

	public static function field_for_header( $label ) {
		$label = preg_replace( '/^\xEF\xBB\xBF/', '', (string) $label );
		$key   = trim( preg_replace( '/[^a-z0-9]+/', '_', strtolower( trim( $label ) ) ), '_' );
		foreach ( self::HEADER_ALIASES as $field => $aliases ) {
			if ( in_array( $key, $aliases, true ) ) {
				return $field;
			}
		}
		return '';
	}

	private static function to_utf8( $value ) {
		if ( '' === $value || ( function_exists( 'mb_check_encoding' ) && mb_check_encoding( $value, 'UTF-8' ) ) ) {
			return $value;
		}
		// Older Excel versions save as Windows-1252.
		return function_exists( 'mb_convert_encoding' ) ? mb_convert_encoding( $value, 'UTF-8', 'Windows-1252' ) : $value;
	}

	/**
	 * Group rows into containers. Rows for the same container can be anywhere in the file;
	 * container-level fields (location, notes, status) use the first non-empty value.
	 *
	 * @return array{groups: array, warnings: string[]}
	 */
	public static function group_rows( $rows ) {
		$groups   = array();
		$warnings = array();

		foreach ( $rows as $row ) {
			$code  = isset( $row['code'] ) ? strtolower( preg_replace( '/[^a-z0-9]/i', '', $row['code'] ) ) : '';
			$title = isset( $row['container'] ) ? sanitize_text_field( $row['container'] ) : '';

			if ( '' === $code && '' === $title ) {
				/* translators: %d: line number in the CSV file */
				$warnings[] = sprintf( __( 'Line %d skipped: no container name.', 'qr-storage-inventory' ), $row['line'] );
				continue;
			}

			$key = '' !== $code ? 'code:' . $code : 'title:' . strtolower( $title );
			// A row with a name but no code belongs with an earlier row that had both.
			if ( '' === $code ) {
				foreach ( $groups as $existing_key => $group ) {
					if ( strtolower( $group['title'] ) === strtolower( $title ) ) {
						$key = $existing_key;
						break;
					}
				}
			}

			if ( ! isset( $groups[ $key ] ) ) {
				$groups[ $key ] = array(
					'code'     => $code,
					'title'    => $title,
					'location' => '',
					'notes'    => '',
					'status'   => '',
					'items'    => array(),
					'line'     => $row['line'],
				);
			}
			$g = &$groups[ $key ];
			if ( '' === $g['title'] && '' !== $title ) {
				$g['title'] = $title;
			}
			if ( '' === $g['location'] && ! empty( $row['location'] ) ) {
				$g['location'] = sanitize_text_field( $row['location'] );
			}
			if ( '' === $g['notes'] && ! empty( $row['container_notes'] ) ) {
				$g['notes'] = sanitize_textarea_field( $row['container_notes'] );
			}
			if ( '' === $g['status'] && ! empty( $row['status'] ) ) {
				$status = strtolower( trim( $row['status'] ) );
				$status = 'published' === $status ? 'publish' : $status;
				if ( in_array( $status, self::STATUSES, true ) ) {
					$g['status'] = $status;
				} else {
					/* translators: 1: line number, 2: the invalid status */
					$warnings[] = sprintf( __( 'Line %1$d: unknown status “%2$s” ignored.', 'qr-storage-inventory' ), $row['line'], $row['status'] );
				}
			}
			if ( ! empty( $row['item'] ) ) {
				$g['items'][] = array(
					'name'     => sanitize_text_field( $row['item'] ),
					'qty'      => isset( $row['qty'] ) ? sanitize_text_field( $row['qty'] ) : '',
					'notes'    => isset( $row['item_notes'] ) ? sanitize_text_field( $row['item_notes'] ) : '',
					'photo_id' => 0,
					'tags'     => isset( $row['tags'] ) ? QRSI_Items::clean_tags( $row['tags'] ) : array(),
					'value'    => isset( $row['value'] ) ? QRSI_Items::clean_value( $row['value'] ) : '',
					'serial'   => isset( $row['serial'] ) ? sanitize_text_field( $row['serial'] ) : '',
					'min_qty'  => isset( $row['min_qty'] ) && ctype_digit( trim( $row['min_qty'] ) ) ? trim( $row['min_qty'] ) : '',
					'barcode'  => isset( $row['barcode'] ) ? QRSI_Barcode::clean( $row['barcode'] ) : '',
				);
			} elseif ( ! empty( $row['qty'] ) || ! empty( $row['item_notes'] ) ) {
				/* translators: %d: line number */
				$warnings[] = sprintf( __( 'Line %d: quantity or notes given without an item name — ignored.', 'qr-storage-inventory' ), $row['line'] );
			}
			unset( $g );
		}

		foreach ( $groups as $key => $group ) {
			if ( '' === $group['title'] ) {
				/* translators: %s: container code */
				$groups[ $key ]['title'] = sprintf( __( 'Container %s', 'qr-storage-inventory' ), $group['code'] );
			}
		}

		return array( 'groups' => array_values( $groups ), 'warnings' => $warnings );
	}

	/**
	 * Combine a container's current items with imported ones.
	 *
	 * merge:   items with the same name (case-insensitive) are updated; new ones are appended.
	 * replace: the imported list becomes the full contents.
	 *
	 * Either way, item photos are kept for any item whose name still matches,
	 * since photos are not part of the CSV.
	 */
	public static function merge_items( $existing, $incoming, $mode ) {
		$by_name = array();
		foreach ( $existing as $i => $item ) {
			$by_name[ strtolower( $item['name'] ) ] = $i;
		}

		if ( 'replace' === $mode ) {
			foreach ( $incoming as &$item ) {
				$k = strtolower( $item['name'] );
				if ( isset( $by_name[ $k ] ) ) {
					$old = $existing[ $by_name[ $k ] ];
					// Keep what the CSV can't carry: id, photos, receipt, check-out.
					foreach ( array( 'id', 'photo_id', 'receipt_id', 'out', 'gallery' ) as $f ) {
						if ( isset( $old[ $f ] ) && empty( $item[ $f ] ) ) {
							$item[ $f ] = $old[ $f ];
						}
					}
				}
			}
			unset( $item );
			return $incoming;
		}

		$result = $existing;
		foreach ( $incoming as $item ) {
			$k = strtolower( $item['name'] );
			if ( isset( $by_name[ $k ] ) ) {
				$i = $by_name[ $k ];
				if ( '' !== $item['qty'] ) {
					$result[ $i ]['qty'] = $item['qty'];
				}
				if ( '' !== $item['notes'] ) {
					$result[ $i ]['notes'] = $item['notes'];
				}
				foreach ( array( 'value', 'serial', 'min_qty', 'barcode' ) as $f ) {
					if ( isset( $item[ $f ] ) && '' !== $item[ $f ] ) {
						$result[ $i ][ $f ] = $item[ $f ];
					}
				}
				if ( ! empty( $item['tags'] ) ) {
					$result[ $i ]['tags'] = $item['tags'];
				}
			} else {
				$by_name[ $k ] = count( $result );
				$result[]      = $item;
			}
		}
		return $result;
	}

	/* =====================================================================
	 * Import — request handlers
	 * ================================================================== */

	private static function transient_key() {
		return 'qrsi_import_' . get_current_user_id();
	}

	public static function handle_upload() {
		check_admin_referer( 'qrsi_import_upload' );
		self::require_cap();

		$file = isset( $_FILES['qrsi_csv'] ) ? $_FILES['qrsi_csv'] : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( ! $file || ! empty( $file['error'] ) || empty( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
			self::redirect_error( __( 'Please choose a CSV file to upload.', 'qr-storage-inventory' ) );
		}
		$ext = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );
		if ( ! in_array( $ext, array( 'csv', 'txt', 'tsv' ), true ) ) {
			self::redirect_error( __( 'That doesn’t look like a CSV file. In Excel or Google Sheets, use File → Save As / Download → CSV.', 'qr-storage-inventory' ) );
		}
		if ( $file['size'] > 5 * MB_IN_BYTES ) {
			self::redirect_error( __( 'The file is larger than 5 MB.', 'qr-storage-inventory' ) );
		}

		$parsed = self::parse_csv_file( $file['tmp_name'] );
		if ( $parsed['error'] ) {
			self::redirect_error( $parsed['error'] );
		}
		$grouped = self::group_rows( $parsed['rows'] );
		if ( ! $grouped['groups'] ) {
			self::redirect_error( __( 'No containers found in the file.', 'qr-storage-inventory' ) );
		}

		$mode = isset( $_POST['qrsi_mode'] ) && 'replace' === $_POST['qrsi_mode'] ? 'replace' : 'merge';

		set_transient(
			self::transient_key(),
			array(
				'filename' => sanitize_file_name( $file['name'] ),
				'mode'     => $mode,
				'groups'   => $grouped['groups'],
				'warnings' => $grouped['warnings'],
				'rows'     => count( $parsed['rows'] ),
			),
			HOUR_IN_SECONDS
		);

		wp_safe_redirect( self::page_url( array( 'step' => 'preview' ) ) );
		exit;
	}

	private static function redirect_error( $message ) {
		set_transient( 'qrsi_import_error_' . get_current_user_id(), $message, 5 * MINUTE_IN_SECONDS );
		wp_safe_redirect( self::page_url() );
		exit;
	}

	/**
	 * Match an imported container to an existing one: by code first, then by exact name.
	 *
	 * @return WP_Post|null
	 */
	private static function find_existing( $group ) {
		$statuses = self::STATUSES;
		if ( $group['code'] ) {
			$post = QRSI_Container::find_by_code( $group['code'], $statuses );
			if ( $post ) {
				return $post;
			}
		}
		$posts = get_posts(
			array(
				'post_type'      => QRSI_Container::POST_TYPE,
				'post_status'    => $statuses,
				'title'          => $group['title'],
				'posts_per_page' => 1,
				'no_found_rows'  => true,
				'orderby'        => 'ID',
				'order'          => 'ASC',
			)
		);
		return $posts ? $posts[0] : null;
	}

	public static function handle_confirm() {
		check_admin_referer( 'qrsi_import_confirm' );
		self::require_cap();

		$data = get_transient( self::transient_key() );
		if ( ! $data ) {
			self::redirect_error( __( 'The import expired. Please upload the file again.', 'qr-storage-inventory' ) );
		}
		delete_transient( self::transient_key() );

		$created = 0;
		$updated = 0;
		$items   = 0;
		$skipped = 0;

		foreach ( $data['groups'] as $group ) {
			$post = self::find_existing( $group );

			if ( $post ) {
				if ( ! current_user_can( 'edit_post', $post->ID ) ) {
					$skipped++;
					continue;
				}
				$update = array( 'ID' => $post->ID );
				if ( $group['status'] && $group['status'] !== $post->post_status && ( 'publish' !== $group['status'] || current_user_can( 'publish_post', $post->ID ) ) ) {
					$update['post_status'] = $group['status'];
				}
				if ( $group['title'] && $group['title'] !== $post->post_title && $group['code'] ) {
					$update['post_title'] = $group['title']; // Matched by code, so the name in the file is a rename.
				}
				if ( count( $update ) > 1 ) {
					wp_update_post( $update );
				}
				$post_id = $post->ID;
				$merged  = self::merge_items( QRSI_Container::get_items( $post_id ), $group['items'], $data['mode'] );
				$updated++;
			} else {
				$status  = $group['status'] ? $group['status'] : 'publish';
				$status  = ( 'publish' === $status && ! current_user_can( 'publish_posts' ) ) ? 'pending' : $status;
				$post_id = wp_insert_post(
					array(
						'post_type'   => QRSI_Container::POST_TYPE,
						'post_title'  => $group['title'],
						'post_status' => $status,
					),
					true
				);
				if ( is_wp_error( $post_id ) ) {
					$skipped++;
					continue;
				}
				// Keep the code from the file (e.g. moving from another site) so printed labels keep working.
				if ( $group['code'] && strlen( $group['code'] ) >= 6 && ! QRSI_Container::find_by_code( $group['code'], 'any' ) ) {
					update_post_meta( $post_id, QRSI_Container::META_CODE, $group['code'] );
				}
				$merged = $group['items'];
				$created++;
			}

			if ( '' !== $group['location'] ) {
				QRSI_Locations::assign_path( $post_id, $group['location'] );
			}
			if ( '' !== $group['notes'] ) {
				update_post_meta( $post_id, QRSI_Container::META_DESCRIPTION, $group['notes'] );
			}
			QRSI_Container::save_items( $post_id, QRSI_Container::sanitize_items( wp_slash( $merged ) ) );
			$items += count( $group['items'] );
		}

		wp_safe_redirect(
			self::page_url(
				array(
					'qrsi_imported' => 1,
					'created'       => $created,
					'updated'       => $updated,
					'items'         => $items,
					'skipped'       => $skipped,
				)
			)
		);
		exit;
	}

	/* =====================================================================
	 * Import / Export admin page
	 * ================================================================== */

	public static function render_page() {
		$step = isset( $_GET['step'] ) ? sanitize_key( $_GET['step'] ) : '';
		if ( 'preview' === $step ) {
			$data = get_transient( self::transient_key() );
			if ( $data ) {
				self::render_preview( $data );
				return;
			}
		}

		$error = get_transient( 'qrsi_import_error_' . get_current_user_id() );
		if ( $error ) {
			delete_transient( 'qrsi_import_error_' . get_current_user_id() );
		}
		$counts = (array) wp_count_posts( QRSI_Container::POST_TYPE );
		$total  = 0;
		foreach ( self::STATUSES as $status ) {
			$total += isset( $counts[ $status ] ) ? (int) $counts[ $status ] : 0;
		}
		?>
		<div class="wrap qrsi-wrap qrsi-tools">
			<?php QRSI_Admin_UI::page_header( __( 'Import / Export', 'qr-storage-inventory' ), __( 'Move your inventory in and out of spreadsheets.', 'qr-storage-inventory' ) ); ?>

			<?php if ( $error ) : ?>
				<div class="notice notice-error"><p><?php echo esc_html( $error ); ?></p></div>
			<?php endif; ?>

			<?php if ( isset( $_GET['qrsi_imported'] ) ) : ?>
				<div class="notice notice-success is-dismissible"><p>
					<?php
					printf(
						/* translators: 1: containers created, 2: containers updated, 3: items imported */
						esc_html__( 'Import complete: %1$d containers created, %2$d updated, %3$d items imported.', 'qr-storage-inventory' ),
						absint( $_GET['created'] ?? 0 ),
						absint( $_GET['updated'] ?? 0 ),
						absint( $_GET['items'] ?? 0 )
					);
					if ( ! empty( $_GET['skipped'] ) ) {
						/* translators: %d: number skipped */
						echo ' ' . esc_html( sprintf( __( '%d skipped (no permission or error).', 'qr-storage-inventory' ), absint( $_GET['skipped'] ) ) );
					}
					?>
					<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . QRSI_Container::POST_TYPE ) ); ?>"><?php esc_html_e( 'View containers', 'qr-storage-inventory' ); ?></a>
				</p></div>
			<?php endif; ?>

			<div class="qrsi-tools-grid">
				<div class="card">
					<h2><?php esc_html_e( 'Export', 'qr-storage-inventory' ); ?></h2>
					<p><?php esc_html_e( 'Download every container and item as a spreadsheet (one row per item). Opens in Excel, Numbers or Google Sheets.', 'qr-storage-inventory' ); ?></p>
					<?php if ( $total ) : ?>
						<p><a class="button button-primary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=qrsi_export&ids=all' ), 'qrsi_export' ) ); ?>">
							<?php
							/* translators: %d: number of containers */
							echo esc_html( sprintf( _n( 'Download CSV (%d container)', 'Download CSV (%d containers)', $total, 'qr-storage-inventory' ), $total ) );
							?>
						</a></p>
						<p class="description"><?php esc_html_e( 'To export only some containers, tick them in All Containers and choose “Export to CSV” from Bulk actions.', 'qr-storage-inventory' ); ?></p>
					<?php else : ?>
						<p><em><?php esc_html_e( 'No containers yet.', 'qr-storage-inventory' ); ?></em></p>
					<?php endif; ?>
				</div>

				<div class="card">
					<h2><?php esc_html_e( 'Import', 'qr-storage-inventory' ); ?></h2>
					<p><?php esc_html_e( 'Upload a CSV with one row per item. You’ll see a preview before anything changes.', 'qr-storage-inventory' ); ?></p>
					<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="qrsi_import_upload">
						<?php wp_nonce_field( 'qrsi_import_upload' ); ?>
						<p><input type="file" name="qrsi_csv" accept=".csv,.tsv,.txt,text/csv" required></p>
						<fieldset>
							<legend><strong><?php esc_html_e( 'For containers that already exist:', 'qr-storage-inventory' ); ?></strong></legend>
							<label><input type="radio" name="qrsi_mode" value="merge" checked> <?php esc_html_e( 'Merge — update matching items, add new ones, keep the rest', 'qr-storage-inventory' ); ?></label><br>
							<label><input type="radio" name="qrsi_mode" value="replace"> <?php esc_html_e( 'Replace — the file becomes the complete contents list', 'qr-storage-inventory' ); ?></label>
						</fieldset>
						<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Upload and preview', 'qr-storage-inventory' ); ?></button></p>
					</form>
					<p><a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=qrsi_export_template' ), 'qrsi_export_template' ) ); ?>"><?php esc_html_e( 'Download a sample CSV template', 'qr-storage-inventory' ); ?></a></p>
				</div>
			</div>

			<h2><?php esc_html_e( 'CSV format', 'qr-storage-inventory' ); ?></h2>
			<table class="widefat striped qrsi-format-table">
				<thead><tr><th><?php esc_html_e( 'Column', 'qr-storage-inventory' ); ?></th><th><?php esc_html_e( 'What it does', 'qr-storage-inventory' ); ?></th></tr></thead>
				<tbody>
					<tr><td><code>Container</code> <em><?php esc_html_e( '(required)', 'qr-storage-inventory' ); ?></em></td><td><?php esc_html_e( 'Container name. Rows with the same name are grouped into one container. An existing container with this exact name is updated.', 'qr-storage-inventory' ); ?></td></tr>
					<tr><td><code>Item</code></td><td><?php esc_html_e( 'One item per row. Leave blank to create an empty container.', 'qr-storage-inventory' ); ?></td></tr>
					<tr><td><code>Qty</code>, <code>Item Notes</code></td><td><?php esc_html_e( 'Optional details for the item on that row.', 'qr-storage-inventory' ); ?></td></tr>
					<tr><td><code>Location</code>, <code>Container Notes</code></td><td><?php esc_html_e( 'Only needed on one row per container. Blank cells never erase existing values. Write places inside places as “Garage › Shelf A” (or “Garage > Shelf A”) — missing places are created.', 'qr-storage-inventory' ); ?></td></tr>
					<tr><td><code>Status</code></td><td><?php esc_html_e( 'publish, draft, pending or private. New containers default to publish.', 'qr-storage-inventory' ); ?></td></tr>
					<tr><td><code>Tags</code>, <code>Value Each</code>, <code>Serial</code>, <code>Restock Below</code></td><td><?php esc_html_e( 'Optional item details. Tags are comma-separated; value is per unit (numbers only); restock below is a whole number.', 'qr-storage-inventory' ); ?></td></tr>
					<tr><td><code>Container Code</code></td><td><?php esc_html_e( 'Filled in by Export. Matches containers even if they were renamed, and lets you move to another site without reprinting labels. Leave blank for new containers.', 'qr-storage-inventory' ); ?></td></tr>
				</tbody>
			</table>
			<p class="description"><?php esc_html_e( 'Column names are flexible (e.g. “Quantity”, “Box”, “Notes” all work) and any other columns are ignored. Item photos are not included in CSV files; existing photos are kept when an item’s name still matches.', 'qr-storage-inventory' ); ?></p>
		</div>
		<?php
	}

	private static function render_preview( $data ) {
		$plan       = array();
		$new_count  = 0;
		$item_count = 0;
		foreach ( $data['groups'] as $group ) {
			$post        = self::find_existing( $group );
			$current     = $post ? count( QRSI_Container::get_items( $post->ID ) ) : 0;
			$after       = $post ? count( self::merge_items( QRSI_Container::get_items( $post->ID ), $group['items'], $data['mode'] ) ) : count( $group['items'] );
			$plan[]      = array( 'group' => $group, 'post' => $post, 'current' => $current, 'after' => $after );
			$new_count  += $post ? 0 : 1;
			$item_count += count( $group['items'] );
		}
		$update_count = count( $plan ) - $new_count;
		?>
		<div class="wrap qrsi-wrap qrsi-tools">
			<?php QRSI_Admin_UI::page_header( __( 'Review import', 'qr-storage-inventory' ), __( 'Nothing has changed yet. Check the summary, then run the import.', 'qr-storage-inventory' ) ); ?>
			<p>
				<?php
				printf(
					/* translators: 1: file name, 2: row count */
					esc_html__( '%1$s — %2$d rows read.', 'qr-storage-inventory' ),
					'<strong>' . esc_html( $data['filename'] ) . '</strong>',
					(int) $data['rows']
				);
				?>
				<?php echo 'replace' === $data['mode'] ? esc_html__( 'Mode: Replace contents of existing containers.', 'qr-storage-inventory' ) : esc_html__( 'Mode: Merge into existing containers.', 'qr-storage-inventory' ); ?>
			</p>
			<ul class="qrsi-preview-summary">
				<li><strong><?php echo esc_html( $new_count ); ?></strong> <?php esc_html_e( 'new containers', 'qr-storage-inventory' ); ?></li>
				<li><strong><?php echo esc_html( $update_count ); ?></strong> <?php esc_html_e( 'existing containers updated', 'qr-storage-inventory' ); ?></li>
				<li><strong><?php echo esc_html( $item_count ); ?></strong> <?php esc_html_e( 'items in file', 'qr-storage-inventory' ); ?></li>
			</ul>

			<?php if ( $data['warnings'] ) : ?>
				<div class="notice notice-warning inline"><p><strong><?php esc_html_e( 'Some rows need attention:', 'qr-storage-inventory' ); ?></strong></p>
					<ul class="qrsi-warnings">
						<?php foreach ( array_slice( $data['warnings'], 0, 20 ) as $warning ) : ?>
							<li><?php echo esc_html( $warning ); ?></li>
						<?php endforeach; ?>
						<?php if ( count( $data['warnings'] ) > 20 ) : ?>
							<li><?php echo esc_html( sprintf( __( '…and %d more.', 'qr-storage-inventory' ), count( $data['warnings'] ) - 20 ) ); ?></li>
						<?php endif; ?>
					</ul>
				</div>
			<?php endif; ?>

			<table class="widefat striped qrsi-preview-table">
				<thead><tr>
					<th><?php esc_html_e( 'Action', 'qr-storage-inventory' ); ?></th>
					<th><?php esc_html_e( 'Container', 'qr-storage-inventory' ); ?></th>
					<th><?php esc_html_e( 'Location', 'qr-storage-inventory' ); ?></th>
					<th><?php esc_html_e( 'Items', 'qr-storage-inventory' ); ?></th>
					<th><?php esc_html_e( 'Items in file', 'qr-storage-inventory' ); ?></th>
				</tr></thead>
				<tbody>
				<?php foreach ( $plan as $p ) : ?>
					<tr>
						<td>
							<?php if ( $p['post'] ) : ?>
								<span class="qrsi-badge qrsi-badge-update"><?php esc_html_e( 'Update', 'qr-storage-inventory' ); ?></span>
							<?php else : ?>
								<span class="qrsi-badge qrsi-badge-new"><?php esc_html_e( 'New', 'qr-storage-inventory' ); ?></span>
							<?php endif; ?>
						</td>
						<td>
							<strong><?php echo esc_html( $p['group']['title'] ); ?></strong>
							<?php if ( $p['post'] && $p['post']->post_title !== $p['group']['title'] ) : ?>
								<br><span class="description"><?php echo esc_html( sprintf( __( 'renamed from “%s”', 'qr-storage-inventory' ), $p['post']->post_title ) ); ?></span>
							<?php endif; ?>
						</td>
						<td><?php echo esc_html( $p['group']['location'] ? $p['group']['location'] : ( $p['post'] ? get_post_meta( $p['post']->ID, QRSI_Container::META_LOCATION, true ) : '' ) ); ?></td>
						<td><?php echo $p['post'] ? esc_html( $p['current'] . ' → ' . $p['after'] ) : esc_html( $p['after'] ); ?></td>
						<td class="qrsi-preview-items">
							<?php
							$names = wp_list_pluck( array_slice( $p['group']['items'], 0, 5 ), 'name' );
							echo esc_html( implode( ', ', $names ) . ( count( $p['group']['items'] ) > 5 ? sprintf( ' … +%d', count( $p['group']['items'] ) - 5 ) : '' ) );
							?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="qrsi-confirm">
				<input type="hidden" name="action" value="qrsi_import_confirm">
				<?php wp_nonce_field( 'qrsi_import_confirm' ); ?>
				<button type="submit" class="button button-primary button-hero"><?php esc_html_e( 'Run import', 'qr-storage-inventory' ); ?></button>
				<a class="button button-hero" href="<?php echo esc_url( self::page_url() ); ?>"><?php esc_html_e( 'Cancel', 'qr-storage-inventory' ); ?></a>
			</form>
			<?php if ( $update_count ) : ?>
				<p class="description"><?php esc_html_e( 'Tip: export a backup CSV first if you want to be able to undo this.', 'qr-storage-inventory' ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	}

	/* =====================================================================
	 * Contents report
	 * ================================================================== */

	public static function render_report_menu_page() {
		?>
		<div class="wrap qrsi-wrap">
			<?php QRSI_Admin_UI::page_header( __( 'Contents report', 'qr-storage-inventory' ), __( 'A printable list of what’s in each container — for insurance records, moving day, or finding things without opening every box.', 'qr-storage-inventory' ) ); ?>
			<?php
			QRSI_Admin::render_container_picker(
				'qrsi_report',
				__( 'Open printable report', 'qr-storage-inventory' ),
				function () {
					?>
					<fieldset class="qrsi-report-options">
						<p>
							<label for="qrsi-sort"><strong><?php esc_html_e( 'Order', 'qr-storage-inventory' ); ?></strong></label>
							<select name="sort" id="qrsi-sort">
								<option value="title"><?php esc_html_e( 'By container name', 'qr-storage-inventory' ); ?></option>
								<option value="location"><?php esc_html_e( 'By location', 'qr-storage-inventory' ); ?></option>
							</select>
						</p>
						<p>
							<label><input type="checkbox" name="summary" value="1" checked> <?php esc_html_e( 'Summary table at the top', 'qr-storage-inventory' ); ?></label><br>
							<label><input type="checkbox" name="photos" value="1"> <?php esc_html_e( 'Include photos', 'qr-storage-inventory' ); ?></label><br>
							<label><input type="checkbox" name="qr" value="1"> <?php esc_html_e( 'Include each container’s QR code', 'qr-storage-inventory' ); ?></label><br>
							<label><input type="checkbox" name="checklist" value="1"> <?php esc_html_e( 'Add tick boxes (for packing, unpacking or audits)', 'qr-storage-inventory' ); ?></label><br>
							<label><input type="checkbox" name="values" value="1"> <?php esc_html_e( 'Insurance details — value, serial numbers and totals', 'qr-storage-inventory' ); ?></label><br>
							<label><input type="checkbox" name="pagebreak" value="1"> <?php esc_html_e( 'Start each container on a new page', 'qr-storage-inventory' ); ?></label>
						</p>
					</fieldset>
					<?php
				}
			);
			?>
		</div>
		<?php
	}

	public static function render_report() {
		check_admin_referer( 'qrsi_report' );
		self::require_cap();

		$sort    = isset( $_GET['sort'] ) && 'location' === $_GET['sort'] ? 'location' : 'title';
		$ids     = QRSI_Container::resolve_ids( isset( $_GET['ids'] ) ? sanitize_text_field( wp_unslash( $_GET['ids'] ) ) : '', $sort );
		// Coming from a bulk action there are no option fields, so fall back to sensible defaults.
		$from_form = isset( $_GET['sort'] );
		$options   = array(
			'summary'   => $from_form ? ! empty( $_GET['summary'] ) : true,
			'photos'    => ! empty( $_GET['photos'] ),
			'qr'        => ! empty( $_GET['qr'] ),
			'checklist' => ! empty( $_GET['checklist'] ),
			'values'    => ! empty( $_GET['values'] ),
			'pagebreak' => ! empty( $_GET['pagebreak'] ),
		);

		$containers  = array();
		$total_items = 0;
		$total_value = 0.0;
		foreach ( $ids as $id ) {
			$items        = QRSI_Container::get_items( $id );
			$total_items += count( $items );
			$total_value += QRSI_Container::items_value( $items );
			$containers[] = array(
				'id'          => $id,
				'title'       => get_the_title( $id ),
				'location'    => (string) get_post_meta( $id, QRSI_Container::META_LOCATION, true ),
				'description' => (string) get_post_meta( $id, QRSI_Container::META_DESCRIPTION, true ),
				'status'      => get_post_status( $id ),
				'items'       => $items,
				'photo_id'    => get_post_thumbnail_id( $id ),
				'url'         => QRSI_Container::get_url( $id ),
				'updated'     => get_the_modified_date( '', $id ),
				'number'      => QRSI_Container::get_number( $id ),
				'value'       => QRSI_Container::items_value( $items ),
			);
		}

		include QRSI_DIR . 'templates/report.php';
		exit;
	}
}
