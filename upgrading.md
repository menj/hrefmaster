# Upgrading to HrefMaster

This guide covers migrating from **HREFLANG Tags Lite** (or **HREFLANG Tags by DCGWS**) to **HrefMaster 3.6.1**, as well as in-place upgrades between HrefMaster versions.

---

## Upgrading from HREFLANG Tags Lite / HREFLANG Tags by DCGWS

### What Happens Automatically

When HrefMaster activates for the first time alongside or replacing the legacy plugin, it performs the following migrations on the `admin_init` hook:

1. **Settings migration** — The legacy `hreflang_post_types` option is copied to `hrefmaster_post_types` if the new option does not already exist. Your content type selections are preserved.

2. **Taxonomy fix** — The legacy bug where `categories` was stored instead of `category` is corrected automatically.

3. **Tag data** — Hreflang tags are stored in post meta and term meta as `hreflang-{lang_code}`. This format is shared between the legacy plugin and HrefMaster, so no tag data migration is needed. Your tags work immediately after activation.

4. **Meta key normalisation (3.5.0+)** — A one-time `$wpdb` migration renames any meta keys stored with underscores (e.g. `hreflang-ms_MY`) to the correct BCP 47 hyphenated format (`hreflang-ms-MY`). Where both formats existed on the same post (from mixed write paths), the duplicate underscore key is deleted and the hyphenated key is preserved. This runs once, gated on `hrefmaster_meta_key_migrated`.

### Step-by-Step Upgrade Process

**Option A — Replace in Place (recommended)**

1. Back up your site (database + files).
2. Deactivate **HREFLANG Tags Lite** from the Plugins screen.
3. Delete the `hreflang-tags-by-dcgws` directory from `/wp-content/plugins/`.
4. Upload and extract `hrefmaster-3.6.1.zip` to `/wp-content/plugins/`.
5. Activate **HrefMaster** from the Plugins screen.
6. Visit **HrefMaster → Dashboard** and confirm your content types are selected.
7. Visit **HrefMaster → Validation** and run a bulk validation to verify tags are intact.

**Option B — Side-by-Side Testing**

1. Install HrefMaster without deactivating the legacy plugin.
2. Activate HrefMaster — both plugins can coexist briefly for testing, but both will output hreflang tags to `<head>`, causing duplicates.
3. Verify your settings migrated correctly.
4. Deactivate and delete the legacy plugin.

### What Changed

| Area | Legacy Plugin | HrefMaster 3.6.1 |
|---|---|---|
| Plugin slug | `hreflang-tags-by-dcgws` | `hrefmaster` |
| Text domain | `hreflang-tags-by-dcgws` | `hrefmaster` |
| Options prefix | `hreflang_` / `hreflang-` | `hrefmaster_` |
| Meta keys | `hreflang-{lang}` | `hreflang-{lang}` (normalised to hyphens in 3.5.0) |
| Admin page slug | `HREFLANG` | `hrefmaster` |
| Menu icon | Custom PNG | Dashicons `translation` |
| Minimum WordPress | 4.4 | 5.0 |
| Minimum PHP | 5.6 (implicit) | 7.4 |

### Removed Items

The following were removed during the rewrite and have not returned:

- All upsell banners, sidebar advertisements, and "Go Pro" tab.
- Promotional admin notices (including the hardcoded COVID-19 discount notice).
- PayPal donation links embedded in admin tabs.
- Embedded YouTube iframes in admin tabs.
- External image and script dependencies hosted on `dcgws.com` and `hreflangtags.com`.
- The `hreflang.png` menu icon (replaced by a Dashicons icon).
- The `header-banner.png` image.

### Features Unlocked After Upgrade

These were previously paywalled in the Pro version and are now fully free:

1. **Bulk Editor** — edit all content hreflang tags from one paginated table with per-page size control.
2. **Apply Language Cluster** — add a new language to all posts at once via base URL.
3. **Single URL Validation** — full hreflang inspection including redirect detection, canonical conflict, and x-default reachability.
4. **Bulk Validation** — scan all tagged pages with optional reciprocal link checking and persistent log.
5. **Duplicate URL Detection** — site-wide scan for alternate URLs claimed by multiple posts.
6. **CSV Export / Import** — bulk transfer of hreflang tag data.
7. **Configuration Export / Import** — backup and restore plugin settings as JSON.
8. **Multisite Sync** — copy hreflang data across network sites from the Network Admin.
9. **Post List Column** — hreflang tag count visible in the Posts/Pages list table.
10. **HTML Language Attribute** — per-page `<html lang="">` override (enable in Settings).
11. **WooCommerce Shop Page** — hreflang tags on the main shop page (enable in Settings).
12. **Rank Math Sitemap Integration** — inject `<xhtml:link>` entries into XML sitemaps (requires Rank Math SEO; enable in Settings).
13. **Colour Schemes** — Ocean, Slate, Emerald, or Midnight admin theme.

