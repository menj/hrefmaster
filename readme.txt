=== HrefMaster ===
Contributors: MENJ
Donate link: https://www.paypal.com/paypalme/menj
Tags: hreflang, seo, multilingual, localization, international
Requires at least: 5.0
Tested up to: 6.9
Stable tag: 3.6.2
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

The definitive hreflang tags manager for WordPress — meta boxes, bulk editor, validation tools, multisite sync, WooCommerce support, and more.

== Description ==

**HrefMaster** is a free, open-source WordPress plugin that handles every aspect of hreflang implementation on WordPress sites.

= Core Features =

* **Meta Boxes** — add hreflang tags to posts, pages, custom post types, and taxonomy terms from the post editor. A live tag counter warns when you approach Google's 100-alternate-URL limit.
* **Bulk Editor** — edit hreflang tags across all content from a paginated table with server-side search, adjustable page size (25 / 50 / 100), CSV export, CSV import, inline add/remove, and one-click save.
* **Apply Language Cluster** — add a new language to all posts at once by entering a base URL. The plugin appends each post's path automatically. Supports Merge and Overwrite modes.
* **Front Page & Blog Page Support** — hreflang tags on static front pages, "Your latest posts" homepages, and separate blog pages.
* **HTML Language Attribute** — override `<html lang="">` on a per-post/page basis for maximum SEO control.
* **WooCommerce Support** — output hreflang tags on your main shop page alongside product pages (opt-in).
* **Rank Math Sitemap Integration** — inject hreflang `<xhtml:link>` entries into Rank Math's XML sitemaps (requires Rank Math SEO; opt-in).
* **Post List Column** — a Hreflang column in the Posts/Pages list table shows a green check with tag count or a dash so editors spot gaps at a glance.
* **Top 30 Languages** — pre-loaded with the 30 most-spoken world languages plus key regional variants (149 locales total).

= Validation & Checker =

* **Single URL Validation** — fetch any URL and inspect its full hreflang implementation. Checks: valid language codes, x-default presence, x-default URL reachability, self-referencing tag, duplicate entries, HTTP redirect detection, and canonical conflict detection.
* **Bulk Validation** — scan all tagged content for issues with a real-time progress bar. Optional reciprocal link checking verifies that target pages link back.
* **Persistent Validation Log** — bulk validation results are saved automatically and rendered on return visits. Clear the log at any time.
* **Duplicate URL Detection** — scan site-wide for alternate URLs claimed by more than one post or page, which sends contradictory signals to Google.

= Bulk Operations =

* **CSV Export** — download all hreflang tag data as a CSV from the Bulk Editor.
* **CSV Import** — upload a CSV to bulk-add tags with per-row lang code validation and deduplication.
* **Configuration Export** — download all plugin settings as a JSON file for backup or transfer to another site.
* **Configuration Import** — restore plugin settings from a previously exported JSON file.
* **Mass Delete** — erase all hreflang tags from all content with a single confirmed action.

= Multisite =

* **Network Sync** — copy hreflang tag data from one site to other sites in the network from a dedicated Network Admin page. Posts are matched by slug and post type.

= Additional =

* **Colour Schemes** — four admin themes: Ocean, Slate, Emerald, Midnight.
* **Secure** — nonces on every form and AJAX endpoint, SSRF protection on all outbound URL fetches, XSS protocol blocking in JS, BCP 47 regex validation on all meta key writes, capability checks on all handlers, full input sanitisation and output escaping throughout.
* **Lightweight** — CSS and JS only load on HrefMaster screens and the post editor.

= Who Should Use This Plugin? =

Google recommends hreflang tags when:

* You keep main content in one language but translate templates (navigation, footer).
* Your content has small regional variations in the same language (e.g. English for US, UK, and Australia).
* Your site is fully translated into multiple languages.

= Upgrading from HREFLANG Tags Lite / HREFLANG Tags by DCGWS =

