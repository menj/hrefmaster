# Changelog

All notable changes to the **HrefMaster** plugin are documented in this file.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses [Semantic Versioning](https://semver.org/).

---

## [3.6.2] — 2026-04-13

### Fixed — Rank Math XML Sitemap Integration

Three incorrect filter hooks identified by reading Rank Math 1.0.267 source directly. Despite the toggle being ON, hreflang entries were silently never written to the sitemap.

- `rank_math/sitemap/entry` — **does not exist** in Rank Math. Removed.
- `rank_math/sitemap/{type}/content` (slash format) — **fires only for unknown types**, never for `post` or `page` since Rank Math's own provider handles them. The `<urlset>` tag never received `xmlns:xhtml`. Replaced with `rank_math/sitemap/{type}_urlset` (underscore), confirmed at `class-generator.php` line 241.
- `url_to_postid()` fallback — unreliable and one DB query per sitemap URL. Replaced with `hrefmaster_rankmath_get_url_map()`: a static URL→tags map built once per request via `hrefmaster_get_all_tagged_items()`. Zero per-URL DB queries.



---

## [3.6.1] — 2026-04-13

### Fixed
- **Critical: missing closing brace** in `hrefmaster_sanitize_bulk_per_page()` caused a PHP fatal error on activation (function-inside-function parse failure).
- **Bulk editor regional codes** — `window.hrefmasterBulkLanguages` JSON now normalises underscores to hyphens (`ms_MY` → `ms-MY`), fixing invisible regional codes in the bulk editor dropdown.
- **Apply Language Cluster** — x-default checkbox added (checked by default) to auto-set `hreflang-x-default` on each post during cluster apply.

### Changed
- Cluster panel restyled: removed uppercase micro-labels, simplified to inline row layout matching the rest of the plugin.
- Example text moved to a left-bordered info callout (`hrefmaster-cluster-hint`).
- x-default toggle switched from card-style `.hrefmaster-checkbox` to plain `.hrefmaster-checkbox-inline`.
- Changelog restructured: split mega 3.6.0 entry into proper versioned entries (3.2.0, 3.4.0, 3.5.0, 3.5.1, 3.6.0).
- Documentation updated: stale `{slug}/{path}/{id}` token references removed, Rank Math hook descriptions corrected, readme.md donate badge added.

---

## [3.6.0] — 2026-04-13

### Added — Adjustable Bulk Editor Pagination
- New `hrefmaster_bulk_per_page` setting (allowed values: 25, 50, 100; default: 50) registered via `register_setting` with a dedicated sanitize callback.
- A **Per page** `<select>` control is now visible in the Bulk Editor pagination bar. Changing it reloads page 1 immediately.
- Setting also exposed in **Settings → General → Bulk Editor — Items per Page**.
- `wp_localize_script` passes the saved value to JS; `bulkState.perPage` reads from it.
- `hrefmaster_bulk_per_page` added to `uninstall.php` cleanup list.

### Added — Configuration Export / Import
- **Export**: `hrefmaster_export_config` AJAX endpoint streams a `hrefmaster-config-YYYY-MM-DD.json` file containing all plugin settings. Includes plugin version, export date, and source site URL as metadata.
- **Import**: `hrefmaster_import_config` AJAX endpoint accepts a `.json` upload. Only whitelisted keys are processed. Each value is type-validated and sanitised. Extra constraints: colour scheme must be one of the four known schemes; `hrefmaster_bulk_per_page` must be 25/50/100; front page tags validate each lang code.
- New **Export / Import Configuration** card in the Settings tab.

### Added — Multisite Cross-Site Sync
- New `hrefmaster_sync_to_sites` AJAX endpoint (Multisite only). Copies hreflang tag data from the current site to selected target sites. Posts matched by slug + post type via `switch_to_blog`.
- New **Network Admin** page (`HrefMaster Sync`) with multi-site checkbox selector and results table.
- `manage_network_options` gated. Only activates when `is_multisite()` is true.

### Added — 100-Alternate-URL Limit Enforcement
- `HREFMASTER_ALTERNATE_LIMIT` constant (value: 100).
- Live counter bar in the meta box (e.g. "3 / 100 alternate tags"). Amber warning at 100+.
- Single URL validator surfaces a ⛔ `limit` warning when a page has 100+ hreflang tags.

---

## [3.5.1] — 2026-04-12

### Fixed — Duplicate Language Declarations
- New `hrefmaster_dedup_tags()` helper deduplicates by lang code (case-insensitive, first-wins). Applied in `meta_box_callback()` and `taxonomy_edit_form()`.
- Save handlers (`save_post_meta`, `save_term_meta`) now collect into an associative array keyed by lang (last-write-wins) before writing.
- JS `refreshUsedLangs()` disables already-selected languages in other dropdown rows.
- Disabled options styled with `color: #aaa` and `line-through`.

### Added
- Donate link in readme.txt and readme.md.

---

## [3.5.0] — 2026-04-12

### Fixed — Language/Region Conflict Bug (critical)

**Root cause — two compounding bugs:**

1. **Inconsistent meta key format on write.** Meta box used raw `$hrefmaster_languages` keys with underscores (`hreflang-ms_MY`), while other paths used hyphens (`hreflang-ms-MY`). WordPress treated these as separate keys, causing silent data corruption.

2. **Broken read-back parser.** The `explode('-', $key)` → `count($parts) === 3 ? 'x-default' : $parts[1]` logic misidentified all regional codes (`ms-MY`, `en-US`, `zh-Hant`) as `x-default` because they also produce 3 segments.

**Write path fixes:** All save paths (`save_post_meta`, `save_term_meta`, `ajax_bulk_save`, `ajax_import_csv`, `ajax_apply_cluster`) now normalise to hyphens via `str_replace('_', '-', $lang)`.

**Read path fixes:** All 9 read sites replaced `explode`/`count` with `strncmp($key, 'hreflang-', 9) + substr($key, 9)`.

**Dropdown fixes:** Option `value` attributes now always emit hyphenated codes; `selected()` uses the normalised value.

**One-time migration:** `$wpdb` query renames all `hreflang-xx_XX` meta keys to `hreflang-xx-XX`. Gated on `hrefmaster_meta_key_migrated`.

---

## [3.4.0] — 2026-04-12

### Added — x-default URL Reachability (Single URL Validator)
- HEAD request against x-default URL with SSRF protection.
- Surfaces reachability warning with HTTP status code. Visually distinct (sky-blue border).

### Added — Apply Language Cluster (Bulk Editor)
- Collapsible card above the Bulk Editor table.
- Enter a base URL (domain only) and select a language — the plugin auto-appends each post's permalink path.
- Merge mode (skip existing) and Overwrite mode.
- Optional **x-default auto-apply** checkbox (checked by default) sets `hreflang-x-default` on each post pointing to its own URL.
- New AJAX endpoint `hrefmaster_apply_cluster` with nonce, capability, post type whitelist, and per-field sanitisation.

### Added — Duplicate URL Detection (Validation Tool)
- Scans all hreflang tags site-wide for alternate URLs claimed by more than one post.
- Results table groups conflicts by URL with title, type, and language.
- New AJAX endpoint `hrefmaster_check_duplicate_urls`.

### Added — Persistent Validation Log (Bulk Validation)
- Results saved to a 7-day transient (`hrefmaster_validation_log`). Rendered on return visits.
- Clear Log button. Live results replace the stored display inline.

### Added — Post List Hreflang Status Column
- Hreflang column in Posts/Pages list table. Green check + count or muted dash.
- CSS loads on `edit.php` screens only.

### Added — HTTP Redirect Detection (Single URL Validator)
- No-redirect HEAD probe detects 301/302/303/307/308 with destination URL. Blue-bordered warning.

### Added — Canonical Conflict Detection (Single URL Validator)
- Parses `<link rel="canonical">` and warns when it falls outside the hreflang cluster. Purple-bordered warning.

### Changed
- Validation warnings are now typed objects `{ text, type }` with per-category icons.

---

## [3.2.0] — 2026-04-12

### Added — Bulk Editor Pagination
- AJAX-loaded table with 50 items per page (replaced `posts_per_page => -1`).
- Server-side search with 400ms debounce. Prev/Next controls.
- New `hrefmaster_get_items()` function with `page`, `per_page`, `search` params.
- New AJAX endpoint `hrefmaster_bulk_load`.

### Added — Reciprocal Link Validation
- `hrefmaster_validate_reciprocal` endpoint fetches target URLs and checks for return links.
- URL normalisation, SSRF protection. Sequential checking with progress bar.

### Added — Export / Import CSV
- **Export**: streams a CSV with columns: `object_id`, `object_type`, `title`, `page_url`, `hreflang_lang`, `hreflang_url`.
- **Import**: per-row lang code validation, type whitelist. Reports imported/skipped counts.

### Added — Rank Math Sitemap Hreflang Integration
- Injects `<xhtml:link rel="alternate" hreflang>` into Rank Math's XML sitemaps.
- Hooks: `rank_math/sitemap/entry` (tags post/term IDs onto the entry array), `rank_math/sitemap/url` (injects hreflang XML into each `<url>` block), `rank_math/sitemap/{$type}/content` (adds `xmlns:xhtml` namespace to `<urlset>`).
- Auto-disables Rank Math sitemap cache when enabled (`rank_math/sitemap/enable_caching` → `__return_false`).
- Auto-injects self-referencing tag per Google spec.
- Opt-in toggle in Settings; only activates when Rank Math is detected.

### Added — Google Spec Compliance
- Auto-injected self-referencing `<link rel="alternate">` tags on front-end output, Rank Math sitemap, and front page array output.
- BCP 47 language-script-region validator (`zh-Hans-US` etc.) in both PHP and JS.
- Single and bulk validators now flag missing self-reference.

### Changed
- Bulk Editor table rendered via AJAX instead of server-side PHP loop.
- Language data passed via `window.hrefmasterBulkLanguages` (reduces HTML payload).

---

## [3.1.0] — 2026-04-10

### Added — 17 top-30 languages
- Hindi (`hi`, `hi_IN`) — 600M speakers
- Bengali (`bn`, `bn_BD`, `bn_IN`) — 270M speakers
- Urdu (`ur`, `ur_PK`, `ur_IN`) — 230M speakers
- Punjabi (`pa`, `pa_IN`, `pa_PK`) — 150M speakers
- Japanese (`ja`, `ja_JP`) — 125M speakers
- Filipino (`fil`, `fil_PH`) — 110M speakers
- Persian (`fa`, `fa_IR`) + Dari (`fa_AF`) — 110M speakers
- Swahili (`sw`, `sw_KE`, `sw_TZ`) — 100M speakers
- Vietnamese (`vi`, `vi_VN`) — 85M speakers
- Korean (`ko`, `ko_KR`) — 80M speakers
- Tamil (`ta`, `ta_IN`, `ta_LK`, `ta_SG`, `ta_MY`) — 80M speakers
- Marathi (`mr`, `mr_IN`) — 80M speakers
- Telugu (`te`, `te_IN`) — 80M speakers
- Hausa (`ha`, `ha_NG`) — 70M speakers
- Gujarati (`gu`, `gu_IN`) — 60M speakers
- Kannada (`kn`, `kn_IN`) — 50M speakers
- Ukrainian (`uk`, `uk_UA`) — 40M speakers

### Added — expanded regionals for existing languages
- Spanish: `es_ES`, `es_MX`, `es_AR`, `es_CO`, `es_CL`, `es_PE`, `es_VE`, `es_GT`, `es_CU`, `es_CR` (10 new)
- French: `fr_FR`, `fr_CA`, `fr_BE`, `fr_DZ`, `fr_MA`, `fr_TN`, `fr_SN`, `fr_CI`, `fr_CM`, `fr_CD`, `fr_HT` (11 new)
- Portuguese: `pt_PT`, `pt_AO`, `pt_MZ` (3 new)
- Chinese: `zh_CN`, `zh_TW`, `zh_HK`, `zh_SG`, `zh_MY` (5 new)
- German: `de_CH` (Swiss German)
- Russian: `ru_BY`, `ru_KZ` (2 new)
- Italian: `it_CH` (Swiss Italian)

### Added — front page hreflang support
- **Static front page**: plugin now correctly reads hreflang tags from the assigned page's post meta (was silently skipped due to `is_home()` exclusion)
- **"Your latest posts" homepage**: new `hrefmaster_front_page_tags` option with UI in Settings tab — add/remove rows for lang + URL pairs
- **Blog page**: when a separate "Posts page" is set in Reading Settings, its hreflang tags are now output correctly
- New `hrefmaster_render_link_tags_from_array()` helper for option-based tags
- New sanitizer `hrefmaster_sanitize_front_page_tags()` with per-field URL + lang validation
- Settings tab shows contextual guidance: links to static page editor or shows tag fields based on Reading Settings config

### Removed — 10 languages below top-30 threshold
- Czech (`cs`, `cs_CZ`) — 13M speakers
- Indonesian (`id`, `id_ID`) — removed per publisher preference (Malay retained with regionals)
- Kazakh (`kk`) — 13M speakers
- Maltese (`mt`, `mt_MT`) — 520K speakers
- Dutch (`nl`, `nl_BE`, `nl_NL`) — 25M speakers
- Norwegian (`no`, `no_NO`) — 5M speakers
- Swedish (`sv`, `sv_FI`, `sv_SE`) — 10M speakers
- Tajik (`tg`) — 8M speakers
- Turkmen (`tk`) — 7M speakers
- Uzbek (`uz`, `uz_UZ`) — 30M speakers

### Removed — HTML Code Generator
- Removed the Code Generator tab, its JS, CSS, and i18n strings. Unnecessary in a WordPress plugin that auto-injects tags into `<head>`.

### Fixed
- **Front page hreflang tags not outputting** — `is_home()` in the exclusion list blocked output on both the static front page (when `is_front_page() && is_home()`) and the blog page. Replaced with explicit `is_front_page()` and `is_home()` handlers. `is_tag()` also removed from exclusion since taxonomy archives are already handled above.

### Changed
- English regionals trimmed from 30+ to 21
- Hebrew trimmed to `he` + `he_IL` only (retained despite being below top-30)
- Malay kept at 4 regionals (`ms`, `ms_MY`, `ms_BN`, `ms_SG`)
- Arabic trimmed from 24 to 19 (removed non-primary Arabic countries)
- Total extras: 144 → 149 entries

---

## [3.0.1] — 2026-04-09

### Added
- **Malay regional variants** — `ms` (base), `ms_MY` (Malaysia), `ms_BN` (Brunei), `ms_SG` (Singapore), `ms_ID` (Indonesia), `ms_CC` (Cocos Islands), `ms_CX` (Christmas Island), `ms_TH` (Thailand) — 8 entries.
- **Arabic regional variants** — `ar` (base) plus 23 regional variants covering all Arab League member states: Saudi Arabia, UAE, Egypt, Iraq, Jordan, Kuwait, Lebanon, Libya, Morocco, Oman, Qatar, Syria, Tunisia, Yemen, Bahrain, Algeria, Sudan, Palestine, Somalia, Mauritania, Djibouti, Comoros, Chad, Eritrea — 24 entries.
- **Hebrew diaspora variants** — `he_US`, `he_GB`, `he_FR`, `he_DE`, `he_CA`, `he_AU`, `he_AR`, `he_BR`, `he_ZA`, `he_RU` — 10 entries (existing `he` and `he_IL` retained).

### Changed
- Total language entries in the extras list increased by 42 new locales.

---

## [3.0.0] — 2026-04-04

### Added
- **Bulk Editor** — edit hreflang tags for every post, page, and taxonomy term from a single table with inline editing, filtering, and one-click save.
- **Single URL Validation** — fetch any URL and inspect its hreflang tags for correctness (valid language codes, duplicate detection, x-default presence).
- **Bulk Validation** — scan all tagged content for common issues in one pass with progress indicator.
- **HTML Language Attribute** — per-post/page override of the `<html lang="">` attribute via a dedicated meta box (opt-in in Settings).
- **WooCommerce Shop Page support** — output hreflang tags on the main shop page (opt-in in Settings; requires WooCommerce).
- **Configurable colour schemes** — four built-in themes (Ocean, Slate, Emerald, Midnight) controlled from the Settings tab.
- **Tabbed admin interface** — Dashboard, Bulk Editor, Validation, and Settings as distinct tabs.
- **Quick Stats widget** on Dashboard showing total items, items with tags, and total tag count.
- **Admin bar quick-link** (opt-in in Settings).
- **Plugin action link** — one-click access to Settings from the Plugins list.
- **Nonce verification** on all save and AJAX operations.
- **Capability checks** (`manage_options`) on every admin action.
- **Input sanitisation** — all `$_GET`/`$_POST` data is sanitised with `sanitize_text_field()`, `esc_url_raw()`, etc.
- **Separated assets** — CSS in `assets/css/`, JS in `assets/js/` per WordPress best practices.
- **Conditional asset loading** — admin CSS/JS only enqueue on HrefMaster screens and the post editor.
- **Legacy migration** — automatically imports `hreflang_post_types` option from versions < 3.0 and fixes the `categories` → `category` bug.
- **Clean uninstall** — removes all plugin options, dismissed-notice flags, and legacy data when the plugin is deleted through WP admin.

### Changed
- Renamed plugin from "HREFLANG Tags Lite" / "HREFLANG Tags by DCGWS" to **HrefMaster**.
- Plugin slug changed to `hrefmaster`; text domain changed to `hrefmaster`.
- Minimum requirements raised to WordPress 5.0 and PHP 7.4.
- All previously "Pro-only" features are now included at no cost.
- Complete code rewrite with consistent coding standards (WordPress PHP Coding Standards).
- Replaced inline `<style>` blocks with external stylesheet.
- Meta box save handler now uses `save_post` action with autosave and capability guards.
- Front-end tag output refactored to eliminate duplicated code paths.

### Removed
- All upsell banners, sidebar ads, "Go Pro" tab, and promotional admin notices.
- External image/script dependencies on `dcgws.com` and `hreflangtags.com`.
- Hardcoded COVID-19 promotional notice.
- PayPal donation prompts.
- Embedded YouTube iframes in admin tabs.

### Security
- **Nonce verification** on every form submission and AJAX endpoint, including taxonomy add/edit forms (which previously had none).
- **`wp_unslash()`** applied to all `$_POST` and `$_GET` superglobal access before sanitisation, preventing slashing artifacts from WordPress's `wp_magic_quotes()`.
- **SSRF protection** on the URL validation endpoint: blocks `javascript:`, `data:`, `vbscript:` schemes and internal/reserved IP ranges (`localhost`, `127.0.0.1`, `[::1]`, `10.x`, `172.16-31.x`, `192.168.x`, `169.254.x`). Re-enabled SSL verification.
- **XSS prevention** in client-side validation results: new `safeHref()` JS function blocks dangerous URI protocols (`javascript:`, `data:`, `vbscript:`, `blob:`) before rendering `<a href>`. Added `rel="noopener noreferrer"` on all external links.
- **Meta key injection prevention**: language codes are validated against a strict ISO 639-1 / ISO 3166-1 regex (`hrefmaster_is_valid_lang_code()`) on all three save paths (post, term, bulk) before being used as meta key suffixes.
- **Object type whitelist** in bulk save AJAX handler: `$object_type` restricted to `'post'` or `'term'` only; all nested arrays validated with `is_array()` guards.
- **Dismiss handler CSRF protection**: notice dismiss URLs now include a `_hm_dismiss_nonce` verified server-side.
- **`data-dismiss-url` attribute** properly wrapped in `esc_attr()`.
- **Server-side sanitisation of validation relay data**: parsed `lang` and `href` values from external pages sanitised with `sanitize_text_field()` and `esc_url_raw()` before JSON transmission, with deduplication.
- All CSS class ternary outputs wrapped in `esc_attr()`.
- `current_user_can()` checks on all admin actions and AJAX handlers.
- Uninstall script verifies `manage_options` capability before cleanup.
- AJAX delete-all endpoint no longer accessible to non-authenticated users.
- All output properly escaped with `esc_html()` (×80), `esc_attr()` (×31), `esc_url()` (×14).

---

## Pre-fork History (HREFLANG Tags Lite by DCGWS)

### [2.0.0]
- Updated statistics and readme for WP 5.7.1 support.

### [1.9.9]
- Blocks JS/CSS loading unless logged in and in Dashboard.

### [1.9.8]
- PHP 7.3+ support.

### [1.9.7]
- Readme update for WP 5.5.1.

### [1.9.5]
- Added many new English regional locales.

### [1.9.4]
- Added Maltese (mt, mt-MT, en-MT).

### [1.8.8]
- Added "delete all hreflang tags" button; PHP notice fix.

### [1.5.0]
- Added support for all registered taxonomies.

### [1.2.0]
- Custom post type support; Dashboard tab for content type selection.

### [1.1.0]
- Hreflang support for category pages.

### [1.0.0]
- Initial release: meta boxes for posts/pages, front-end tag output.
