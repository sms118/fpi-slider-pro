# FPI Slider Pro — Source Audit Report

**Audit date:** 2026-12-24  
**Branch:** `audit/security-hardening-2026-12`  
**Scope:** Joomla module, shared library, AJAX Import/Export plugin, PHP/JavaScript/CSS, manifests and package-install support.

> This is a source-level audit in progress, not a security certification. The Joomla runtime and generated installation packages have not yet been tested.

## Findings addressed in this audit batch

### Security and input handling
- The layer HTML renderer now uses an explicit element allowlist, strips untrusted attributes, limits input size, and disables network access in DOM parsing with `LIBXML_NONET`.
- The custom CSS filter decodes CSS escape sequences before checking for `url()`, `@import`, expression-like constructs and other unsafe patterns. This closes common escaped-token bypasses of the existing deny-list.
- Media URL validation rejects private/reserved IP literals and common local/internal hostnames. Relative Joomla media paths remain supported.
- Layer responsive data migration no longer casts arbitrary arrays/objects to strings, avoiding PHP warnings and malformed input paths.
- The layer editor now escapes option values and labels before HTML construction and constrains layer types to the supported set.
- Backup requests now enforce a same-origin endpoint in the browser. Raw server response bodies and exception details are no longer returned to the admin UI.
- The AJAX plugin now handles a missing shared library without an uncaught fatal exception and returns generic operation errors; detailed diagnostics remain server-side.
- Direct-access guards were added to renderer and responsive model PHP files that previously lacked them.

### Data integrity and installation
- Backup schema version metadata was synchronized with package version 13.1.1.
- Backup enum and numeric validation now follows the current module field choices rather than several stale guessed values.
- Backup defaults were rewritten to match the current persisted top-level module fields.
- The package installer now copies the complete administrator language files from the installed module language directory. It no longer relies on the plugin's older, incomplete duplicate language files.
- Module output caching is pinned to Joomla's `itemid` mode, and the module installer migrates existing instances away from unsafe/shared cache modes. This keeps cached article output separated by menu item and authorised view levels.
- Visual engine, skin and motion validation now uses the shared registries instead of a second hard-coded list in the renderer.
- The module administrator form now exposes a schema-driven settings panel for all 12 engines. Values are retained per engine when switching engines, stored in the `engine_settings` JSON parameter, and normalized against the shared allowlist during rendering and Import/Export.

### Front-end behavior
- The root package installer records only administrator language files it creates and removes those owned files plus empty language directories during package uninstall; pre-existing language files are not marked for deletion.
- Administrator language files that already exist are now preserved during install/update, even when their contents differ from the package copy; the installer does not overwrite administrator-managed translations.
- The package and module uninstall hooks no longer delete files from `administrator/modules/mod_fpi_slider_pro`; the current site-module manifest does not own that tree, so untracked legacy/custom files are preserved.
- The new visual engines now receive the existing video controls, mute, loop and autoplay settings.
- YouTube and Vimeo embed URLs receive the corresponding playback options; external iframe sources are loaded only for the active slide.
- Navigation visibility, pagination type/style, progress bar, play/pause, fullscreen, loop, drag, mouse wheel, transition speed, Ken Burns, hover zoom and mouse parallax settings are now wired into the visual renderer.
- The autoplay minimum now matches the module field's 1000 ms minimum; non-looping carousels stop at the ends.
- Scroll-layout engines can autoplay, while reduced-motion users no longer get invisible animated layers.
- The random setting is applied to the slide collection.
- Per-engine layout controls now feed renderer CSS variables/classes for spacing, visible card count, split ratio and image side, image focus/ratio, overlay strength, coverflow depth/rotation/stretch, Bento columns/featured span, thumbnail sizing/position, gallery background/zoom, story numbering/progress, video controls/mute and portfolio card metadata.
- Multi-layer resizing uses the active responsive device's position and dimensions rather than desktop-only legacy values.
- The layer editor now supports named persistent groups: selected layers receive a shared validated group ID/name stored in the slide subform, group members are selected together after reload, and existing multi-layer move/resize operations act on the persistent group. Import/Export preserves the group metadata.

## Remaining work — do not treat as completed

