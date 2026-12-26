# FPI Slider Pro 13.1.9 — Visual renderer and media layout corrections

- Fixed the visual-engine template entrypoint to reference the fully qualified `EngineRenderer` class correctly. If the class is unavailable, the module now logs the condition and falls back to the legacy renderer instead of returning a blank module.
- Fixed overlay-based Cinematic Hero, Fullscreen Gallery and Video Showcase slides collapsing to zero height: their active slide now inherits the visual track height so absolutely positioned media has a real containing block.
- Prevented double-prefixing Joomla subdirectory paths when shared content URLs are normalized by the visual renderer.
- Thumbnail Gallery thumbnails now use the same safe Joomla-root media normalization as primary slide media.
- Product Showcase and Portfolio Slider tracks now support native horizontal scrolling and scroll snapping instead of clipping the cards with `overflow:hidden`.
- Bento Showcase is treated as a multi-card grid: its visible cards remain available to assistive technology, slideshow autoplay is disabled for this static grid, and misleading previous/next controls are omitted.
- Pointer completion events are matched to the pointer that initiated the gesture, preventing a second pointer from prematurely ending a drag.
- Corrected the media-radius token contract: per-engine radius overrides now target the dedicated media token, and the shared media wrapper consumes that token while preserving each skin's general corner radius.
- Fixed a second Joomla subdirectory media-path normalization gap in the shared slide helper. Paths already rooted at the Joomla installation are no longer prefixed twice; query strings and fragments are retained. Added direct regression cases for relative, already-rooted and query-bearing paths.
- Fixed overlay-engine frame sizing for Cinematic Hero, Fullscreen Gallery and Video Showcase. Active slides now fill the track instead of collapsing around absolutely positioned children, and media elements are forced to fill their media frame rather than render at intrinsic image dimensions. Added CI guards for these sizing contracts.
- Expanded renderer regression coverage to all 72 engine/skin combinations, both Joomla-relative and already-rooted media paths, all 12 engine CSS families, six distinct skin token sets, and the media-radius override.
- Added CI regression checks for renderer entrypoint, missing-renderer fallback, 12 renderer registrations, six skin registrations, media URL normalization and overlay slide height.
- CI validates PHP syntax and package construction; live Joomla/browser verification remains outstanding.

# FPI Slider Pro 13.1.8 — Frontend asset cache invalidation

- Corrected a missed release-version update: frontend CSS/JavaScript URLs had remained pinned to `v=13.1.4` while the visual-engine styles and scripts had changed in later releases. Browsers could therefore keep serving stale assets after upgrading the package.
- Updated frontend and administrator picker asset URLs to `v=13.1.8`.
- Added CI validation requiring the package, module and cache-busting asset versions to match.
- This is a concrete deployment/cache defect; it does not by itself prove the live frontend rendering issue is resolved. Joomla runtime and browser network verification remain necessary.

# FPI Slider Pro 13.1.7 — Joomla-relative media URL resolution

- Fixed the shared visual-engine media resolver: Joomla-relative media paths such as `images/slides/photo.jpg` are now resolved against `Uri::root(true)` instead of the current frontend route.
- Preserves Joomla subdirectory installations and query/fragment suffixes while retaining the existing URL validation and rejecting unsafe paths.
- Applied the same root-relative resolution to visual-engine thumbnail media URLs.
- This addresses a shared rendering failure that can affect both custom slides and Joomla article images when their media fields contain relative paths.
- Static PHP syntax and package checks run in CI; verify actual image responses in the target Joomla site after installation.

# FPI Slider Pro 13.1.6 — Native engine and skin selection

- Replaced JavaScript-only visual picker buttons with native named radio controls styled as selectable cards. Selection updates the actual Joomla form field and is submitted by the browser without depending on a click handler.
- Engine settings refresh now reads the checked engine radio and reacts to its native change event.
- Added keyboard focus and checked-state styling for both pickers.
- Static PHP syntax and asset/package checks run in CI; live Joomla interaction still requires verification.

