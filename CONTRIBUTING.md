# Contributing

Contributions are welcome under the GPL-2.0-or-later license.

- Open an issue describing the problem or proposed change before a substantial implementation.
- Keep changes small, use WordPress core APIs, and avoid runtime package dependencies.
- Sanitize and validate inputs, escape outputs, and preserve existing capability and nonce checks.
- Do not introduce ad click interception, fake impressions, forced ad blocker circumvention, automatic ad refresh, or Confirmed Click bypass.
- Protect privacy. Never commit publisher IDs from a real account, Google snippets, visitor data, exported settings, IP addresses or credentials.
- Use simulated ad calls for tests. Never click live ads.
- Run the PHP lint and unit checks, Node tests and Playwright fixtures described in README.md. Test WordPress integration on a staging website.
- Update CHANGELOG.md and relevant documentation, and describe what you tested in your pull request.