1. **Engine-specific settings verification:** the administrator control panel, per-engine JSON persistence, import/export normalization and renderer mappings are now implemented at source level. Browser verification is still required for every setting/engine combination; any setting that does not visibly affect its intended renderer must be corrected before release.
2. **Persistent group runtime verification:** named group IDs/names, automatic group selection and group move/resize are implemented at source level. Browser tests must verify group creation, rename/reassignment, ungroup, duplication/deletion, save/reload, responsive group resize and Import/Export round trips.
3. **Runtime verification:** install and update the package on a clean Joomla 6 site with PHP 8.2/8.3; test site/admin rendering, all 12 engines, all 6 skins, all motion modes, responsive breakpoints, video providers, ACL, CSRF, import/export and uninstall/update behavior.
4. **Automated/runtime checks:** all five JavaScript files passed V8 compilation checks; all four XML manifests passed tag-balance checks; the Joomla asset JSON parsed successfully; CSS braces/parentheses balanced; and all 41 PHP files passed a delimiter-balance scan and direct-access-guard inventory. A source scan across all 41 PHP files also found no `eval`, `exec`, `shell_exec`, `system`, `passthru`, `proc_open`, `popen`, `unserialize`, `base64_decode`, or direct `$_GET`/`$_POST`/`$_REQUEST`/`$_FILES`/`$_COOKIE` reads; file operations are limited to installer maintenance and the bounded request stream. These checks are not a substitute for `php -l` or a full XML parser. PHP lint, Joomla runtime installation, and browser interaction tests have not been run in this environment.
5. **Provider-specific playback:** local video, YouTube and Vimeo settings are wired. Other providers may ignore some playback query options and need provider-by-provider browser verification.
6. **Final packages:** no final ZIP has been assembled or verified in this audit batch.

## Verification statement

Changes are being written to the dedicated audit branch and read back from GitHub. Source-level presence and consistency checks are not equivalent to executing PHP, JavaScript, the Joomla installer, or a browser. The remaining items above must be closed before declaring the product release-ready.


### Media and file handling review
- The extension has no custom upload endpoint and does not write user-controlled media paths to the filesystem. Image/video selection uses Joomla's built-in `type="media"` form field; actual upload authorization, extension/MIME checks and storage rules remain Joomla Media Manager/site configuration responsibilities.
- The slide image, video poster and layer image fields now request the Media Manager's `images` media category; slide video and layer video fields request `videos`. This narrows the editor's media selection UI, but is not represented as a replacement for server-side upload validation.
- Rendered local and remote media paths pass through `UrlValidator::validateMedia()`, which rejects control characters, protocol-relative URLs, unsafe traversal segments, unsupported schemes, embedded credentials, local/internal hostnames and private/reserved IP literals for absolute URLs.
- Remote image/video URLs are emitted into browser media elements; the extension does not fetch them server-side, so this path is not a server-side request forgery primitive. Remote media still carries normal third-party tracking/content availability risks. Video iframe embeds are separately reconstructed from a fixed provider allowlist (YouTube, Vimeo, Aparat and Namasha), with sandbox/referrer-policy attributes.
- No custom filesystem upload, archive extraction, or user-controlled file deletion path was found in the reviewed module/library/plugin media flow. Joomla global upload configuration and any third-party Media Manager plugins remain outside this extension audit.
- **Open verification:** confirm the Joomla 6 Media field honors the `types="images|videos"` filters in the administrator UI, and test the actual site's upload MIME/extension policy. This source audit does not claim that the extension independently sniffs or validates uploaded file contents.


### Import/Export crafted-data hardening
- The AJAX transport enforces administrator context, authenticated identity, POST-only requests, Joomla POST token validation, a bounded request-body read, JSON depth limit and a 2 MB backup payload limit before handing data to the shared service.
- The backup service authorizes `core.edit` against the requested module asset, restricts the target to a site-side `mod_fpi_slider_pro` row, uses bound SQL parameters and wraps the update in a database transaction.
- Import normalization is allowlist-based; slide and layer collections are capped at 50 and 30 respectively, media/link values are validated, rich text is filtered, and layer geometry/color/animation values are constrained.
- A crafted-backup robustness defect was found: several slide color/customization fields cast arbitrary values to strings or passed them directly to `preg_match()`. Array/object values could emit warnings or raise a type error during an administrator import. These fields now use scalar-safe boolean and strict hex-color normalizers; malformed structured values resolve to safe empty/default values rather than being cast or passed to regex functions.
- Removed a duplicated shared-service availability check in the AJAX transport; behavior is unchanged.
- **Open verification:** exercise malformed nested values (arrays/objects in every scalar slide field), maximum-size payloads, malformed JSON/depth, unauthorized module IDs and CSRF failures against a Joomla 6 runtime. PHP lint and runtime tests have not been run here.


