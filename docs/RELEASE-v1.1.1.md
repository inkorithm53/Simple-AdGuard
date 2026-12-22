# Simple AdGuard v1.1.1

A WordPress plugin for ad blocking recovery, optional aggregate analytics, and advisory guardrails for manual AdSense placements.

## Changes in this release

- Centered, responsive local recovery popup with a dimmed background.
- Dismiss and Escape support; detects invisible modals and closes them to keep the website accessible.
- Inline fallback near the top of the page for browsers without native dialogs.
- Preserves existing settings, recovery tags, analytics and shortcodes.
- Simplified setup and optional donation support.
- Documentation, tests and GitHub repository files included in the source.

## Installation

For a step-by-step walkthrough, see the [Getting Started guide](https://github.com/inkorithm53/Simple-AdGuard/blob/main/docs/GETTING-STARTED.md).

Download the attached `Simple-AdGuard-v1.1.1-Release.zip` asset, upload it in WordPress under Plugins → Add New Plugin → Upload Plugin, install and activate. Existing users can replace the current plugin. Open Settings → Simple AdGuard and choose either Google recovery or the local recovery popup. Purge caches after updating.

## Requirements and limitations

WordPress 6.2+, PHP 7.4+ (prefer a supported PHP release).

No forced ad blocker bypass, ad click interception, automatic ad refresh or Confirmed Click bypass. Existing Auto Ads are not suppressed. Browser-based detection is heuristic and may miss or misclassify blockers. Analytics are optional and should be enabled only after privacy/consent review.

Seven JavaScript unit tests, JavaScript syntax checks and archive integrity checks passed during release preparation. PHP, WordPress, actual ad blocker and browser integration tests remain pending; see TESTING.md. This release requires staging validation before production deployment.

**Developer:** Sourabh Singh  
**License:** GPL-2.0-or-later  
**Support:** https://buymeacoffee.com/inkorithm53