HrefMaster automatically migrates your existing settings and hreflang tag data. A one-time database migration (3.5.0) also normalises any meta keys stored with underscores (e.g. `hreflang-ms_MY`) to the correct hyphenated BCP 47 format (`hreflang-ms-MY`). No manual steps required. See `upgrading.md` in the plugin folder for details.

== Installation ==

1. Upload the `hrefmaster` directory to `/wp-content/plugins/`.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Navigate to **HrefMaster** in the admin sidebar.
4. Select your content types on the Dashboard tab.
5. Start adding hreflang tags via the post editor meta box or the Bulk Editor.

== Frequently Asked Questions ==

= What are hreflang tags? =

The hreflang attribute (`rel="alternate" hreflang="x"`) tells search engines which language and regional variant a page targets, so they can serve the correct version to users searching in that language.

= Does this plugin support WooCommerce? =

Yes. Enable "WooCommerce Shop Page" in the Settings tab to output hreflang tags on your main shop page. Product pages are supported through the standard meta box.

= What about my homepage? =

If your homepage is a static page, edit its hreflang tags from the page editor like any other page. If it shows "Your latest posts", use the dedicated front page tag fields on the Settings tab.

= Can I add a new language to all my posts at once? =

Yes. Use the **Apply Language Cluster** tool in the Bulk Editor tab. Enter a base URL for the alternate site and the plugin will append each post's path automatically. You can choose Merge mode (skip posts that already have a tag for that language) or Overwrite mode (replace existing tags for that language).

= Can I use this on a Multisite network? =

Yes. Activate HrefMaster on each site individually, or use the **Network Admin → HrefMaster Sync** page to copy hreflang data from one site to others in the network. Posts are matched by slug and post type.

= Can I back up or transfer my settings to another site? =

Yes. Use **Settings → Export / Import Configuration** to download your plugin settings as a JSON file and restore them on another site. This transfers settings only — use Export/Import CSV in the Bulk Editor for tag data.

= How does the language/region conflict fix work? =

Versions before 3.5.0 stored some locale codes with underscores (e.g. `hreflang-ms_MY`) and others with hyphens (e.g. `hreflang-ms-MY`), causing conflicts where adding Malay (Malaysia) appeared to fail silently. Version 3.5.0 normalises all meta keys to the correct BCP 47 hyphen format on first activation and prevents the issue on all future saves. Existing duplicate entries are also deduplicated automatically.

= What is the 100-alternate-URL limit? =

Google recommends a maximum of 100 alternate hreflang URLs per page. HrefMaster displays a live counter in the meta box and warns in the validator when this threshold is reached or exceeded.

= How does the Duplicate URL Detection work? =

The Duplicate URL Detection tool (Validation tab) scans all hreflang tags across your entire site and surfaces any alternate URL that is referenced by more than one post or page. When two posts claim the same alternate URL, Google receives contradictory hreflang signals and cannot determine which page to serve for that locale.

= Is this really free? No premium tier? =

Yes. Every feature — Bulk Editor, Apply Cluster, Validation, Multisite Sync, Configuration Export/Import, HTML lang attribute — is included at no cost.

== Screenshots ==

1. Dashboard — content type selection and quick stats.
2. Post editor — meta box with live tag counter and language deduplication.
3. Bulk Editor — paginated inline editing with per-page size selector, CSV export/import, and Apply Language Cluster.
4. Validation Tool — single URL inspector with redirect, canonical conflict, and x-default reachability checks.
5. Bulk Validation — with reciprocal link checking and persistent log.
6. Settings — colour schemes, items per page, front page tags, configuration export/import.

== Changelog ==

= 3.6.2 =
* Fixed: Rank Math XML sitemap hreflang entries were silently not appearing despite the toggle being ON. Three incorrect hooks replaced with correct confirmed Rank Math API hooks.