# FPI Slider Pro 13.1.5 — Administrator visual editor and picker activation

- Fixed engine and skin cards that were rendered but inert: the custom administrator fields now explicitly register and load `fpi-admin-fields.js` in the module edit form.
- Fixed the layer editor's fragile asset-registration condition. Its CSS and JavaScript are now registered independently and directly from the installed media paths, so an already-registered script cannot prevent the editor stylesheet from loading.
- Added versioned administrator asset URLs to invalidate stale browser caches.
- PHP syntax and package asset-path validation run in CI; live Joomla administrator interaction still requires runtime verification.

# FPI Slider Pro 13.1.4 — Frontend asset loading fallback

- Frontend CSS and JavaScript are now registered directly from the installed `/media/mod_fpi_slider_pro/` paths through Joomla WebAssetManager.
- The frontend no longer depends on successful discovery/parsing of the module `joomla.asset.json` registry.
- Root-relative asset URLs preserve Joomla installations hosted in a subdirectory; versioned URLs force cache refresh.
- Static PHP syntax and package asset-path validation are required in CI. Live Joomla/browser verification remains outstanding.

# FPI Slider Pro Changelog

## 13.1.3 — 2026-12-25
- Fixed frontend Web Asset Manager registry loading to verify required stylesheet assets instead of checking only the base JavaScript asset; this prevents the slider from rendering as unstyled stacked content when a script is already registered.
- Added explicit error logging when the base stylesheet is still unavailable after registry loading.
- Bumped Web Asset Manager asset versions to 13.1.3 to invalidate stale browser/proxy CSS caches.


## 13.1.2 — 2026-12-25
- Hardened Import/Export CSRF validation for the JSON request header while retaining the Joomla form-token fallback.
- Tightened backup import validation for numeric ranges, enums, booleans and malformed non-scalar values.
- Fixed package/module installer exception syntax and made cache-mode migration transactional with rollback.
- Made administrator language-file updates atomic for package-owned files while preserving pre-existing unowned translations.
- Corrected JSON-LD output on the visual-engine rendering path.
- Improved accessibility by removing inactive slides from keyboard tab order.
- Fixed desktop mouse dragging and pointer capture for visual-engine sliders.
- Corrected responsive layer opacity so entrance animations no longer override configured opacity.
- Preserved per-video controls configuration in the Video Showcase renderer.
- Hardened media URL and iframe embed handling, CSS sanitization, layer-editor DOM output and Import/Export response handling.
- Corrected package language ownership/cleanup and avoided deleting administrator paths not owned by the extension.
- Added SQL/installer transaction safeguards and tightened media field type filters.
- Fixed repeated pagination event registration and validated frontend/admin JavaScript syntax.
- Consolidated the 12 engine renderers and six skin registries with shared configuration normalization.

## 13.1.1
- Fixed Web Asset Manager paths for CSS and JavaScript stored in nested media folders.
- Fixed visual-engine initialization for single-slide modules and added progressive fallback for the first slide.
- Restored graphical card selectors for all 12 display engines and 6 visual skins.
- Kept the selected values in Joomla module parameters and retained the independent engine/skin model.

# FPI Slider Pro 13.1.0


## Visual engine foundation
- Added independent server-rendered layouts for 12 display engines.
- Added six independent skin token sets to the renderer.
- Added a new Visual Design administrator fieldset for engine, skin and motion selection.
- Added dedicated frontend CSS and JavaScript assets for the new engines.
- Preserved the legacy rendering path as an explicit compatibility option during the experimental transition.
- Existing slide text, media and links are reused by the new renderers.

# FPI Slider Pro 13.0.4

- Added image/video media controls to the visual layer inspector, including a shortcut to the Joomla Media field picker.
- Added native video layers with frontend and visual-editor previews.
- Fixed a Joomla DatabaseQuery binding error in both backup export and import: the module name is now bound through a variable as required by the by-reference API.
- Exposed the underlying administrator error message for failed backup operations while retaining detailed server-side logging.

# FPI Slider Pro 13.0.2 — Language and admin control hardening

