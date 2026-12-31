=== SI Storage ===
Tags: qr code, inventory, storage, moving, organization
Requires at least: 5.8
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.7.2
License: GPLv3 or later

Label your storage containers with QR codes, scan them to see what's inside, and manage everything from an installable phone app.

== Description ==

= Phone app =

SI Storage includes an installable phone app (a Progressive Web App) served from your own site at /storage-app/. No app store needed.

* Open SI Storage → Dashboard and scan the "Phone app" QR code with your phone, or visit yoursite.com/storage-app/.
* Log in with your WordPress account (Contributor role or higher).
* iPhone: tap Share → Add to Home Screen. Android: tap Install app.

In the app you can scan labels with the camera, search every item across all containers, add and edit items, adjust quantities with +/−, take item photos, move items between containers, create containers and print their labels. It keeps working offline (read-only) with your last synced copy.

Requirements: the camera and app installation only work on HTTPS sites. Pretty permalinks (anything except "Plain") are recommended.

= What's in 1.4 =

* Blank labels: print a sheet of labels before you have boxes (SI Storage → Labels → Blank labels). Scan one with the app to create a box with it — or to replace a lost or damaged label on an existing box.
* Product barcodes: in a box, tap the barcode button and scan an item's packaging. The name is looked up (Open Food Facts / UPCitemdb, can be turned off in Settings) and the barcode is saved, so scanning it later from the Scan tab finds which box it's in. Works on iPhone and Android.
* More photos per item: add up to 12 extra photos, choose which is the main one, and view them full size.
* Select several boxes in the app to move them to a place, change their collection or privacy, print their labels, hand them to someone else, mark them packed, or delete them.
* Collections: group boxes (e.g. "Mum's things", "Workshop") and optionally limit who can see them. Private boxes are visible only to their owner and administrators — including on the scan page, in search, reports, exports and share links.

= What's in 1.3 =

* Places: nested locations (Garage › Shelf A › Top). Every place gets its own QR label that lists everything stored there. Manage them under SI Storage → Places or in the app's Places tab. Existing locations were moved into places automatically.
* Offline editing: add items, change quantities, check things out with no signal. Changes sync when you're back online, and edits from several phones merge instead of overwriting each other.
* Check-out / check-in: record who took an item, when, and why. See everything that's out in Insights or on the Dashboard.
* Tags: tag items ("camping", "winter") and search with #tag.
* Insurance details: value, serial number and a receipt photo per item. The contents report can show values and totals.
* Restock alerts: set "Restock below" on things like batteries; they appear under Insights → Needs restocking.
* Duplicate finder: spots the same thing stored in more than one box, and warns you when you add one.
* Activity history: who added, removed, moved or checked out what, and when — per box and overall.
* Photo-first adding: photograph an open box and type what you see. With an optional Claude API key (Settings), the app can suggest the items for you.
* Voice input: tap the microphone and say "three extension cords and a hammer".
* Moving mode: box numbers on every label, destination rooms, and a packed → loaded → unloaded checklist.
* Sticker sheets: print labels directly onto Avery 5160, 5163, 5164 or L7163 sheets, start partway through a used sheet, and nudge alignment.
* Share links: read-only links that expire (1, 7 or 30 days) for a box, a place or everything.
* App stores: see APP-STORE-GUIDE.md.

= Getting started =

1. Go to SI Storage → Add Container. Give it a name and location, and list what's inside (with optional quantity, notes and a photo for each item).
2. Publish. A QR code appears in the "QR Code Label" box.
3. Click "Print label" (or "Download PNG") and stick it on the container.
4. Scan it with any phone camera to see the container's contents.

Features

