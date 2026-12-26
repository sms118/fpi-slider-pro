## 13.1.9 — 2026-12-26
- No library API changes. This release aligns the shared-library package version with the module, Ajax plugin and package release.

# FPI Slider Pro Shared Library Changelog

## 13.1.3 — 2026-12-25
- Fixed malformed fully-qualified class references in backup engine-settings normalization that caused a PHP parse error and blocked package validation.


## 13.1.2 — 2026-12-25
- Hardened backup configuration normalization for numeric bounds, enums, booleans and malformed scalar values.
- Added strict color normalization and safer handling of crafted Import/Export payloads.
- Strengthened URL/media validation and CSS sanitization shared by module renderers.
- Consolidated visual-engine, skin, motion and responsive configuration registries.
- Improved SQL parameter handling and installer migration reliability, including transactional cache-mode migration.
- Added safeguards around cache isolation and backup schema compatibility.

## 13.1.1
- Shared library baseline for responsive layer models, validation and backup services.