- Install the module's Persian and English language strings in the administrator language area through the required Ajax plugin manifest, while retaining the site-language installation from the module manifest.
- Add external delegated JavaScript for preset and layout selector buttons instead of relying on inline scripts that may be blocked by administrator Content Security Policy.
- Correct all Web Asset Manager URIs: remove duplicated media/js/css path segments so Joomla resolves the actual files under /media/mod_fpi_slider_pro/{js,css}.
- Preserve the 13.0.1 Joomla 6 Ajax handler authorization and language API changes.

# FPI Slider Pro 13.0.2 — Joomla 6 interaction and Ajax fixes

- Fix Joomla 6 language API usage in the visual layer editor.
- Authorize the protected administrator com_ajax handler through Joomla's explicit handler attribute while retaining authentication, CSRF and service-level authorization checks.
- Make package installation fail clearly if the required Ajax plugin cannot be installed/enabled.
- Make layer duplication use the subform manager add control, independent of row-specific button placement.
- Preserve existing responsive layer model and backup format.

# FPI Slider Pro 13.0.2 — Architecture Rewrite (Work in Progress)

- Replaced flat responsive override storage with a canonical per-layer model containing complete, independent desktop, tablet and mobile settings.
- Added a shared library as the single owner of responsive schema, legacy migration and backup validation.
- Replaced module-owned com_ajax methods and administrator bootstrap copying with a dedicated Ajax plugin transport.
- New backup envelope schema 3; legacy 2.x and legacy settings/slides imports remain supported by adapters.
- Runtime installation and browser verification on Joomla 6 are still required before release.

---

# FPI Slider Pro 12.3.59

- Keep the responsive inspector mounted while editing values to prevent focus loss and cross-device editing confusion.
- Ignore inspector-originated bubbling events in the global refresh handlers.
- Resolve Import/Export com_ajax requests against the frontend site root instead of the administrator-relative URL.

# FPI Slider Pro 12.3.58

## Responsive editor: independent overrides by default
- Tablet/mobile controls are editable immediately when no override exists.
- The desktop value is shown as the initial editable value; editing tablet/mobile writes only to the matching device-specific field.
- Desktop inheritance is now an explicit opt-in. Enabling inheritance clears that device override; disabling it seeds the override from the current desktop value.
- This behavior applies to all inspector controls, including typography, position, dimensions, colors, opacity, borders, shadow, animation and timing.

## Validation scope
- Static validation only. Live Joomla 6 save/reopen and browser interaction testing remain required.

---

# FPI Slider Pro 12.3.56

## Visual layer duplication reliability
- Fixed duplication of rich-text layers when TinyMCE contains unsynchronized edits. The duplicate action now reads the live editor content instead of relying only on the backing textarea value.
- If the newly created layer editor is already initialized, its content is synchronized immediately; otherwise the copied textarea value remains available for editor initialization.
- Synchronized the manifest, asset cache versions, frontend/helper headers, and import/export metadata to 12.3.56.

## Validation
- Static checks: PHP syntax, JavaScript syntax (including the embedded visual editor), XML/JSON parsing, language-key consistency, and ZIP integrity.
- Joomla 6 runtime installation, TinyMCE browser interaction, and module save/reload still require verification on a live site.

---

# FPI Slider Pro 12.3.54

## Visual layer editor stacking preview correction
- Fixed the visual editor preview to honor each layer's configured Z-index instead of always assigning a value from its list position.
- The preview now resolves the active device override (desktop/tablet/mobile) through the same responsive value resolver used by the inspector, with the layer-list position retained only as a fallback when no Z-index is set.
- Kept layer reorder actions and independent per-device Z-index settings intact.

## Validation
- PHP syntax, JavaScript syntax, XML/JSON parsing, language-key coverage, and ZIP integrity are checked for this package.
- Live Joomla installation, module save/reload, and browser visual interaction still require testing on a Joomla 6 site.

---

# FPI Slider Pro 12.3.52

