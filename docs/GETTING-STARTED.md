# Getting started

## Requirements

- A WordPress 6.2 or newer website, PHP 7.4 or newer (a supported PHP version is recommended).
- Administrator access and a theme with standard WordPress head and footer hooks.
- A Google AdSense account if using Google recovery or managed AdSense placements.

## Install or update

1. Back up your website, including its database. Test on a staging site first.
2. Download the `Simple-AdGuard-v1.1.1-Release.zip` asset from the repository's Releases page once published. Do not upload the GitHub source archive directly to WordPress.
3. In WordPress, open **Plugins → Add New Plugin → Upload Plugin**.
4. Upload the release ZIP and select **Install Now**. Activate the plugin. If updating, choose **Replace current with uploaded**.
5. Open **Settings → Simple AdGuard**.

## Quick setup for existing AdSense Auto Ads

1. Enable the plugin.
2. Choose one recovery method:
   - **Google recovery (recommended):** In AdSense, open Privacy & messaging → Ad blocking recovery → Tagging. Copy the official recovery code and optional error-protection code. Paste them into the plugin's Google code field and publish your message in AdSense. Do not insert the same tag elsewhere.
   - **Local recovery popup:** Displays a dismissible centered dialog when blocking signals are detected. It does not require a Google tag.
3. Optional: enter your own donation URL. Local notices may include the donation link. The normal footer support note is a fallback.
4. Keep aggregate analytics off until your privacy and consent requirements have been reviewed.
5. Leave **managed shortcode ads** disabled for existing Auto Ads. No managed publisher ID setup is necessary.
6. Save and clear WordPress, CDN and browser caches.

## Test

- Open the site in a logged-out window. Test with and without your browser's ad blocker.
- Google recovery mode uses Google's message; the local popup is intentionally not shown simultaneously.
- Test on desktop and mobile. The local popup can be dismissed using its button or Escape.
- Confirm that normal visitors can access the site and there is no duplicate recovery tag.
- Never click your own live ads.

An extension may block ads, detection, or the recovery notice itself. This plugin does not bypass blockers, prevent actual ad clicks or control Google Confirmed Click. For optional manual placements, consent integration, data retention and multisite, read [README.md](../README.md). See [TESTING.md](../TESTING.md) for verification status.
