# Putting SI Storage in the App Store and Google Play

The SI Storage phone app already installs from your website onto any iPhone or Android phone
("Add to Home Screen" / "Install app"). Most people never need a store listing.

You might still want one if you'd like people to find the app by searching the stores, or if you're
rolling it out to a team that expects store apps. This guide explains what's involved.

---

## What you need

| | Google Play | Apple App Store |
|---|---|---|
| Developer account | Google Play Console, one-time US$25 | Apple Developer Program, US$99 per year |
| Computer | Windows, Mac or Linux | **A Mac** (Xcode only runs on macOS) |
| Review time | Usually hours to a few days | Usually 1–3 days |
| Your site | Must use HTTPS | Must use HTTPS |

---

## Android (Google Play) — the easy one

Google supports web apps in the Play Store directly through **Trusted Web Activity (TWA)**.
Your store app simply opens your SI Storage app full-screen, with no browser bar.

1. Go to **https://www.pwabuilder.com** (a free Microsoft tool).
2. Enter your app address: `https://YOUR-SITE/storage-app/`
3. Choose **Package for stores → Android**. Keep the defaults and download the package.
   It contains an `.aab` file (what you upload) and an `assetlinks.json` file.
4. Upload `assetlinks.json` to your site so it's reachable at
   `https://YOUR-SITE/.well-known/assetlinks.json`
   (your host's file manager or SFTP works; some hosts need a small rewrite rule for `.well-known`).
   This proves you own the site and removes the browser bar.
5. In **Google Play Console**: create an app → upload the `.aab` → add screenshots, a description
   and a privacy policy link → submit for review.

Updates: the store app always shows the current version of your site, so plugin updates reach
store users automatically. You only rebuild the package if you change the app's name or icon.

---

## iPhone (Apple App Store) — possible, with caveats

Apple doesn't support web apps in the store directly. You need a small native "wrapper" app.

1. On **https://www.pwabuilder.com**, enter your app address and choose **Package for stores → iOS**.
   This downloads an Xcode project that wraps your app.
2. Open it in **Xcode** on a Mac, set your Apple Developer team, and run it on your iPhone to test.
3. Use **Product → Archive**, then upload to **App Store Connect** and submit for review.

**Be aware:** Apple's review guideline 4.2 ("Minimum Functionality") rejects apps that are "just a
website in a box." SI Storage has a real app experience (camera scanning, offline use, installable
icon), which helps, but approval isn't guaranteed. If Apple rejects it, iPhone users can keep using
**Add to Home Screen**, which works just as well day to day.

Camera access: the wrapper must declare why it uses the camera. In Xcode, add
`NSCameraUsageDescription` to `Info.plist` with text like *"Scan QR labels on your storage boxes."*
Do the same with `NSMicrophoneUsageDescription` for voice input and `NSPhotoLibraryUsageDescription` for photos.

---

## Checklist before submitting to either store

- [ ] Site uses HTTPS and the app opens at `/storage-app/`
- [ ] A **privacy policy** page on your site (both stores require one). Mention that photos and item
      lists are stored on your own WordPress site, and — if you turned on AI suggestions — that photos
      are sent to Anthropic for analysis when you use that feature.
- [ ] Screenshots: phone-sized images of the Boxes list, a box, the scanner and Insights
- [ ] A test account for the reviewers (a WordPress user with the Author role), entered in the
      review notes, because the app requires logging in
- [ ] App name and icon (SI Storage's icons are in `assets/app/icons/` — the 512×512 one works for listings)