= 3.6.1 =
* Fixed: critical PHP fatal error from missing closing brace in hrefmaster_sanitize_bulk_per_page().
* Fixed: regional codes (ms-MY, en-US, etc.) invisible in bulk editor dropdown.
* Added: x-default auto-apply checkbox in Apply Language Cluster.
* Restyled cluster panel to match plugin design system.
* Documentation fully restructured with proper per-version changelog entries.

= 3.6.0 =
* Adjustable Bulk Editor page size — choose 25, 50, or 100 items per page via a selector in the pagination bar and in Settings.
* Configuration export/import — download all plugin settings as JSON; restore from a previously exported file.
* Multisite sync — Network Admin page to copy hreflang data from one site to other network sites, matched by slug and post type.
* 100-alternate-URL limit — live counter in the meta box; validator warns when the Google-recommended ceiling is reached.

= 3.5.1 =
* Duplicate language prevention — disabled options in dropdowns when a language is already selected in another row (meta box, taxonomy form, bulk editor).
* PHP-side deduplication on render and save — duplicate tags in the database are collapsed on display; saving the same language twice stores only one entry.
* Donate link added to plugin header and readme.txt.

= 3.5.0 =
* Fixed: language/region conflict bug — meta keys are now always stored in hyphenated BCP 47 format (hreflang-ms-MY not hreflang-ms_MY). Resolves the issue where adding Malay (Malaysia) appeared to conflict with Malay.
* Fixed: broken read-back parser — replaced explode/count logic with prefix-stripping (strncmp + substr) across all 9 read sites in PHP. Codes like ms-MY, en-US, zh-Hant were previously misread as x-default.
* One-time database migration on upgrade normalises all existing underscore meta keys and removes duplicates where both formats co-existed.

= 3.4.0 =
* x-default URL reachability check in single URL validator.
* Apply Language Cluster — add a language to all posts at once using a base URL pattern.
* Duplicate URL Detection — scan site-wide for alternate URLs claimed by more than one post.
* Persistent validation log — bulk validation results survive page navigation; Clear Log button added.

= 3.3.0 =
* HTTP redirect detection in single URL validator (301/302/303/307/308).
* Canonical conflict detection — warns when <link rel="canonical"> falls outside the hreflang cluster.
* Post list Hreflang column — shows tag count or dash for each post in the Posts/Pages table.

= 3.2.0 =
* Reciprocal link validation in bulk validator — checks whether target pages link back to the source.
* Self-referencing tag check added to both validators.
* Paginated Bulk Editor with AJAX load and server-side search.
* CSV export and import of hreflang tag data.
* Rank Math Sitemap hreflang injection.

= 3.1.0 =
* Front page, "latest posts" homepage, and blog page hreflang support.
* Language list rebuilt around top 30 world languages (149 locales total).

= 3.0.0 =
* Complete rewrite and rebrand from HREFLANG Tags Lite to HrefMaster.
* All previously Pro-only features now free: Bulk Editor, Validation, HTML Language Attribute, WooCommerce support.
* Comprehensive security audit: nonces, SSRF protection, XSS prevention, meta key validation, full output escaping.
* Removed all upsell banners, ads, and promotional notices.
* Legacy settings migration from HREFLANG Tags Lite/Pro.

See `changelog.md` for full history.

== Upgrade Notice ==

= 3.6.2 =
Bug fix: Rank Math XML sitemap hreflang was silently broken. Upgrade immediately if using Rank Math with the sitemap toggle ON.

= 3.6.1 =
Critical fix: resolves PHP fatal error on activation introduced in 3.6.0. Upgrade immediately.

= 3.6.0 =
Adds adjustable bulk editor pagination, plugin settings export/import, multisite sync, and 100-alternate-URL limit enforcement.

= 3.5.0 =
Important bug fix: resolves language/region conflict where adding Malay (Malaysia) conflicted with Malay. Includes a one-time automatic database migration. Upgrade strongly recommended.

= 3.0.0 =
Major release: all Pro features now free, complete security overhaul, modern UI. Automatic migration from HREFLANG Tags Lite.
