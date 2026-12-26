## 13.1.9 — 2026-12-26
- No plugin code changes. This release aligns the Ajax plugin package version with the module, library and package release.

# FPI Slider Pro Ajax Import/Export Plugin Changelog

## 13.1.2 — 2026-12-25
- Fixed JSON request CSRF validation by checking the Joomla form token from the dedicated request header using constant-time comparison.
- Kept the authenticated administrator-client and module-specific ACL checks in place.
- Bounded request-body reads and hardened error handling so raw server details are not exposed to clients.
- Added same-origin validation for the client-side Ajax endpoint and safer response handling.
- Improved graceful failure when the shared library is unavailable.

## 13.1.1
- Dedicated Joomla Ajax plugin transport backed by the shared FPI Slider Pro library.