## Per-slide advanced typography
- Added independent title font-weight selection for each custom slide.
- Added independent description line-height and maximum-width controls per slide.
- Connected values through slide normalization, safe bounds, frontend CSS variables, and JSON import/export schema 2.6.
- Kept empty/inherit values mapped to the module/design defaults.

## Validation
- PHP lint passed for all package PHP files.
- Frontend JavaScript passed Node syntax validation.
- Manifest XML and Joomla asset JSON parsed successfully.
- New language keys are present without duplicate keys in Persian and English files.
- Static assertions confirmed all three new settings are wired through XML, normalization, rendering, and JSON import/export.
- Live Joomla 6 installation and browser-level rendering/save tests remain unperformed.

---

## 12.3.48 — 2026-11-27

- Fixed module-save validation failure by removing the unsupported `validate="SubForm"` rule from the slides and layers subforms.
- Added explicit article-source guidance to the Slides tab when Joomla Articles is selected.
- Added per-slide overrides for image fit, overlay color/opacity, content position, text alignment and button style; an explicit color toggle avoids ambiguous empty color inputs, while unset overrides inherit module-wide settings.
- Added server-side validation and import/export preservation for all new per-slide settings; export schema advances to 2.4 while older 2.0–2.3 backups remain accepted.
- Added a per-slide appearance class layer so one slide's choices do not affect other slides.
- Kept the visual editor media preview aligned with the selected slide's image-fit override.
- Static checks performed; no live Joomla 6 installation/browser runtime was available in this build environment.

# FPI Slider Pro 12.3.47

## 12.3.47 — Module save validation and editor refinements

- Removed the unregistered `SubForm` validation rule from both repeatable subforms (retained from the prior source fix). Joomla's `type="subform"` continues to handle nested row validation and storage.
- Corrected layer rich-text processing so sanitized HTML is not subsequently truncated as plain text; the fallback sanitizer now uses tag-balanced truncation too.
- Extended the visual editor's slide-video preview to Aparat and Namasha and corrected Vimeo URL parsing, including private hashes. YouTube URL IDs are validated before constructing preview URLs.
- Updated selected-text color capture so quick color swatches capture the current TinyMCE selection while the Apply button preserves the bookmark made before opening the native color picker.
- Preserved per-slide editor instances and per-layer responsive controls within their respective subform rows.
- Synchronized release identifiers to 12.3.47.

## Validation performed

- PHP syntax checks, inline editor JavaScript syntax, frontend JavaScript syntax, XML/JSON parsing, CSS parsing, language-key coverage, sanitizer fallback functional checks, source assertions for subform rules and editor features, and ZIP integrity.
- This package has not been installed in a live Joomla 6 site in this environment. The actual module-save round-trip and browser-level TinyMCE interactions still require verification on the target site.

---

# FPI Slider Pro 12.3.46

## 12.3.46 — Module save validation and selected-text styling

- Fixed the Joomla module-save exception caused by the unregistered `SubForm` validation rule on both nested repeatable fields. The invalid `validate` attributes were removed; Joomla's subform field type remains responsible for loading and storing rows.
- Added an integrated selected-text color tool to each slide's visual layer editor. Select a word or phrase inside a text, heading, or button layer, choose a custom color or a preset swatch, and apply it without replacing the rest of the content.
- Kept phrase color styling within the existing server-side HTML allowlist (`span` with a safe `color` style), so colored phrases remain sanitized when saved.
- Kept per-slide/per-layer controls isolated within their own nested subforms.
- Removed an undefined-variable fallback from the Vimeo preview URL parser.
- Synchronized manifest, frontend asset cache keys, template/helper headers, and import/export metadata to 12.3.46.

## Validation performed

- PHP syntax checks, embedded editor JavaScript syntax check, frontend JavaScript syntax check, XML/JSON parsing, language-key coverage, CSS structural checks, and ZIP integrity.
- Static assertions confirm neither subform uses the invalid `SubForm` validation rule and the selected-text color tool is connected to the editor controls.
- Joomla 6 installation/save round-trip and browser interaction must still be confirmed on the target site; this container does not include a Joomla runtime.

