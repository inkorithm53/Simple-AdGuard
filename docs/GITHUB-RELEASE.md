# Publishing Simple AdGuard v1.1.1 on GitHub

## Repository

- Name: Simple-AdGuard
- Owner: inkorithm53
- Description: WordPress plugin for ad blocking recovery, optional donations, aggregate analytics and advisory AdSense placement guardrails.
- Visibility: Public
- License: GPL-2.0-or-later (already included)

Upload the contents of the source package to the repository root, not the ZIP itself or its enclosing folder. Keep hidden files and the .github directory. Do not initialize GitHub's own README or license if uploading this package to a new empty repository.

Before committing, copy all five original PNG screenshots into the screenshots folder. See screenshots/README.md for exact names and privacy checks.

Suggested topics: wordpress, wordpress-plugin, adsense, adblock, advertising, ad-blocking-recovery, php, javascript, open-source, web-publishing

## Release

1. Run the GitHub Actions checks and complete staging acceptance in TESTING.md.
2. Open Releases and draft a new release.
3. Create tag v1.1.1 targeting the source commit.
4. Use Simple AdGuard v1.1.1 | Ad Blocking Recovery as the release title.
5. Copy the text in docs/RELEASE-v1.1.1.md into the description.
6. Attach Simple-AdGuard-v1.1.1-Release.zip as the installable asset.
7. Mark it as a pre-release until the remaining staging and browser checks pass.

The build workflow creates an Actions artifact. It does not automatically publish a GitHub release. The release ZIP contains the top-level simple-adguard directory that WordPress expects. The repository source ZIP is not the WordPress installation ZIP.

Sponsorship configuration is already included in .github/FUNDING.yml. It links to https://buymeacoffee.com/inkorithm53.