### Administrator JavaScript and DOM security review
- Reviewed all five shipped JavaScript assets: admin field controls, backup transport, layer editor, classic slider runtime and visual-engine runtime.
- The layer editor's rich-content preview parses input in an inert `DOMParser` document and copies only a narrow tag allowlist; disallowed elements are replaced with text. Inline-edit HTML is ultimately re-filtered by the PHP backup/config sanitizer on persistence. Attribute values inserted into the inspector markup are HTML-escaped; media URLs are now rejected unless they resolve to HTTP(S), contain no embedded credentials, and use HTTPS for cross-origin resources.
- Found and fixed a pagination event leak in the visual-engine runtime: dot click handlers were registered inside `syncActiveState()`, which runs repeatedly, causing duplicate handlers and multiple slide changes per click. Handlers are now registered once during initialization.
- Found and fixed an unsafe iframe fallback: when parsing an embed URL failed, the runtime previously assigned the original untrusted data attribute directly to `iframe.src`. Embed sources are now accepted only over HTTPS from the exact provider hosts `www.youtube-nocookie.com`, `player.vimeo.com`, `www.aparat.com` and `www.namasha.com`; invalid sources leave the iframe unloaded.
- Admin engine settings use DOM creation and `textContent` for option labels rather than injecting option text as HTML. Backup responses are parsed as JSON and user-visible errors use Joomla's message renderer rather than inserting response text as HTML.
- **Static verification:** all five JavaScript assets were fetched again from the audit branch and compiled with the JavaScript engine's `new Function` parser; all five passed syntax compilation. This is not a browser interaction, CSP, or Joomla runtime test.
- **Open verification:** test the layer editor with pasted hostile markup, media picker changes, all provider embed URLs, invalid/tampered iframe data attributes, repeated pagination clicks, dynamic module insertion/removal, keyboard/touch interactions and browser CSP in Joomla 6.


### Database, SQL and installer lifecycle review
- Reviewed the package/module/library/Ajax-plugin manifests and the database-touching paths in the package installer, module installer, article-source helper and backup service.
- Article-source SQL uses Joomla's query builder, quoted identifiers, bounded result counts, integer-normalized category IDs and authorised view-level filters for both articles and categories. Publication windows, category publication and language are also filtered. No raw user-controlled SQL fragments or `SELECT *` were found in the reviewed paths.
- Backup import/export checks the administrator client, authenticated identity and module-specific `core.edit` permission. Reads and updates scope by module ID, exact module element and site client; values are bound as parameters. Import sanitizes against an explicit allowlist, validates the module exists, and wraps the parameter update in a transaction with rollback on failure. Export uses the same ACL gate.
- Package lifecycle review: the package contains one shared library, one site module and one Ajax plugin. The package postflight activates only the exact Ajax plugin record found by type/group/element and fails if its expected file is absent. Legacy module data conversion is best-effort, scopes updates to the module and site client, uses bound values and an all-or-nothing transaction. Language uninstall cleanup is restricted to two known locale folders and two known filenames recorded in the installer ownership marker; symlink targets are not deleted. The module uninstall hook no longer removes unowned administrator-module paths.
- Found a reliability issue in the module cache-mode migration: it updated module instances one at a time without a transaction, so an exception could leave some instances migrated and others unchanged. Changed it to collect normalized updates, bind both parameters and execute the migration inside a transaction with rollback. The required Joomla `ParameterType` import was added.
- **Static review result:** no new SQL injection path or destructive uninstall operation was identified in the inspected code. The module's legacy-file cleanup remains limited to explicit obsolete paths and only runs on install/update.
- **Open verification:** run Joomla 6 install, upgrade from each supported prior release, repeated upgrade, rollback simulation, module copy/duplicate migration, article access-level matrix, import/export against modules with malformed/large params, and uninstall with pre-existing administrator language files. Confirm the installed Joomla database driver supports the bound parameter syntax and transaction behavior on the target MySQL/MariaDB versions.
- **Limitations:** this was source-level inspection. No live Joomla database, MySQL/MariaDB integration test, PHP lint, or install/uninstall execution was available in this pass.


