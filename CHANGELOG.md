# CHANGELOG

## 2.0.0 - 2026-12-28

### Added
- Tracking code for Contao 5.7 Twig page layouts (`LayoutEvent`), still working with legacy layouts (`generatePage`).
- CSP support: script nonce and Matomo host added to `script-src`, `connect-src`, `img-src`.
- Per-site access rights (`matomo_sites` on users and user groups, voter `contao_user.matomo_sites`).
- Matomo outage handling: timeouts, logging, backend error message, saved site kept selectable.
- Overridable tracking template `@Contao/matomo_bundle/tracking_code.html.twig`.
- PHPUnit tests.

### Changed
- Requires Contao 5.7 and PHP 8.3.
- The Matomo API key is sent in the POST body instead of the URL, and masked in the root page form.
- Matomo fields on root pages are now excluded fields (need `alexf` rights for non-admins).

### Fixed
- Tracking code injected once per page instead of on every parsed template.
- Matomo errors returned with HTTP 200 are now detected.

## 1.0.0 - 2025-06-09

### Added
- Initial release of the Contao Analytics Bundle

### Requirements
- PHP 8.2 or higher
- Contao 5.x