---

## Upgrading Between HrefMaster Versions

### 3.5.x → 3.6.0

No breaking changes. The following new options are added with safe defaults:

- `hrefmaster_bulk_per_page` — defaults to 50 (matches previous hardcoded value, so the Bulk Editor behaves identically until you change it).

No database migration runs. Update the plugin via the Plugins screen or by replacing the plugin directory.

### 3.4.x → 3.5.0

A one-time `$wpdb` migration runs on first `admin_init` after activation. It renames all `hreflang-xx_XX` post meta and term meta keys to `hreflang-xx-XX`. On large sites with many posts this is a fast, indexed query. The migration is gated on `hrefmaster_meta_key_migrated` and will not re-run.

**Impact:** If you had the Malay (Malaysia) conflict or any other regional locale displaying incorrectly, this will be corrected automatically on first activation.

### 3.x.x → any newer 3.x.x

All 3.x releases are backward-compatible at the data level. Update via the Plugins screen. No manual steps required.

---

## Security Fixes vs Legacy Plugin

| Issue | Severity | Legacy Plugin | HrefMaster |
|---|---|---|---|
| Term meta save had no nonce verification | High | Missing entirely | `hrefmaster_term_nonce` on add and edit |
| `$_POST` / `$_GET` used without `wp_unslash()` | High | Raw access throughout | `wp_unslash()` on all access points |
| URL validation endpoint vulnerable to SSRF | High | Any URL accepted | Blocks internal IPs and non-HTTP schemes |
| Validation results vulnerable to `javascript:` XSS | Medium | No protocol filtering | `safeHref()` blocks dangerous protocols |
| Arbitrary meta keys via unsanitised language codes | Medium | `sanitize_text_field()` only | Strict BCP 47 regex validation |
| Bulk save accepted any object type | Medium | No whitelist | Restricted to `'post'` or `'term'` |
| Taxonomy forms had no nonce fields | Medium | Missing entirely | `wp_nonce_field()` on add and edit forms |
| Notice dismiss had no CSRF protection | Low | No nonce | Dedicated `_hm_dismiss_nonce` |
| `data-dismiss-url` not attribute-escaped | Low | `esc_url()` only | `esc_attr()` wrapper added |
| External page data relayed unsanitised | Low | Raw regex output | `sanitize_text_field()` + `esc_url_raw()` |

---

## Uninstalling

If you delete HrefMaster through the WordPress admin, `uninstall.php` removes:

- All `hrefmaster_*` options (including `hrefmaster_bulk_per_page` and `hrefmaster_meta_key_migrated`).
- All `hrefmaster_dismissed_*` notice flags.
- The `hrefmaster_validation_log` transient.
- Legacy `hreflang_post_types` and `hreflang-enable-admin-menu` options.
- Legacy `hreflangtags_dismissed_*` notice flags.

**Note:** Hreflang tag data stored in post meta and term meta (`hreflang-*` keys) is **not** deleted on uninstall — your content metadata is valuable and should survive plugin removal. To delete all tag data first, use **HrefMaster → Dashboard → Erase All Hreflang Tags** before uninstalling.

---

## Troubleshooting

**Tags not appearing on the front end after upgrade?**
Visit **HrefMaster → Dashboard** and ensure the correct content types are checked. The migration copies your old settings, but if the legacy option was missing or corrupted you may need to re-select them.

**Duplicate tags in the page source?**
If both the legacy plugin and HrefMaster are active simultaneously, both will output tags. Deactivate and remove the legacy plugin.

**Malay (Malaysia) or other regional locales showing as x-default?**
This was the meta key format bug fixed in 3.5.0. Upgrade to 3.5.0 or later — the one-time migration corrects all affected meta keys automatically on first activation.

**WooCommerce shop page tags not showing?**
Shop page tag output is opt-in. Go to **HrefMaster → Settings → General** and enable "WooCommerce Shop Page".

**Rank Math sitemap not including hreflang?**
The integration is opt-in and requires Rank Math SEO to be active. Enable it in **HrefMaster → Settings → General → Rank Math Sitemap Hreflang**.

**Bulk Editor loading slowly on large sites?**
Adjust the **Items per Page** setting in **HrefMaster → Settings → General** or via the per-page selector in the Bulk Editor itself. The default is 50; setting it to 25 will reduce load time on very large sites.

---

For additional help, open an issue on the GitHub repository at https://github.com/menj.