---

# FPI Slider Pro 12.3.45

## 12.3.45 — Admin slide tab visibility fix

- Fixed an over-broad CSS `:has()` selector that hid the entire parent slide subform when it contained responsive/layer storage fields. The selector now targets only the direct Joomla field control group.
- Added a clear information notice to the Slides tab when Joomla Articles is selected; slides are generated automatically from the configured article source.
- Corrected the case-sensitive Joomla subform validation rule from `Subform` to `SubForm`.
- Bumped module, asset, and import/export schema metadata version references to 12.3.45.

## Validation performed

- PHP syntax checks, JavaScript syntax check, XML/JSON parsing, ZIP integrity, and targeted source assertions.
- Joomla 6 live administrator rendering remains to be confirmed in the target site.

# FPI Slider Pro 12.3.45

## 12.3.45 — Responsive editor and hardening
- Moved the visual layer editor from each nested layer row to the slide row so the editor is present even when a slide has no layers.
- Added a minimum of one slide row and bounded repeatable slide/layer counts in the Joomla form definition.
- Declared the custom field search path inside the slide subform itself so Joomla can resolve the visual-editor field when loading the nested form.
- Grouped navigation and pagination visual styles with their corresponding navigation controls.
- Added an explicit Add Layer action and an empty-state message; layer-only actions are disabled until a layer exists.
- Added per-device entrance-animation storage and rendering for tablet and mobile, including independent animation delay values.
- Unified the layer responsive breakpoints with the frontend JavaScript: mobile up to 576px, tablet 577–992px, desktop from 993px.
- Corrected responsive animation-delay units to milliseconds.
- Added explicit inherit-from-desktop controls for responsive text, background, and border colors.
- Hardened layer rich-text sanitization by removing executable/embedded elements and truncating the sanitized HTML without leaving unbalanced tags.
- Added UTF-8 length/slicing fallbacks when PHP mbstring is unavailable; mbstring is recommended by Joomla 6 but not required.
- Sanitized module class suffixes to safe CSS class tokens and added the missing GPL license file.
- Declared PHP 8.1 as the extension minimum for Joomla 5; Joomla 6 itself requires PHP 8.3 or newer.

## 12.3.45 validation performed
- PHP syntax checks passed for all package PHP files.
- XML and Joomla asset JSON parsed successfully.
- Inline visual-editor JavaScript passed Node syntax validation.
- UTF-8 fallback and layer HTML sanitization were exercised in the available PHP runtime without mbstring or DOM.
- Import/export rich-layer sanitization and length limiting were exercised directly.
- Live Joomla 6 installation, administrator form rendering, browser interaction, and frontend visual regression tests have not yet been performed.

# FPI Slider Pro 12.3.41

- Rebuilt visual-editor layer previews with type-specific elements and the frontend layer classes for text, headings, buttons, images, and shapes.
- Aligned preview layer styling with frontend layer styles, including color, typography size, dimensions, opacity, rotation, padding, radius, background, border, shadow, and visibility by device.
- Added preview scaling for image natural dimensions and default button/shape dimensions so the reduced editor canvas represents the frontend reference canvas more consistently.
- Removed conflicting duplicate preview-layer CSS rules and separated selection/resize affordances from the rendered layer appearance.
- The editor preview continues to use a non-navigating visual representation of linked layers; actual links remain controlled by the frontend renderer.

## Validation
- PHP syntax, embedded layer-editor JavaScript syntax, manifest XML, asset JSON, and ZIP integrity checked.
- No live Joomla 6 install or browser-side visual comparison was performed in this environment.

# FPI Slider Pro 12.3.40

- Reworked the visual layer editor to use the same 1200/768/375 reference widths as the frontend's desktop/tablet/mobile layer dimensions.
- Editor preview now derives its stage aspect ratio from the configured fixed-height settings for each device.
- Scaled pixel-based layer dimensions, font size, padding, border, radius, and shadows to the preview canvas while preserving the original pixel values stored for the frontend.
- Corrected the resize interaction to convert preview pixels back to reference pixels, preventing repeated resizing from corrupting layer dimensions.
- Removed preview-only padding/background/font styling that made layers appear larger and unlike the frontend; selection is now indicated with an outline that does not affect layout.