* Unlimited containers and items; drag to reorder items, Enter to add a new row.
* Photos for the container and for each item.
* Each QR code links to a random, unguessable address (e.g. /storage/k7m2pq9xra) — not the container's name — so you can rename containers without reprinting.
* Bulk label printing: select containers in the list and choose "Print QR labels", or use SI Storage → Print Labels. Small, medium and large sizes.
* "Replace QR code" invalidates a lost or leaked label.
* Privacy setting: anyone with the label, logged-in users only, or editors only. Pages are noindexed.
* [qr_storage_search] shortcode: a search box that tells you which container holds an item.
* QR codes are generated on your own site — no external services.
* Mobile-friendly scan page with dark mode and an item filter for big containers.
* CSV import and export (SI Storage → Import / Export). One row per item; works with Excel, Numbers and Google Sheets. Imports show a preview before anything changes, and can merge into or replace existing contents. Exported files include each container's code, so you can re-import edits or move to a new site without reprinting labels.
* Printable contents report (SI Storage → Contents Report, or the "Print contents report" bulk action): container-by-container item lists with optional summary table, photos, QR codes, tick boxes for packing/audits, and one-container-per-page. Use "Save as PDF" to keep a copy.
* Theme override: copy templates/container.php to your-theme/qr-storage-inventory/container.php.

== Installation ==

Upload the qr-storage-inventory folder to /wp-content/plugins/ (or upload the zip under Plugins → Add New → Upload Plugin) and activate it.

== Changelog ==

= 1.7.2 =
* Fixed: the phone app didn't work offline. The Workbox files it needs were missing from the plugin since 1.6.0, so phones couldn't save their offline copy.
* Fixed: another editor could still open or change a private box from the WordPress edit screen or a CSV import, and could see its share links in the app. Private boxes and members-only collections now apply there too.

= 1.7.1 =
* New app icon in the studio tools family: SI Storage now leads with an orange strip and has an orange glow behind its QR corner, so it is easy to tell apart from the other studio apps.
* The phone app takes the studio tools' shared motion in the standard look: buttons lift and press in, the main buttons glow, the current tab lights up in orange, and messages rise in. It all stops when the phone asks for less motion. The Teal theme is unchanged.

