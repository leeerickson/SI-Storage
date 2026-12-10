<?php
/**
 * Printable QR labels. Available: $labels (array of kind/title/location/url/code/number/dest).
 *
 * Layouts come from QRSI_Admin::label_layouts(): "cut" cards on plain paper, or "sheet"
 * layouts that place each label at the exact position of a sticker sheet.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.Security.NonceVerification -- read-only display options.

$qrsi_layouts = QRSI_Admin::label_layouts();
$qrsi_key     = isset( $_GET['layout'] ) ? sanitize_key( $_GET['layout'] ) : '';
if ( ! isset( $qrsi_layouts[ $qrsi_key ] ) ) {
	// Older links used ?size=small|medium|large.
	$qrsi_size = isset( $_GET['size'] ) ? sanitize_key( $_GET['size'] ) : 'medium';
	$qrsi_key  = isset( $qrsi_layouts[ 'cut-' . $qrsi_size ] ) ? 'cut-' . $qrsi_size : 'cut-medium';
}
$qrsi_layout = $qrsi_layouts[ $qrsi_key ];
$qrsi_skip   = isset( $_GET['skip'] ) ? max( 0, (int) $_GET['skip'] ) : 0;
$qrsi_dx     = isset( $_GET['dx'] ) ? (float) $_GET['dx'] : 0;
$qrsi_dy     = isset( $_GET['dy'] ) ? (float) $_GET['dy'] : 0;
$qrsi_count  = count( $labels );
$qrsi_sheet  = 'sheet' === $qrsi_layout['type'];

if ( $qrsi_sheet ) {
	$u          = $qrsi_layout['unit'];
	$qrsi_per   = $qrsi_layout['cols'] * $qrsi_layout['rows'];
	$qrsi_slots = array_merge( array_fill( 0, min( $qrsi_skip, $qrsi_per - 1 ), null ), $labels );
	$qrsi_pages = array_chunk( $qrsi_slots, $qrsi_per );
	$qrsi_page  = 'A4' === $qrsi_layout['page'] ? array( '210mm', '297mm' ) : array( '8.5in', '11in' );
}

/** Label markup shared by both layouts. */
$qrsi_render = function ( $l, $wide ) {
	$l = array_merge( array( 'kind' => 'container', 'title' => '', 'location' => '', 'url' => '', 'code' => '', 'number' => 0, 'dest' => '' ), $l );
	?>
	<div class="label<?php echo $wide ? ' is-wide' : ''; ?><?php echo 'place' === $l['kind'] ? ' is-place' : ''; ?>">
		<?php $qrsi_qr = QRSI_QR::placeholder( $l['url'] ); ?>
		<div class="label-qr"><div class="qrsi-qr" <?php echo $qrsi_qr['attrs']; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in QRSI_QR. ?>><?php echo $qrsi_qr['html']; // phpcs:ignore WordPress.Security.EscapeOutput -- SVG made by php-qrcode. ?></div></div>
		<div class="label-main">
			<div class="label-text">
				<?php if ( 'place' === $l['kind'] ) : ?>
					<span class="label-kind"><?php esc_html_e( 'Place', 'qr-storage-inventory' ); ?></span>
				<?php elseif ( 'blank' === $l['kind'] ) : ?>
					<span class="label-kind is-new"><?php esc_html_e( 'Scan to set up', 'qr-storage-inventory' ); ?></span>
					<span class="write-line"></span><span class="write-line"></span>
				<?php endif; ?>
				<h2><?php echo esc_html( $l['title'] ); ?></h2>
				<?php if ( $l['location'] ) : ?>
					<p><?php echo esc_html( $l['location'] ); ?></p>
				<?php endif; ?>
				<?php if ( $l['dest'] ) : ?>
					<p class="label-dest">→ <?php echo esc_html( $l['dest'] ); ?></p>
				<?php endif; ?>
			</div>
			<div class="label-foot">
				<span class="code"><?php echo esc_html( $l['code'] ); ?></span>
				<?php if ( $l['number'] ) : ?>
					<span class="num">#<?php echo esc_html( $l['number'] ); ?></span>
				<?php else : ?>
					<span class="mark"><?php echo QRSI_Container::logo_svg(); // phpcs:ignore WordPress.Security.EscapeOutput ?>SI Storage</span>
				<?php endif; ?>
			</div>
		</div>
	</div>
	<?php
};
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?php esc_html_e( 'QR Labels – SI Storage', 'qr-storage-inventory' ); ?></title>
	<style>
		:root { --ink: #0b1220; --muted: #5b6577; --brand: #0f6e66; }
		* { box-sizing: border-box; }
		body { margin: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; color: var(--ink); background: #eef0f3; -webkit-print-color-adjust: exact; print-color-adjust: exact; }

		.toolbar { position: sticky; top: 0; z-index: 2; display: flex; gap: 14px; align-items: center; flex-wrap: wrap; padding: 10px 20px; background: var(--ink); color: #fff; font-size: 14px; }
		.toolbar .brand { display: flex; align-items: center; gap: 8px; font-weight: 650; margin-right: 4px; }
		.toolbar .brand svg { width: 20px; height: 20px; }
		.toolbar button { font: inherit; font-weight: 600; padding: 7px 16px; border-radius: 8px; border: 0; background: #3fb8a9; color: #04211e; cursor: pointer; }
		.toolbar select, .toolbar input { font: inherit; padding: 5px 8px; border-radius: 8px; border: 1px solid rgba(255,255,255,.2); background: rgba(255,255,255,.08); color: #fff; }
		.toolbar input { width: 4.2em; }
		.toolbar select option { color: #000; }
		.toolbar label { display: flex; align-items: center; gap: 6px; }
		.toolbar .hint { opacity: .65; font-size: 13px; flex-basis: 100%; }

		/* ---- Label contents ---- */
		.label { background: #fff; overflow: hidden; display: flex; flex-direction: column; break-inside: avoid; page-break-inside: avoid; }
		.label .qrsi-qr svg { display: block; width: 100%; height: auto; }
		.label-main { display: flex; flex-direction: column; flex: 1; min-width: 0; }
		.label-text { flex: 1; min-width: 0; }
		.label h2 { margin: 0; font-weight: 750; letter-spacing: -.01em; line-height: 1.12; overflow-wrap: anywhere; }
		.label p { margin: .15em 0 0; color: var(--muted); line-height: 1.2; }
		.label .label-dest { color: var(--ink); font-weight: 700; }
		.label-kind { display: inline-block; background: var(--brand); color: #fff; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; border-radius: .3em; padding: .1em .45em; margin-bottom: .25em; font-size: .7em; }
		.label-foot { display: flex; justify-content: space-between; align-items: center; gap: 4px; }
		.label-kind.is-new { background: var(--ink); }
		.write-line { display: block; border-bottom: 1px solid #b8bfc9; height: 1.5em; margin-right: .3em; }
		.label:not(.is-wide) .write-line { margin: 0 .6em; height: 2em; }
		.label-foot .code { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-weight: 700; letter-spacing: .08em; white-space: nowrap; }
		.label-foot .num { font-weight: 800; }
		.label-foot .mark { display: flex; align-items: center; gap: .3em; opacity: .85; white-space: nowrap; }
		.label-foot .mark svg { width: 1.2em; height: 1.2em; }

		<?php if ( ! $qrsi_sheet ) : ?>
		/* ---- Cut-out cards ---- */
		:root { --label: <?php echo esc_html( $qrsi_layout['size'] ); ?>; }
		.sheet { display: flex; flex-wrap: wrap; gap: .2in; padding: .4in; max-width: 8.5in; margin: 20px auto; background: #fff; box-shadow: 0 1px 4px rgba(0,0,0,.1); min-height: 11in; align-content: flex-start; }
		.label { width: var(--label); border: 1.5px solid var(--ink); border-radius: calc(var(--label) * .06); }
		.label-qr { padding: calc(var(--label) * .07) calc(var(--label) * .07) 0; }
		.label-text { padding: calc(var(--label) * .03) calc(var(--label) * .07) calc(var(--label) * .05); text-align: center; }
		.label h2 { font-size: calc(var(--label) * .088); }
		.label p { font-size: calc(var(--label) * .055); }
		.label-kind { font-size: calc(var(--label) * .04); }
		.label-foot { background: var(--ink); color: #fff; padding: calc(var(--label) * .025) calc(var(--label) * .05); font-size: calc(var(--label) * .045); }
		.label-foot .num { font-size: calc(var(--label) * .06); }
		@media print {
			body { background: #fff; }
			.toolbar { display: none; }
			.sheet { padding: 0; margin: 0; box-shadow: none; max-width: none; min-height: 0; }
			@page { margin: .4in; }
		}
		<?php else : ?>
		/* ---- Sticker sheets: exact positions ---- */
		<?php
		$L = $qrsi_layout;
		$f = function ( $v ) use ( $u ) {
			return rtrim( rtrim( number_format( $v, 4, '.', '' ), '0' ), '.' ) . $u;
		};
		$mm_to_u = 'mm' === $u ? 1 : 1 / 25.4;
		?>
		.page { position: relative; width: <?php echo esc_html( $qrsi_page[0] ); ?>; height: <?php echo esc_html( $qrsi_page[1] ); ?>; margin: 20px auto; background: #fff; box-shadow: 0 1px 4px rgba(0,0,0,.12); overflow: hidden; break-after: page; page-break-after: always; }
		.page:last-child { break-after: auto; page-break-after: auto; }
		.grid {
			position: absolute;
			top: <?php echo esc_html( $f( $L['top'] + $qrsi_dy * $mm_to_u ) ); ?>;
			left: <?php echo esc_html( $f( $L['left'] + $qrsi_dx * $mm_to_u ) ); ?>;
			display: grid;
			grid-template-columns: repeat(<?php echo (int) $L['cols']; ?>, <?php echo esc_html( $f( $L['w'] ) ); ?>);
			grid-auto-rows: <?php echo esc_html( $f( $L['h'] ) ); ?>;
			column-gap: <?php echo esc_html( $f( $L['gx'] ) ); ?>;
			row-gap: <?php echo esc_html( $f( $L['gy'] ) ); ?>;
		}
		.slot { position: relative; }
		.page.preview .slot { outline: 1px dashed #c9ced6; outline-offset: -1px; border-radius: 6px; }
		/* Wide label: QR on the left, text on the right. Sized from the label height. */
		:root { --h: <?php echo esc_html( $f( $L['h'] ) ); ?>; }
		.label.is-wide { flex-direction: row; align-items: stretch; height: 100%; padding: calc(var(--h) * .07); gap: calc(var(--h) * .07); }
		.label.is-wide .label-qr { height: 100%; aspect-ratio: 1; flex: none; }
		.label.is-wide .label-qr .qrsi-qr, .label.is-wide .label-qr svg { height: 100%; width: auto; }
		.label.is-wide .label-text { overflow: hidden; }
		.label.is-wide h2 { font-size: calc(var(--h) * .15); display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
		.label.is-wide p { font-size: calc(var(--h) * .1); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
		.label.is-wide .label-kind { font-size: calc(var(--h) * .08); }
		.label.is-wide .label-foot { font-size: calc(var(--h) * .09); border-top: 1px solid #d6dae1; padding-top: calc(var(--h) * .03); }
		.label.is-wide .label-foot .num { font-size: calc(var(--h) * .14); }
		@media print {
			body { background: #fff; }
			.toolbar { display: none; }
			.page { margin: 0; box-shadow: none; }
			.page.preview .slot { outline: 0; }
			@page { size: <?php echo esc_html( 'A4' === $L['page'] ? 'A4' : 'letter' ); ?>; margin: 0; }
		}
		<?php endif; ?>
	</style>
</head>
<body>
	<form class="toolbar" method="get">
		<?php
		// Keep the selection when the options change.
		foreach ( array( 'action', 'ids', 'places', 'batch', 'reprint', '_wpnonce' ) as $qrsi_k ) {
			if ( isset( $_GET[ $qrsi_k ] ) ) {
				echo '<input type="hidden" name="' . esc_attr( $qrsi_k ) . '" value="' . esc_attr( sanitize_text_field( wp_unslash( $_GET[ $qrsi_k ] ) ) ) . '">';
			}
		}
		?>
		<span class="brand"><?php echo QRSI_Container::logo_svg(); // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG. ?> SI Storage</span>
		<button type="button" onclick="window.print()">
			<?php
			/* translators: %d: number of labels */
			echo esc_html( sprintf( _n( 'Print %d label', 'Print %d labels', $qrsi_count, 'qr-storage-inventory' ), $qrsi_count ) );
			?>
		</button>
		<label><?php esc_html_e( 'Paper', 'qr-storage-inventory' ); ?>
			<select name="layout" onchange="this.form.submit()">
				<?php foreach ( $qrsi_layouts as $qrsi_k => $qrsi_l ) : ?>
					<option value="<?php echo esc_attr( $qrsi_k ); ?>" <?php selected( $qrsi_key, $qrsi_k ); ?>><?php echo esc_html( $qrsi_l['label'] ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<?php if ( $qrsi_sheet ) : ?>
			<label title="<?php esc_attr_e( 'Skip stickers already used on a partly used sheet', 'qr-storage-inventory' ); ?>"><?php esc_html_e( 'Skip first', 'qr-storage-inventory' ); ?>
				<input type="number" name="skip" min="0" max="<?php echo esc_attr( $qrsi_per - 1 ); ?>" value="<?php echo esc_attr( $qrsi_skip ); ?>" onchange="this.form.submit()"></label>
			<label title="<?php esc_attr_e( 'Nudge if your printer prints slightly off', 'qr-storage-inventory' ); ?>"><?php esc_html_e( 'Nudge mm →', 'qr-storage-inventory' ); ?>
				<input type="number" name="dx" step="0.5" value="<?php echo esc_attr( $qrsi_dx ); ?>" onchange="this.form.submit()"></label>
			<label><?php esc_html_e( '↓', 'qr-storage-inventory' ); ?>
				<input type="number" name="dy" step="0.5" value="<?php echo esc_attr( $qrsi_dy ); ?>" onchange="this.form.submit()"></label>
			<span class="hint"><?php esc_html_e( 'In the print dialog choose “Actual size” / 100% and no margins. Test on plain paper first and hold it against a sticker sheet.', 'qr-storage-inventory' ); ?></span>
		<?php else : ?>
			<span class="hint"><?php esc_html_e( 'Print at 100% scale. Cover labels with clear tape for durability.', 'qr-storage-inventory' ); ?></span>
		<?php endif; ?>
	</form>

	<?php if ( ! $labels ) : ?>
		<p style="padding:3em;text-align:center;color:#5b6577"><?php esc_html_e( 'No containers selected.', 'qr-storage-inventory' ); ?></p>
	<?php elseif ( $qrsi_sheet ) : ?>
		<?php foreach ( $qrsi_pages as $qrsi_slots_on_page ) : ?>
			<div class="page preview"><div class="grid">
				<?php for ( $qrsi_i = 0; $qrsi_i < $qrsi_per; $qrsi_i++ ) : ?>
					<div class="slot">
						<?php
						if ( ! empty( $qrsi_slots_on_page[ $qrsi_i ] ) ) {
							$qrsi_render( $qrsi_slots_on_page[ $qrsi_i ], true );
						}
						?>
					</div>
				<?php endfor; ?>
			</div></div>
		<?php endforeach; ?>
	<?php else : ?>
		<div class="sheet">
			<?php
			foreach ( $labels as $qrsi_label ) {
				$qrsi_render( $qrsi_label, false );
			}
			?>
		</div>
	<?php endif; ?>

	<script src="<?php echo esc_url( QRSI_URL . 'assets/vendor/qrcode.js?ver=1.4.4' ); ?>"></script>
	<script src="<?php echo esc_url( QRSI_URL . 'assets/js/qr-render.js?ver=' . QRSI_VERSION ); ?>"></script>
</body>
</html>
