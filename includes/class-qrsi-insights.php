<?php
/**
 * Inventory insights: low stock, checked-out items, likely duplicates and total value.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class QRSI_Insights {

	/**
	 * @return array { low: [], out: [], duplicates: [], value: float, items: int }
	 */
	public static function compute() {
		$posts = get_posts(
			array(
				'post_type'      => QRSI_Container::POST_TYPE,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'posts_per_page' => -1,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);
		$low   = array();
		$out   = array();
		$keys  = array();
		$value = 0.0;
		$count = 0;
		foreach ( $posts as $post ) {
			if ( ! QRSI_Access::can_see( $post->ID ) ) {
				continue;
			}
			$items  = QRSI_Container::get_items( $post->ID );
			$value += QRSI_Container::items_value( $items );
			$count += count( $items );
			$title  = get_the_title( $post );
			foreach ( $items as $item ) {
				$ref = array( 'container_id' => $post->ID, 'container' => $title, 'item' => $item );
				if ( QRSI_Items::is_low( $item ) ) {
					$low[] = $ref;
				}
				if ( $item['out'] ) {
					$out[] = $ref;
				}
				$k = QRSI_Items::match_key( $item['name'] );
				if ( '' !== $k ) {
					$keys[ $k ][] = $ref;
				}
			}
		}
		$dupes = array();
		foreach ( $keys as $k => $refs ) {
			$containers = array_unique( wp_list_pluck( $refs, 'container_id' ) );
			if ( count( $containers ) > 1 ) {
				$dupes[] = array( 'name' => $refs[0]['item']['name'], 'refs' => $refs );
			}
		}
		usort(
			$dupes,
			function ( $a, $b ) {
				return count( $b['refs'] ) - count( $a['refs'] );
			}
		);
		usort(
			$out,
			function ( $a, $b ) {
				return $a['item']['out']['at'] - $b['item']['out']['at'];
			}
		);
		return array( 'low' => $low, 'out' => $out, 'duplicates' => $dupes, 'value' => $value, 'items' => $count );
	}
}
