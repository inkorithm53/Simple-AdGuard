# Simple AdGuard v1.1.1

![Version](https://img.shields.io/badge/version-1.1.1-2859a6)
![WordPress](https://img.shields.io/badge/WordPress-6.2%2B-21759b)
![PHP](https://img.shields.io/badge/PHP-7.4%2B-777bb4)
![License](https://img.shields.io/badge/license-GPL--2.0--or--later-blue)

Simple AdGuard is a free, open-source WordPress plugin for publishers who want to address the impact of ad blockers without forcibly bypassing browser extensions or interfering with live ad clicks. It supports official Google AdSense recovery tag insertion, a dismissible local recovery popup, optional donations, aggregate reporting and advisory guardrails for manual display-ad placements.

[Download the installable ZIP from Releases](https://github.com/inkorithm53/Simple-AdGuard/releases) | [Beginner's setup guide](docs/GETTING-STARTED.md) | [Buy Me a Coffee](https://buymeacoffee.com/inkorithm53)

> The plugin cannot guarantee recovery of blocked ads or prevent invalid traffic. Test on staging before production deployment.

**Developer:** Sourabh Singh  
**License:** GPL-2.0-or-later  
**Requirements:** WordPress 6.2+, PHP 7.4+ (prefer a currently supported PHP version), WordPress database, a theme that calls wp_head and wp_footer, same-origin WordPress front end and AJAX endpoint. No runtime package dependencies. No Google API key. Tested status is in TESTING.md.

## Features

- Google AdSense recovery tag integration or a centered, dismissible local recovery popup.
- Optional donation link and server-rendered support fallback.
- Aggregate reporting, CSV export, and settings import/export.
- Advisory traffic signals, placement audit, and optional managed manual-ad shortcodes.
- Lightweight PHP, vanilla JavaScript and CSS, with no runtime dependencies.

[Getting started](docs/GETTING-STARTED.md) | [Changelog](CHANGELOG.md) | [Testing status](TESTING.md) | [Contributing](CONTRIBUTING.md) | [Security](SECURITY.md)

## What makes it different?

- Two recovery options: use the official Google recovery tag or the plugin's independent, dismissible local popup.
- Minimal initial setup: five main fields, with more specialized options collapsed under Advanced.
- Optional analytics and donation links, rather than mandatory external tracking or access restrictions.
- Supports existing Auto Ads without trying to intercept them; managed shortcodes are optional and separate.
- A lightweight implementation using PHP, vanilla JavaScript and CSS without runtime package dependencies.

## Technology

| Technology | Purpose |
| --- | --- |
| PHP and WordPress APIs | Settings, database tables, permissions, AJAX, activation and multisite lifecycle |
| Vanilla JavaScript | Local recovery detection, popup, consent signal handling and advisory checks |
| CSS | Responsive dialog, support notice and reserved placement space |
| WordPress database | Optional aggregated event counts and plugin settings |
| Python | Reproducible release ZIP packaging |
| Node.js and Playwright | Development test fixtures (no live ad requests) |

## Install

1. Back up the site and database and use staging first.
2. From WordPress, open Plugins → Add New Plugin → Upload Plugin. Upload the installable release asset (not the GitHub source archive), install and activate.
3. Open Settings → Simple AdGuard. All monetization-changing features, analytics and tab-local risk tracking are initially off; the administrator audit is enabled.
4. Choose either Google recovery or a local prompt. Enable optional analytics only after reviewing consent/privacy needs. Clear page and CDN caches after changes.
5. Test normal browsing, a real ad blocker, mobile layouts, logged-in administrators and caching. Never click your own ads.

### Recommended setup for existing Auto Ads

Leave managed shortcode ads disabled. Sign in to Google AdSense → Privacy & messaging → Ad blocking recovery → Tagging. Copy the official tag into the plugin's Google tag field, optionally including the Google error-protection snippet. Enable output and publish your ad blocking recovery message in AdSense. If Site Kit, a header-code plugin or your theme already inserts that recovery tag, do not insert it twice. You can use local recovery mode instead of official output, but never enable both independently.

Google tag code runs as pasted by an administrator with the unfiltered_html capability; it is deliberately not rewritten or imported. The Google message, languages, alternative choice configuration and consent settings remain controlled in Google. The plugin only inserts the tag. It does not use the Funding Choices API to manage Google messaging.

Google docs:
- https://support.google.com/adsense/answer/11575177
- https://support.google.com/adsense/answer/11576085
- https://support.google.com/adsense/answer/16737
- https://support.google.com/adsense/answer/1348754

### Quick setup (v1.1.1)

There are five essential fields: Enable, Recovery method (Google, local recovery popup, off), Google tag and optional error protection code, donation URL, and optional analytics. All other settings are under Advanced. If Google recovery is already configured, your saved tag remains intact and no new tag is needed. If you already inserted Google's tag elsewhere, use only one insertion method. When choosing Google recovery in this plugin, paste the two official snippets in the same field and publish your message in AdSense. If the tag field is blank, the plugin switches to local notice and shows an admin warning.

For existing Auto Ads use Google recovery and keep managed shortcode ads off. The plugin does not need the publisher ID to recover ads. Do not enable analytics without appropriate privacy and consent arrangements.

### Recovery and detection

Local recovery opens a centered, dismissible native dialog for detected signals, independent of the AJAX endpoint. Escape and the Dismiss button close it. If the dialog is hidden by a style or extension, it closes rather than trapping the visitor. Unsupported browsers receive an inline notice near the top of content. No page is permanently locked and the popup can appear again on subsequent page loads. Official Google recovery mode still uses the Google-controlled message instead of the local popup. Three cosmetic test elements are compared with a control; two hidden elements (or one hidden element plus an observed existing Google loader error) indicate likely blocking. One hidden element or an observed script error alone is inconclusive. An inconclusive check with a positive signal may show neutral guidance; no content is locked. Existing script failures are observed using an early error listener; no extra advertising requests or external probes are generated. Network failures may also be caused by connectivity, CSP, consent or browser settings. Some errors occur before observation or are undetectable.

When recovery is on, a small, normal server-rendered footer support note is displayed to visitors, with an optional donation link, even if JavaScript is unavailable. It does not claim the visitor is blocking ads and is visible regardless of detection. The note itself can still be hidden by extensions or themes. In official Google mode the local dynamic notice is disabled, and Google's own recovery/error protection code handles messages. Neither mode bypasses ad blockers. No payment verification or access entitlement.

Upgrading v1.0.0 preserves existing settings, analytics, managed shortcodes and Google tag. Legacy local restriction is treated as a dismissible local notice by design, preventing false-positive lockouts. Existing managed settings remain intact; turn them off if using Auto Ads only. Clear caches.

### Optional managed display ads

Existing Auto Ads and third-party ads are **not managed or suppressed**. Create a responsive manual display unit in AdSense and use its numeric slot ID. Enable managed placements and enter the publisher ID.

```text
[simple_adguard_ad slot="1234567890" height="280" mobile_height="250" format="auto"]
```

Each existing shortcode instance reserves space; height and mobile_height are minimums, not fixed ad sizes. Supported formats: auto, rectangle, horizontal, vertical. Replace existing manual placement rather than stacking ads. No slot retries, auto-refresh, ad-click listeners, click interception, iframe access, or cloaking. The standard loader is inserted only when needed, with one queue request per eligible shortcode instance. An existing loader is reused if there is at most one and the client matches when specified. Blank space remains if a placement is withheld or unfilled, to limit layout shift. Responsive ad growth can still shift layout, so choose appropriate minimum heights and measure CLS.

#### Consent integration

Managed units wait for an explicit signal by default. Integrate with your existing CMP (consent management platform), including any Google-certified CMP requirements. In the CMP callback, only after it determines ad loading is permitted, run:
```js
window.SimpleAdGuardConsentGranted = true;
if (window.SimpleAdGuard) window.SimpleAdGuard.grantConsent();
```
On revocation:
```js
window.SimpleAdGuardConsentGranted = false;
if (window.SimpleAdGuard) window.SimpleAdGuard.revokeConsent();
```
Revocation stops future requests by this plugin on that page, but cannot undo previously loaded ads or manage Google consent itself. Set the consent signal for every navigation. Do not use the off switch unless your separate consent setup already lawfully controls loading. Automatic CMP detection, IAB TCF integration and Google's consent-mode implementation are not included. Existing ad code and Google tags have their own controls.

### Risk guardrails

Optional per-tab sessionStorage heuristics detect same-path reloads or total page loads within 60 seconds, then withhold managed requests for five minutes. The path is treated as the page identity; query variants are grouped. Default thresholds are 5 same-path loads and 20 total loads. Missing storage or sophisticated automation can evade these checks. User-agent heuristics flag basic bots and exact IPv4/IPv6 exclusions use REMOTE_ADDR only. The plugin deliberately ignores spoofable forwarding headers; with reverse proxies, configure your trusted server IP handling or avoid exclusions. Administrators are excluded from managed ad requests by default. No risk signal proves invalid traffic.

The placement audit appears at the end of the front end for administrators. It checks nearby links, buttons and inputs against a configurable spacing heuristic and counts loader script elements. It is a point-in-time audit of up to 100 candidate placements and 1,500 controls. It does not inspect iframes, alter ads or certify Google compliance. The 32px default is a plugin heuristic, not a Google requirement.

Google Confirmed Click cannot be bypassed. Google decides invalid traffic and whether a second confirmation is needed. The plugin does not count individual ad clicks, detect actual click bombing, intercept clicks, or guarantee protection from bans.

## Privacy, analytics and storage

- Analytics are opt-in at site level; no external analytics API or fingerprinting.
- Daily UTC aggregates count check submissions, likely blocked, unknown, possible recoveries (blocked-to-clear transitions in a tab), risk signals, refresh signals and managed pages withheld by the gate. These are approximate page-check events, not unique visitors, actual ad impressions, clicks or earnings. The withheld metric does not count consent waiting, loader errors or Google no-fill.
- The detection tests cosmetic element hiding and observes errors from existing Google loader scripts; network-only blockers, script-blocked visits, CSS conflicts, hidden tabs and disabled JS can be missed or misclassified. A clear bait is not proof that an ad loaded. A recheck without navigating is not a recovery event.
- Analytics store aggregates in the site's sag_daily table. An approximate per-IP 60-per-minute report throttle uses a keyed transient expiring after two minutes. Raw visitor IPs and user agents are not persisted by the plugin's analytics. The manually configured IP exclusion list is stored in settings. Server logs remain subject to hosting configuration.
- Enabling session guard stores recent paths and timestamps in sessionStorage, not sent to the server. Analytics enable a tab-local potential recovery marker. These features do not set cookies. Browser storage clears when the tab session ends (subject to browser behavior). Disable if not appropriate for your privacy/consent requirements. This release has no per-user analytics-consent integration; the publisher must keep these features disabled where consent has not been obtained.
- Browser reports are untrusted, approximate and may be spoofed or rate-limited. Gate requests are same-origin POST, uncached, with site-side admin checks. Local recovery-only checks do not require AJAX. Analytics, managed advertisements or administrator diagnostics use one AJAX request and, if analytics enabled, an atomic daily counter increment plus transient operations. For high-traffic sites measure overhead and consider leaving analytics off or using Google reporting.
- CSV export covers retained days up to 365; dashboard covers the last 30 days. Retention is configurable and enforced by WP-Cron or settings save. Reset deletes aggregate counters.
- Settings import/export excludes Google code and manually configured IPs. Review publisher ID and exclusion IDs for every site before importing.

## Caching and multisite

Designed for standard full-page caches: public pages contain no visitor-specific risk decision; the browser asks the uncached same-origin admin-ajax.php gate at runtime. Do not cache POSTs or serve cached pages to logged-in administrators. Delayed JavaScript, script combining, consent plugins, CSP rules, reverse proxies and changes to page HTML can affect functionality. Exclude plugin scripts / AJAX action from optimizations if necessary. Purge page/CDN caches after configuration changes and activation/deactivation. The official Google tag is server-rendered. Site-specific excluded posts, categories, and administrator behavior depend on correct cache exclusions. A failed gate leaves content accessible and managed placements empty.

Each multisite site has separate settings and analytics, including newly initialized sites when network-active. Network activation initializes each site, and network deactivation clears scheduled cleanup. Large networks should use staged per-site activation to avoid timeouts. Super administrators normally manage trusted Google tag code. No network-wide consolidated reports or cross-domain tracking.

Deactivation retains settings and analytics. The optional per-site uninstall-delete setting removes plugin settings, aggregates and plugin transient database keys when deleting the plugin. External cache transients naturally expire. Existing shortcode text remains in content after deactivation; remove shortcodes if retiring the plugin.

## Development

PHP, vanilla JS and CSS; no runtime build step. Run these commands in the full source repository (tests and packaging script are source-only):
```sh
find . -name '*.php' -print0 | xargs -0 -n1 php -l
php tests/core.test.php
node --check assets/engine.js
node --check assets/public.js
node --test tests/engine.test.js
npm install --no-save --package-lock=false playwright
npx playwright install chromium
node --test tests/browser.test.js
```
Browser fixtures mock all advertising calls. Never test by clicking live ads. GitHub Actions configuration is included for PHP checks, Node/Playwright tests and packaging. See TESTING.md for checks actually executed.

### Build a release

Run `python3 scripts/build_release.py` from the repository root. The installable archive appears in `dist/`, with the required `simple-adguard/` plugin folder. The separate package workflow also creates a downloadable workflow artifact when triggered manually or by a version tag. It does not automatically publish a release. Verify checks and staging acceptance before publishing.

Use the repository root contents as the source on GitHub, including the hidden `.github/` directory. Attach the built ZIP to the versioned release. See [release notes](docs/RELEASE-v1.1.1.md).

## Frequently asked questions

**Does Simple AdGuard bypass an ad blocker?** No. Its recovery messages request voluntary support, and some browser extensions may hide the messages too.

**Do I need a publisher ID?** Not for the local recovery popup or official tag insertion. A publisher ID is needed only for optional managed shortcode placements.

**Can it prevent Google Confirmed Click or click bombing?** No. The plugin does not intercept clicks or determine whether traffic is invalid. Google controls its own ads and traffic enforcement.

**Do I need to change my existing Auto Ads?** No. The plugin does not manage or suppress existing Auto Ads. Leave managed shortcodes disabled unless you need them.

## Screenshots

The screenshots illustrate example plugin settings and behavior. The appearance may vary with your WordPress theme, active plugins, settings, device size and data.

The five PNG files listed below should be placed in the repository's `screenshots/` folder before publishing. See the [screenshot upload guide](screenshots/README.md).

![Simple AdGuard screenshot 1](screenshots/Screenshot%202026-12-22%20180224.png)

![Simple AdGuard screenshot 2](screenshots/Screenshot%202026-12-22%20180521.png)

![Simple AdGuard screenshot 3](screenshots/Screenshot%202026-12-22%20180507.png)

![Simple AdGuard screenshot 4](screenshots/Screenshot%202026-12-22%20180409.png)

![Simple AdGuard screenshot 5](screenshots/Screenshot%202026-12-22%20180249.png)

## Author

Sourabh Singh · [GitHub](https://github.com/inkorithm53) · [Buy Me a Coffee](https://buymeacoffee.com/inkorithm53)

If Simple AdGuard helps you, consider [supporting development](https://buymeacoffee.com/inkorithm53). Feedback and contributions are welcome through the repository.

This independent plugin is not affiliated with or endorsed by Google, WordPress or the AdGuard browser-blocking product. No guarantee of revenue recovery, policy compliance, or invalid traffic prevention.
