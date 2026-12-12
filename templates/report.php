<?php
/**
 * Printable contents report, container by container.
 *
 * Available: $containers (array), $total_items (int), $options (summary, photos, qr, checklist, pagebreak), $sort.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$qrsi_count = count( $containers );
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?php echo esc_html( sprintf( __( 'Storage Contents Report – %s', 'qr-storage-inventory' ), wp_date( 'Y-m-d' ) ) ); ?></title>
	<style>
		* { box-sizing: border-box; }
		body { margin: 0; font: 14px/1.45 -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; color: #1d2327; background: #f0f0f1; }
		.toolbar { position: sticky; top: 0; z-index: 2; display: flex; gap: 12px; align-items: center; flex-wrap: wrap; padding: 12px 16px; background: #1d2327; color: #fff; }
		.toolbar button { font: inherit; padding: 6px 14px; border-radius: 4px; border: 0; background: #2271b1; color: #fff; cursor: pointer; }
		.toolbar .hint { opacity: .75; font-size: 13px; }
		.doc { max-width: 8.5in; margin: 24px auto; padding: .6in .7in; background: #fff; box-shadow: 0 1px 4px rgba(0,0,0,.12); }

		.report-head { display: flex; justify-content: space-between; align-items: flex-end; gap: 16px; border-bottom: 2px solid #1d2327; padding-bottom: 10px; margin-bottom: 18px; }
		.report-head h1 { margin: 0; font-size: 24px; line-height: 1.2; }
		.report-head .site { margin: 0 0 2px; font-size: 12px; text-transform: uppercase; letter-spacing: .06em; color: #646970; }
		.report-head .meta { text-align: right; font-size: 12px; color: #50575e; white-space: nowrap; }
		.report-head .meta strong { color: #1d2327; }

		table { width: 100%; border-collapse: collapse; }
		th, td { text-align: left; vertical-align: top; padding: 5px 8px; border-bottom: 1px solid #dcdcde; }
		thead th { font-size: 11px; text-transform: uppercase; letter-spacing: .04em; color: #50575e; border-bottom: 1px solid #8c8f94; }
		.num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }

		.summary { margin-bottom: 28px; }
		.summary h2 { font-size: 15px; margin: 0 0 6px; }
		.summary a { color: inherit; text-decoration: none; }

		.container { margin-bottom: 26px; break-inside: avoid-page; }
		.container + .container { padding-top: 6px; }
		.container-head { display: flex; gap: 14px; justify-content: space-between; align-items: flex-start; border-bottom: 1px solid #1d2327; padding-bottom: 6px; margin-bottom: 6px; }
		.container-head h2 { margin: 0; font-size: 18px; line-height: 1.25; }
		.container-head .where { margin: 2px 0 0; color: #50575e; }
		.container-head .status { display: inline-block; margin-left: 6px; padding: 0 6px; border: 1px solid #8c8f94; border-radius: 3px; font-size: 11px; font-weight: normal; color: #50575e; vertical-align: middle; }
		.container-head .qr { width: 80px; flex: none; }
		.container-head .qr svg { display: block; width: 100%; height: auto; }
		.container-photo { float: right; width: 1.6in; margin: 0 0 8px 14px; }
		.container-photo img { width: 100%; height: auto; border-radius: 4px; }
		.notes { margin: 4px 0 8px; color: #3c434a; white-space: pre-line; }
		.container table { clear: none; table-layout: fixed; }
		.container .item-col { width: 46%; }
		.container .qty-col { width: 56px; }
		.container td { overflow-wrap: anywhere; }
		.container tr { break-inside: avoid; }
		.idx { width: 28px; color: #8c8f94; font-variant-numeric: tabular-nums; }
		.tick { width: 26px; }
		.tick span { display: inline-block; width: 13px; height: 13px; border: 1.5px solid #50575e; border-radius: 2px; vertical-align: -2px; }
		.thumb { width: 44px; }
		.thumb img { display: block; width: 36px; height: 36px; object-fit: cover; border-radius: 3px; }
		.item-notes { color: #50575e; }
		.item-notes .out { display: inline-block; white-space: nowrap; margin-left: 4px; padding: 0 6px; border-radius: 3px; background: #fff4dc; color: #7a4b00; font-size: 11px; font-weight: 600; }
		.item-notes .tags { display: block; font-size: 11px; color: #0f6e66; }
		.container .serial-col { width: 110px; font-size: 12px; color: #50575e; }
		.container .value-col { width: 80px; }
		tfoot td { border-bottom: 0; border-top: 1px solid #8c8f94; }
		.empty { color: #8c8f94; font-style: italic; margin: 6px 0 0; }
		.container-foot { margin-top: 4px; font-size: 11px; color: #8c8f94; text-align: right; }
		.clear { clear: both; }
		.none { padding: 2em; }

		@media print {
			body { background: #fff; font-size: 11pt; }
			.toolbar { display: none; }
			.doc { max-width: none; margin: 0; padding: 0; box-shadow: none; }
			@page { margin: .55in .6in; }
			a { color: inherit; text-decoration: none; }
			<?php if ( $options['pagebreak'] ) : ?>
			.container + .container { break-before: page; }
			.summary + .container { break-before: page; }
			<?php endif; ?>
		}
		@media (max-width: 700px) {
			.doc { margin: 0; padding: 20px 16px; }
			.report-head { flex-direction: column; align-items: flex-start; }
			.report-head .meta { text-align: left; }
		}
	</style>
</head>
<body>
	<div class="toolbar">
		<button type="button" onclick="window.print()"><?php esc_html_e( 'Print', 'qr-storage-inventory' ); ?></button>
		<span class="hint"><?php esc_html_e( 'Tip: choose “Save as PDF” in the print dialog to keep a digital copy.', 'qr-storage-inventory' ); ?></span>
	</div>

	<div class="doc">
		<header class="report-head">
			<div>
				<p class="site"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></p>
				<h1><?php esc_html_e( 'Storage Contents Report', 'qr-storage-inventory' ); ?></h1>
			</div>
			<div class="meta">
				<?php
				/* translators: %d: number of containers */
				echo '<strong>' . esc_html( sprintf( _n( '%d container', '%d containers', $qrsi_count, 'qr-storage-inventory' ), $qrsi_count ) ) . '</strong> · ';
				/* translators: %d: number of items */
				echo '<strong>' . esc_html( sprintf( _n( '%d item', '%d items', $total_items, 'qr-storage-inventory' ), $total_items ) ) . '</strong>';
				if ( $options['values'] ) {
					/* translators: %s: money amount */
					echo ' · <strong>' . esc_html( sprintf( __( 'Total value %s', 'qr-storage-inventory' ), QRSI_Container::format_money( $total_value ) ) ) . '</strong>';
				}
				echo '<br>';
				/* translators: %s: date and time */
				echo esc_html( sprintf( __( 'Generated %s', 'qr-storage-inventory' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) ) );
				?>
			</div>
		</header>

		<?php if ( ! $containers ) : ?>
			<p class="none"><?php esc_html_e( 'No containers selected.', 'qr-storage-inventory' ); ?></p>
		<?php endif; ?>

		<?php if ( $containers && $options['summary'] && $qrsi_count > 1 ) : ?>
			<section class="summary">
				<h2><?php esc_html_e( 'Summary', 'qr-storage-inventory' ); ?></h2>
				<table>
					<thead><tr>
						<th class="idx">#</th>
						<th><?php esc_html_e( 'Container', 'qr-storage-inventory' ); ?></th>
						<th><?php esc_html_e( 'Location', 'qr-storage-inventory' ); ?></th>
						<th class="num"><?php esc_html_e( 'Items', 'qr-storage-inventory' ); ?></th>
						<?php if ( $options['values'] ) : ?><th class="num"><?php esc_html_e( 'Value', 'qr-storage-inventory' ); ?></th><?php endif; ?>
					</tr></thead>
					<tbody>
					<?php foreach ( $containers as $qrsi_i => $qrsi_c ) : ?>
						<tr>
							<td class="idx"><?php echo esc_html( $qrsi_i + 1 ); ?></td>
							<td><a href="#c<?php echo esc_attr( $qrsi_c['id'] ); ?>"><?php echo esc_html( $qrsi_c['title'] ); ?></a></td>
							<td><?php echo esc_html( $qrsi_c['location'] ); ?></td>
							<td class="num"><?php echo esc_html( count( $qrsi_c['items'] ) ); ?></td>
							<?php if ( $options['values'] ) : ?><td class="num"><?php echo $qrsi_c['value'] ? esc_html( QRSI_Container::format_money( $qrsi_c['value'] ) ) : '—'; ?></td><?php endif; ?>
						</tr>
					<?php endforeach; ?>
					</tbody>
					<?php if ( $options['values'] ) : ?>
						<tfoot><tr><td></td><td colspan="2"><strong><?php esc_html_e( 'Total', 'qr-storage-inventory' ); ?></strong></td><td class="num"><strong><?php echo esc_html( $total_items ); ?></strong></td><td class="num"><strong><?php echo esc_html( QRSI_Container::format_money( $total_value ) ); ?></strong></td></tr></tfoot>
					<?php endif; ?>
				</table>
			</section>
		<?php endif; ?>

		<?php foreach ( $containers as $qrsi_i => $qrsi_c ) : ?>
			<section class="container" id="c<?php echo esc_attr( $qrsi_c['id'] ); ?>">
				<div class="container-head">
					<div>
						<h2>
							<?php echo esc_html( ( $qrsi_c['number'] ? '#' . $qrsi_c['number'] . ' · ' : ( $qrsi_count > 1 ? ( $qrsi_i + 1 ) . '. ' : '' ) ) . $qrsi_c['title'] ); ?>
							<?php if ( 'publish' !== $qrsi_c['status'] ) : ?>
								<span class="status"><?php echo esc_html( get_post_status_object( $qrsi_c['status'] )->label ); ?></span>
							<?php endif; ?>
						</h2>
						<?php if ( $qrsi_c['location'] ) : ?>
							<p class="where"><?php echo esc_html( $qrsi_c['location'] ); ?></p>
						<?php endif; ?>
					</div>
					<?php if ( $options['qr'] && $qrsi_c['url'] ) : ?>
						<?php $qrsi_qr = QRSI_QR::placeholder( $qrsi_c['url'] ); ?>
						<div class="qr qrsi-qr" <?php echo $qrsi_qr['attrs']; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in QRSI_QR. ?>><?php echo $qrsi_qr['html']; // phpcs:ignore WordPress.Security.EscapeOutput -- SVG made by php-qrcode. ?></div>
					<?php endif; ?>
				</div>

				<?php if ( $options['photos'] && $qrsi_c['photo_id'] ) : ?>
					<figure class="container-photo"><?php echo wp_get_attachment_image( $qrsi_c['photo_id'], 'medium' ); ?></figure>
				<?php endif; ?>

				<?php if ( $qrsi_c['description'] ) : ?>
					<p class="notes"><?php echo esc_html( $qrsi_c['description'] ); ?></p>
				<?php endif; ?>

				<?php if ( ! $qrsi_c['items'] ) : ?>
					<p class="empty"><?php esc_html_e( 'Empty — no items recorded.', 'qr-storage-inventory' ); ?></p>
				<?php else : ?>
					<table>
						<thead><tr>
							<?php if ( $options['checklist'] ) : ?><th class="tick" aria-label="<?php esc_attr_e( 'Check', 'qr-storage-inventory' ); ?>"></th><?php endif; ?>
							<th class="idx">#</th>
							<?php if ( $options['photos'] ) : ?><th class="thumb"></th><?php endif; ?>
							<th class="item-col"><?php esc_html_e( 'Item', 'qr-storage-inventory' ); ?></th>
							<th class="num qty-col"><?php esc_html_e( 'Qty', 'qr-storage-inventory' ); ?></th>
							<th><?php esc_html_e( 'Notes', 'qr-storage-inventory' ); ?></th>
							<?php if ( $options['values'] ) : ?>
								<th class="serial-col"><?php esc_html_e( 'Serial', 'qr-storage-inventory' ); ?></th>
								<th class="num value-col"><?php esc_html_e( 'Value', 'qr-storage-inventory' ); ?></th>
							<?php endif; ?>
						</tr></thead>
						<tbody>
						<?php foreach ( $qrsi_c['items'] as $qrsi_n => $qrsi_item ) : ?>
							<tr>
								<?php if ( $options['checklist'] ) : ?><td class="tick"><span></span></td><?php endif; ?>
								<td class="idx"><?php echo esc_html( $qrsi_n + 1 ); ?></td>
								<?php if ( $options['photos'] ) : ?>
									<td class="thumb"><?php echo ! empty( $qrsi_item['photo_id'] ) ? wp_get_attachment_image( $qrsi_item['photo_id'], 'thumbnail' ) : ''; ?></td>
								<?php endif; ?>
								<td><?php echo esc_html( $qrsi_item['name'] ); ?></td>
								<td class="num"><?php echo esc_html( $qrsi_item['qty'] ); ?></td>
								<td class="item-notes">
									<?php echo esc_html( $qrsi_item['notes'] ); ?>
									<?php if ( ! empty( $qrsi_item['out'] ) ) : ?>
										<span class="out"><?php echo esc_html( sprintf( __( 'Checked out: %s', 'qr-storage-inventory' ), $qrsi_item['out']['by'] ) ); ?></span>
									<?php endif; ?>
									<?php if ( ! empty( $qrsi_item['tags'] ) ) : ?>
										<span class="tags"><?php echo esc_html( '#' . implode( ' #', $qrsi_item['tags'] ) ); ?></span>
									<?php endif; ?>
								</td>
								<?php if ( $options['values'] ) : ?>
									<td class="serial-col"><?php echo esc_html( $qrsi_item['serial'] ); ?></td>
									<td class="num"><?php
									if ( '' !== $qrsi_item['value'] ) {
										$qrsi_n_qty = QRSI_Items::qty_number( $qrsi_item['qty'] );
										echo esc_html( QRSI_Container::format_money( (float) $qrsi_item['value'] * ( null === $qrsi_n_qty ? 1 : $qrsi_n_qty ) ) );
									}
									?></td>
								<?php endif; ?>
							</tr>
						<?php endforeach; ?>
						</tbody>
							<?php if ( $options['values'] && $qrsi_c['value'] ) : ?>
								<tfoot><tr><td colspan="<?php echo esc_attr( 4 + ( $options['checklist'] ? 1 : 0 ) + ( $options['photos'] ? 1 : 0 ) ); ?>"></td><td class="serial-col"><strong><?php esc_html_e( 'Total', 'qr-storage-inventory' ); ?></strong></td><td class="num"><strong><?php echo esc_html( QRSI_Container::format_money( $qrsi_c['value'] ) ); ?></strong></td></tr></tfoot>
							<?php endif; ?>
					</table>
				<?php endif; ?>
				<div class="clear"></div>
				<p class="container-foot">
					<?php
					/* translators: %s: date */
					echo esc_html( sprintf( __( 'Last updated %s', 'qr-storage-inventory' ), $qrsi_c['updated'] ) );
					?>
				</p>
			</section>
		<?php endforeach; ?>
	</div>

	<?php if ( $options['qr'] ) : ?>
		<script src="<?php echo esc_url( QRSI_URL . 'assets/vendor/qrcode.js?ver=1.4.4' ); ?>"></script>
		<script src="<?php echo esc_url( QRSI_URL . 'assets/js/qr-render.js?ver=' . QRSI_VERSION ); ?>"></script>
	<?php endif; ?>
</body>
</html>
