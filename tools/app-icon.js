// Makes the phone app icons in assets/app/icons from the studio icon family in tools/studio-icons.js
// (orange lead strip, QR corner). Needs Node and Playwright; not part of the plugin zip.   node tools/app-icon.js
const fs = require('fs'), os = require('os'), path = require('path');
const { build } = require('./studio-icons.js');
(async () => {
  const tmp = fs.mkdtempSync(path.join(os.tmpdir(), 'si-icon-')), dest = path.join(__dirname, '..', 'assets', 'app', 'icons');
  await build('storage', tmp);
  for (const [from, to] of [['icon-maskable-192.png', 'apple-touch-icon.png'], ['icon-192.png', 'icon-192.png'], ['icon-512.png', 'icon-512.png'], ['icon-maskable-512.png', 'maskable-512.png']])
    fs.copyFileSync(path.join(tmp, from), path.join(dest, to));
  fs.rmSync(tmp, { recursive: true, force: true });
  console.log('wrote assets/app/icons');
})();
