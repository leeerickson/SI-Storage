# SI Storage

A WordPress plugin for keeping track of what's in your storage boxes. Every box gets a QR code label; scanning it shows what's inside. It comes with an installable phone app for scanning, searching and updating boxes, even offline.

## Features

- **Boxes and items**: names, quantities, notes, tags, photos, values, serial numbers, receipts, barcodes and restock levels.
- **QR labels**: plain paper or Avery sheets, blank labels you set up by scanning, and labels for places (rooms, shelves, cupboards).
- **Phone app** (installable web app at `/storage-app/`): scan labels and product barcodes, add items by typing, voice or photo (with optional AI suggestions), check items out, search everything, work offline, moving mode, share read-only links, and choose a color theme and layout.
- **WordPress screens**: dashboard, search, label printing, contents and insurance report, CSV import and export, settings, and a built-in help and user guide.
- **Privacy**: private boxes, members-only collections, and a site-wide setting for who can see box contents.

## Install

1. Download `si-storage-<version>.zip` from the [latest release](https://github.com/leeerickson/SI-Storage/releases/latest). (Not **Code → Download ZIP**: its folder has the wrong name for WordPress.)
2. In WordPress go to **Plugins → Add New → Upload Plugin**, choose the ZIP and activate it.
3. Open **SI Storage** in the WordPress menu. The full guide is under **SI Storage → Help**.

Requirements: WordPress with pretty permalinks (anything but "Plain") and an HTTPS site, so phones allow the camera and app installation.

## Folders

| Folder | What's in it |
|---|---|
| `qr-storage-inventory.php` | Plugin bootstrap and version |
| `includes/` | PHP classes: boxes, items, places, collections, REST API, admin screens, search, phone app, help |
| `templates/` | Public label pages, printable labels and reports, the app shell, the help guide |
| `assets/app/` | The phone app (JavaScript, CSS, service worker, icons, bundled Archivo, Inter and JetBrains Mono fonts) |
| `assets/js/`, `assets/css/` | WordPress screen scripts and styles |
| `assets/vendor/` | QR code generator, QR reader, barcode reader and Workbox (offline) libraries |
| `lib/` | php-qrcode, for QR codes made on the server (printed labels and reports) |

See `readme.txt` for the WordPress plugin readme and full changelog, and `APP-STORE-GUIDE.md` for putting the phone app in app stores.