= 1.7.0 =
* New look shared with the other studio tools (Recital Show Player): dark by default, indigo for actions, Inter text with wide Archivo titles, and a new app icon (the Show Player's tile and spike-tape strips with a QR corner).
* The old teal colours are still in the app under Appearance > Teal, and Light and Automatic are still there.
* The container pages, help and admin screens use the same colours and icon.

= 1.6.0 =
* New: Scan a photo. The phone app's scanner can now read a QR label or product barcode from a photo, for labels the camera can't reach, when camera access is blocked, or when someone sends you a picture of a label.
* Improved: printed labels and the contents report now get their QR codes from the server (php-qrcode), so they print the same with or without JavaScript and big label sheets open faster. If the server can't make them, the page draws them as before.
* Improved: the phone app's offline support now uses Workbox. On a weak signal the app opens its saved copy after 5 seconds instead of waiting on a blank screen, opening the app online starts faster, the Help guide works offline, and saved photos are capped (800 by default) so they can't fill the phone.
* Fixed: opening the Help guide from the app could make the offline copy of the app show the Help page instead.

= 1.5.3 =
* New: Appearance settings in the phone app (Account → Appearance). Choose a color theme (Teal, Ocean, Plum, Forest, Ember or Graphite), Automatic, Light or Dark, Comfortable or Compact spacing, and boxes as a List or a Grid of cards. Text size moved here too. Choices are saved on each device.

= 1.5.2 =
* New: SI Storage → Search in WordPress, matching the phone app. One search finds items, boxes and places as you type, with tabs and counts, best matches first, recent searches and tags, and links to edit, view, print or open in the app. Press / to search. Wide screens also get a quick search box in the top bar.

= 1.5.1 =
* New: a search screen in the phone app. One search finds items, boxes and places, with tabs to narrow results, best matches first, recent searches, tag shortcuts and voice search. Also finds barcodes, serial numbers and label codes, and works offline. Open it from the magnifier on Boxes, Places or Insights, or long-press the app icon.

= 1.5.0 =
* New look for the phone app: large titles, a cleaner Home screen with a summary line, box numbers shown as label stickers, one row of filters, grouped Account settings, refined sheets, forms, buttons and tab bar, and a matching dark mode.
* The app now uses the Archivo typeface, bundled with the plugin so it works offline.

= 1.4.9 =
* New: Help & user guide, a complete step-by-step guide to every feature. Find it under SI Storage → Help in WordPress, or Account → Help & user guide in the phone app.

= 1.4.8 =
* Fix: the app's offline helper (service worker) now loads on hosts that block addresses ending in .js.
* Fix: the app manifest is no longer cached by the host for a day, and loads from a new address so phones pick up the current one.

= 1.4.7 =
* Fix: Chrome on Android said "This app is already installed" because of a leftover record from an earlier install. The app now has a new identity, so Chrome offers a fresh install.

= 1.4.6 =
* Fix: the app now asks Chrome whether SI Storage is really installed, and shows Install whenever Chrome says it isn't (or offers its install pop-up). The Home-screen help also has an "Install SI Storage" button.

= 1.4.5 =
* Fix: if another web app from the same site is installed on the phone, SI Storage no longer thinks it is installed when it opens inside that app's window. It now shows Install, with an "Open in Chrome" button to install it as its own app.

= 1.4.4 =
* New: Account → "Installed on this device" now opens steps for putting the SI Storage icon on the Home screen when the phone didn't add one.

= 1.4.3 =
* Fix: on phones showing the "desktop site", the app now scales itself back to normal phone size instead of looking tiny.
* New: Text size setting (Account → Text size): Normal, Large or Larger.

= 1.4.2 =
* Fix: page caches (WP Super Cache, W3 Total Cache, WP Rocket, LiteSpeed, CDNs) can no longer serve an old copy of the phone app.
* New: the app notices when the site has a newer version and reloads itself once.
* New: Account shows "Installed on this device" when you are using the installed app.

= 1.4.1 =
* Fix: the "install the app" option now shows on every screen (including after scanning a label) and on computers, with a permanent Install button in the header until the app is installed.

= 1.4.0 =
* New: blank labels you assign by scanning; relabel a box with a blank label.
* New: product barcode scanning with name lookup, and find-by-barcode.
* New: multiple photos per item with a full-screen viewer.
* New: multi-select bulk actions in the app.
* New: collections with members, private boxes, and box owners (hand a box to someone else).
* New: Barcode column in CSV import/export.

= 1.3.1 =
* Fix: Android now shows Chrome's own "Install app" pop-up (the app was suppressing it).
* Fix: the app page, manifest and service worker were sent with a "not found" status, which stopped offline mode from installing.
* New: Android install instructions appear right away; a dismissed install banner returns after two weeks.
* New: Install check on the Dashboard's Phone app card.

= 1.3.0 =
* New: places (nested locations) with their own QR labels and public pages.
* New: offline editing with background sync; item changes from several devices merge.
* New: check-out / check-in, tags, value, serial number, receipt photo, restock levels.
* New: Insights (checked out, restock, duplicates, tags, activity) in the app and on the Dashboard.
* New: activity history.
* New: photo-first adding with optional AI suggestions (Claude API key in Settings).
* New: voice input in the app.
* New: moving mode with box numbers, destination rooms and progress.
* New: Avery sticker-sheet layouts and place labels.
* New: expiring read-only share links.
* New: CSV columns for tags, value, serial, restock level and box number; report insurance totals.

= 1.2.0 =
* New: installable phone app with camera QR scanner, search, item editing, photos, moving items, offline viewing.
* New: SI Storage dashboard with stats, recent activity and phone-app setup.
* New: branded admin navigation and redesigned editor, labels and scan page.
* New: labels show a short code you can type in if a label is damaged.
* New: edits from two devices at once can no longer silently overwrite each other.

= 1.1.0 =
* New: CSV import with preview, merge/replace modes and a downloadable template.
* New: CSV export of all or selected containers.
* New: printable contents report.

= 1.0.0 =
* First release.

== Credits ==

QR encoding by qrcode-generator, Copyright (c) 2009 Kazuhiko Arase, MIT license.
QR scanning by jsQR, Copyright Cosmo Wolfe, Apache License 2.0 (see assets/vendor/jsQR-LICENSE.txt).
Product barcode scanning by ZXing for JS (@zxing/library), MIT license (see assets/vendor/zxing-LICENSE.txt).
Server-side QR codes by php-qrcode 5.0.5, Copyright (c) Smiley, MIT license, with php-settings-container 2.1.6, MIT license (see lib/).
Offline support by Workbox 7.4.1, Copyright Google LLC, MIT license (see assets/vendor/workbox/LICENSE.txt).
Product names from Open Food Facts (openfoodfacts.org, ODbL) and UPCitemdb.
