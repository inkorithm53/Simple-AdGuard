=== Simple AdGuard ===
Contributors: inkorithm53
Tags: adsense, ad blocker, ad blocking recovery, analytics, invalid traffic
Requires at least: 6.2
Requires PHP: 7.4
Stable tag: 1.1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

AdSense recovery messages, optional aggregate analytics and managed manual-ad guardrails.

== Description ==
Supports official Google recovery tag insertion or optional local notices, donation links, basic risk signals, managed shortcodes, audit, CSV reports and settings transfer. No click interception or forced ad blocker bypass. Existing Auto Ads are not suppressed.

== Installation ==
Upload the ZIP via WordPress Plugins, activate, and open Settings > Simple AdGuard. Follow README.md for Google tagging, consent integration, privacy and caching requirements. Test on staging first.

== Changelog ==
= 1.1.1 =
* Local recovery uses a centered, dismissible native dialog with responsive controls. Safe fallback to the top of content on unsupported browsers. An invisible modal is closed to avoid an inaccessible page.

= 1.1.0 =
* Simplified five-field quick setup, advanced settings collapsed, multiple cosmetic tests and passive existing loader error observations, independent local recovery notice, server-rendered support note and diagnostics.
* Legacy strict local restriction becomes a dismissible notice. Google code and existing settings retained.

= 1.0.0 =
* Initial implementation: recovery modes, Google tag configuration, managed display placements, session and bot signals, audit, aggregate analytics, settings transfer, multisite lifecycle, documentation and test fixtures.

== Frequently Asked Questions ==
= Does it bypass ad blocking or Google Confirmed Click? =
No. The plugin uses recovery prompts and optional guardrails. It cannot control clicks in Google iframes.

= Does it manage existing Auto Ads? =
No. Only placements created by the simple_adguard_ad shortcode are guarded.

= Is it fully tested on WordPress? =
See TESTING.md for actual execution results and remaining deployment checks.