# FPI Slider Pro 12.3.40

- Fixed stale internal release identifiers left behind after earlier updates: frontend CSS/JS cache-busting URLs, Joomla asset metadata, template/helper headers, and exported backup version now consistently report 12.3.40.
- This prevents browsers and Joomla asset handling from continuing to reference the old 12.3.37 cache key after upgrading.

# FPI Slider Pro 12.3.38

- Fixed Joomla language installer paths: entries under `<languages folder="language">` are now relative to that folder, preventing the invalid `language/language/...` path.
- Retained the module-local language directory for the module's own language files.

# FPI Slider Pro — 12.3.37

## Fixed
- Fixed missing language translations in the administrator module-edit form by installing the extension-local `language` directory with the site module files.
- Retained the existing core language-file entries for compatibility with existing installations and frontend language loading.

## Validation
- Manifest XML, PHP syntax, JSON asset manifest, language INI key coverage, and ZIP integrity checked.
- A live Joomla 6 administrator installation/browser test has not been performed in this environment.


## 12.3.42
- Restored slide media in the visual layer editor: image slides render their image, local video slides render a muted looping video, and supported YouTube/Vimeo URLs render an embedded preview. Poster/image fallback remains available.

## 12.3.49 — 2026-11-28

- Added independent per-slide title and description color controls with explicit inherit behavior.
- Added per-slide title and description font-size overrides; blank values inherit global typography.
- Connected the new fields through frontend rendering, server-side validation, and JSON import/export.
- Updated asset cache-busting and package version metadata.


## 12.3.50 — 2026-11-28

### Added
- Per-slide CTA button appearance controls: background, text, border and hover colors.
- Per-slide button radius, font size and horizontal/vertical padding.
- An explicit per-slide enable switch; disabled controls inherit the active module/design preset.
- JSON schema 2.5 support while retaining import compatibility with schemas 2.0–2.4.

### Implementation
- Connected the new fields to slide normalization, JSON sanitization and frontend CSS custom properties.
- Added bounded numeric and strict six-digit hex color validation before rendering.


## Version 12.3.52 - 2026-11-28
- Added per-slide tablet and mobile typography overrides for title size, description size, line height, and text max width.
- Added bounded server-side normalization and JSON import/export support for responsive typography values.
- Added responsive CSS application at tablet (577–992px) and mobile (≤576px) breakpoints.

# FPI Slider Pro 12.3.55

## Frontend desktop layer style correction
- Fixed desktop frontend rendering so each layer's configured Z-index, font weight, and line height are emitted as actual inline CSS declarations.
- Tablet and mobile continue to use their device-specific CSS custom-property overrides.
- This closes a frontend output gap: the values were already stored, imported/exported, and previewed in the editor, but desktop frontend CSS did not consume the base values.

## Validation
- PHP syntax checks, JavaScript syntax checks, XML/JSON parsing, language-key consistency, and ZIP integrity are run for this package.
- Live Joomla 6 installation and browser verification are not available in this environment.

---


# FPI Slider Pro 13.0.3 — Administrator language and verification hardening

- Retain Joomla Web Asset Manager URI form from 13.0.2 (the asset type resolver adds the installed `js/` or `css/` directory).
- Load one centralized Web Asset Manager registry for all six frontend and administrator assets, and use the declared asset names consistently.
- Explicitly load the module's administrator language domain before rendering its custom fields.
- Register backup JavaScript language strings only after the administrator language has been loaded.
- Keep the original Persian and English translation files unchanged; both copies are checked for matching content and complete key sets.
- Browser-fixture tests cover preset/layout selection, frontend navigation, independent desktop/tablet/mobile layer editing, add/duplicate/remove operations, and client-side import/export request handling.
- Live Joomla installation and real com_ajax/database verification remain required before a production release.
