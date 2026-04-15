<?php
/**
 * HrefMaster – Bulk Editor Tab (paginated)
 *
 * @package HrefMaster
 * @since   3.2.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

global $hrefmaster_languages;
$languages_json = wp_json_encode( array_map( function( $lang, $data ) {
    return array( 'code' => str_replace( '_', '-', $lang ), 'name' => $data['english_name'] ?? $lang );
}, array_keys( $hrefmaster_languages ), array_values( $hrefmaster_languages ) ) );
$export_url = wp_nonce_url( admin_url( 'admin-ajax.php?action=hrefmaster_export_csv' ), 'hrefmaster_nonce', '_wpnonce' );
?>

<div class="hrefmaster-card">
    <div class="hrefmaster-card__header">
        <h2><?php esc_html_e( 'Bulk Editor', 'hrefmaster' ); ?></h2>
        <div class="hrefmaster-card__actions">
            <a href="<?php echo esc_url( $export_url ); ?>" class="button hrefmaster-btn" id="hrefmaster-export-btn">
                <span class="dashicons dashicons-download"></span>
                <?php esc_html_e( 'Export CSV', 'hrefmaster' ); ?>
            </a>
            <button type="button" class="button hrefmaster-btn" id="hrefmaster-import-toggle">
                <span class="dashicons dashicons-upload"></span>
                <?php esc_html_e( 'Import CSV', 'hrefmaster' ); ?>
            </button>
            <button type="button" class="button hrefmaster-btn hrefmaster-btn--primary" id="hrefmaster-bulk-save">
                <span class="dashicons dashicons-saved"></span>
                <?php esc_html_e( 'Save All Changes', 'hrefmaster' ); ?>
            </button>
        </div>
    </div>
    <p class="hrefmaster-description"><?php esc_html_e( 'Edit hreflang tags across all your content from one place. Changes apply to the visible rows.', 'hrefmaster' ); ?></p>

    <!-- Import panel (hidden by default) -->
    <div id="hrefmaster-import-panel" class="hrefmaster-import-panel" style="display:none;">
        <p class="hrefmaster-description"><?php esc_html_e( 'Upload a CSV with columns: object_id, object_type, title, page_url, hreflang_lang, hreflang_url. Use "Export CSV" to get the format.', 'hrefmaster' ); ?></p>
        <div class="hrefmaster-import-row">
            <input type="file" id="hrefmaster-import-file" accept=".csv" />
            <button type="button" class="button hrefmaster-btn hrefmaster-btn--primary" id="hrefmaster-import-btn" disabled>
                <span class="dashicons dashicons-upload"></span>
                <?php esc_html_e( 'Upload & Import', 'hrefmaster' ); ?>
            </button>
        </div>
        <div id="hrefmaster-import-result"></div>
    </div>

    <!-- Search + pagination controls -->
    <div class="hrefmaster-bulk-controls">
        <input type="text" id="hrefmaster-bulk-search" placeholder="<?php esc_attr_e( 'Search by title…', 'hrefmaster' ); ?>" class="hrefmaster-input" />
        <div class="hrefmaster-bulk-paging">
            <label class="hrefmaster-per-page-label" for="hrefmaster-bulk-per-page"><?php esc_html_e( 'Per page:', 'hrefmaster' ); ?></label>
            <select id="hrefmaster-bulk-per-page" class="hrefmaster-per-page-select">
                <?php foreach ( array( 25, 50, 100 ) as $n ) : ?>
                    <option value="<?php echo esc_attr( $n ); ?>"<?php selected( (int) get_option( 'hrefmaster_bulk_per_page', 50 ), $n ); ?>><?php echo esc_html( $n ); ?></option>
                <?php endforeach; ?>
            </select>
            <span id="hrefmaster-bulk-info"></span>
            <button type="button" class="button" id="hrefmaster-bulk-prev" disabled>&laquo; <?php esc_html_e( 'Prev', 'hrefmaster' ); ?></button>
            <button type="button" class="button" id="hrefmaster-bulk-next" disabled><?php esc_html_e( 'Next', 'hrefmaster' ); ?> &raquo;</button>
        </div>
    </div>

    <!-- Table -->
    <div class="hrefmaster-bulk-table-wrap">
        <table class="hrefmaster-table" id="hrefmaster-bulk-table">
            <thead>
                <tr>
                    <th class="hrefmaster-table__col--title"><?php esc_html_e( 'Title', 'hrefmaster' ); ?></th>
                    <th class="hrefmaster-table__col--type"><?php esc_html_e( 'Type', 'hrefmaster' ); ?></th>
                    <th class="hrefmaster-table__col--tags"><?php esc_html_e( 'Hreflang Tags', 'hrefmaster' ); ?></th>
                </tr>
            </thead>
            <tbody id="hrefmaster-bulk-tbody"></tbody>
        </table>
        <div id="hrefmaster-bulk-loading" class="hrefmaster-loading"><?php esc_html_e( 'Loading…', 'hrefmaster' ); ?></div>
        <div id="hrefmaster-bulk-empty" class="hrefmaster-empty" style="display:none;">
            <span class="dashicons dashicons-info-outline"></span>
            <p><?php esc_html_e( 'No content found. Enable content types on the Dashboard tab first.', 'hrefmaster' ); ?></p>
        </div>
    </div>
</div>

<!-- Hidden data for JS -->
<script type="text/javascript">
    window.hrefmasterBulkLanguages = <?php echo $languages_json; ?>;
</script>

<!-- ── Apply Language Cluster ────────────────────────────────────── -->

<?php
// Split enabled types into post types and taxonomies.
$enabled_types    = get_option( 'hrefmaster_post_types', array() );
$all_tax_names    = array_keys( get_taxonomies( array( 'public' => true ), 'objects' ) );
$cluster_posts    = array_filter( (array) $enabled_types, function ( $t ) use ( $all_tax_names ) {
    return ! in_array( $t, $all_tax_names, true ) && post_type_exists( $t );
} );
$cluster_taxes    = array_filter( (array) $enabled_types, function ( $t ) use ( $all_tax_names ) {
    return in_array( $t, $all_tax_names, true );
} );
$has_cluster_types = ! empty( $cluster_posts ) || ! empty( $cluster_taxes );
?>

<div class="hrefmaster-card" id="hrefmaster-cluster-card">
    <div class="hrefmaster-card__header">
        <h2><?php esc_html_e( 'Apply Language Cluster', 'hrefmaster' ); ?></h2>
        <button type="button" class="button hrefmaster-btn hrefmaster-collapse-toggle" id="hrefmaster-cluster-toggle" aria-expanded="false">
            <span class="dashicons dashicons-arrow-down-alt2"></span>
            <span class="hrefmaster-collapse-label"><?php esc_html_e( 'Expand', 'hrefmaster' ); ?></span>
        </button>
    </div>
    <p class="hrefmaster-description">
        <?php esc_html_e( 'Add a language to all posts at once. Pick the language, enter the base URL of the alternate site, and the plugin automatically appends each post\'s path.', 'hrefmaster' ); ?>
    </p>

    <div id="hrefmaster-cluster-panel" style="display:none;">

        <div class="hrefmaster-cluster-hint">
            <?php esc_html_e( 'Example: if your post lives at example.com/blog/my-post/ and you enter https://fr.example.com — the hreflang URL becomes https://fr.example.com/blog/my-post/', 'hrefmaster' ); ?>
        </div>

        <!-- Language / base URL rows -->
        <div id="hrefmaster-cluster-rows">
            <div class="hrefmaster-cluster-row">
                <select class="hrefmaster-cluster-lang">
                    <option value=""><?php esc_html_e( 'Select language…', 'hrefmaster' ); ?></option>
                    <?php foreach ( $hrefmaster_languages as $code => $data ) :
                        if ( $code === 'x-default' ) continue;
                        $label = isset( $data['english_name'] ) ? $data['english_name'] : $code;
                    ?>
                        <option value="<?php echo esc_attr( str_replace( '_', '-', $code ) ); ?>"><?php echo esc_html( $label ); ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="url" class="hrefmaster-cluster-base hrefmaster-input" placeholder="https://ms.example.com" />
                <button type="button" class="button hrefmaster-cluster-remove-row" title="<?php esc_attr_e( 'Remove', 'hrefmaster' ); ?>">
                    <span class="dashicons dashicons-no-alt"></span>
                </button>
            </div>
        </div>

        <button type="button" class="button" id="hrefmaster-cluster-add-row" style="margin-top:8px;">
            <span class="dashicons dashicons-plus-alt2"></span>
            <?php esc_html_e( 'Add Language', 'hrefmaster' ); ?>
        </button>

        <hr class="hrefmaster-divider" />

        <!-- Post type / taxonomy selection -->
        <p><strong><?php esc_html_e( 'Apply to:', 'hrefmaster' ); ?></strong></p>
        <?php if ( ! $has_cluster_types ) : ?>
            <p class="hrefmaster-description"><?php esc_html_e( 'No content types enabled. Enable them on the Dashboard tab first.', 'hrefmaster' ); ?></p>
        <?php else : ?>
        <div class="hrefmaster-checkbox-grid">
            <?php foreach ( $cluster_posts as $type ) :
                $pt_obj = get_post_type_object( $type );
                $label  = $pt_obj ? $pt_obj->label : $type;
            ?>
            <label class="hrefmaster-checkbox">
                <input type="checkbox" class="hrefmaster-cluster-type" value="<?php echo esc_attr( $type ); ?>" data-kind="post" checked />
                <span><?php echo esc_html( $label ); ?></span>
            </label>
            <?php endforeach; ?>
            <?php foreach ( $cluster_taxes as $tax ) :
                $tax_obj = get_taxonomy( $tax );
                $label   = $tax_obj ? $tax_obj->label : $tax;
            ?>
            <label class="hrefmaster-checkbox">
                <input type="checkbox" class="hrefmaster-cluster-type" value="<?php echo esc_attr( $tax ); ?>" data-kind="taxonomy" checked />
                <span><?php echo esc_html( $label ); ?></span>
            </label>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Mode -->
        <p style="margin-top:14px;"><strong><?php esc_html_e( 'Mode:', 'hrefmaster' ); ?></strong></p>
        <p>
            <label>
                <input type="radio" name="hrefmaster_cluster_mode" value="merge" checked />
                <?php esc_html_e( 'Merge — skip posts that already have a tag for this language', 'hrefmaster' ); ?>
            </label>
            <br />
            <label style="margin-top:6px; display:inline-block;">
                <input type="radio" name="hrefmaster_cluster_mode" value="overwrite" />
                <?php esc_html_e( 'Overwrite — replace existing tags for these languages', 'hrefmaster' ); ?>
            </label>
        </p>

        <label class="hrefmaster-checkbox-inline" style="margin-top:10px;">
            <input type="checkbox" id="hrefmaster-cluster-xdefault" checked />
            <?php esc_html_e( 'Also set x-default on each post (pointing to the post\'s own URL)', 'hrefmaster' ); ?>
        </label>

        <p style="margin-top:16px;">
            <button type="button" class="button hrefmaster-btn hrefmaster-btn--primary" id="hrefmaster-cluster-apply">
                <span class="dashicons dashicons-update"></span>
                <?php esc_html_e( 'Apply Cluster', 'hrefmaster' ); ?>
            </button>
        </p>

        <div id="hrefmaster-cluster-result" style="margin-top:12px;"></div>
    </div>
</div>

<!-- ── Bulk Editor ────────────────────────────────────────────────── -->
