# Verification report for v1.1.1

## Executed in the build environment

- JavaScript syntax checks for public.js, engine.js and browser.test.js: passed again during the December 22, 2026 release preparation.
- Node unit tests (7): passed again during release preparation. Covers prior risk heuristics, multi-element classification, single-signal uncertainty, combined evidence and hidden/missing control.
- Playwright browser fixtures (8 cases): not executed for v1.1.1. Added checks for centered modal, Escape, hidden modal cleanup and official-mode exclusion. Playwright was available in the release environment, but its Chromium binary was absent; the system Chromium launcher also pointed to a missing executable. Prior v1.0.0 launch also failed for this reason. No browser fixture behavior was observed. The tests are included for execution on a suitable system; no live advertisements are called.
- PHP interpreter, WordPress and MySQL/MariaDB were unavailable. PHP lint, PHP unit tests, actual activation, SQL/database lifecycle, multisite and WP admin integration have not been executed.
- No live Google AdSense account, official recovery tag or real ad blocker was tested.
- The archive is checked for integrity and expected entry point before delivery.

## Staging acceptance checklist

Before using on production, run PHP lint and the included PHP tests, JavaScript tests, the browser fixtures and GitHub CI.

1. Install on staging WordPress with WP_DEBUG enabled. Activate; verify no PHP errors and Settings > Simple AdGuard is available. Inspect the sag_daily database table and scheduled sag_daily_cleanup cron event.
2. Check default settings, then save and reload. Verify permissions and nonce rejection for unauthorized saves / import / export / reset. Verify malformed JSON rejection and report reset.
3. Enable analytics and a soft notice. Browse with and without a real ad blocker. Confirm honest classification, prompt behavior, exclusions, dashboard and CSV. Test false positives, centered dismissible popup, Escape, hidden-modal cleanup, mobile keyboard accessibility and official-mode exclusion. Disable analytics when not required.
4. Test imported settings on a second site. Ensure Google snippets and IP lists do not transfer.
5. Use sample markup or simulated ads first. Verify responsive spacing and audit with nearby controls, duplicate scripts and admins. No live ad clicks. Confirm no managed ad request before consent, with blocked or unknown bait, denied IP, bot, administrator or cooldown. Verify only one request per eligible shortcode occurrence, and no repeat requests on recheck or repeated consent callback.
6. On a site with an existing Google recovery tag, use only one insertion mechanism. With official recovery enabled, local prompts should stay off. Verify official messages in the Google dashboard, optional official error protection, and your CMP configuration. Test an actual ad blocker and inspect the administrator diagnostic details; compare with an incognito window logged out. Use Google reporting as source of truth.
7. Activate in a small multisite staging network. Check per-site settings, tables and newly initialized sites. Deactivate and verify scheduled cleanup is cleared. With disposable test data, verify uninstall retention/delete choices.
8. Test cached anonymous pages and uncached logged-in administrators, admin-ajax.php POST exclusions, optimized scripts and CSP. Gate failure must preserve page content and withhold managed placements; the local notice should still display when signals warrant it. Confirm footer note remains available with JavaScript disabled. Purge caches after changing settings.
9. Monitor database overhead and aggregate reporting accuracy. Check browser storage rules, hosting logs, consent, retention and publisher policies for each deployment.

These are release prerequisites, not completed integration tests. No production-readiness certification is implied.