### Engine settings contract audit — follow-up
- The `media_radius` control was writing the skin-wide `--fpi-v-radius` token, so it changed the outer frame radius rather than the media frame radius. It now writes the dedicated `--fpi-v-media-radius` token used by the media wrapper.
- Removed `visible_slides` from the Coverflow and Horizontal Cards schemas because their current render/CSS contracts do not consume that value. This prevents the administrator UI from exposing controls that silently do nothing; Horizontal Cards retains its explicit `card_width` control.
- The Horizontal Cards `peek` off-state previously only changed scroll padding, which did not prevent the next card from remaining partially visible. It now expands each card to the available track width when peek is disabled.
- These are source-level contract corrections. Browser visual verification is still outstanding.

- A follow-up engine-to-renderer check found that the normalized per-engine video control and mute settings were used for the outer carousel data attributes but the individual renderer still received the original nested JSON map. This could leave external iframe embed URLs with the global controls/mute values. The renderer now receives the normalized active-engine settings and effective video control/mute values before generating local video and provider iframe markup.


## Strict whole-project follow-up — 10 additional defects fixed

The following findings were confirmed against the current source tree and corrected on the audit branch:

1. **Module installer PHP parse error:** the module installer script contained a doubled namespace separator in a `catch` clause (`\\Throwable`), which is invalid PHP syntax and can abort module installation/update. Corrected to the fully-qualified `\Throwable` name.
2. **Import/Export CSRF transport mismatch:** the browser sent Joomla's session-bound token in `X-CSRF-Token` with a JSON body, while the plugin only called `Session::checkToken('post')`, which reads the form POST token field. The plugin now validates the session token from the expected header with `hash_equals`, retaining the form-token fallback.
3. **Structured data omitted by new engines:** the new-engine branch returned before the legacy template's JSON-LD output. JSON-LD is now emitted before invoking the new renderer; the payload is already encoded with the JSON_HEX flags.
4. **Inactive slides remained keyboard-focusable:** `aria-hidden` alone does not remove descendants from sequential keyboard navigation. The visual-engine runtime now synchronizes `inert` with active state, while keeping all scroll-layout cards available.
5. **Desktop mouse dragging missing:** the visual-engine pointer handler previously accepted only touch and pen. It now supports primary-button mouse dragging and pointer capture, without starting drags from links or controls.
6. **Backup numeric validation incomplete:** several accepted legacy numeric parameters (slides-per-view, spacing, overlay opacity, typography dimensions/weight and radius) bypassed the import bounds map. Added explicit bounds and decimal normalization.
7. **Backup enum/boolean validation incomplete:** legacy layout/design/theme/divider/alignment/button values were copied as arbitrary scalars, and `shadow` was not normalized as a boolean. Added strict allowlists and boolean normalization.
8. **Administrator translations became stale after updates:** the package installer copied administrator language files only when missing, so package-owned files never received updated strings. Installer-owned files are now refreshed atomically; pre-existing administrator-managed translations remain untouched.
9. **Desktop layer opacity was overridden by entrance animation:** normal inline `opacity` loses to the active CSS animation keyframes. Layer opacity now uses `filter: opacity()` consistently on desktop, tablet and mobile.
10. **Video Showcase ignored its controls setting:** its renderer appended a `controls` attribute unconditionally after the shared media renderer had applied `show_controls`. It now adds only its presentation class and preserves the actual controls decision.

### Verification boundary

- GitHub read-after-write checks confirmed the corrected source patterns and the current audit-branch head.
- The visual-engine JavaScript passed V8 syntax compilation after the pointer/accessibility changes.
- The corrected PHP catch-clause form was independently checked with PHP 8.4 syntax parsing.
- These checks do **not** substitute for running `php -l` across every PHP file, Joomla 6 installation/update/uninstall, database integration, or browser interaction tests. Those runtime checks remain outstanding.
