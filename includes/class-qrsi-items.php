<?php
/**
 * Item model: normalising, applying change operations, and describing changes for the activity log.
 *
 * An item is stored as:
 *   id         string  Stable id (survives renames, moves and edits on other devices).
 *   name       string
 *   qty        string  Usually a number, but free text such as "a few" is allowed.
 *   notes      string
 *   photo_id   int     Media library attachment.
 *   tags       array   Lower-case tag strings.
 *   value      string  Replacement value per unit, e.g. "49.99".
 *   serial     string  Serial / model number.
 *   receipt_id int     Media library attachment (receipt photo).
 *   min_qty    string  Restock when qty falls below this ("" = not tracked).
 *   out        array|null  { user_id, by, at, note } when checked out.
 *   barcode    string  Product barcode (UPC / EAN), so scanning the product finds it.
 *   gallery    int[]   Extra photos (media library attachments), up to 12.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class QRSI_Items {

	const FIELDS = array( 'name', 'qty', 'notes', 'photo_id', 'tags', 'value', 'serial', 'receipt_id', 'min_qty', 'barcode', 'gallery' );

	public static function new_id() {
		return bin2hex( random_bytes( 5 ) );
	}

	private static function text( $v ) {
		return sanitize_text_field( (string) $v );
	}

	/** Tags: lower-case, no leading "#", unique, max 12. Accepts an array or "a, b, #c". */
	public static function clean_tags( $tags ) {
		if ( is_string( $tags ) ) {
			$tags = preg_split( '/[,;]+/', $tags );
		}
		$out = array();
		foreach ( (array) $tags as $t ) {
			$t = trim( preg_replace( '/\s+/', ' ', ltrim( self::text( $t ), '#' ) ) );
			$t = function_exists( 'mb_strtolower' ) ? mb_strtolower( $t ) : strtolower( $t );
			if ( '' !== $t && ! in_array( $t, $out, true ) ) {
				$out[] = substr( $t, 0, 40 );
			}
		}
		return array_slice( $out, 0, 12 );
	}

	/** Money as a plain decimal string ("1,299.50 $" -> "1299.50"); "" if not a number. */
	public static function clean_value( $v ) {
		$v = preg_replace( '/[^0-9.,]/', '', (string) $v );
		if ( '' === $v ) {
			return '';
		}
		// "1.299,50" (European) -> "1299.50"; "1,299.50" -> "1299.50".
		if ( preg_match( '/,\d{1,2}$/', $v ) ) {
			$v = str_replace( array( '.', ',' ), array( '', '.' ), $v );
		} else {
			$v = str_replace( ',', '', $v );
		}
		return is_numeric( $v ) ? rtrim( rtrim( number_format( (float) $v, 2, '.', '' ), '0' ), '.' ) : '';
	}

	/**
	 * Bring any stored or submitted item into the full shape. Returns null for items without a name.
	 */
	public static function normalize( $item ) {
		if ( ! is_array( $item ) ) {
			return null;
		}
		$name = isset( $item['name'] ) ? self::text( $item['name'] ) : '';
		if ( '' === $name ) {
			return null;
		}
		$id = isset( $item['id'] ) ? strtolower( (string) $item['id'] ) : '';
		$out = null;
		if ( ! empty( $item['out'] ) && is_array( $item['out'] ) ) {
			$out = array(
				'user_id' => isset( $item['out']['user_id'] ) ? (int) $item['out']['user_id'] : 0,
				'by'      => isset( $item['out']['by'] ) ? self::text( $item['out']['by'] ) : '',
				'at'      => isset( $item['out']['at'] ) ? (int) $item['out']['at'] : time(),
				'note'    => isset( $item['out']['note'] ) ? self::text( $item['out']['note'] ) : '',
			);
		}
		$min = isset( $item['min_qty'] ) ? trim( (string) $item['min_qty'] ) : '';
		return array(
			'id'         => preg_match( '/^[a-z0-9]{6,20}$/', $id ) ? $id : self::new_id(),
			'name'       => $name,
			'qty'        => isset( $item['qty'] ) ? self::text( $item['qty'] ) : '',
			'notes'      => isset( $item['notes'] ) ? self::text( $item['notes'] ) : '',
			'photo_id'   => isset( $item['photo_id'] ) ? absint( $item['photo_id'] ) : 0,
			'tags'       => isset( $item['tags'] ) ? self::clean_tags( $item['tags'] ) : array(),
			'value'      => isset( $item['value'] ) ? self::clean_value( $item['value'] ) : '',
			'serial'     => isset( $item['serial'] ) ? self::text( $item['serial'] ) : '',
			'receipt_id' => isset( $item['receipt_id'] ) ? absint( $item['receipt_id'] ) : 0,
			'min_qty'    => ctype_digit( $min ) ? $min : '',
			'barcode'    => isset( $item['barcode'] ) ? substr( preg_replace( '/[^0-9A-Za-z\-]/', '', (string) $item['barcode'] ), 0, 32 ) : '',
			'gallery'    => isset( $item['gallery'] ) ? array_slice( array_values( array_unique( array_filter( array_map( 'absint', is_string( $item['gallery'] ) ? explode( ',', $item['gallery'] ) : (array) $item['gallery'] ) ) ) ), 0, 12 ) : array(),
			'out'        => $out,
		);
	}

	/** Normalise a whole list, dropping blank rows and fixing duplicate ids. */
	public static function normalize_list( $items ) {
		$clean = array();
		$seen  = array();
		foreach ( (array) $items as $item ) {
			$n = self::normalize( $item );
			if ( ! $n ) {
				continue;
			}
			while ( isset( $seen[ $n['id'] ] ) ) {
				$n['id'] = self::new_id();
			}
			$seen[ $n['id'] ] = true;
			$clean[]          = $n;
		}
		return $clean;
	}

	public static function qty_number( $qty ) {
		$qty = trim( (string) $qty );
		if ( '' === $qty ) {
			return 1;
		}
		return ctype_digit( $qty ) ? (int) $qty : null;
	}

	public static function is_low( $item ) {
		if ( '' === $item['min_qty'] ) {
			return false;
		}
		$n = self::qty_number( $item['qty'] );
		return null !== $n && $n < (int) $item['min_qty'];
	}

	private static function index_of( $items, $id ) {
		foreach ( $items as $i => $item ) {
			if ( $item['id'] === $id ) {
				return $i;
			}
		}
		return -1;
	}

	/**
	 * Apply change operations to an item list. Operations name items by id, so they can be
	 * replayed on a newer copy (e.g. after being queued offline) without clobbering other edits.
	 *
	 * Supported: add, update, delta, remove, checkout, checkin, reorder.
	 *
	 * @param array $items Current (normalised) items.
	 * @param array $ops   Operations.
	 * @param array $user  { id, name } of the person making the change.
	 * @return array { items: array, events: array, applied: int, skipped: int }
	 */
	public static function apply_ops( $items, $ops, $user ) {
		$events  = array();
		$applied = 0;
		$skipped = 0;

		foreach ( (array) $ops as $op ) {
			$type = isset( $op['op'] ) ? (string) $op['op'] : '';
			$id   = isset( $op['id'] ) ? strtolower( (string) $op['id'] ) : '';
			$i    = '' !== $id ? self::index_of( $items, $id ) : -1;

			switch ( $type ) {
				case 'add':
					$new = self::normalize( isset( $op['item'] ) ? $op['item'] : array() );
					if ( ! $new ) {
						$skipped++;
						break;
					}
					if ( self::index_of( $items, $new['id'] ) >= 0 ) {
						$skipped++; // Already added (e.g. an offline op replayed twice).
						break;
					}
					$at = isset( $op['index'] ) ? max( 0, min( count( $items ), (int) $op['index'] ) ) : count( $items );
					array_splice( $items, $at, 0, array( $new ) );
					$events[] = array( 'action' => 'add', 'item' => $new['name'], 'detail' => '' !== $new['qty'] ? '×' . $new['qty'] : '' );
					$applied++;
					break;

				case 'update':
					if ( $i < 0 || empty( $op['fields'] ) || ! is_array( $op['fields'] ) ) {
						$skipped++;
						break;
					}
					$before = $items[ $i ];
					$merged = $before;
					foreach ( self::FIELDS as $f ) {
						if ( array_key_exists( $f, $op['fields'] ) ) {
							$merged[ $f ] = $op['fields'][ $f ];
						}
					}
					$after = self::normalize( $merged );
					if ( ! $after ) {
						$skipped++;
						break;
					}
					$after['id']  = $before['id'];
					$after['out'] = $before['out'];
					$items[ $i ]  = $after;
					$events       = array_merge( $events, self::describe_update( $before, $after ) );
					$applied++;
					break;

				case 'delta':
					$n = $i >= 0 ? self::qty_number( $items[ $i ]['qty'] ) : null;
					if ( null === $n ) {
						$skipped++;
						break;
					}
					$by                 = (int) ( isset( $op['by'] ) ? $op['by'] : 0 );
					$new_qty            = max( 0, $n + $by );
					$events[]           = array( 'action' => 'qty', 'item' => $items[ $i ]['name'], 'detail' => $n . ' → ' . $new_qty );
					$items[ $i ]['qty'] = (string) $new_qty;
					$applied++;
					break;

				case 'remove':
					if ( $i < 0 ) {
						$skipped++;
						break;
					}
					$events[] = array( 'action' => 'remove', 'item' => $items[ $i ]['name'], 'detail' => '' );
					array_splice( $items, $i, 1 );
					$applied++;
					break;

				case 'checkout':
					if ( $i < 0 ) {
						$skipped++;
						break;
					}
					$note               = isset( $op['note'] ) ? self::text( $op['note'] ) : '';
					$items[ $i ]['out'] = array(
						'user_id' => (int) $user['id'],
						'by'      => isset( $op['by'] ) && '' !== trim( (string) $op['by'] ) ? self::text( $op['by'] ) : (string) $user['name'],
						'at'      => time(),
						'note'    => $note,
					);
					$events[] = array( 'action' => 'checkout', 'item' => $items[ $i ]['name'], 'detail' => trim( $items[ $i ]['out']['by'] . ( $note ? ' — ' . $note : '' ) ) );
					$applied++;
					break;

				case 'checkin':
					if ( $i < 0 || empty( $items[ $i ]['out'] ) ) {
						$skipped++;
						break;
					}
					$items[ $i ]['out'] = null;
					$events[]           = array( 'action' => 'checkin', 'item' => $items[ $i ]['name'], 'detail' => '' );
					$applied++;
					break;

				case 'reorder':
					$order = isset( $op['ids'] ) ? array_map( 'strval', (array) $op['ids'] ) : array();
					usort(
						$items,
						function ( $a, $b ) use ( $order ) {
							$x = array_search( $a['id'], $order, true );
							$y = array_search( $b['id'], $order, true );
							return ( false === $x ? PHP_INT_MAX : $x ) <=> ( false === $y ? PHP_INT_MAX : $y );
						}
					);
					$applied++;
					break;

				default:
					$skipped++;
			}
		}

		return array( 'items' => array_values( $items ), 'events' => $events, 'applied' => $applied, 'skipped' => $skipped );
	}

	private static function describe_update( $before, $after ) {
		$events = array();
		if ( $before['name'] !== $after['name'] ) {
			$events[] = array( 'action' => 'rename', 'item' => $after['name'], 'detail' => $before['name'] . ' → ' . $after['name'] );
		}
		if ( $before['qty'] !== $after['qty'] ) {
			$events[] = array( 'action' => 'qty', 'item' => $after['name'], 'detail' => ( '' === $before['qty'] ? '1' : $before['qty'] ) . ' → ' . ( '' === $after['qty'] ? '1' : $after['qty'] ) );
		}
		$other = array( 'notes', 'photo_id', 'tags', 'value', 'serial', 'receipt_id', 'min_qty', 'barcode', 'gallery' );
		foreach ( $other as $f ) {
			if ( $before[ $f ] !== $after[ $f ] ) {
				$events[] = array( 'action' => 'edit', 'item' => $after['name'], 'detail' => '' );
				break;
			}
		}
		return $events;
	}

	/**
	 * Describe the difference between two full lists (used when the admin editor or an import
	 * saves the whole list at once).
	 */
	public static function diff( $old, $new ) {
		$events = array();
		$old_by = array();
		foreach ( $old as $item ) {
			$old_by[ $item['id'] ] = $item;
		}
		$new_ids = array();
		foreach ( $new as $item ) {
			$new_ids[ $item['id'] ] = true;
			if ( ! isset( $old_by[ $item['id'] ] ) ) {
				$events[] = array( 'action' => 'add', 'item' => $item['name'], 'detail' => '' !== $item['qty'] ? '×' . $item['qty'] : '' );
			} else {
				$events = array_merge( $events, self::describe_update( $old_by[ $item['id'] ], $item ) );
			}
		}
		foreach ( $old as $item ) {
			if ( ! isset( $new_ids[ $item['id'] ] ) ) {
				$events[] = array( 'action' => 'remove', 'item' => $item['name'], 'detail' => '' );
			}
		}
		return $events;
	}

	/** A name reduced for duplicate matching: "Extension Cords (25ft)" -> "extension cord 25ft". */
	public static function match_key( $name ) {
		$s     = function_exists( 'mb_strtolower' ) ? mb_strtolower( $name ) : strtolower( $name );
		$s     = preg_replace( '/[^\p{L}\p{N}]+/u', ' ', $s );
		$words = array();
		foreach ( preg_split( '/\s+/', trim( $s ) ) as $w ) {
			if ( in_array( $w, array( 'a', 'an', 'the', 'of', 'and' ), true ) ) {
				continue;
			}
			if ( strlen( $w ) > 3 && 'ss' !== substr( $w, -2 ) ) {
				$w = preg_replace( '/(ies)$/', 'y', $w );
				$w = preg_replace( '/(?<=[^s])s$/', '', $w );
			}
			$words[] = $w;
		}
		return implode( ' ', $words );
	}
}
