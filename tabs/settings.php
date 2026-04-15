<?php
/**
 * HrefMaster – Settings Tab
 *
 * @package HrefMaster
 * @since   3.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$current_scheme   = get_option( 'hrefmaster_color_scheme', 'ocean' );
$admin_bar        = get_option( 'hrefmaster_enable_admin_bar', 'false' );
$html_lang        = get_option( 'hrefmaster_enable_html_lang', 'false' );
$woo_shop         = get_option( 'hrefmaster_woo_shop_page', 'false' );
$woo_active       = in_array( 'woocommerce/woocommerce.php', apply_filters( 'active_plugins', get_option( 'active_plugins', array() ) ), true );
$rankmath_active  = hrefmaster_is_rank_math_active();
$rankmath_sitemap = get_option( 'hrefmaster_rankmath_sitemap', 'false' );
$bulk_per_page    = (int) get_option( 'hrefmaster_bulk_per_page', 50 );
$config_export_url = wp_nonce_url( admin_url( 'admin-ajax.php?action=hrefmaster_export_config' ), 'hrefmaster_nonce', '_wpnonce' );
?>

<form action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>" method="post">
    <?php settings_fields( 'hrefmaster-settings' ); ?>

    <!-- Hidden: preserve content types from dashboard. -->
    <?php
    $saved_types = get_option( 'hrefmaster_post_types', array() );
    if ( is_array( $saved_types ) ) {
        foreach ( $saved_types as $type ) {
            echo '<input type="hidden" name="hrefmaster_post_types[]" value="' . esc_attr( $type ) . '" />';
        }
    }
    ?>

    <div class="hrefmaster-card">
        <h2><?php esc_html_e( 'Appearance', 'hrefmaster' ); ?></h2>
        <p class="hrefmaster-description"><?php esc_html_e( 'Choose a colour scheme for the HrefMaster admin interface.', 'hrefmaster' ); ?></p>

        <div class="hrefmaster-scheme-grid">
            <?php
            $schemes = array(
                'ocean'    => array( 'label' => __( 'Ocean', 'hrefmaster' ),    'colors' => array( '#0f5e8a', '#f97316' ) ),
                'slate'    => array( 'label' => __( 'Slate', 'hrefmaster' ),    'colors' => array( '#475569', '#6366f1' ) ),
                'emerald'  => array( 'label' => __( 'Emerald', 'hrefmaster' ),  'colors' => array( '#065f46', '#d97706' ) ),
                'midnight' => array( 'label' => __( 'Midnight', 'hrefmaster' ), 'colors' => array( '#7c3aed', '#ec4899' ) ),
            );
            foreach ( $schemes as $key => $scheme ) :
            ?>
                <label class="hrefmaster-scheme-option <?php echo esc_attr( $current_scheme === $key ? 'hrefmaster-scheme-option--active' : '' ); ?>">
                    <input type="radio" name="hrefmaster_color_scheme" value="<?php echo esc_attr( $key ); ?>"<?php checked( $current_scheme, $key ); ?> />
                    <span class="hrefmaster-scheme-preview">
                        <span class="hrefmaster-scheme-swatch" style="background:<?php echo esc_attr( $scheme['colors'][0] ); ?>"></span>
                        <span class="hrefmaster-scheme-swatch" style="background:<?php echo esc_attr( $scheme['colors'][1] ); ?>"></span>
                    </span>
                    <span class="hrefmaster-scheme-label"><?php echo esc_html( $scheme['label'] ); ?></span>
                </label>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="hrefmaster-card">
        <h2><?php esc_html_e( 'General', 'hrefmaster' ); ?></h2>

        <table class="form-table">
            <tr>
                <th scope="row"><?php esc_html_e( 'Admin Bar Link', 'hrefmaster' ); ?></th>
                <td>
                    <label class="hrefmaster-toggle">
                        <input type="hidden" name="hrefmaster_enable_admin_bar" value="false" />
                        <input type="checkbox" name="hrefmaster_enable_admin_bar" value="true"<?php checked( $admin_bar, 'true' ); ?> />
                        <span class="hrefmaster-toggle__slider"></span>
                    </label>
                    <p class="description"><?php esc_html_e( 'Show a quick-access HrefMaster link in the WordPress admin bar.', 'hrefmaster' ); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e( 'HTML Lang Attribute', 'hrefmaster' ); ?></th>
                <td>
                    <label class="hrefmaster-toggle">
                        <input type="hidden" name="hrefmaster_enable_html_lang" value="false" />
                        <input type="checkbox" name="hrefmaster_enable_html_lang" value="true"<?php checked( $html_lang, 'true' ); ?> />
                        <span class="hrefmaster-toggle__slider"></span>
                    </label>
                    <p class="description"><?php esc_html_e( 'Enable per-post/page override of the <html lang=""> attribute for improved SEO.', 'hrefmaster' ); ?></p>
                </td>
            </tr>
            <?php if ( $woo_active ) : ?>
            <tr>
                <th scope="row"><?php esc_html_e( 'WooCommerce Shop Page', 'hrefmaster' ); ?></th>
                <td>
                    <label class="hrefmaster-toggle">
                        <input type="hidden" name="hrefmaster_woo_shop_page" value="false" />
                        <input type="checkbox" name="hrefmaster_woo_shop_page" value="true"<?php checked( $woo_shop, 'true' ); ?> />
                        <span class="hrefmaster-toggle__slider"></span>
                    </label>
                    <p class="description"><?php esc_html_e( 'Output hreflang tags on the WooCommerce main shop page.', 'hrefmaster' ); ?></p>
                </td>
            </tr>
            <?php endif; ?>
            <tr>
                <th scope="row"><?php esc_html_e( 'Bulk Editor — Items per Page', 'hrefmaster' ); ?></th>
                <td>
                    <select name="hrefmaster_bulk_per_page" id="hrefmaster_bulk_per_page">
                        <?php foreach ( array( 25, 50, 100 ) as $n ) : ?>
                            <option value="<?php echo esc_attr( $n ); ?>"<?php selected( $bulk_per_page, $n ); ?>><?php echo esc_html( $n ); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <p class="description"><?php esc_html_e( 'Number of posts shown per page in the Bulk Editor.', 'hrefmaster' ); ?></p>
                </td>
            </tr>
            <?php if ( $rankmath_active ) : ?>            <tr>
                <th scope="row"><?php esc_html_e( 'Rank Math Sitemap Hreflang', 'hrefmaster' ); ?></th>
                <td>
                    <label class="hrefmaster-toggle">
                        <input type="hidden" name="hrefmaster_rankmath_sitemap" value="false" />
                        <input type="checkbox" name="hrefmaster_rankmath_sitemap" value="true"<?php checked( $rankmath_sitemap, 'true' ); ?> />
                        <span class="hrefmaster-toggle__slider"></span>
                    </label>
                    <p class="description"><?php esc_html_e( 'Inject hreflang <xhtml:link> entries into Rank Math\'s XML sitemaps. When enabled, Rank Math\'s sitemap cache is automatically disabled so hreflang changes appear immediately.', 'hrefmaster' ); ?></p>
                </td>
            </tr>
            <?php elseif ( ! $rankmath_active ) : ?>
            <tr>
                <th scope="row"><?php esc_html_e( 'XML Sitemap Hreflang', 'hrefmaster' ); ?></th>
                <td>
                    <p class="description"><?php esc_html_e( 'Install and activate Rank Math SEO to enable hreflang injection into XML sitemaps.', 'hrefmaster' ); ?></p>
                </td>
            </tr>
            <?php endif; ?>
        </table>
    </div>

    <div class="hrefmaster-card">
        <h2><?php esc_html_e( 'Front Page Hreflang Tags', 'hrefmaster' ); ?></h2>
        <p class="hrefmaster-description">
            <?php
            $reading_display = get_option( 'show_on_front' );
            $front_page_id   = (int) get_option( 'page_on_front' );
            if ( 'page' === $reading_display && $front_page_id > 0 ) :
                printf(
                    /* translators: %s: page edit link */
                    esc_html__( 'Your homepage is a static page. Edit hreflang tags directly on %s.', 'hrefmaster' ),
                    '<a href="' . esc_url( get_edit_post_link( $front_page_id ) ) . '">' . esc_html( get_the_title( $front_page_id ) ) . '</a>'
                );
            else :
                esc_html_e( 'Your homepage displays your latest posts, so there is no page to attach hreflang tags to. Add them here instead.', 'hrefmaster' );
            endif;
            ?>
        </p>
        <?php
        $front_tags  = get_option( 'hrefmaster_front_page_tags', array() );
        $show_fields = ( 'posts' === $reading_display || 0 === $front_page_id );
        if ( $show_fields ) :
            global $hrefmaster_languages;
        ?>
            <input type="hidden" name="hrefmaster_front_page_tags" value="1" />
            <table class="hrefmaster-tag-table" id="hrefmaster-front-tags">
                <thead>
                    <tr>
                        <th style="width:35%"><?php esc_html_e( 'Language', 'hrefmaster' ); ?></th>
                        <th><?php esc_html_e( 'URL', 'hrefmaster' ); ?></th>
                        <th style="width:40px"></th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ( ! empty( $front_tags ) ) :
                        foreach ( $front_tags as $lang => $url ) :
                    ?>
                        <tr>
                            <td>
                                <select name="hrefmaster_front_page_tags_lang[]">
                                    <option value=""><?php esc_html_e( 'Select one', 'hrefmaster' ); ?></option>
                                    <?php foreach ( $hrefmaster_languages as $code => $data ) :
                                        $label = isset( $data['english_name'] ) ? $data['english_name'] : $code;
                                        $hreflang = str_replace( '_', '-', $code );
                                    ?>
                                        <option value="<?php echo esc_attr( $hreflang ); ?>"<?php selected( $lang, $hreflang ); ?>><?php echo esc_html( $label ); ?> (<?php echo esc_html( $hreflang ); ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td><input type="url" name="hrefmaster_front_page_tags_url[]" value="<?php echo esc_url( $url ); ?>" class="regular-text" placeholder="https://" /></td>
                            <td><button type="button" class="button hrefmaster-remove-front-row" title="<?php esc_attr_e( 'Remove', 'hrefmaster' ); ?>">&times;</button></td>
                        </tr>
                    <?php
                        endforeach;
                    else :
                    ?>
                        <tr>
                            <td>
                                <select name="hrefmaster_front_page_tags_lang[]">
                                    <option value=""><?php esc_html_e( 'Select one', 'hrefmaster' ); ?></option>
                                    <?php foreach ( $hrefmaster_languages as $code => $data ) :
                                        $label = isset( $data['english_name'] ) ? $data['english_name'] : $code;
                                        $hreflang = str_replace( '_', '-', $code );
                                    ?>
                                        <option value="<?php echo esc_attr( $hreflang ); ?>"><?php echo esc_html( $label ); ?> (<?php echo esc_html( $hreflang ); ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td><input type="url" name="hrefmaster_front_page_tags_url[]" value="" class="regular-text" placeholder="https://" /></td>
                            <td><button type="button" class="button hrefmaster-remove-front-row" title="<?php esc_attr_e( 'Remove', 'hrefmaster' ); ?>">&times;</button></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
            <p><button type="button" class="button" id="hrefmaster-add-front-row">+ <?php esc_html_e( 'Add Row', 'hrefmaster' ); ?></button></p>
        <?php endif; ?>
    </div>

    <?php submit_button( __( 'Save Settings', 'hrefmaster' ), 'primary hrefmaster-btn' ); ?>
</form>

<!-- ── Configuration Export / Import ──────────────────────────────── -->

<div class="hrefmaster-card">
    <h2><?php esc_html_e( 'Export / Import Configuration', 'hrefmaster' ); ?></h2>
    <p class="hrefmaster-description">
        <?php esc_html_e( 'Back up your plugin settings or copy them to another site. This transfers configuration only — not hreflang tag data. Use Export/Import CSV in the Bulk Editor for tag data.', 'hrefmaster' ); ?>
    </p>

    <table class="form-table">
        <tr>
            <th scope="row"><?php esc_html_e( 'Export Settings', 'hrefmaster' ); ?></th>
            <td>
                <a href="<?php echo esc_url( $config_export_url ); ?>" class="button hrefmaster-btn">
                    <span class="dashicons dashicons-download"></span>
                    <?php esc_html_e( 'Download settings.json', 'hrefmaster' ); ?>
                </a>
                <p class="description"><?php esc_html_e( 'Downloads a JSON file with all current plugin settings.', 'hrefmaster' ); ?></p>
            </td>
        </tr>
        <tr>
            <th scope="row"><?php esc_html_e( 'Import Settings', 'hrefmaster' ); ?></th>
            <td>
                <div class="hrefmaster-import-row">
                    <input type="file" id="hrefmaster-config-import-file" accept=".json" />
                    <button type="button" class="button hrefmaster-btn hrefmaster-btn--primary" id="hrefmaster-config-import-btn" disabled>
                        <span class="dashicons dashicons-upload"></span>
                        <?php esc_html_e( 'Upload & Restore', 'hrefmaster' ); ?>
                    </button>
                </div>
                <p class="description"><?php esc_html_e( 'Upload a JSON file previously exported from HrefMaster. Existing settings will be overwritten.', 'hrefmaster' ); ?></p>
                <div id="hrefmaster-config-import-result" style="margin-top:8px;"></div>
            </td>
        </tr>
    </table>
</div>
