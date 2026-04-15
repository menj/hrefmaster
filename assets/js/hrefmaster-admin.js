/**
 * HrefMaster – Admin JavaScript
 *
 * @package HrefMaster
 * @since   3.0.0
 */
(function ($) {
    'use strict';

    var i18n    = (window.hrefmaster && window.hrefmaster.i18n) || {};
    var ajaxUrl = (window.hrefmaster && window.hrefmaster.ajax_url) || '';
    var nonce   = (window.hrefmaster && window.hrefmaster.nonce) || '';

    /* ── Language Deduplication: disable used langs in sibling rows ── */

    /**
     * Scan all lang selects within a container and disable any option that
     * is already chosen in another row. The currently-selected option in
     * each select is always kept enabled so the user can see what they chose.
     *
     * @param {jQuery} $container  The .href-container, .href-container-cat,
     *                             .term-hreflang-data, or .hrefmaster-inline-editor
     *                             element wrapping the row set.
     * @param {string} selectClass CSS class of the lang <select> elements.
     */
    function refreshUsedLangs($container, selectClass) {
        var $selects = $container.find(selectClass);
        if ($selects.length <= 1) {
            // Only one row — nothing to disable.
            $selects.find('option').prop('disabled', false);
            return;
        }

        // Collect the set of values currently selected across ALL rows.
        var used = {};
        $selects.each(function () {
            var v = $(this).val();
            if (v) used[v] = true;
        });

        $selects.each(function () {
            var myVal = $(this).val();
            $(this).find('option').each(function () {
                var optVal = $(this).val();
                if (!optVal) return; // Keep the "Select one" placeholder enabled.
                // Disable if used elsewhere; always keep OWN selection enabled.
                $(this).prop('disabled', optVal !== myVal && !!used[optVal]);
            });
        });
    }

    /** Resolve the wrapping container for a meta box or taxonomy form lang select. */
    function metaBoxContainer($el) {
        return $el.closest('.href-container, .href-container-cat, .term-hreflang-data');
    }

    /** Resolve the wrapping .hrefmaster-inline-editor for a bulk editor lang select. */
    function bulkEditorContainer($el) {
        return $el.closest('.hrefmaster-inline-editor');
    }

    function bindLangDedup() {
        // Meta box / taxonomy form: re-run on every change.
        $(document).on('change', '.hrefmaster-lang-select, select[name="hreflang-lang[]"]', function () {
            refreshUsedLangs(metaBoxContainer($(this)), '.hrefmaster-lang-select, select[name="hreflang-lang[]"]');
        });

        // Bulk editor inline selects.
        $(document).on('change', '.hrefmaster-inline-lang', function () {
            refreshUsedLangs(bulkEditorContainer($(this)), '.hrefmaster-inline-lang');
        });
    }

    /** Called after rows are added or removed to re-sync disabled states. */
    function refreshContainerDedup($container) {
        // Determine which select class is in use.
        if ($container.find('.hrefmaster-inline-lang').length) {
            refreshUsedLangs($container, '.hrefmaster-inline-lang');
        } else {
            refreshUsedLangs($container, '.hrefmaster-lang-select, select[name="hreflang-lang[]"]');
        }
    }

    /* ── Meta Box: Add / Remove Tag Rows ─────────────────────────── */

    function bindRowButtons() {
        $(document).on('click', '.add-new-hreflang-tag, [class*="add-new-"][class*="-hreflang-tag"]', function (e) {
            e.preventDefault();
            var $container = $(this).closest('.href-container, .href-container-cat, .term-hreflang-data');
            var $rows = $container.find('[id^="hreflang-"]');
            var $last = $rows.last();
            var idNum = parseInt(($last.prop('id') || '0').match(/\d+/) || [0], 10) + 1;
            var prefix = ($last.prop('id') || '').replace(/\d+$/, '');
            var $clone = $last.clone(true);
            $clone.prop('id', prefix + idNum);
            $clone.find('input[type="url"], input[type="text"]').val('');
            $clone.find('select').prop('selectedIndex', 0).find('option').prop('disabled', false);
            $last.find('.add-new-hreflang-tag, .remove-new-hreflang-tag, [class*="add-new-"][class*="-hreflang-tag"], [class*="remove-new-"][class*="-hreflang-tag"]').remove();
            $container.append($clone);
            refreshContainerDedup($container);
        });

        $(document).on('click', '.remove-new-hreflang-tag, [class*="remove-new-"][class*="-hreflang-tag"]', function (e) {
            e.preventDefault();
            var $container = $(this).closest('.href-container, .href-container-cat, .term-hreflang-data');
            var $rows = $container.find('[id^="hreflang-"]');
            if ($rows.length <= 1) return;
            $rows.last().remove();
            var $newLast = $container.find('[id^="hreflang-"]').last();
            if (!$newLast.find('[class*="add-new"]').length) {
                $newLast.append(
                    ' <button type="button" class="button add-new-hreflang-tag" title="Add"><span class="dashicons dashicons-plus-alt2"></span></button>' +
                    ' <button type="button" class="button remove-new-hreflang-tag" title="Remove"><span class="dashicons dashicons-minus"></span></button>'
                );
            }
            refreshContainerDedup($container);
        });
    }

    /* ── Dashboard: Erase All ────────────────────────────────────── */

    function bindEraseAll() {
        $(document).on('click', '.hrefmaster-erase-all', function () {
            if (!confirm(i18n.confirm_erase || 'Are you sure?')) return;
            var $btn = $(this).prop('disabled', true);
            $.post(ajaxUrl, { action: 'hrefmaster_delete_all_data', nonce: nonce }, function (res) {
                $btn.prop('disabled', false);
                alert(res.success ? res.data.message : (res.data || i18n.error));
                if (res.success) location.reload();
            }).fail(function () { $btn.prop('disabled', false); alert(i18n.error); });
        });
    }

    /* ── Bulk Editor (paginated) ──────────────────────────────────── */

    var bulkState = { page: 1, pages: 0, total: 0, search: '', perPage: (window.hrefmaster && window.hrefmaster.bulk_per_page) || 50, searchTimer: null };

    function bulkLoadPage() {
        var $tbody   = $('#hrefmaster-bulk-tbody');
        var $loading = $('#hrefmaster-bulk-loading').show();
        var $empty   = $('#hrefmaster-bulk-empty').hide();
        $tbody.empty();

        $.post(ajaxUrl, {
            action:   'hrefmaster_bulk_load',
            nonce:    nonce,
            page:     bulkState.page,
            per_page: bulkState.perPage,
            search:   bulkState.search
        }, function (res) {
            $loading.hide();
            if (!res.success) { alert(res.data || i18n.error); return; }

            var d = res.data;
            bulkState.total = d.total;
            bulkState.pages = d.pages;

            if (d.items.length === 0) {
                $empty.show();
                bulkUpdatePaging();
                return;
            }

            var langs = window.hrefmasterBulkLanguages || [];
            d.items.forEach(function (item) {
                $tbody.append(bulkRenderRow(item, langs));
            });
            // Initialise dedup state for every inline editor just rendered.
            $tbody.find('.hrefmaster-inline-editor').each(function () {
                refreshContainerDedup($(this));
            });
            bulkUpdatePaging();
        }).fail(function () { $loading.hide(); alert(i18n.error); });
    }

    function bulkRenderRow(item, langs) {
        var typeLabel = item.type === 'post' ? (item.post_type || 'post') : (item.taxonomy || 'term');
        var editLink  = item.edit_url ? '<a href="' + escHtml(item.edit_url) + '" target="_blank">Edit</a>' : '';
        var viewLink  = (item.permalink && typeof item.permalink === 'string') ? ' | <a href="' + escHtml(item.permalink) + '" target="_blank">View</a>' : '';

        var tagHtml = '';
        if (item.tags && item.tags.length) {
            item.tags.forEach(function (tag) {
                tagHtml += bulkTagRowHtml(tag.lang, tag.href, langs);
            });
        }

        return '<tr class="hrefmaster-bulk-row" data-object-id="' + item.id + '" data-object-type="' + escHtml(item.type) + '">' +
            '<td class="hrefmaster-table__col--title"><strong>' + escHtml(item.title) + '</strong><div class="hrefmaster-row-meta">' + editLink + viewLink + '</div></td>' +
            '<td class="hrefmaster-table__col--type"><span class="hrefmaster-badge">' + escHtml(typeLabel) + '</span></td>' +
            '<td class="hrefmaster-table__col--tags"><div class="hrefmaster-inline-editor">' + tagHtml +
            '<button type="button" class="button hrefmaster-inline-add">+ Add Tag</button></div></td></tr>';
    }

    function bulkTagRowHtml(selectedLang, href, langs) {
        var opts = '<option value="">Select</option>';
        langs.forEach(function (l) {
            opts += '<option value="' + escHtml(l.code) + '"' + (l.code === selectedLang ? ' selected' : '') + '>' + escHtml(l.name) + '</option>';
        });
        return '<div class="hrefmaster-inline-tag">' +
            '<select class="hrefmaster-inline-lang">' + opts + '</select>' +
            '<input type="url" class="hrefmaster-inline-href" value="' + escHtml(href || '') + '" placeholder="https://" />' +
            '<button type="button" class="button hrefmaster-inline-remove" title="Remove"><span class="dashicons dashicons-no-alt"></span></button></div>';
    }

    function bulkUpdatePaging() {
        var info = bulkState.total + ' item(s)';
        if (bulkState.pages > 1) info += ' — page ' + bulkState.page + ' of ' + bulkState.pages;
        $('#hrefmaster-bulk-info').text(info);
        $('#hrefmaster-bulk-prev').prop('disabled', bulkState.page <= 1);
        $('#hrefmaster-bulk-next').prop('disabled', bulkState.page >= bulkState.pages);
    }

    function bindBulkEditor() {
        // Initial load.
        if ($('#hrefmaster-bulk-table').length) {
            bulkLoadPage();
        }

        // Per-page selector.
        $('#hrefmaster-bulk-per-page').on('change', function () {
            bulkState.perPage = parseInt($(this).val(), 10) || 50;
            bulkState.page = 1;
            bulkLoadPage();
        });

        // Search (debounced).
        $('#hrefmaster-bulk-search').on('input', function () {
            clearTimeout(bulkState.searchTimer);
            var q = $(this).val();
            bulkState.searchTimer = setTimeout(function () {
                bulkState.search = q;
                bulkState.page = 1;
                bulkLoadPage();
            }, 400);
        });

        // Pagination.
        $('#hrefmaster-bulk-prev').on('click', function () {
            if (bulkState.page > 1) { bulkState.page--; bulkLoadPage(); }
        });
        $('#hrefmaster-bulk-next').on('click', function () {
            if (bulkState.page < bulkState.pages) { bulkState.page++; bulkLoadPage(); }
        });

        // Add / remove tag rows.
        $(document).on('click', '.hrefmaster-inline-add', function () {
            var langs = window.hrefmasterBulkLanguages || [];
            var $editor = $(this).closest('.hrefmaster-inline-editor');
            $(this).before(bulkTagRowHtml('', '', langs));
            refreshContainerDedup($editor);
        });
        $(document).on('click', '.hrefmaster-inline-remove', function () {
            var $editor = $(this).closest('.hrefmaster-inline-editor');
            $(this).closest('.hrefmaster-inline-tag').remove();
            refreshContainerDedup($editor);
        });

        // Save all visible rows.
        $('#hrefmaster-bulk-save').on('click', function () {
            if (!confirm(i18n.confirm_bulk_save || 'Save all?')) return;
            var entries = [];
            $('#hrefmaster-bulk-table .hrefmaster-bulk-row').each(function () {
                var $row = $(this), tags = [];
                $row.find('.hrefmaster-inline-tag').each(function () {
                    var lang = $(this).find('.hrefmaster-inline-lang').val();
                    var href = $(this).find('.hrefmaster-inline-href').val();
                    if (lang && href) tags.push({ lang: lang, href: href });
                });
                entries.push({ id: $row.data('object-id'), type: $row.data('object-type'), tags: tags });
            });
            var $btn = $(this).prop('disabled', true).text('Saving…');
            $.post(ajaxUrl, { action: 'hrefmaster_bulk_save', nonce: nonce, entries: entries }, function (res) {
                $btn.prop('disabled', false).html('<span class="dashicons dashicons-saved"></span> Save All Changes');
                alert(res.success ? res.data.message : (res.data || i18n.error));
            }).fail(function () {
                $btn.prop('disabled', false).html('<span class="dashicons dashicons-saved"></span> Save All Changes');
                alert(i18n.error);
            });
        });
    }

    /* ── Import CSV ──────────────────────────────────────────────── */

    function bindImport() {
        $('#hrefmaster-import-toggle').on('click', function () {
            $('#hrefmaster-import-panel').slideToggle(200);
        });
        $('#hrefmaster-import-file').on('change', function () {
            $('#hrefmaster-import-btn').prop('disabled', !this.files.length);
        });
        $('#hrefmaster-import-btn').on('click', function () {
            var file = $('#hrefmaster-import-file')[0].files[0];
            if (!file) return;
            var fd = new FormData();
            fd.append('action', 'hrefmaster_import_csv');
            fd.append('nonce', nonce);
            fd.append('csv_file', file);
            var $btn = $(this).prop('disabled', true).text('Importing…');
            $.ajax({
                url: ajaxUrl, type: 'POST', data: fd,
                processData: false, contentType: false,
                success: function (res) {
                    $btn.prop('disabled', false).html('<span class="dashicons dashicons-upload"></span> Upload & Import');
                    var msg = res.success ? res.data.message : (res.data || i18n.error);
                    $('#hrefmaster-import-result').html('<p class="hrefmaster-status-bar ' + (res.success ? 'hrefmaster-status-bar--success' : 'hrefmaster-status-bar--error') + '">' + escHtml(msg) + '</p>');
                    if (res.success) bulkLoadPage();
                },
                error: function () {
                    $btn.prop('disabled', false).html('<span class="dashicons dashicons-upload"></span> Upload & Import');
                    alert(i18n.error);
                }
            });
        });
    }

    /* ── Validation Tool ─────────────────────────────────────────── */

    function bindValidation() {

        // Single URL validate.
        $('#hrefmaster-validate-btn').on('click', function () {
            var url = $('#hrefmaster-validate-url').val();
            if (!url) return;
            var $btn = $(this).prop('disabled', true).text(i18n.validating || 'Validating…');
            $('#hrefmaster-validate-results').show();

            $.post(ajaxUrl, { action: 'hrefmaster_validate_url', nonce: nonce, url: url }, function (res) {
                $btn.prop('disabled', false).html('<span class="dashicons dashicons-yes-alt"></span> Validate');
                if (!res.success) {
                    $('#hrefmaster-validate-status').attr('class', 'hrefmaster-status-bar hrefmaster-status-bar--error').text('Error: ' + (res.data || 'Unknown error'));
                    return;
                }
                var d = res.data, tags = d.tags || [], warnings = [];

                // ── Redirect warning ──────────────────────────────────────
                if (d.redirect_code) {
                    var redirLabel = {301: '301 Moved Permanently', 302: '302 Found', 303: '303 See Other', 307: '307 Temporary Redirect', 308: '308 Permanent Redirect'}[d.redirect_code] || ('HTTP ' + d.redirect_code);
                    var redirMsg = 'Redirect detected (' + redirLabel + ')';
                    if (d.redirect_to) redirMsg += ' → ' + d.redirect_to;
                    redirMsg += '. Hreflang tags should point to the final destination URL, not a URL that redirects.';
                    warnings.push({ text: redirMsg, type: 'redirect' });
                }

                if (tags.length === 0) {
                    $('#hrefmaster-validate-status').attr('class', 'hrefmaster-status-bar hrefmaster-status-bar--warning').text('No hreflang tags found (HTTP ' + d.status_code + ').');
                } else {
                    // ── Standard hreflang checks ──────────────────────────
                    if (!tags.some(function (t) { return t.lang === 'x-default'; })) warnings.push({ text: 'Missing x-default tag.', type: 'hreflang' });
                    var seen = {};
                    var validatedNorm = (d.url || '').toLowerCase().replace(/\/+$/, '');
                    var hasSelfRef = false;
                    tags.forEach(function (t) {
                        if (seen[t.lang]) warnings.push({ text: 'Duplicate: ' + t.lang, type: 'hreflang' });
                        seen[t.lang] = true;
                        if (validatedNorm && (t.href || '').toLowerCase().replace(/\/+$/, '') === validatedNorm) hasSelfRef = true;
                    });
                    if (!hasSelfRef) warnings.push({ text: 'No self-referencing tag — Google requires each page to include itself in its hreflang set.', type: 'hreflang' });

                    // ── 100-alternate-URL limit ───────────────────────────
                    var ALTERNATE_LIMIT = 100;
                    if (tags.length >= ALTERNATE_LIMIT) {
                        warnings.push({
                            text: 'This page declares ' + tags.length + ' alternate hreflang URL(s), meeting or exceeding Google\'s recommended limit of ' + ALTERNATE_LIMIT + '. Tags beyond this threshold may be ignored by Google.',
                            type: 'limit'
                        });
                    }

                    // ── Canonical conflict warning ─────────────────────────
                    if (d.canonical_conflict && d.canonical) {
                        warnings.push({
                            text: 'Canonical conflict: <link rel="canonical"> points to ' + d.canonical + ' which is not in the hreflang cluster. Google may ignore hreflang tags on pages where the canonical URL is outside the alternate set.',
                            type: 'canonical'
                        });
                    }

                    // ── x-default reachability ────────────────────────────
                    if (d.xdefault_status !== null && d.xdefault_status !== undefined) {
                        if (d.xdefault_status === 0) {
                            warnings.push({ text: 'x-default URL is unreachable — the connection failed. Verify the URL is correct and the server is accessible.', type: 'xdefault' });
                        } else if (d.xdefault_status >= 400) {
                            warnings.push({ text: 'x-default URL returned HTTP ' + d.xdefault_status + '. It must respond with a 2xx status. Country selectors or homepages used as x-default sometimes silently break.', type: 'xdefault' });
                        }
                    }

                    var cls = warnings.length ? 'warning' : 'success';
                    var statusMsg = tags.length + ' tag(s) found (HTTP ' + d.status_code + ').';
                    if (d.canonical) statusMsg += ' Canonical: ' + d.canonical + '.';
                    if (warnings.length) statusMsg += ' ' + warnings.length + ' warning(s).';
                    $('#hrefmaster-validate-status').attr('class', 'hrefmaster-status-bar hrefmaster-status-bar--' + cls).text(statusMsg);
                }

                var $tbody = $('#hrefmaster-validate-table tbody').empty();
                tags.forEach(function (t) {
                    var valid = isValidLangCode(t.lang);
                    $tbody.append('<tr><td>' + escHtml(t.lang) + '</td><td><a href="' + safeHref(t.href) + '" target="_blank" rel="noopener noreferrer">' + escHtml(t.href) + '</a></td><td class="' + (valid ? 'hrefmaster-tag-valid' : 'hrefmaster-tag-invalid') + '">' + (valid ? 'Valid' : 'Invalid') + '</td></tr>');
                });

                var $warn = $('#hrefmaster-validate-warnings').empty();
                var iconMap = { redirect: '↪', canonical: '🔗', hreflang: '⚠', xdefault: '🔍', limit: '⛔' };
                warnings.forEach(function (w) {
                    var icon = iconMap[w.type] || '⚠';
                    $warn.append('<p class="hrefmaster-warn hrefmaster-warn--' + escHtml(w.type) + '">' + icon + ' ' + escHtml(w.text) + '</p>');
                });
            }).fail(function () { $btn.prop('disabled', false).html('<span class="dashicons dashicons-yes-alt"></span> Validate'); alert(i18n.error); });
        });

        // Bulk validate with optional reciprocal checking.
        $('#hrefmaster-bulk-validate-btn').on('click', function () {
            var $btn       = $(this).prop('disabled', true);
            var $progress  = $('#hrefmaster-bulk-validate-progress').show();
            var $results   = $('#hrefmaster-bulk-validate-results').hide();
            var $body      = $('#hrefmaster-bv-results-body').empty();
            var doRecip    = $('#hrefmaster-bv-reciprocal').is(':checked');

            $('#hrefmaster-bv-progress-bar').css('width', '5%');
            $('#hrefmaster-bv-progress-text').text('Fetching content…');

            $.post(ajaxUrl, { action: 'hrefmaster_bulk_validate', nonce: nonce }, function (res) {
                if (!res.success) { $btn.prop('disabled', false); alert(res.data || i18n.error); $progress.hide(); return; }

                var items = res.data.items || [];
                if (items.length === 0) {
                    $btn.prop('disabled', false);
                    $('#hrefmaster-bv-progress-bar').css('width', '100%');
                    $('#hrefmaster-bv-progress-text').text('No items with hreflang tags found.');
                    return;
                }

                // Phase 1: local checks.
                var bvData = [];
                items.forEach(function (item) {
                    var issues = [], hasXDefault = false, hasSelfRef = false;
                    var seen = {};
                    var selfNorm = (item.url || '').toLowerCase().replace(/\/+$/, '');

                    item.tags.forEach(function (t) {
                        if (t.lang === 'x-default') hasXDefault = true;
                        if (!isValidLangCode(t.lang)) issues.push('Invalid code: ' + t.lang);
                        if (seen[t.lang]) issues.push('Duplicate: ' + t.lang);
                        seen[t.lang] = true;
                        // Self-reference check.
                        if (selfNorm && (t.href || '').toLowerCase().replace(/\/+$/, '') === selfNorm) {
                            hasSelfRef = true;
                        }
                    });
                    if (!hasXDefault) issues.push('No x-default');
                    if (!hasSelfRef && selfNorm) issues.push('No self-referencing tag (Google requires each page to include itself)');
                    bvData.push({ item: item, issues: issues, recipChecks: [] });
                });

                if (!doRecip) {
                    // No reciprocal — render immediately.
                    bvRender(bvData, $body, $btn, $progress, $results, items.length);
                    return;
                }

                // Phase 2: reciprocal checks (one URL at a time via queue).
                var allChecks = [];
                bvData.forEach(function (bd, idx) {
                    bd.item.tags.forEach(function (tag) {
                        if (tag.lang !== 'x-default' && tag.href) {
                            allChecks.push({ bdIdx: idx, tag: tag, sourceUrl: bd.item.url });
                        }
                    });
                });

                var checkIdx = 0;
                var totalChecks = allChecks.length;
                $('#hrefmaster-bv-progress-bar').css('width', '20%');
                $('#hrefmaster-bv-progress-text').text('Checking reciprocal links: 0 / ' + totalChecks);

                function nextRecipCheck() {
                    if (checkIdx >= totalChecks) {
                        bvRender(bvData, $body, $btn, $progress, $results, items.length);
                        return;
                    }
                    var check = allChecks[checkIdx];
                    $.post(ajaxUrl, {
                        action: 'hrefmaster_validate_reciprocal',
                        nonce: nonce,
                        source_url: check.sourceUrl,
                        target_url: check.tag.href,
                        target_lang: check.tag.lang
                    }, function (rr) {
                        if (rr.success && !rr.data.reciprocal) {
                            bvData[check.bdIdx].issues.push('No return link from ' + check.tag.lang + ' (' + (rr.data.reason || 'missing') + ')');
                        }
                        checkIdx++;
                        var pct = 20 + Math.round((checkIdx / totalChecks) * 80);
                        $('#hrefmaster-bv-progress-bar').css('width', pct + '%');
                        $('#hrefmaster-bv-progress-text').text('Checking reciprocal links: ' + checkIdx + ' / ' + totalChecks);
                        nextRecipCheck();
                    }).fail(function () {
                        bvData[check.bdIdx].issues.push('Fetch failed for ' + check.tag.lang);
                        checkIdx++;
                        nextRecipCheck();
                    });
                }

                nextRecipCheck();
            }).fail(function () { $btn.prop('disabled', false); $progress.hide(); alert(i18n.error); });
        });
    }

    function bvRender(bvData, $body, $btn, $progress, $results, total) {
        $body.empty();
        bvData.forEach(function (bd) {
            var issueHtml = bd.issues.length === 0
                ? '<span class="hrefmaster-bv-ok">✓ OK</span>'
                : bd.issues.map(function (i) { return '<div class="hrefmaster-bv-issue">⚠ ' + escHtml(i) + '</div>'; }).join('');
            $body.append('<tr><td><strong>' + escHtml(bd.item.title) + '</strong></td><td>' + bd.item.tags.length + '</td><td class="hrefmaster-bv-issues">' + issueHtml + '</td></tr>');
        });
        $btn.prop('disabled', false);
        $('#hrefmaster-bv-progress-bar').css('width', '100%');
        $('#hrefmaster-bv-progress-text').text(total + ' item(s) scanned.');
        $results.show();

        // Hide PHP-rendered stored log and no-log notice; live results replace them.
        $('#hrefmaster-stored-log, #hrefmaster-no-log').hide();

        // Persist results so they survive page navigation.
        saveValidationLog(bvData, total);
    }

    /* ── Config Import ───────────────────────────────────────────── */

    function bindConfigImport() {
        $('#hrefmaster-config-import-file').on('change', function () {
            $('#hrefmaster-config-import-btn').prop('disabled', !this.files.length);
        });
        $('#hrefmaster-config-import-btn').on('click', function () {
            var file = $('#hrefmaster-config-import-file')[0].files[0];
            if (!file) return;
            if (!confirm('This will overwrite your current HrefMaster settings. Continue?')) return;
            var fd = new FormData();
            fd.append('action', 'hrefmaster_import_config');
            fd.append('nonce', nonce);
            fd.append('config_file', file);
            var $btn = $(this).prop('disabled', true).text('Restoring…');
            $.ajax({
                url: ajaxUrl, type: 'POST', data: fd,
                processData: false, contentType: false,
                success: function (res) {
                    $btn.prop('disabled', false).html('<span class="dashicons dashicons-upload"></span> Upload & Restore');
                    var cls = res.success ? 'hrefmaster-status-bar--success' : 'hrefmaster-status-bar--error';
                    var msg = res.success ? res.data.message : (res.data || i18n.error || 'Error');
                    $('#hrefmaster-config-import-result').html('<p class="hrefmaster-status-bar ' + cls + '">' + escHtml(msg) + '</p>');
                },
                error: function () {
                    $btn.prop('disabled', false).html('<span class="dashicons dashicons-upload"></span> Upload & Restore');
                    alert(i18n.error || 'Request failed.');
                }
            });
        });
    }

    /* ── Colour Scheme Picker ────────────────────────────────────── */

    function bindSchemePicker() {
        $(document).on('change', 'input[name="hrefmaster_color_scheme"]', function () {
            var scheme = $(this).val();
            $('.hrefmaster-wrap').attr('data-scheme', scheme);
            $('.hrefmaster-scheme-option').removeClass('hrefmaster-scheme-option--active');
            $(this).closest('.hrefmaster-scheme-option').addClass('hrefmaster-scheme-option--active');
        });
    }

    /* ── Apply Language Cluster ──────────────────────────────────── */

    function bindClusterApply() {
        if (!$('#hrefmaster-cluster-toggle').length) return;

        $('#hrefmaster-cluster-toggle').on('click', function () {
            var $panel = $('#hrefmaster-cluster-panel');
            var $icon  = $(this).find('.dashicons');
            var open   = $panel.is(':hidden');
            $panel.slideToggle(200);
            $icon.toggleClass('dashicons-arrow-down-alt2', !open)
                 .toggleClass('dashicons-arrow-up-alt2',   open);
            $(this).attr('aria-expanded', open ? 'true' : 'false');
            $(this).find('.hrefmaster-collapse-label').text(open ? 'Collapse' : 'Expand');
        });

        $('#hrefmaster-cluster-add-row').on('click', function () {
            var $first = $('#hrefmaster-cluster-rows .hrefmaster-cluster-row:first');
            var $clone = $first.clone();
            $clone.find('select').prop('selectedIndex', 0);
            $clone.find('input').val('');
            $('#hrefmaster-cluster-rows').append($clone);
        });

        $(document).on('click', '.hrefmaster-cluster-remove-row', function () {
            var $rows = $('#hrefmaster-cluster-rows .hrefmaster-cluster-row');
            if ($rows.length > 1) {
                $(this).closest('.hrefmaster-cluster-row').remove();
            }
        });

        $('#hrefmaster-cluster-apply').on('click', function () {
            var cluster = [];
            $('#hrefmaster-cluster-rows .hrefmaster-cluster-row').each(function () {
                var lang    = $(this).find('.hrefmaster-cluster-lang').val();
                var baseUrl = $(this).find('.hrefmaster-cluster-base').val().trim();
                if (lang && baseUrl) cluster.push({ lang: lang, base_url: baseUrl });
            });

            var postTypes = [];
            var taxonomies = [];
            $('.hrefmaster-cluster-type:checked').each(function () {
                if ($(this).data('kind') === 'taxonomy') {
                    taxonomies.push($(this).val());
                } else {
                    postTypes.push($(this).val());
                }
            });

            var mode = $('input[name="hrefmaster_cluster_mode"]:checked').val() || 'merge';
            var applyXdefault = $('#hrefmaster-cluster-xdefault').is(':checked') ? 'true' : 'false';

            if (!cluster.length)                       { alert('Add at least one language and base URL.'); return; }
            if (!postTypes.length && !taxonomies.length) { alert('Select at least one content type.'); return; }

            var confirmMsg = mode === 'overwrite'
                ? 'Overwrite existing hreflang tags for the cluster languages on all matching content. Continue?'
                : 'Add the cluster languages to all matching content, skipping any that already have a tag for each language. Continue?';
            if (!confirm(confirmMsg)) return;

            var $btn    = $(this).prop('disabled', true).text('Applying…');
            var $result = $('#hrefmaster-cluster-result').empty();

            $.post(ajaxUrl, {
                action:         'hrefmaster_apply_cluster',
                nonce:          nonce,
                cluster:        cluster,
                post_types:     postTypes,
                taxonomies:     taxonomies,
                mode:           mode,
                apply_xdefault: applyXdefault
            }, function (res) {
                $btn.prop('disabled', false).html('<span class="dashicons dashicons-update"></span> Apply Cluster');
                var cls = res.success ? 'hrefmaster-status-bar--success' : 'hrefmaster-status-bar--error';
                var msg = res.success ? res.data.message : (res.data || i18n.error || 'An error occurred.');
                $result.html('<p class="hrefmaster-status-bar ' + cls + '">' + escHtml(msg) + '</p>');
                if (res.success) bulkLoadPage();
            }).fail(function () {
                $btn.prop('disabled', false).html('<span class="dashicons dashicons-update"></span> Apply Cluster');
                $result.html('<p class="hrefmaster-status-bar hrefmaster-status-bar--error">Request failed.</p>');
            });
        });
    }

    /* ── Duplicate URL Detection ─────────────────────────────────── */

    function bindDuplicateCheck() {
        $('#hrefmaster-duplicate-check-btn').on('click', function () {
            var $btn     = $(this).prop('disabled', true).text('Checking…');
            var $results = $('#hrefmaster-duplicate-results').empty().show();

            $.post(ajaxUrl, { action: 'hrefmaster_check_duplicate_urls', nonce: nonce }, function (res) {
                $btn.prop('disabled', false)
                    .html('<span class="dashicons dashicons-search"></span> Check for Duplicate URLs');

                if (!res.success) {
                    $results.html('<p class="hrefmaster-status-bar hrefmaster-status-bar--error">' + escHtml(res.data || i18n.error) + '</p>');
                    return;
                }

                var d = res.data;

                if (d.count === 0) {
                    $results.html('<p class="hrefmaster-status-bar hrefmaster-status-bar--success">✓ No duplicate URLs found across ' + escHtml(String(d.scanned)) + ' item(s).</p>');
                    return;
                }

                var html = '<p class="hrefmaster-status-bar hrefmaster-status-bar--warning">⚠ ' +
                    d.count + ' duplicate URL(s) found — the same alternate URL is referenced by multiple posts. ' +
                    'Each alternate URL should be unique to one source page.</p>';

                html += '<table class="hrefmaster-table hrefmaster-duplicate-table">' +
                    '<thead><tr><th>Duplicate URL</th><th>Language</th><th>Claimed by</th></tr></thead><tbody>';

                d.conflicts.forEach(function (c) {
                    var rows = c.claimants.length;
                    c.claimants.forEach(function (cl, i) {
                        html += '<tr>';
                        if (i === 0) {
                            html += '<td rowspan="' + rows + '" class="hrefmaster-dup-url"><code>' + escHtml(c.url) + '</code></td>';
                        }
                        html += '<td><span class="hrefmaster-badge">' + escHtml(cl.lang) + '</span></td>';
                        html += '<td><strong>' + escHtml(cl.title) + '</strong> ' +
                            '<span class="hrefmaster-badge hrefmaster-badge--muted">' + escHtml(cl.type) + '</span></td>';
                        html += '</tr>';
                    });
                });

                html += '</tbody></table>';
                $results.html(html);
            }).fail(function () {
                $btn.prop('disabled', false)
                    .html('<span class="dashicons dashicons-search"></span> Check for Duplicate URLs');
                $results.html('<p class="hrefmaster-status-bar hrefmaster-status-bar--error">Request failed.</p>');
            });
        });
    }

    /* ── Persistent Validation Log ───────────────────────────────── */

    function saveValidationLog(bvData, total) {
        var results = bvData.map(function (bd) {
            return {
                title:     bd.item.title || '',
                url:       bd.item.url   || '',
                tag_count: (bd.item.tags || []).length,
                issues:    bd.issues     || []
            };
        });
        // Fire-and-forget — no UI feedback; failure is non-critical.
        $.post(ajaxUrl, {
            action:  'hrefmaster_save_validation_log',
            nonce:   nonce,
            results: results,
            total:   total
        });
    }

    function bindClearLog() {
        $(document).on('click', '#hrefmaster-clear-log', function () {
            var $btn = $(this).prop('disabled', true);
            $.post(ajaxUrl, { action: 'hrefmaster_clear_validation_log', nonce: nonce }, function (res) {
                if (res.success) {
                    $('#hrefmaster-stored-log').slideUp(200, function () { $(this).remove(); });
                    if (!$('#hrefmaster-no-log').length) {
                        $('#hrefmaster-stored-log').closest('.hrefmaster-card')
                            .find('.hrefmaster-bv-controls')
                            .after('<p id="hrefmaster-no-log" class="hrefmaster-description" style="margin-top:12px;font-style:italic;">No validation log yet — run Bulk Validation to generate one.</p>');
                    }
                } else {
                    $btn.prop('disabled', false);
                }
            }).fail(function () { $btn.prop('disabled', false); });
        });
    }

    /* ── Helpers ──────────────────────────────────────────────────── */

    function escHtml(str) {
        var el = document.createElement('span');
        el.textContent = str || '';
        return el.innerHTML;
    }

    function safeHref(url) {
        if (!url || typeof url !== 'string') return '#';
        var trimmed = url.replace(/^\s+/, '').toLowerCase();
        if (/^(javascript|data|vbscript|blob)\s*:/i.test(trimmed)) return '#';
        return escHtml(url);
    }

    function isValidLangCode(code) {
        if (code === 'x-default') return true;
        // BCP 47: language[-script][-region] per Google spec.
        return /^[a-z]{2,3}(-[A-Z][a-z]{3})?(-[A-Za-z]{2})?$/i.test(code.replace(/_/g, '-'));
    }

    /* ── Init ────────────────────────────────────────────────────── */

    $(function () {
        bindRowButtons();
        bindEraseAll();
        bindBulkEditor();
        bindImport();
        bindValidation();
        bindSchemePicker();
        bindClusterApply();
        bindDuplicateCheck();
        bindClearLog();
        bindLangDedup();
        bindConfigImport();

        // Run initial dedup pass on every meta box already on the page.
        $('.href-container, .href-container-cat, .term-hreflang-data').each(function () {
            refreshContainerDedup($(this));
        });

        /* ── Front Page Tags (Settings tab) ───────────────────── */
        $('#hrefmaster-add-front-row').on('click', function () {
            var $tbody = $('#hrefmaster-front-tags tbody');
            var $last  = $tbody.find('tr:last');
            var $clone = $last.clone();
            $clone.find('select').prop('selectedIndex', 0);
            $clone.find('input[type="url"]').val('');
            $tbody.append($clone);
        });
        $(document).on('click', '.hrefmaster-remove-front-row', function () {
            var $tbody = $(this).closest('tbody');
            if ($tbody.find('tr').length > 1) {
                $(this).closest('tr').remove();
            } else {
                var $row = $(this).closest('tr');
                $row.find('select').prop('selectedIndex', 0);
                $row.find('input[type="url"]').val('');
            }
        });
    });

})(jQuery);
