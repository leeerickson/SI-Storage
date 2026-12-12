<?php
/**
 * Help & user guide content. Shared by the standalone help page and the WordPress Help screen.
 * Available: $in_admin (bool).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$qrsi_app_url   = QRSI_App::url();
$qrsi_app_short = preg_replace( '#^https?://#', '', untrailingslashit( $qrsi_app_url ) ) . '/';
$qrsi_base      = preg_replace( '#^https?://#', '', home_url( '/' . QRSI_Container::url_base() . '/' ) );
$qrsi_toc       = array(
	'Getting started' => array(
		'overview'   => 'What SI Storage does',
		'quickstart' => 'Quick start: your first box',
		'roles'      => 'Who can do what',
		'install'    => 'Install the phone app',
	),
	'Phone app'       => array(
		'tour'        => 'Finding your way around',
		'boxes'       => 'Boxes: create, edit, delete',
		'items'       => 'Adding items',
		'item-detail' => 'Item details, photos and quantities',
		'checkout'    => 'Check out, move and delete items',
		'search'      => 'Search, tags and filters',
		'scan'        => 'Scanning labels and barcodes',
		'places'      => 'Places (rooms, shelves, cupboards)',
		'labels-app'  => 'QR labels, blank labels and relabelling',
		'bulk'        => 'Working with many boxes (Select)',
		'insights'    => 'Insights',
		'sharing'     => 'Sharing read-only links',
		'privacy'     => 'Collections and private boxes',
		'moving'      => 'Moving mode',
		'offline'     => 'Offline use and syncing',
		'account'     => 'Account, text size and updates',
	),
	'In WordPress'    => array(
		'dashboard' => 'Dashboard',
		'wp-search' => 'Search in WordPress',
		'editor'    => 'Adding and editing containers',
		'list'      => 'The container list',
		'wp-places' => 'Places and Collections screens',
		'print'     => 'Printing labels',
		'report'    => 'Contents and insurance report',
		'csv'       => 'Import and export (CSV)',
		'settings'  => 'Settings',
		'public'    => 'What people see when they scan',
	),
	'Help'            => array(
		'faq'      => 'Troubleshooting',
		'tips'     => 'Tips and good habits',
		'backup'   => 'Backups, deactivating and uninstalling',
		'glossary' => 'Glossary',
	),
);
?>
<div class="qrsi-help">
	<aside class="h-side" id="h-side">
		<input class="h-search" type="search" id="h-search" placeholder="Search the guide…" aria-label="Search the guide">
		<button class="h-toc-btn" type="button" id="h-toc-btn" aria-expanded="false" aria-controls="h-toc">Contents <span aria-hidden="true">▾</span></button>
		<ul class="h-toc" id="h-toc">
			<?php foreach ( $qrsi_toc as $group => $links ) : ?>
				<li class="h-toc-group"><?php echo esc_html( $group ); ?></li>
				<?php foreach ( $links as $id => $label ) : ?>
					<li><a href="#<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></a></li>
				<?php endforeach; ?>
			<?php endforeach; ?>
		</ul>
	</aside>

	<main class="h-main" id="h-main">
		<div class="h-hero">
			<h1>SI Storage help &amp; user guide</h1>
			<p>Everything SI Storage can do, step by step: making boxes, listing what’s inside, printing QR labels, scanning, finding things, sharing, moving house and keeping records for insurance.</p>
			<p style="color:var(--h-muted);font-size:14.5px">Your phone app: <b><?php echo esc_html( $qrsi_app_short ); ?></b> · Your labels open pages under <b><?php echo esc_html( $qrsi_base ); ?></b></p>
			<div class="h-quick">
				<a href="#quickstart">Quick start<span>Your first box in 5 minutes</span></a>
				<a href="#install">Install the app<span>Put it on your phone</span></a>
				<a href="#items">Add items<span>Type, speak, photo or barcode</span></a>
				<a href="#print">Print labels<span>Paper or Avery sheets</span></a>
				<a href="#csv">Import a spreadsheet<span>Bring in a list you already have</span></a>
				<a href="#faq">Troubleshooting<span>When something doesn’t work</span></a>
			</div>
		</div>

		<div class="h-empty" id="h-empty">Nothing in the guide matches that. Try a shorter word, like “label” or “photo”.</div>

		<!-- ================================================================= -->
		<div class="h-part">Getting started</div>

		<section class="h-sec" id="overview">
			<h2>What SI Storage does</h2>
			<p class="h-lede">SI Storage keeps a list of what’s in every storage box, tote or bin, and puts a QR code label on each one. Scan the label and you see what’s inside without opening it.</p>
			<h3>The main ideas</h3>
			<ul>
				<li><b>Boxes</b> (called <b>containers</b> in WordPress): anything you store things in. Each box has a name, an optional photo and notes, a <b>box number</b> (#1, #2…) and its own QR code.</li>
				<li><b>Items</b>: the things inside a box. An item can be as simple as a name, or can have a quantity, notes, tags, photos, a value, a serial number, a receipt, a barcode and a restock level.</li>
				<li><b>Places</b>: where boxes live, such as “Garage”, or “Garage › Shelf A” for a place inside a place. Places get their own QR labels too: scanning a shelf label lists every box on it.</li>
				<li><b>Labels</b>: printed QR codes. A box label opens a page listing that box’s contents. Under the QR code is a 10-character code (for example <code>K7M2P Q9XRA</code>) you can type in if a label gets damaged.</li>
				<li><b>The phone app</b>: the quickest way to use SI Storage day to day. Scan, search, add items by voice or photo, and update quantities, even with no signal.</li>
				<li><b>WordPress</b>: where you print labels and reports, import and export spreadsheets, and change settings.</li>
			</ul>
			<h3>Two ways to work</h3>
			<table>
				<tr><th>Use the phone app for…</th><th>Use WordPress for…</th></tr>
				<tr><td style="font-weight:400;white-space:normal">Scanning labels, searching, adding and updating items, voice and photo entry, checking things out, moving day, quick sharing</td><td style="white-space:normal">Printing labels and reports, importing and exporting CSV files, settings, managing places and collections on a big screen</td></tr>
			</table>
			<div class="h-call h-note"><p>Everything you change in one place shows up in the other. They use the same data.</p></div>
		</section>

		<section class="h-sec" id="quickstart">
			<h2>Quick start: your first box</h2>
			<p class="h-lede">From nothing to a labelled box you can scan.</p>
			<ol class="h-steps">
				<li><b>Open the phone app.</b> On your phone, go to <code><?php echo esc_html( $qrsi_app_short ); ?></code> (or scan the “Phone app” QR code on the WordPress Dashboard) and log in with your WordPress account.</li>
				<li><b>Install it</b> so it gets its own icon. Tap <span class="ui">Install</span> at the top. See <a href="#install">Install the phone app</a> if you don’t see it.</li>
				<li><b>Make a box.</b> Tap <span class="ui">+</span> at the top of the <span class="ui">Boxes</span> tab. Give it a name (for example “Camping gear”), optionally choose a <b>Place</b>, then tap <span class="ui">Create box</span>.</li>
				<li><b>List what’s inside.</b> Type each item in <span class="ui">Add an item…</span> at the bottom and tap <span class="ui">+</span>. You can also tap the microphone and say “a tent, two sleeping bags and three headlamps”.</li>
				<li><b>Print its label.</b> Tap <span class="ui">Print label</span> on the “Box created” message, or open the box’s <span class="ui">⋯</span> menu → <span class="ui">Print label</span>. Print it, stick it on the box, and cover it with clear tape.</li>
				<li><b>Scan it.</b> Tap the round <span class="ui">Scan</span> button and point at the label. The box opens.</li>
			</ol>
			<div class="h-call h-tip"><p><b>Lots of boxes already?</b> Print a sheet of <a href="#labels-app">blank labels</a> first, stick them on, then scan each one to set up its box. Or <a href="#csv">import a spreadsheet</a> you already have.</p></div>
		</section>

		<section class="h-sec" id="roles">
			<h2>Who can do what</h2>
			<p class="h-lede">SI Storage uses your normal WordPress user roles. Anyone who uses the app or the SI Storage screens needs at least the <b>Contributor</b> role.</p>
			<table>
				<tr><th>Role</th><th>What they can do</th></tr>
				<tr><td>Subscriber</td><td>Can’t use the app or SI Storage screens. Can view box pages only if the visibility setting allows it.</td></tr>
				<tr><td>Contributor</td><td>Uses the app and creates and edits <b>their own</b> boxes. Their new boxes stay <b>Pending</b> until an Editor or Administrator publishes them, so their labels don’t work for the public yet. Can’t add photos.</td></tr>
				<tr><td>Author</td><td>Everything a Contributor can do, plus publishing and adding photos. Edits only their own boxes.</td></tr>
				<tr><td>Editor</td><td>Edits everyone’s boxes, can hand a box to someone else (<b>Owner</b>), and can manage the Places and Collections screens in WordPress.</td></tr>
				<tr><td>Administrator</td><td>Everything, including <b>Settings</b> and turning off share links. Administrators can see every box, even private ones.</td></tr>
			</table>
			<div class="h-call h-warn"><p><b>Contributors and Authors</b> see the “Places” and “Collections” items in the WordPress menu, but WordPress won’t let them open those screens. They can still create places from the phone app or by typing a place into a box. Printing and exporting only include boxes they’re allowed to edit.</p></div>
		</section>

		<section class="h-sec" id="install">
			<h2>Install the phone app</h2>
			<p class="h-lede">The app runs from your website, so there’s no app store. Installing gives it a home-screen icon, a full-screen window, and offline use.</p>
			<h3>Before you start</h3>
			<ul>
				<li>Your site must use <b>https://</b>. Phones only allow the camera, and app installation, on secure sites.</li>
				<li>The WordPress <b>Dashboard</b> has an <b>Install check</b> under “Phone app”. Every line should show a ✓.</li>
			</ul>
			<h3>Android (Chrome)</h3>
			<ol class="h-steps">
				<li>Open <code><?php echo esc_html( $qrsi_app_short ); ?></code> in <b>Chrome</b> and log in.</li>
				<li>Tap <span class="ui">Install</span> at the top of the app, or Chrome’s <span class="ui">⋮</span> menu → <span class="ui">Install app</span>.</li>
				<li>Choose <b>Install</b>, not “Create shortcut”. A shortcut only opens a Chrome tab.</li>
				<li>Check it worked: it’s listed in <b>Settings → Apps</b> as “SI Storage”, and in the app <span class="ui">Account</span> shows “Installed on this device”.</li>
			</ol>
			<p>Samsung Internet: tap ☰, then <b>Add page to</b> → <b>Home screen</b>.</p>
			<h3>iPhone and iPad (Safari)</h3>
			<ol class="h-steps">
				<li>Open <code><?php echo esc_html( $qrsi_app_short ); ?></code> in <b>Safari</b> and log in.</li>
				<li>Tap the <b>Share</b> button, then <b>Add to Home Screen</b>.</li>
			</ol>
			<h3>Computer (Chrome or Edge)</h3>
			<p>Click the install icon at the right of the address bar, or open the browser menu → <b>Install SI Storage</b>.</p>
			<h3>Installed, but no icon?</h3>
			<p>Some phones (especially Samsung) put new apps in the app list without adding a home-screen icon. In the app, tap <span class="ui">Account</span> → <span class="ui">Installed on this device</span> for steps. Usually: swipe up to open the app list, find <b>SI Storage</b>, press and hold it, and drag it to the Home screen.</p>
			<div class="h-call h-warn">
				<p><b>Chrome says “This app is already installed” but it isn’t?</b> You probably have another web app from the same website installed, one that claims the whole site, such as a signage or studio app. Android then treats SI Storage as part of that app, and may open it in that app’s window.</p>
				<p><b>Fix:</b> uninstall the other app (Settings → Apps), install SI Storage, then reinstall the other app. Ideally, set the other app to claim only its own section of the site (its manifest “scope”).</p>
			</div>
			<p>The install banner’s <span class="ui">✕</span> hides it for 14 days. The <span class="ui">Install</span> button in the header stays until the app is installed.</p>
		</section>

		<!-- ================================================================= -->
		<div class="h-part">Phone app</div>

		<section class="h-sec" id="tour">
			<h2>Finding your way around</h2>
			<p class="h-lede">Five tabs at the bottom of the screen take you everywhere.</p>
			<table>
				<tr><th>Tab</th><th>What it’s for</th></tr>
				<tr><td>Boxes</td><td>Home: your totals, the search box, filters and every box.</td></tr>
				<tr><td>Places</td><td>Rooms, shelves and cupboards, and what’s stored in each.</td></tr>
				<tr><td>Scan (round button)</td><td>The camera, for box labels, place labels and product barcodes.</td></tr>
				<tr><td>Insights</td><td>What’s checked out, what needs restocking, duplicates, tags and recent activity.</td></tr>
				<tr><td>Account</td><td>Sync, install, moving mode, share links, collections, text size, printing and reports, log out.</td></tr>
			</table>
			<ul>
				<li><b>Sheets</b> are the panels that slide up from the bottom. Close one with <span class="ui">✕</span>, by tapping outside it, or by pressing Esc on a keyboard.</li>
				<li>The <b>top of Boxes</b> shows your number of boxes and items, plus total <b>Value</b> once any item has a value (otherwise the number of places).</li>
				<li>Short messages (<b>toasts</b>) appear at the bottom after you do something. Many have an <span class="ui">Undo</span> button for a few seconds.</li>
			</ul>
		</section>

		<section class="h-sec" id="boxes">
			<h2>Boxes: create, edit, delete</h2>
			<h3>Create a box</h3>
			<ol class="h-steps">
				<li>Tap <span class="ui">+</span> at the top of <span class="ui">Boxes</span>. You can also use <span class="ui">New box here</span> on a place’s page, or the home-screen shortcut <b>New container</b>.</li>
				<li>Fill in:
					<ul>
						<li><b>Name</b> (required): for example “Christmas lights”.</li>
						<li><b>Place</b>: pick one, or choose <span class="ui">+ New place…</span> and type it. Use <code>›</code> or <code>&gt;</code> for a place inside a place: <code>Garage › Shelf A</code>.</li>
						<li><b>Notes</b>: anything useful (“Blue tote, heavy”).</li>
						<li><b>Collection</b> and <b>Private</b>: see <a href="#privacy">Collections and private boxes</a>.</li>
						<li><b>Box photo</b>: a picture of the outside, so it’s easy to spot.</li>
						<li><b>Destination room</b>: only appears in <a href="#moving">moving mode</a>.</li>
					</ul>
				</li>
				<li>Tap <span class="ui">Create box</span>. The new box opens, ready for you to type its first item. The message at the bottom has a <span class="ui">Print label</span> button.</li>
			</ol>
			<div class="h-call h-note"><p>Creating, editing and deleting boxes needs an internet connection. Adding and changing <b>items</b> works offline.</p></div>
			<h3>The box page</h3>
			<ul>
				<li>Shows the box number, name, place (tap it to open the place), collection, photo, notes and the <b>Contents</b> list with the item count and total value.</li>
				<li>Buttons: <span class="ui">QR label</span>, <span class="ui">Add from photo</span> and <span class="ui">Edit</span>.</li>
				<li>The bar at the bottom adds items. See <a href="#items">Adding items</a>.</li>
				<li>The back button always returns to <b>Boxes</b>.</li>
			</ul>
			<h3>Edit a box</h3>
			<p>Tap <span class="ui">Edit</span>, or <span class="ui">⋯</span> → <span class="ui">Edit box</span>. Besides the fields above you may see:</p>
			<ul>
				<li><b>Visibility</b> (<span class="ui">Published</span> or <span class="ui">Draft</span>): drafts are hidden from anyone scanning the label who isn’t an editor. Needs the Author role or higher.</li>
				<li><b>Owner</b>: hand the box to someone else. Shown to Editors and Administrators only.</li>
			</ul>
			<h3>The box menu (⋯)</h3>
			<ul>
				<li><span class="ui">Edit box</span>, <span class="ui">Show QR label</span>, <span class="ui">Print label</span></li>
				<li><span class="ui">Share a read-only link</span>: see <a href="#sharing">Sharing</a>.</li>
				<li><span class="ui">History</span>: every change to this box, who made it and when.</li>
				<li><span class="ui">Open in WordPress</span>: the full editor on your site.</li>
				<li><span class="ui">Delete box</span>: see below.</li>
			</ul>
			<h3>Delete a box</h3>
			<p><span class="ui">⋯</span> → <span class="ui">Delete box</span> → <span class="ui">Delete</span>. The box goes to the WordPress trash and <b>its printed label stops working</b>. To bring it back, restore it from <b>SI Storage → All Containers → Trash</b> in WordPress. Its label then works again.</p>
		</section>

		<section class="h-sec" id="items">
			<h2>Adding items</h2>
			<p class="h-lede">Four ways to fill a box: type, speak, take a photo, or scan a barcode. All of them work from the bar at the bottom of a box page.</p>
			<h3>1. Type</h3>
			<ol class="h-steps">
				<li>Type the item in <span class="ui">Add an item…</span>. Optionally type a number in <span class="ui">Qty</span>.</li>
				<li>Tap <span class="ui">+</span>, or press Enter. The field clears, ready for the next item.</li>
			</ol>
			<h3>2. Speak (voice)</h3>
			<ol class="h-steps">
				<li>Tap the <b>microphone</b>. It only appears if your browser supports voice input: Chrome on Android, Safari on iPhone.</li>
				<li>Say what’s going in, for example: <i>“three extension cords, a hammer and a dozen zip ties”</i>.</li>
				<li>Pause or tap <span class="ui">Done</span>. Each item is added with its quantity. Use <span class="ui">Undo</span> if it misheard.</li>
			</ol>
			<ul>
				<li>Items are split at commas and at words like “and”, “plus”, “also” and “then”.</li>
				<li>Numbers can be spoken as words (“twenty-five”). “A pair” and “a couple” mean 2, and “a dozen” means 12.</li>
			</ul>
			<div class="h-call h-warn"><p>Names containing “and” get split: “salt and pepper” becomes two items. Type those instead, or fix them afterwards.</p></div>
			<h3>3. Add from photo (with optional AI suggestions)</h3>
			<ol class="h-steps">
				<li>On the box page tap <span class="ui">Add from photo</span>.</li>
				<li>Take a photo of the open box, or choose one from your library.</li>
				<li>If your administrator has turned on AI, tap <span class="ui">Suggest items from photo</span>. The app lists what it sees. <b>Untick any that are wrong.</b> Rows you already typed are kept.</li>
				<li>Type or correct names and quantities. <span class="ui">+ Row</span> adds more rows.</li>
				<li>Leave <span class="ui">Use as the box photo</span> ticked if you want this photo on the box.</li>
				<li>Tap <span class="ui">Add items</span>.</li>
			</ol>
			<div class="h-call h-note"><p>Add from photo needs a connection. The photo becomes the <b>box</b> photo if ticked; it isn’t attached to each item. AI suggestions send the photo to Anthropic’s AI service, billed to the site owner’s account (see <a href="#settings">Settings</a>).</p></div>
			<h3>4. Scan a product barcode</h3>
			<ol class="h-steps">
				<li>Tap the <b>barcode</b> button in the bar and point the camera at the product’s barcode.</li>
				<li>If product lookup is on, the name is filled in for you (for example “Duracell AA Batteries”). Otherwise type a name.</li>
				<li>Check the name and quantity, then tap <span class="ui">Add item</span>.</li>
			</ol>
			<p>The barcode is saved with the item, so scanning the same product later finds where it is. See <a href="#scan">Scanning</a>.</p>
			<h3>“You also have this in…”</h3>
			<p>If something similar is already in another box, the message after adding tells you: “You also have this in Garage tote and Shed box…”. Handy for avoiding buying another one.</p>
		</section>

		<section class="h-sec" id="item-detail">
			<h2>Item details, photos and quantities</h2>
			<p class="h-lede">Tap any item to open it. People who can’t edit the box see a read-only view.</p>
			<h3>Fields</h3>
			<table>
				<tr><th>Field</th><th>What it’s for</th></tr>
				<tr><td>Item</td><td>The name (required).</td></tr>
				<tr><td>Qty</td><td>Usually a number. Text like “2 m” or “some” is allowed, but text quantities don’t get +/- buttons and never count as “Low”. A blank quantity counts as 1.</td></tr>
				<tr><td>Notes</td><td>Size, colour, condition…</td></tr>
				<tr><td>Tags</td><td>Words to group things across boxes, separated by commas: <code>camping, winter</code>. Search them with <code>#camping</code>. Up to 12 per item.</td></tr>
				<tr><td>Main photo</td><td>Shown as the item’s thumbnail.</td></tr>
				<tr><td>More photos</td><td>Up to 12 more. Tap <span class="ui">+</span> (you can pick several), ✕ to remove one, ★ to make one the main photo.</td></tr>
			</table>
			<p>Tap <span class="ui">Barcode, value, serial, receipt &amp; restock</span> for more:</p>
			<table>
				<tr><th>Field</th><th>What it’s for</th></tr>
				<tr><td>Barcode</td><td>UPC/EAN number. Filled in automatically when you add by scanning.</td></tr>
				<tr><td>Value each</td><td>Price per unit, for insurance. Totals multiply this by the quantity.</td></tr>
				<tr><td>Restock below</td><td>When the quantity drops <b>below</b> this number, the item shows <b>Low</b> and appears under <i>Needs restocking</i>. For example, restock below 4 means 3 or fewer is low.</td></tr>
				<tr><td>Serial / model number</td><td>For warranties and insurance claims.</td></tr>
				<tr><td>Receipt</td><td>A photo of the receipt.</td></tr>
			</table>
			<p>Tap <span class="ui">Save changes</span>. The button waits while photos are uploading.</p>
			<div class="h-call h-note"><p>Text changes save even offline and sync later. <b>Photos need a connection</b> to upload.</p></div>
			<h3>Quick quantity changes</h3>
			<p>Each item with a number quantity has <span class="ui">−</span> and <span class="ui">+</span> buttons right on the box page. Tap them as you take things out or put them back. Quantities never go below 0. Several quick taps are saved together.</p>
			<h3>Badges</h3>
			<ul>
				<li><b>Out</b>: someone has checked it out.</li>
				<li><b>Low</b>: below its restock level.</li>
				<li>A <b>red dot</b> on a box in the list means something inside is out or low.</li>
			</ul>
		</section>

		<section class="h-sec" id="checkout">
			<h2>Check out, move and delete items</h2>
			<h3>Check something out</h3>
			<p>Keep track of who borrowed what.</p>
			<ol class="h-steps">
				<li>Open the item and tap <span class="ui">Check out</span>.</li>
				<li><b>Who has it?</b> is filled in with your name; change it to whoever took it. Add a note if you like (“Lent to Alex, back by Friday”).</li>
				<li>Tap <span class="ui">Check out</span>. The item shows <b>Out</b>, and appears in <a href="#insights">Insights</a> and on the WordPress Dashboard.</li>
			</ol>
			<p><b>When it comes back:</b> tap <span class="ui">Return</span> on the item, or in Insights → Checked out. In WordPress, open the box, tap <b>Details</b> on the item and tick <b>Returned</b>.</p>
			<h3>Move an item to another box</h3>
			<ol class="h-steps">
				<li>Open the item → <span class="ui">Move to another box</span>.</li>
				<li>Search for the box by name, place or number, and tap it.</li>
				<li>The message has a <span class="ui">View</span> button that takes you there.</li>
			</ol>
			<p>Moving needs a connection. The item keeps its photos, tags and history.</p>
			<h3>Delete an item</h3>
			<p>Open the item → <span class="ui">Delete item</span>.</p>
			<div class="h-call h-warn"><p>There’s no “are you sure?” step. You get an <span class="ui">Undo</span> button for about 6 seconds, which puts the item back exactly as it was.</p></div>
			<h3>Item order</h3>
			<p>In the app, items stay in the order you added them. To change the order, open the box in WordPress and drag the <b>≡</b> handles (see <a href="#editor">Adding and editing containers</a>).</p>
		</section>

		<section class="h-sec" id="search">
			<h2>Search, tags and filters</h2>
			<h3>The search screen</h3>
			<p>Tap the <b>magnifier</b> at the top of Boxes, Places or Insights, or long-press the app icon and choose <b>Search</b>. One search box finds <b>items, boxes and places</b> together, even offline.</p>
			<ul>
				<li>Tabs at the top narrow results to <span class="ui">Items</span>, <span class="ui">Boxes</span> or <span class="ui">Places</span>, with how many matches each has. In <span class="ui">All</span>, tap <span class="ui">See all</span> to see every match of one kind.</li>
				<li>Several words find things that contain all of them, in any order: “red lights” finds “Christmas lights — red”.</li>
				<li>Best matches come first. Each item shows its box number sticker, box and place.</li>
				<li>Also finds serial numbers, barcode numbers and label codes (the 10 characters under a QR code).</li>
				<li>Before you type, you see your recent searches and your tags. Tap one to search for it.</li>
				<li>Tap the <b>microphone</b> to search by voice.</li>
				<li>Open a result, then press Back: you return to the same search.</li>
				<li>Search covers everything you’re allowed to see, whatever filters are set on the Boxes tab.</li>
			</ul>
			<h3>Quick search on the Boxes tab</h3>
			<p>Type in <span class="ui">Search items, boxes or #tags</span> on the Boxes tab. Results come in two groups, <b>Items</b> and <b>Boxes</b>. Tap an item to open its box with the item highlighted.</p>
			<ul>
				<li>Searches item names, notes, tags and serial numbers, plus box names, places and notes.</li>
				<li>Accents and capitals don’t matter.</li>
				<li><code>#12</code> finds box number 12.</li>
				<li><code>#cam</code> searches <b>tags only</b> and finds everything tagged “camping”, “camera” and so on.</li>
				<li>To find something by its barcode, <a href="#scan">scan it</a>. Typing the number doesn’t search barcodes.</li>
			</ul>
			<h3>Place filter</h3>
			<p>When you have two or more top-level places, chips appear: <span class="ui">All</span>, <span class="ui">Garage</span>, <span class="ui">Basement</span>… A place includes the places inside it.</p>
			<h3>Collection filter</h3>
			<p>When you have a collection or a private box, a second row of chips appears: <span class="ui">Everything</span>, <span class="ui">Private</span>, and each collection. The chosen collection is also pre-selected for new boxes.</p>
			<div class="h-call h-warn"><p>Filters also limit search results. If you can’t find something, tap <span class="ui">All</span> and <span class="ui">Everything</span> first.</p></div>
			<h3>Tags</h3>
			<p>Insights → <b>Tags</b> lists all your tags with how many items use each. Tap one to search for it.</p>
			<h3>A search box on your website</h3>
			<p>Add the shortcode <code>[qr_storage_search]</code> to any WordPress page for a public search box. It respects your visibility setting (see <a href="#public">What people see</a>).</p>
		</section>

		<section class="h-sec" id="scan">
			<h2>Scanning labels and barcodes</h2>
			<p>Tap the round <span class="ui">Scan</span> button and point the camera at a code. The phone vibrates when it reads one. Tap the flashlight icon in the dark (only on phones that support it).</p>
			<table>
				<tr><th>You scan…</th><th>What happens</th></tr>
				<tr><td>A box label</td><td>That box opens. This works offline for boxes already on your phone.</td></tr>
				<tr><td>A place label</td><td>That place opens, with every box stored there.</td></tr>
				<tr><td>A blank label</td><td>“New label” opens, to create a box or replace a box’s label. See <a href="#labels-app">blank labels</a>.</td></tr>
				<tr><td>A product barcode</td><td>If one item has that barcode, it opens (“Found in Garage tote”). Otherwise a sheet shows where it’s already stored, and lets you add it to a box.</td></tr>
			</table>
			<h3>Label won’t scan?</h3>
			<p>Tap <span class="ui">Type the code</span> and type the 10 characters printed under the QR code. Spaces and capitals don’t matter. You can type a product barcode number here too.</p>
			<p>Or tap <span class="ui">Scan a photo</span> and take or choose a photo of the label. This helps when the label is on a high shelf or at the back of a cupboard: hold the phone up, take the picture, and the app reads it from the photo. It reads product barcodes too.</p>
			<h3>Messages you might see</h3>
			<ul>
				<li><b>“No box or place uses this label. It may have been replaced.”</b> The box was deleted, or its label was replaced with a new one.</li>
				<li><b>“That isn’t an SI Storage label.”</b> It’s some other QR code.</li>
				<li><b>“That label isn’t in your offline copy.”</b> You’re offline and that box isn’t on your phone yet. Connect and try again.</li>
				<li><b>“Camera unavailable”</b>: see <a href="#faq">Troubleshooting</a>.</li>
			</ul>
			<div class="h-call h-tip"><p>You can also scan labels with your phone’s normal camera app. It opens the box’s web page, which shows the contents and has an <span class="ui">Open in app</span> button for editors.</p></div>
			<h3>Product barcodes</h3>
			<ul>
				<li>Reads standard shop barcodes (EAN-13, EAN-8, UPC-A, UPC-E). On iPhone the first scan can take a second while the reader loads.</li>
				<li>Product names come from free databases (Open Food Facts and UPCitemdb). Only the barcode number is sent. Your administrator can turn this off.</li>
				<li>When scanning from a box’s barcode button, QR labels are ignored. Only product barcodes count.</li>
			</ul>
		</section>

		<section class="h-sec" id="places">
			<h2>Places (rooms, shelves, cupboards)</h2>
			<p class="h-lede">Places tell you where a box is. They can nest: House › Garage › Shelf A.</p>
			<h3>Add a place</h3>
			<ol class="h-steps">
				<li>Open the <span class="ui">Places</span> tab and tap <span class="ui">Add a place</span>. To add one inside an existing place, open that place and tap <span class="ui">Add inside</span>.</li>
				<li>Type a <b>Name</b> and choose what it’s <b>Inside</b> (or “— Top level —”).</li>
				<li>Tap <span class="ui">Add place</span>.</li>
			</ol>
			<p>You can also create places while making or editing a box: choose <span class="ui">+ New place…</span> and type <code>Garage › Shelf A</code>. Missing places are created when you save.</p>
			<h3>A place’s page</h3>
			<ul>
				<li>Shows its full path, and how many boxes and items are in it, including places inside it.</li>
				<li><b>Inside</b> lists places within it. <b>Boxes here</b> lists boxes directly in it.</li>
				<li>Buttons: <span class="ui">QR label</span>, <span class="ui">New box here</span>, <span class="ui">Add inside</span>.</li>
				<li><span class="ui">⋯</span> menu: <span class="ui">Rename or move</span>, <span class="ui">Show QR label</span>, <span class="ui">Share a read-only link</span>.</li>
			</ul>
			<h3>Place labels</h3>
			<p>Stick a place’s QR label on the shelf or cupboard door. Scanning it lists every box stored there, and in places inside it.</p>
			<h3>Boxes with no place</h3>
			<p>They’re listed at the bottom of the Places tab under <b>Not in a place</b>.</p>
			<div class="h-call h-note"><p>Places can be <b>deleted</b> only in WordPress (SI Storage → Places). Deleting a place removes it from its boxes and its label stops working. Renaming or moving a place keeps its label working.</p></div>
		</section>

		<section class="h-sec" id="labels-app">
			<h2>QR labels, blank labels and relabelling</h2>
			<h3>See or print a box’s label</h3>
			<p>On a box tap <span class="ui">QR label</span>. You see the QR code and its code (for example <code>K7M2P Q9XRA · #12</code>), with buttons for <span class="ui">Share list</span>, <span class="ui">Print</span> and <span class="ui">Open the page this label shows</span>. Printing opens the label page on your site. See <a href="#print">Printing labels</a>.</p>
			<h3>Blank labels: label first, list later</h3>
			<p>Blank labels are QR codes printed before they belong to any box. They’re great for labelling a whole stack of boxes at once.</p>
			<ol class="h-steps">
				<li>Print them: <span class="ui">Account</span> → <span class="ui">Print blank labels</span>, or in WordPress SI Storage → Print Labels → <b>Blank labels</b>.</li>
				<li>Stick one on each box.</li>
				<li>Scan a label. <b>New label</b> opens.</li>
				<li>Tap <span class="ui">Create a new box</span>, give it a name and tap <span class="ui">Create box</span>. The label now belongs to that box.</li>
			</ol>
			<h3>Replace a lost or damaged label</h3>
			<ol class="h-steps">
				<li>Scan a <b>blank</b> label (or type its code).</li>
				<li>Tap <span class="ui">Replace an existing box’s label</span>.</li>
				<li>Find and tap the box, then confirm <span class="ui">Use label</span>.</li>
			</ol>
			<div class="h-call h-warn"><p>The box’s <b>old label stops working</b> as soon as you replace it. You can also replace a code in WordPress (box editor → “Replace QR code…”) and print the new one.</p></div>
		</section>

		<section class="h-sec" id="bulk">
			<h2>Working with many boxes (Select)</h2>
			<ol class="h-steps">
				<li>On the Boxes tab, <b>clear the search box</b>, then tap <span class="ui">Select</span> next to “All boxes”.</li>
				<li>Tick boxes one by one, or tap <span class="ui">Select all</span>. That ticks every box currently shown, so filter by place or collection first if you like.</li>
				<li>Choose an action from the bar at the bottom.</li>
			</ol>
			<table>
				<tr><th>Button</th><th>What it does</th></tr>
				<tr><td>Place</td><td>Moves all the ticked boxes to one place (or removes their place).</td></tr>
				<tr><td>Collection</td><td>Puts them in a collection, or none.</td></tr>
				<tr><td>Privacy</td><td>Makes them private, or not private.</td></tr>
				<tr><td>Labels</td><td>Opens a print page with their labels.</td></tr>
				<tr><td>More</td><td><span class="ui">Give to someone else</span> (Editors and Administrators), <span class="ui">Mark as packed</span> (moving mode), <span class="ui">Contents report</span>, <span class="ui">Delete</span>.</td></tr>
			</table>
			<p>Tap <span class="ui">Done</span> to finish. Bulk actions need a connection. Boxes you’re not allowed to change are skipped, and the message tells you how many.</p>
		</section>

		<section class="h-sec" id="insights">
			<h2>Insights</h2>
			<p class="h-lede">The <span class="ui">Insights</span> tab shows what needs attention across all your storage. It ignores the filters on the Boxes tab.</p>
			<ul>
				<li><b>Checked out</b>: who has what, oldest first, each with a <span class="ui">Return</span> button.</li>
				<li><b>Needs restocking</b>: items below their “Restock below” level. Tap <span class="ui">+</span> to add one as you restock.</li>
				<li><b>Possible duplicates</b>: the same thing stored in more than one box. Matching ignores capitals and plurals, so “Battery” and “batteries” count as the same.</li>
				<li><b>Tags</b>: every tag and how often it’s used. Tap one to search for it.</li>
				<li><b>Recent activity</b>: who added, changed, checked out or moved what, and when. Needs a connection.</li>
			</ul>
			<p>The WordPress Dashboard shows the same information.</p>
		</section>

		<section class="h-sec" id="sharing">
			<h2>Sharing read-only links</h2>
			<p class="h-lede">Let someone see what’s in a box, a place, or everything, without a login. For movers, family, or an insurance adjuster.</p>
			<ol class="h-steps">
				<li>Choose what to share:
					<ul>
						<li><b>One box</b>: box <span class="ui">⋯</span> → <span class="ui">Share a read-only link</span>, or <span class="ui">Share list</span> on its QR label.</li>
						<li><b>One place</b>, including the places inside it: place <span class="ui">⋯</span> → <span class="ui">Share a read-only link</span>.</li>
						<li><b>Everything</b>: <span class="ui">Account</span> → <span class="ui">Share links</span> → <span class="ui">Share everything</span>.</li>
					</ul>
				</li>
				<li>Choose <b>Expires after</b>: 1, 7 or 30 days. Optionally add a note only you see (“Movers”).</li>
				<li>Tap <span class="ui">Create link</span>, then <span class="ui">Copy</span> or <span class="ui">Send</span>.</li>
			</ol>
			<p>The person sees names, quantities, notes, tags and photos. They can’t change anything, and never see values, serial numbers, barcodes or receipts.</p>
			<h3>Turn a link off early</h3>
			<p><span class="ui">Account</span> → <span class="ui">Share links</span> → <span class="ui">Turn off</span>. Administrators can also do this in WordPress under Settings → Active share links.</p>
			<div class="h-call h-warn"><p>Share links work <b>for anyone who has the link</b>, even if your site only lets logged-in people see boxes. A one-box link shows that box even if it’s private. Share with care, and use short expiry times.</p></div>
		</section>

		<section class="h-sec" id="privacy">
			<h2>Collections and private boxes</h2>
			<h3>Private boxes</h3>
			<p>Tick <b>Private — only you can see it</b> when creating or editing a box. A private box is visible only to its <b>owner</b> and to Administrators. Even other editors and collection members can’t see it.</p>
			<h3>Collections</h3>
			<p>Collections group boxes, for example “Mum’s things”, “Workshop” or “Business stock”. Each box can be in one collection.</p>
			<ol class="h-steps">
				<li><span class="ui">Account</span> → <span class="ui">Collections</span> → <span class="ui">New collection</span>.</li>
				<li>Type a name.</li>
				<li>To limit who can see the boxes, tick <b>Only members can see these boxes</b> and tick the members. You’re included automatically.</li>
				<li>Tap <span class="ui">Create collection</span>. Then choose it in each box’s <b>Collection</b> field, or use <a href="#bulk">Select → Collection</a> for many boxes at once.</li>
			</ol>
			<table>
				<tr><th>Box is…</th><th>Who can see it</th></tr>
				<tr><td>Normal</td><td>Everyone allowed by the site’s visibility setting.</td></tr>
				<tr><td>In an open collection</td><td>Same as normal. An open collection only groups boxes.</td></tr>
				<tr><td>In a members-only collection</td><td>Its members, the box’s owner and Administrators.</td></tr>
				<tr><td>Private</td><td>Only its owner and Administrators.</td></tr>
			</table>
			<p>These rules apply everywhere: the app, scanned label pages, search, reports, exports and label printing.</p>
			<div class="h-call h-note"><p>Collections can be renamed in the app. To delete one, use WordPress: SI Storage → Collections.</p></div>
		</section>

		<section class="h-sec" id="moving">
			<h2>Moving mode</h2>
			<p class="h-lede">Moving house or office? Moving mode tracks every box from packed to unloaded, and prints the destination room on each label.</p>
			<h3>Turn it on</h3>
			<p><span class="ui">Account</span> → <span class="ui">Moving mode</span> → <span class="ui">Turn on</span>. An administrator can also turn it on in WordPress (Settings → Moving mode). Give the move a name in the <span class="ui">⋯</span> menu, such as “To Oak Avenue”.</p>
			<h3>Set each box’s destination room</h3>
			<p>Open a box. A moving card shows <b>Goes to…</b>. Tap <span class="ui">Set room</span> and type the room at the new place (“Kitchen”). You can also set it in the box’s Edit form.</p>
			<h3>Print moving labels</h3>
			<p>Moving page <span class="ui">⋯</span> → <span class="ui">Print all labels (with box numbers)</span>. Labels show the box number and “→ Kitchen”, so movers know where each box goes.</p>
			<h3>Track progress</h3>
			<ul>
				<li>The <b>Moving</b> page (from Account, or the banner on Boxes) groups boxes by destination room, with a progress bar.</li>
				<li>Tap a box’s status button to step it along: <b>To do</b> → <b>Packed</b> → <b>Loaded</b> → <b>Unloaded</b>.</li>
				<li>On a box’s own page, tap <span class="ui">Packed</span>, <span class="ui">Loaded</span> or <span class="ui">Unloaded</span>. Tapping the current status again clears it.</li>
				<li>Mark many boxes packed at once: <a href="#bulk">Select</a> → <span class="ui">More</span> → <span class="ui">Mark as packed</span>.</li>
			</ul>
			<h3>When you’re done</h3>
			<p><span class="ui">⋯</span> → <span class="ui">Clear all statuses</span> resets every box to “To do”. <span class="ui">Turn moving mode off</span> hides the moving features. Destination rooms are kept.</p>
			<div class="h-call h-tip"><p>For a paper checklist, print a <a href="#report">Contents report</a> with “Add tick boxes” and “Start each container on a new page” ticked.</p></div>
		</section>

		<section class="h-sec" id="offline">
			<h2>Offline use and syncing</h2>
			<p class="h-lede">The app keeps a copy of your boxes on your phone, so a basement or storage unit with no signal is no problem.</p>
			<table>
				<tr><th>Works offline</th><th>Needs a connection</th></tr>
				<tr><td style="font-weight:400;white-space:normal">Browsing and searching, scanning labels of boxes already on your phone, adding items, editing item text, +/- quantities, deleting and undo, check out and return, restock +</td><td style="white-space:normal;font-weight:400">Creating, editing or deleting boxes; photos; Add from photo and AI; places; collections; moving mode; bulk actions; moving items between boxes; share links; relabelling; activity and history</td></tr>
			</table>
			<ul>
				<li>Offline, a banner says <b>“Offline — showing your last synced copy”</b> and how many changes are waiting.</li>
				<li>When you’re back online, waiting changes are sent automatically (“Back online — syncing your changes”). You can also tap <span class="ui">Account</span> → <span class="ui">Sync now</span>.</li>
				<li>Several people and phones can edit the same box. Changes to different items are combined.</li>
			</ul>
			<div class="h-call h-warn"><p>If a box was deleted, or you lost access to it, while you were offline, the changes you made to it can’t be saved. They’re dropped with a message. Sync soon after working offline.</p></div>
		</section>

		<section class="h-sec" id="account">
			<h2>Account, text size and updates</h2>
			<p>The <span class="ui">Account</span> tab has:</p>
			<ul>
				<li><span class="ui">Sync now</span>, showing how many changes are waiting.</li>
				<li><span class="ui">Install on this phone</span>, or <span class="ui">Installed on this device</span> once installed.</li>
				<li><span class="ui">Moving mode</span>, <span class="ui">Share links</span>, <span class="ui">Collections</span>.</li>
				<li><span class="ui">Appearance</span>: make the app look the way you like. Saved on this phone only, so everyone can choose their own:
					<ul>
						<li><b>Color theme</b>: Teal (the original), Ocean, Plum, Forest, Ember or Graphite. Box-number stickers stay yellow in every theme.</li>
						<li><b>Light or dark</b>: <b>Automatic</b> follows your phone’s setting; <b>Light</b> or <b>Dark</b> keeps the app that way.</li>
						<li><b>Spacing</b>: <b>Comfortable</b>, or <b>Compact</b> to fit more on the screen.</li>
						<li><b>Show boxes as</b>: a <b>List</b>, or a <b>Grid</b> of cards with big box numbers and photos. (Select mode always uses the list.)</li>
						<li><b>Text size</b>: <b>Normal</b>, <b>Large</b> or <b>Larger</b>. Makes text, buttons and icons bigger.</li>
						<li><b>Reset to default</b> puts everything back.</li>
					</ul>
				</li>
				<li>Printing and records: <span class="ui">Print blank labels</span>, <span class="ui">Print all labels</span>, <span class="ui">Contents &amp; insurance report</span>, <span class="ui">Import / export CSV</span>. These open WordPress pages.</li>
				<li><span class="ui">Help &amp; user guide</span>: this guide.</li>
				<li><span class="ui">WordPress dashboard</span> and <span class="ui">Log out</span>.</li>
				<li>At the bottom: the app’s <b>version number</b> and when it last synced. Useful when asking for help.</li>
			</ul>
			<h3>Updates</h3>
			<p>When your site gets a new SI Storage version, the app updates itself the next time it opens. If it says <b>“A newer version is on the site, but this phone is still getting the old one”</b>, clear your site’s page cache (in your caching plugin or your host’s control panel), then reopen the app.</p>
			<h3>Everything looks tiny?</h3>
			<p>That happens when the phone shows the “desktop site”. The app corrects this automatically. If it’s still too small, use <span class="ui">Appearance</span> → <b>Text size</b>, or turn off “Desktop site” in Chrome’s ⋮ menu.</p>
		</section>

		<!-- ================================================================= -->
		<div class="h-part">In WordPress</div>

		<section class="h-sec" id="dashboard">
			<h2>Dashboard</h2>
			<p class="h-lede"><b>SI Storage → Dashboard</b>: an overview of everything you’ve stored. Numbers only include boxes you’re allowed to see.</p>
			<ul>
				<li><b>Totals</b>: Containers (including drafts), Items tracked, Places in use, Total value.</li>
				<li><b>Recently updated</b>: the last 8 boxes changed, with links to edit, view and print.</li>
				<li><b>By location</b>: which places hold the most boxes, and how many boxes have no items listed yet.</li>
				<li><b>Needs restocking</b>, <b>Checked out</b> and <b>Possible duplicates</b>, when there’s something to show.</li>
				<li><b>Recent activity</b>: the last 8 changes. The full history of a box is in the app (box <span class="ui">⋯</span> → <span class="ui">History</span>).</li>
				<li><b>Phone app</b>: a QR code to open the app on your phone, plus an <b>Install check</b> that tests everything the phone needs. See <a href="#faq">Troubleshooting</a> if a line shows ✗.</li>
				<li><b>Quick actions</b>: add a container, print labels, open the report, import or export.</li>
			</ul>
			<p>Warnings appear at the top if your site isn’t on https:// or uses “Plain” permalinks. Fix these first.</p>
			<p>The dark bar at the top of every SI Storage screen has tabs (Dashboard, Search, Containers, Places, Labels, Report, Import / Export, Settings, Help) and <b>Phone app</b> and <b>Add container</b> buttons.</p>
		</section>

		<section class="h-sec" id="wp-search">
			<h2>Search in WordPress</h2>
			<p class="h-lede"><b>SI Storage → Search</b> (the <b>Search</b> tab): the same search as the phone app, on a big screen. Results appear as you type.</p>
			<ul>
				<li>One box finds <b>items, boxes and places</b>. Tabs narrow it to <b>Items</b>, <b>Boxes</b> or <b>Places</b> and show how many of each match. In <b>All</b>, click <b>See all</b> for the full list of one kind.</li>
				<li>Several words match in any order, and the best matches come first. It also finds tags (<code>#camping</code>), box numbers (<code>#12</code>), serial numbers, barcode numbers and label codes.</li>
				<li>Each item shows its box-number sticker, box and place, plus who has it if it’s checked out. Click an item or box name to open it in the editor. Hover a result for <b>View page</b>, <b>Print label</b> and <b>Open in app</b>.</li>
				<li>Before you type, you see your recent searches and tags. Click a tag on any result to search for it.</li>
				<li>Keyboard: press <code>/</code> to jump to the search box, <b>Enter</b> to remember a search, <b>Esc</b> to clear it.</li>
				<li>The address keeps your search, so you can bookmark it or send the link to someone with access.</li>
				<li>On wide screens there’s also a small <b>Search storage…</b> box in the dark bar on every SI Storage screen.</li>
			</ul>
		</section>

		<section class="h-sec" id="editor">
			<h2>Adding and editing containers</h2>
			<p class="h-lede"><b>SI Storage → Add Container</b>, or click a box’s name in All Containers. “Container” is WordPress’s word for a box.</p>
			<ol class="h-steps">
				<li>Type the <b>name</b> at the top.</li>
				<li>In <b>Contents</b>: choose or type a <b>Place</b> (<code>Garage › Shelf A</code>; new places are created for you), and add <b>Notes</b>, a <b>Collection</b> and <b>Private</b> if needed. Editors can change the <b>Owner</b>.</li>
				<li>Fill in <b>Items in this container</b>, one per row: Photo, Item, Qty, Notes. Press Enter in the last row to add another. Drag <b>≡</b> to reorder.</li>
				<li>Click <b>…</b> (Details) on a row for Tags, Value each, Serial / model, Restock below, Barcode, More photos and Receipt.</li>
				<li>Add a <b>Container Photo</b> (right-hand side) if you like.</li>
				<li>Click <b>Publish</b> (or <b>Update</b>). Rows with no item name are dropped.</li>
			</ol>
			<h3>QR Code Label box (right-hand side)</h3>
			<ul>
				<li>Shows the QR code, the 10-character code and the box’s address.</li>
				<li><b>Print label</b> prints just this box’s label. <b>Download PNG</b> saves the QR image.</li>
				<li><b>Replace QR code…</b> gives the box a new code, for example if a label was lost. The old label stops working.</li>
				<li>“Publish this container so the QR code works for everyone” appears while it’s a draft.</li>
			</ul>
			<h3>Box numbers</h3>
			<p>Every box gets the next number (#1, #2…) the first time it’s saved. Numbers are never reused and can’t be changed. They appear on labels, reports, scan pages and exports.</p>
			<h3>Checked-out items</h3>
			<p>An item that’s out shows “Out with Alex”. To check it back in, open its <b>Details</b>, tick <b>Returned</b> and update. Checking out is done in the app.</p>
		</section>

		<section class="h-sec" id="list">
			<h2>The container list</h2>
			<p><b>SI Storage → All Containers</b> (the <b>Containers</b> tab) lists every box, with its location, item count and first few items, and a small QR code.</p>
			<ul>
				<li>Hover a row for <b>Edit</b>, <b>Quick Edit</b>, <b>Trash</b>, <b>View page</b> (what scanning shows) and <b>Print label</b>.</li>
				<li>Tick boxes and use <b>Bulk actions</b>: <b>Print QR labels</b>, <b>Print contents report</b>, <b>Export to CSV</b>, or Move to Trash.</li>
			</ul>
			<div class="h-call h-note"><p>The WordPress search box on this list only searches <b>box names</b>. To find an item, use <a href="#wp-search">SI Storage → Search</a>.</p></div>
			<p>Trashed boxes can be restored from the <b>Trash</b> link at the top. Their labels start working again.</p>
		</section>

		<section class="h-sec" id="wp-places">
			<h2>Places and Collections screens</h2>
			<h3>SI Storage → Places</h3>
			<ul>
				<li>Add a place with a <b>Name</b> and choose what it’s <b>Inside</b>.</li>
				<li>The list shows how many containers are <i>directly</i> in each place, and its label code.</li>
				<li>Row actions: Edit, Delete, <b>View page</b>, <b>Print label</b>. The bulk action <b>Print QR labels</b> prints labels for several places.</li>
				<li>Renaming or moving a place updates all its boxes, and its label keeps working. <b>Deleting</b> a place removes it from its boxes and its label stops working.</li>
			</ul>
			<h3>SI Storage → Collections</h3>
			<ul>
				<li>Add a collection, tick <b>Only members can see boxes in this collection</b> to make it members-only, and tick the <b>Members</b>.</li>
				<li>Whoever saves a members-only collection is always kept as a member, so you can’t lock yourself out.</li>
				<li>Delete a collection here. Its boxes stay, just without a collection.</li>
			</ul>
			<p>Both screens need the Editor or Administrator role. See <a href="#privacy">Collections and private boxes</a> for what members-only means.</p>
		</section>

		<section class="h-sec" id="print">
			<h2>Printing labels</h2>
			<p class="h-lede"><b>SI Storage → Print Labels</b> (the <b>Labels</b> tab).</p>
			<h3>Labels for your boxes</h3>
			<ol class="h-steps">
				<li>Choose the <b>Paper</b> (see the table below).</li>
				<li>Tick <b>Also print a label for every place</b> if you want shelf and room labels too.</li>
				<li>Tick the boxes to print (all are ticked to start) and click <b>Open printable labels</b>.</li>
				<li>On the label page, click <b>Print</b>.</li>
			</ol>
			<table>
				<tr><th>Paper</th><th>Best for</th></tr>
				<tr><td>Plain paper — small / medium / large (2, 3 or 4 in)</td><td>Printing on ordinary paper and cutting out. Tape them on with clear packing tape.</td></tr>
				<tr><td>Avery 5160 / 8160</td><td>30 small address labels per US Letter sheet (1 × 2⅝ in).</td></tr>
				<tr><td>Avery 5163 / 8163</td><td>10 per sheet (2 × 4 in): good for totes.</td></tr>
				<tr><td>Avery 5164 / 8164</td><td>6 large labels per sheet (3⅓ × 4 in): readable from a distance.</td></tr>
				<tr><td>Avery L7163</td><td>14 per A4 sheet (99.1 × 38.1 mm).</td></tr>
			</table>
			<h3>Getting sticker sheets to line up</h3>
			<ul>
				<li>In the print dialog choose <b>Actual size / 100%</b> and <b>no margins</b>.</li>
				<li>Print on plain paper first and hold it against a sticker sheet to check.</li>
				<li>Off by a little? Use <b>Nudge mm →</b> and <b>↓</b> on the label page (steps of 0.5 mm).</li>
				<li>Partly used sheet? Set <b>Skip first</b> to the number of stickers already used.</li>
			</ul>
			<h3>Blank labels</h3>
			<p>In the <b>Blank labels</b> card choose <b>How many</b> (10–150) and the <b>Paper</b>, then click <b>Print new blank labels</b>. Each click makes brand-new codes. <b>Reprint unused labels</b> prints codes you made before but haven’t used yet. Set them up by scanning with the app (see <a href="#labels-app">Blank labels</a>).</p>
			<h3>What a label shows</h3>
			<p>The QR code, the box name and place, the code and box number. In moving mode it adds “→ room”. Place labels say <b>PLACE</b>.</p>
			<div class="h-call h-tip"><p>Labels in damp garages and sheds last much longer if you cover them with clear tape, or use weatherproof label sheets.</p></div>
		</section>

		<section class="h-sec" id="report">
			<h2>Contents and insurance report</h2>
			<p class="h-lede"><b>SI Storage → Contents Report</b> (the <b>Report</b> tab): a printable list of what’s in each box, for insurance records, moving day, or finding things without opening every box.</p>
			<ol class="h-steps">
				<li>Choose the <b>Order</b>: by container name or by location.</li>
				<li>Tick the options you want:
					<ul>
						<li><b>Summary table at the top</b></li>
						<li><b>Include photos</b></li>
						<li><b>Include each container’s QR code</b></li>
						<li><b>Add tick boxes</b> (for packing, unpacking or audits)</li>
						<li><b>Insurance details — value, serial numbers and totals</b></li>
						<li><b>Start each container on a new page</b></li>
					</ul>
				</li>
				<li>Tick the boxes to include and click <b>Open printable report</b>, then <b>Print</b>.</li>
			</ol>
			<div class="h-call h-tip"><p>Choose <b>Save as PDF</b> in the print dialog to keep a digital copy, for example to send to your insurer. With insurance details on, each line shows the <b>total</b> value (value each × quantity), with totals per box and overall.</p></div>
			<p>The report doesn’t include barcodes, receipts or extra photos. Keep receipts in the app or in WordPress.</p>
		</section>

		<section class="h-sec" id="csv">
			<h2>Import and export (CSV)</h2>
			<p class="h-lede"><b>SI Storage → Import / Export</b>: move your inventory in and out of Excel, Numbers or Google Sheets.</p>
			<h3>Export</h3>
			<p>Click <b>Download CSV</b> to get every box and item as a spreadsheet, one row per item. To export only some boxes, tick them in All Containers and choose <b>Export to CSV</b> from Bulk actions.</p>
			<p>Exports don’t include photos, collections, private settings, owners, check-outs or moving details. Keep that in mind if you use exports as backups.</p>
			<h3>Import</h3>
			<ol class="h-steps">
				<li>Click <b>Download a sample CSV template</b> to see the format, or start from an export.</li>
				<li>Fill it in: one row per item. Rows with the same <b>Container</b> name go into the same box.</li>
				<li>Save as CSV (in Excel: File → Save As → CSV; in Google Sheets: File → Download → CSV).</li>
				<li>Choose the file, and choose what happens to boxes that already exist:
					<ul>
						<li><b>Merge</b>: update matching items, add new ones, keep everything else. This is the safe choice.</li>
						<li><b>Replace</b>: the file becomes the complete contents list. Items not in the file are <b>removed</b>.</li>
					</ul>
				</li>
				<li>Click <b>Upload and preview</b>. Nothing changes yet. Check the summary and any warnings.</li>
				<li>Click <b>Run import</b>.</li>
			</ol>
			<div class="h-call h-warn"><p>There’s no undo for an import. <b>Export a backup first</b> if you’re updating existing boxes, especially with Replace.</p></div>
			<h3>Columns</h3>
			<table>
				<tr><th>Column</th><th>Meaning</th></tr>
				<tr><td>Container</td><td><b>Required.</b> Box name. An existing box with exactly this name is updated.</td></tr>
				<tr><td>Container Code</td><td>Filled in by Export. Matches boxes even if renamed, and keeps labels working if you move to another site. Leave blank for new boxes.</td></tr>
				<tr><td>Location</td><td>The place, for example <code>Garage › Shelf A</code>. Missing places are created. Only needed on one row per box.</td></tr>
				<tr><td>Container Notes</td><td>Notes for the box. Only needed on one row.</td></tr>
				<tr><td>Status</td><td><code>publish</code>, <code>draft</code>, <code>pending</code> or <code>private</code>. New boxes default to publish.</td></tr>
				<tr><td>Item</td><td>One item per row. Leave blank to create an empty box.</td></tr>
				<tr><td>Qty</td><td>Quantity.</td></tr>
				<tr><td>Item Notes</td><td>Notes for the item.</td></tr>
				<tr><td>Tags</td><td>Comma-separated, for example <code>camping, winter</code>.</td></tr>
				<tr><td>Value Each</td><td>Price per unit, numbers only.</td></tr>
				<tr><td>Serial</td><td>Serial or model number.</td></tr>
				<tr><td>Restock Below</td><td>A whole number.</td></tr>
				<tr><td>Barcode</td><td>UPC/EAN number.</td></tr>
				<tr><td>Box #</td><td>Included in exports for reference. <b>Ignored on import</b>, because box numbers are given automatically.</td></tr>
			</table>
			<ul>
				<li>Column names are flexible: “Quantity”, “Notes”, “Price” and so on all work, and unknown columns are ignored.</li>
				<li>A column named <b>“Number”</b> is read as the quantity.</li>
				<li>Blank cells never erase existing information.</li>
				<li>Comma, semicolon and tab separated files all work. Files can be up to 5 MB.</li>
			</ul>
		</section>

		<section class="h-sec" id="settings">
			<h2>Settings</h2>
			<p class="h-lede"><b>SI Storage → Settings</b> (Administrators only).</p>
			<table>
				<tr><th>Setting</th><th>What it does</th></tr>
				<tr><td>Who can see container contents?</td><td><b>Anyone who scans the QR code</b> (default), <b>Only logged-in users</b>, or <b>Only users who can edit content</b>. Labels link to random, unguessable addresses hidden from search engines, but with “Anyone” whoever holds a label can see its contents.</td></tr>
				<tr><td>URL prefix</td><td>The word in label addresses (default <code>storage</code>). <b>Changing it breaks every label already printed.</b></td></tr>
				<tr><td>Currency symbol</td><td>Used for values and insurance totals (default $).</td></tr>
				<tr><td>Moving mode</td><td>Shows box numbers, destination rooms and the packing checklist. Optional move name.</td></tr>
				<tr><td>Product barcodes</td><td>Look up product names when scanning (on by default). Only the barcode number is sent, to Open Food Facts and UPCitemdb. Barcodes are still saved when this is off.</td></tr>
				<tr><td>AI photo suggestions</td><td>Paste a Claude API key from Anthropic to turn on <span class="ui">Suggest items from photo</span> in the app. Photos are sent to Anthropic for analysis and usage is billed to your API account. Type <code>clear</code> to remove the key. <b>Model</b> can usually be left blank.</td></tr>
			</table>
			<h3>Active share links</h3>
			<p>Lists every share link with what it shows, its note and when it expires. Click <b>Turn off</b> to stop one immediately.</p>
		</section>

		<section class="h-sec" id="public">
			<h2>What people see when they scan</h2>
			<p class="h-lede">Scanning a label with any phone camera opens a simple web page. Nobody needs the app to see it.</p>
			<h3>Box page</h3>
			<p>Box number, name, place, photo, notes and the <b>Contents</b>, with photos, quantities, notes, tags and who has checked-out items. Long lists get a <b>Filter items…</b> box. Values, serials, barcodes and receipts are never shown here.</p>
			<p>Logged-in editors also get <b>Edit in WordPress</b> and <b>Open in app</b> buttons.</p>
			<h3>Place page</h3>
			<p>The place name and path, places inside it, and every box stored there with its items.</p>
			<h3>Blank label page</h3>
			<p>“New label”. Editors get a <b>Set up in app</b> button; everyone else sees “This label hasn’t been set up yet.”</p>
			<h3>Who sees what</h3>
			<table>
				<tr><th>Situation</th><th>Result</th></tr>
				<tr><td>Visibility “Anyone”, normal published box</td><td>Anyone sees the contents.</td></tr>
				<tr><td>Visibility “logged-in” or “editors”, and not logged in</td><td>Asked to log in, then shown the page.</td></tr>
				<tr><td>Private or members-only box</td><td>Owner, members and Administrators only. Others see “This box is private”.</td></tr>
				<tr><td>Draft or pending box</td><td>Editors only. Others see “Label not found”.</td></tr>
				<tr><td>Deleted box, or replaced label</td><td>“Label not found”.</td></tr>
			</table>
		</section>

		<!-- ================================================================= -->
		<div class="h-part">Help</div>

		<section class="h-sec h-faq" id="faq">
			<h2>Troubleshooting</h2>
			<details><summary>Chrome says “This app is already installed”, but there’s no SI Storage app</summary><div>
				<p>Another web app from your website is installed and claims the whole site, so Android counts SI Storage as part of it. Uninstall the other app(s) from Settings → Apps, install SI Storage from Chrome, then reinstall the others. The lasting fix is to set the other app to claim only its own section (its manifest “scope”).</p>
			</div></details>
			<details><summary>I don’t see an Install button or pop-up</summary><div>
				<ul>
					<li>If there’s no address bar, you’re already in the installed app. <span class="ui">Account</span> shows “Installed on this device”.</li>
					<li>Make sure you opened the app in Chrome (Android) or Safari (iPhone), not inside another app such as Facebook or Gmail.</li>
					<li>Check the WordPress Dashboard → Phone app → <b>Install check</b>. Every line needs a ✓.</li>
					<li>Chrome only shows its own pop-up after some use, and never again once dismissed. Use ⋮ → <b>Install app</b> instead.</li>
				</ul>
			</div></details>
			<details><summary>It’s installed but there’s no icon on my Home screen</summary><div>
				<p>Open the app list (swipe up), find SI Storage, press and hold, and drag it to the Home screen. On Samsung you can turn on <b>Add new apps to Home screen</b> in the Home screen settings.</p>
			</div></details>
			<details><summary>The Install check shows ✗</summary><div>
				<ul>
					<li><b>Secure (HTTPS) site</b>: ask your host for a free SSL certificate.</li>
					<li><b>App manifest loads</b> or <b>Offline service worker loads</b>: clear your page cache, then go to Settings → Permalinks and click Save (this refreshes the addresses). Permalinks must not be “Plain”.</li>
					<li><b>Served with the wrong type</b>: a cache or security plugin is changing the file. Exclude <code>/storage-app/</code> from it.</li>
					<li><b>App icons load</b>: re-upload the plugin.</li>
				</ul>
			</div></details>
			<details><summary>The camera won’t start (“Camera unavailable”)</summary><div>
				<ul>
					<li>Your site must use https://.</li>
					<li>If you blocked camera access, allow it: in Chrome tap the icon left of the address → Permissions → Camera. On iPhone go to Settings → Safari → Camera.</li>
					<li>Close other apps using the camera.</li>
					<li>You can always tap <span class="ui">Scan a photo</span> or <span class="ui">Type the code</span>.</li>
				</ul>
			</div></details>
			<details><summary>A label says “Label not found”</summary><div>
				<p>The box was deleted (restore it from Trash), it’s a draft (publish it), its code was replaced (print the new label), or the <b>URL prefix</b> setting was changed after printing (change it back). Switching permalinks back to “Plain” also breaks labels printed with short addresses.</p>
			</div></details>
			<details><summary>A Contributor’s labels don’t work for other people</summary><div>
				<p>Boxes created by Contributors stay <b>Pending</b> until an Editor or Administrator publishes them. Publish them in All Containers.</p>
			</div></details>
			<details><summary>I can’t find a box or item I know exists</summary><div>
				<ul>
					<li>Tap <span class="ui">All</span> and <span class="ui">Everything</span> on the Boxes tab. Filters hide things.</li>
					<li>It may be private or in a members-only collection you’re not in.</li>
					<li>Search barcodes by scanning, not typing.</li>
					<li>Tap <span class="ui">Account</span> → <span class="ui">Sync now</span> to get the latest changes.</li>
				</ul>
			</div></details>
			<details><summary>The app shows an old version or “still getting the old one”</summary><div>
				<p>Clear your site’s page cache (caching plugin or host control panel), close the app completely, and reopen it. The version number is at the bottom of Account.</p>
			</div></details>
			<details><summary>Everything in the app looks tiny</summary><div>
				<p>The phone is showing the “desktop site”. The app fixes this automatically. If needed, turn off <b>Desktop site</b> in Chrome’s ⋮ menu, or use Account → <span class="ui">Appearance</span> → <b>Text size</b>.</p>
			</div></details>
			<details><summary>The microphone button is missing or voice doesn’t work</summary><div>
				<p>Voice works in Chrome on Android and Safari on iPhone. If you blocked the microphone, allow it in the browser’s site settings.</p>
			</div></details>
			<details><summary>“Suggest items from photo” is missing or gives an error</summary><div>
				<p>An administrator must add a Claude API key in Settings. Errors about a <b>rejected key</b> mean the key is wrong or expired. “Busy” means try again in a minute. If the AI can’t describe a photo, add the items by hand.</p>
			</div></details>
			<details><summary>A barcode scan doesn’t fill in the product name</summary><div>
				<p>Not every product is in the free databases. Type the name once. After that, scanning that barcode finds your item. Lookups also need a connection, and the setting must be on.</p>
			</div></details>
			<details><summary>Sticker labels print in the wrong place</summary><div>
				<p>Print at <b>Actual size / 100%</b> with no margins, then fine-tune with <b>Nudge mm</b> on the label page. Test on plain paper first.</p>
			</div></details>
			<details><summary>My CSV import didn’t work</summary><div>
				<ul>
					<li>The first row must be a header row with a <b>Container</b> column. Download the template to compare.</li>
					<li>Save as CSV, not .xlsx.</li>
					<li>The preview lists rows it skipped and why.</li>
				</ul>
			</div></details>
			<details><summary>Changes I made offline disappeared</summary><div>
				<p>If the box was deleted, or your access changed, before your phone synced, those changes couldn’t be saved. Sync soon after working offline. Account shows how many changes are waiting.</p>
			</div></details>
		</section>

		<section class="h-sec" id="tips">
			<h2>Tips and good habits</h2>
			<ul>
				<li><b>Name boxes by what’s inside</b> (“Winter clothes – kids”), not by colour. Use the photo for looks.</li>
				<li><b>Label two sides</b> of big boxes, so you can scan them however they’re stacked.</li>
				<li><b>Label shelves too.</b> A place label shows every box on that shelf at once.</li>
				<li><b>Use tags across boxes</b>: <code>#christmas</code>, <code>#camping</code>, <code>#tax-2025</code>.</li>
				<li><b>Set “Restock below”</b> on consumables like batteries, bulbs and filters, and Insights becomes your shopping list.</li>
				<li><b>Photograph valuables and receipts</b>, add values and serials, and keep an insurance report PDF somewhere safe off-site.</li>
				<li><b>Check things out</b> when you lend them, so you know who has them.</li>
				<li><b>Print a few blank labels</b> to keep handy for new boxes and damaged labels.</li>
				<li><b>Export a CSV now and then</b> as a simple extra backup.</li>
			</ul>
		</section>

		<section class="h-sec" id="backup">
			<h2>Backups, deactivating and uninstalling</h2>
			<ul>
				<li><b>Backups</b>: your normal WordPress backup (database plus uploads) includes everything. A CSV export is a handy extra, but it doesn’t include photos, collections, privacy, owners or check-outs.</li>
				<li><b>Deactivating</b> the plugin keeps all data, but labels, place pages, share links and the app stop working until you activate it again.</li>
				<li><b>Deleting</b> the plugin removes its settings, share links, unused blank-label codes and the activity history. Your boxes, items, photos, places and collections are <b>kept</b>. To remove those too, delete them from All Containers, Places and Collections first.</li>
				<li>After reinstalling, labels keep working as long as the <b>URL prefix</b> is the same (default <code>storage</code>).</li>
			</ul>
		</section>

		<section class="h-sec" id="glossary">
			<h2>Glossary</h2>
			<table>
				<tr><th>Word</th><th>Meaning</th></tr>
				<tr><td>Box / Container</td><td>The same thing. The app says box, WordPress says container.</td></tr>
				<tr><td>Place / Location</td><td>The same thing. Where a box is kept. Places can be inside places.</td></tr>
				<tr><td>Label code</td><td>The 10 characters under a QR code, for typing in when a label won’t scan.</td></tr>
				<tr><td>Box number</td><td>#1, #2… given automatically, never reused.</td></tr>
				<tr><td>Blank label</td><td>A QR label printed before it belongs to a box. Scan it to set it up.</td></tr>
				<tr><td>Collection</td><td>A group of boxes. It can be members-only.</td></tr>
				<tr><td>Private box</td><td>Visible only to its owner and Administrators.</td></tr>
				<tr><td>Owner</td><td>The person a box belongs to (its WordPress author).</td></tr>
				<tr><td>Share link</td><td>A read-only link that expires, for people without a login.</td></tr>
				<tr><td>Restock below</td><td>The quantity below which an item counts as running low.</td></tr>
				<tr><td>Check out</td><td>Recording that someone has taken an item.</td></tr>
				<tr><td>Moving mode</td><td>Extra features for a move: destination rooms and packed/loaded/unloaded tracking.</td></tr>
				<tr><td>Sync</td><td>Sending changes made on your phone to the site, and getting everyone else’s.</td></tr>
				<tr><td>Install (web app)</td><td>Adding the app to your phone so it has its own icon and works offline.</td></tr>
			</table>
		</section>

		<p class="h-foot">SI Storage <?php echo esc_html( QRSI_VERSION ); ?> · Help &amp; user guide</p>
	</main>
</div>
<script>
(function () {
	var input = document.getElementById('h-search');
	var empty = document.getElementById('h-empty');
	var secs = Array.prototype.slice.call(document.querySelectorAll('.qrsi-help .h-sec'));
	var parts = Array.prototype.slice.call(document.querySelectorAll('.qrsi-help .h-part'));
	var side = document.getElementById('h-side');
	var btn = document.getElementById('h-toc-btn');
	var texts = secs.map(function (s) { return s.textContent.toLowerCase(); });
	if (btn) {
		btn.addEventListener('click', function () {
			var open = side.classList.toggle('is-open');
			btn.setAttribute('aria-expanded', String(open));
		});
		document.getElementById('h-toc').addEventListener('click', function (e) {
			if (e.target.closest('a')) { side.classList.remove('is-open'); btn.setAttribute('aria-expanded', 'false'); }
		});
	}
	input.addEventListener('input', function () {
		var words = input.value.toLowerCase().trim().split(/\s+/).filter(Boolean);
		var shown = 0;
		secs.forEach(function (s, i) {
			var hit = !words.length || words.every(function (w) { return texts[i].indexOf(w) >= 0; });
			s.classList.toggle('h-hide', !hit);
			if (hit) { shown++; }
			if (s.classList.contains('h-faq')) {
				s.querySelectorAll('details').forEach(function (d) {
					var dh = !words.length || words.every(function (w) { return d.textContent.toLowerCase().indexOf(w) >= 0; });
					d.classList.toggle('h-hide', !dh);
					d.open = !!words.length && dh;
				});
			}
		});
		parts.forEach(function (p) {
			var n = p.nextElementSibling, any = false;
			while (n && !n.classList.contains('h-part')) { if (n.classList.contains('h-sec') && !n.classList.contains('h-hide')) { any = true; } n = n.nextElementSibling; }
			p.classList.toggle('h-hide', !any);
		});
		var hero = document.querySelector('.qrsi-help .h-hero');
		if (hero) { hero.classList.toggle('h-hide', !!words.length); }
		empty.style.display = shown ? 'none' : 'block';
	});
})();
</script>
