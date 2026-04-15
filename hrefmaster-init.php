<?php
/**
 * HrefMaster – Initialisation
 *
 * @package HrefMaster
 * @since   3.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ── Includes ─────────────────────────────────────────────────────── */

$includes = array(
    'includes/notices.php',
    'includes/variables.php',
    'includes/functions.php',
);

foreach ( $includes as $inc ) {
    $path = HREFMASTER_PATH . $inc;
    if ( file_exists( $path ) ) {
        require_once $path;
    } else {
        wp_die(
            sprintf(
                /* translators: %s: missing file path */
                esc_html__( 'HrefMaster: required file %s is missing.', 'hrefmaster' ),
                '<code>' . esc_html( $inc ) . '</code>'
            )
        );
    }
}

/* ── Text Domain ──────────────────────────────────────────────────── */

add_action( 'init', 'hrefmaster_load_textdomain' );

function hrefmaster_load_textdomain() {
    load_plugin_textdomain(
        'hrefmaster',
        false,
        dirname( HREFMASTER_BASENAME ) . '/languages'
    );
}

/* ── Admin Assets ─────────────────────────────────────────────────── */

add_action( 'admin_enqueue_scripts', 'hrefmaster_enqueue_admin_assets' );

function hrefmaster_enqueue_admin_assets( $hook ) {
    if ( ! is_admin() || ! is_user_logged_in() ) {
        return;
    }

    // Load on our settings page, post editor screens, and post list tables.
    $dominated = ( strpos( $hook, 'hrefmaster' ) !== false )
              || in_array( $hook, array( 'post.php', 'post-new.php', 'edit-tags.php', 'term.php', 'edit.php' ), true );

    if ( ! $dominated ) {
        return;
    }

    wp_enqueue_style(
        'hrefmaster-admin',
        HREFMASTER_URL . 'assets/css/hrefmaster-admin.css',
        array(),
        HREFMASTER_VERSION
    );

    wp_enqueue_script(
        'hrefmaster-admin',
        HREFMASTER_URL . 'assets/js/hrefmaster-admin.js',
        array( 'jquery' ),
        HREFMASTER_VERSION,
        true
    );

    wp_localize_script( 'hrefmaster-admin', 'hrefmaster', array(
        'ajax_url'     => admin_url( 'admin-ajax.php' ),
        'nonce'        => wp_create_nonce( 'hrefmaster_nonce' ),
        'bulk_per_page' => (int) get_option( 'hrefmaster_bulk_per_page', 50 ),
        'i18n'         => array(
            'confirm_erase'      => __( 'Warning! This will permanently delete ALL hreflang tags from every post, page, and taxonomy term. This cannot be undone. Continue?', 'hrefmaster' ),
            'confirm_bulk_save'  => __( 'Save all changes to hreflang tags?', 'hrefmaster' ),
            'saved'              => __( 'Saved.', 'hrefmaster' ),
            'error'              => __( 'An error occurred. Please try again.', 'hrefmaster' ),
            'validating'         => __( 'Validating…', 'hrefmaster' ),
            'valid'              => __( 'Valid', 'hrefmaster' ),
            'invalid'            => __( 'Invalid', 'hrefmaster' ),
        ),
    ) );

    wp_enqueue_script(
        'hrefmaster-notify',
        HREFMASTER_URL . 'assets/js/hrefmaster-notify.js',
        array( 'jquery' ),
        HREFMASTER_VERSION,
        true
    );
}

/* ── Register Settings ────────────────────────────────────────────── */

add_action( 'admin_init', 'hrefmaster_register_settings' );

function hrefmaster_register_settings() {
    register_setting( 'hrefmaster-settings', 'hrefmaster_post_types', array(
        'type'              => 'array',
        'sanitize_callback' => 'hrefmaster_sanitize_post_types',
        'default'           => array(),
    ) );
    register_setting( 'hrefmaster-settings', 'hrefmaster_enable_admin_bar', array(
        'type'              => 'string',
        'sanitize_callback' => 'sanitize_text_field',
        'default'           => 'false',
    ) );
    register_setting( 'hrefmaster-settings', 'hrefmaster_enable_html_lang', array(
        'type'              => 'string',
        'sanitize_callback' => 'sanitize_text_field',
        'default'           => 'false',
    ) );
    register_setting( 'hrefmaster-settings', 'hrefmaster_woo_shop_page', array(
        'type'              => 'string',
        'sanitize_callback' => 'sanitize_text_field',
        'default'           => 'false',
    ) );
    register_setting( 'hrefmaster-settings', 'hrefmaster_color_scheme', array(
        'type'              => 'string',
        'sanitize_callback' => 'sanitize_text_field',
        'default'           => 'ocean',
    ) );
    register_setting( 'hrefmaster-settings', 'hrefmaster_front_page_tags', array(
        'type'              => 'array',
        'sanitize_callback' => 'hrefmaster_sanitize_front_page_tags',
        'default'           => array(),
    ) );
    register_setting( 'hrefmaster-settings', 'hrefmaster_rankmath_sitemap', array(
        'type'              => 'string',
        'sanitize_callback' => 'sanitize_text_field',
        'default'           => 'false',
    ) );
    register_setting( 'hrefmaster-settings', 'hrefmaster_bulk_per_page', array(
        'type'              => 'integer',
        'sanitize_callback' => 'hrefmaster_sanitize_bulk_per_page',
        'default'           => 50,
    ) );
}

/**
 * Sanitize bulk editor per-page setting.
 * Allowed values: 25, 50, 100. Defaults to 50 for any other input.
 */
function hrefmaster_sanitize_bulk_per_page( $input ) {
    $allowed = array( 25, 50, 100 );
    $val     = absint( $input );
    return in_array( $val, $allowed, true ) ? $val : 50;
}

function hrefmaster_sanitize_post_types( $input ) {
    if ( ! is_array( $input ) ) {
        return array();
    }
    return array_map( 'sanitize_text_field', $input );
}

/**
 * Sanitize front page hreflang tags.
 *
 * The settings form sends parallel arrays (lang[] and url[]).
 * This callback reads them from $_POST and assembles the keyed array.
 */
function hrefmaster_sanitize_front_page_tags( $input ) {
    $clean = array();
    if ( ! isset( $_POST['hrefmaster_front_page_tags_lang'] ) ) {
        return $clean;
    }
    $langs = array_map( 'sanitize_text_field', wp_unslash( $_POST['hrefmaster_front_page_tags_lang'] ) );
    $urls  = isset( $_POST['hrefmaster_front_page_tags_url'] )
        ? array_map( 'esc_url_raw', wp_unslash( $_POST['hrefmaster_front_page_tags_url'] ) )
        : array();

    foreach ( $langs as $i => $lang ) {
        $url = isset( $urls[ $i ] ) ? $urls[ $i ] : '';
        if ( ! empty( $lang ) && ! empty( $url ) && $lang !== 'Select one' && hrefmaster_is_valid_lang_code( $lang ) ) {
            $clean[ $lang ] = $url;
        }
    }
    return $clean;
}

/* ── Admin Menu ───────────────────────────────────────────────────── */

add_action( 'admin_menu', 'hrefmaster_admin_menu' );

function hrefmaster_admin_menu() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }
    add_menu_page(
        __( 'HrefMaster', 'hrefmaster' ),
        __( 'HrefMaster', 'hrefmaster' ),
        'manage_options',
        'hrefmaster',
        'hrefmaster_render_admin_page',
        'dashicons-translation',
        80
    );
}

function hrefmaster_render_admin_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'Unauthorised.', 'hrefmaster' ) );
    }
    include_once HREFMASTER_PATH . 'hrefmaster-admin.php';
}

/* ── Plugin Action Links ──────────────────────────────────────────── */

add_filter( 'plugin_action_links_' . HREFMASTER_BASENAME, 'hrefmaster_action_links' );

function hrefmaster_action_links( $links ) {
    $settings = '<a href="' . esc_url( admin_url( 'admin.php?page=hrefmaster' ) ) . '">'
              . esc_html__( 'Settings', 'hrefmaster' ) . '</a>';
    array_unshift( $links, $settings );
    return $links;
}

/* ── Admin Bar Link ───────────────────────────────────────────────── */

if ( get_option( 'hrefmaster_enable_admin_bar', 'false' ) === 'true' ) {
    add_action( 'wp_before_admin_bar_render', 'hrefmaster_admin_bar' );
}

function hrefmaster_admin_bar() {
    if ( ! is_admin() ) {
        return;
    }
    global $wp_admin_bar;
    $wp_admin_bar->add_node( array(
        'id'    => 'hrefmaster',
        'title' => '<span class="ab-icon dashicons dashicons-translation" style="margin-top:2px"></span> HrefMaster',
        'href'  => admin_url( 'admin.php?page=hrefmaster' ),
    ) );
}

/* ── Post List: Hreflang Status Column ────────────────────────────── */

add_action( 'admin_init', 'hrefmaster_register_list_columns' );

function hrefmaster_register_list_columns() {
    $types = get_option( 'hrefmaster_post_types', array() );
    if ( ! is_array( $types ) || empty( $types ) ) {
        return;
    }
    foreach ( $types as $type ) {
        if ( post_type_exists( $type ) ) {
            add_filter( "manage_{$type}_posts_columns",       'hrefmaster_add_status_column' );
            add_action( "manage_{$type}_posts_custom_column", 'hrefmaster_render_status_column', 10, 2 );
        }
    }
}

/**
 * Append the Hreflang column header to the post list table.
 *
 * Uses a dashicon so the column stays narrow; the full label appears
 * on hover via the title attribute.
 *
 * @param array $columns Existing columns.
 * @return array
 */
function hrefmaster_add_status_column( $columns ) {
    $columns['hrefmaster_status'] = '<span class="dashicons dashicons-translation hrefmaster-col-icon" title="'
        . esc_attr__( 'Hreflang Tags (HrefMaster)', 'hrefmaster' ) . '"></span>';
    return $columns;
}

/**
 * Render the Hreflang status cell for each post row.
 *
 * Shows a green check + tag count when tags exist, or a muted dash
 * when none are configured, so editors can spot gaps at a glance.
 *
 * @param string $column  Current column slug.
 * @param int    $post_id Post ID.
 */
function hrefmaster_render_status_column( $column, $post_id ) {
    if ( 'hrefmaster_status' !== $column ) {
        return;
    }

    $meta  = get_post_meta( $post_id );
    $count = 0;

    if ( is_array( $meta ) ) {
        foreach ( $meta as $key => $val ) {
            if ( strncmp( $key, 'hreflang-', 9 ) === 0 ) {
                $count++;
            }
        }
    }

    if ( $count > 0 ) {
        printf(
            '<span class="hrefmaster-col-yes" title="%s">&#10003; %d</span>',
            esc_attr( sprintf(
                /* translators: %d: number of hreflang tags on this post */
                _n( '%d hreflang tag configured', '%d hreflang tags configured', $count, 'hrefmaster' ),
                $count
            ) ),
            $count
        );
    } else {
        echo '<span class="hrefmaster-col-no" title="' . esc_attr__( 'No hreflang tags — click Edit to add some', 'hrefmaster' ) . '">&#8212;</span>';
    }
}

/* ── Front-end: Inject <link rel="alternate"> ─────────────────────── */

add_action( 'wp_head', 'hrefmaster_output_tags', 1 );

function hrefmaster_output_tags() {
    global $post;

    $version_comment = '<!-- HrefMaster v' . esc_html( HREFMASTER_VERSION ) . ' -->' . "\n";

    // Taxonomy archives.
    if ( is_category() || is_tax() || is_tag() ) {
        $term = get_queried_object();
        if ( $term ) {
            echo $version_comment;
            hrefmaster_print_term_tags( $term->term_id );
            echo '<!-- /HrefMaster -->' . "\n";
        }
        return;
    }

    // WooCommerce shop page.
    if ( function_exists( 'is_shop' ) && is_shop() ) {
        if ( get_option( 'hrefmaster_woo_shop_page', 'false' ) === 'true' ) {
            $shop_id = wc_get_page_id( 'shop' );
            if ( $shop_id > 0 ) {
                echo $version_comment;
                hrefmaster_print_post_tags( $shop_id );
                echo '<!-- /HrefMaster -->' . "\n";
            }
        }
        return;
    }

    // ── Front page (static or blog-as-homepage) ────────────────────
    if ( is_front_page() ) {
        $front_page_id = (int) get_option( 'page_on_front' );
        if ( $front_page_id > 0 ) {
            // Static front page — use its post meta.
            echo $version_comment;
            hrefmaster_print_post_tags( $front_page_id );
            echo '<!-- /HrefMaster -->' . "\n";
        } else {
            // "Your latest posts" as homepage — use dedicated option.
            $front_tags = get_option( 'hrefmaster_front_page_tags', array() );
            if ( ! empty( $front_tags ) && is_array( $front_tags ) ) {
                echo $version_comment;
                hrefmaster_render_link_tags_from_array( $front_tags );
                echo '<!-- /HrefMaster -->' . "\n";
            }
        }
        return;
    }

    // ── Blog page (when a separate "Posts page" is set) ──────────
    if ( is_home() ) {
        $blog_page_id = (int) get_option( 'page_for_posts' );
        if ( $blog_page_id > 0 ) {
            echo $version_comment;
            hrefmaster_print_post_tags( $blog_page_id );
            echo '<!-- /HrefMaster -->' . "\n";
        }
        return;
    }

    // Exclude non-singular contexts.
    if ( is_author() || is_search() || is_404() ) {
        return;
    }

    if ( $post ) {
        echo $version_comment;
        hrefmaster_print_post_tags( $post->ID );
        echo '<!-- /HrefMaster -->' . "\n";
    }
}

function hrefmaster_print_post_tags( $post_id ) {
    $meta = get_post_meta( $post_id );
    $self_url = get_permalink( $post_id );
    hrefmaster_render_link_tags( $meta, $self_url, $post_id );
}

function hrefmaster_print_term_tags( $term_id ) {
    $meta     = get_term_meta( $term_id );
    $self_url = get_term_link( $term_id );
    if ( is_wp_error( $self_url ) ) {
        $self_url = '';
    }
    hrefmaster_render_link_tags( $meta, $self_url );
}

/**
 * Render <link rel="alternate" hreflang> tags from meta data.
 *
 * Per Google's spec, each page MUST reference all variants INCLUDING ITSELF.
 * If no stored tag href matches the current page's URL, a self-referencing
 * tag is auto-injected using the page's HTML lang override or site locale.
 *
 * @param array  $meta     Post or term meta array.
 * @param string $self_url The current page's canonical URL.
 * @param int    $post_id  Optional post ID (for HTML lang meta lookup).
 */
function hrefmaster_render_link_tags( $meta, $self_url = '', $post_id = 0 ) {
    if ( ! is_array( $meta ) || empty( $meta ) ) {
        return;
    }

    $has_hreflang  = false;
    $self_included = false;
    $self_norm     = rtrim( strtolower( trim( $self_url ) ), '/' );

    foreach ( $meta as $key => $value ) {
        if ( strncmp( $key, 'hreflang-', 9 ) !== 0 ) {
            continue;
        }
        $lang = substr( $key, 9 ); // Strip 'hreflang-' prefix; remainder is the BCP 47 code.
        if ( empty( $lang ) ) {
            continue;
        }
        $href = is_array( $value ) ? $value[0] : $value;
        $has_hreflang = true;

        // Check if this tag is self-referencing.
        if ( $self_url && rtrim( strtolower( trim( $href ) ), '/' ) === $self_norm ) {
            $self_included = true;
        }

        printf(
            '<link rel="alternate" href="%s" hreflang="%s" />' . "\n",
            esc_url( $href ),
            esc_attr( str_replace( '_', '-', $lang ) )
        );
    }

    // Auto-inject self-referencing tag if missing (Google requirement).
    if ( $has_hreflang && ! $self_included && $self_url ) {
        $self_lang = hrefmaster_get_self_lang( $post_id );
        printf(
            '<link rel="alternate" href="%s" hreflang="%s" />' . "\n",
            esc_url( $self_url ),
            esc_attr( $self_lang )
        );
    }
}

/**
 * Render link tags from a simple lang => url array (used for front page option).
 */
function hrefmaster_render_link_tags_from_array( $tags ) {
    if ( ! is_array( $tags ) || empty( $tags ) ) {
        return;
    }

    $self_url  = home_url( '/' );
    $self_norm = rtrim( strtolower( trim( $self_url ) ), '/' );
    $self_included = false;

    foreach ( $tags as $lang => $href ) {
        if ( empty( $lang ) || empty( $href ) || $lang === 'Select one' ) {
            continue;
        }
        if ( rtrim( strtolower( trim( $href ) ), '/' ) === $self_norm ) {
            $self_included = true;
        }
        printf(
            '<link rel="alternate" href="%s" hreflang="%s" />' . "\n",
            esc_url( $href ),
            esc_attr( str_replace( '_', '-', $lang ) )
        );
    }

    // Auto-inject self-reference if missing.
    if ( ! $self_included && ! empty( $tags ) ) {
        $self_lang = str_replace( '_', '-', get_locale() );
        printf(
            '<link rel="alternate" href="%s" hreflang="%s" />' . "\n",
            esc_url( $self_url ),
            esc_attr( $self_lang )
        );
    }
}

/**
 * Determine the hreflang code for the current page (self-referencing tag).
 *
 * Priority: 1) per-page HTML lang override, 2) site locale.
 *
 * @param int $post_id Post ID or 0.
 * @return string BCP 47 language tag.
 */
function hrefmaster_get_self_lang( $post_id = 0 ) {
    if ( $post_id > 0 ) {
        $override = get_post_meta( $post_id, '_hrefmaster_html_lang', true );
        if ( ! empty( $override ) ) {
            return str_replace( '_', '-', sanitize_text_field( $override ) );
        }
    }
    return str_replace( '_', '-', get_locale() );
}

/* ── Front-end: HTML Lang Attribute ───────────────────────────────── */

if ( get_option( 'hrefmaster_enable_html_lang', 'false' ) === 'true' ) {
    add_filter( 'language_attributes', 'hrefmaster_html_lang_attribute' );
}

function hrefmaster_html_lang_attribute( $output ) {
    global $post;
    if ( ! $post ) {
        return $output;
    }
    $lang = get_post_meta( $post->ID, '_hrefmaster_html_lang', true );
    if ( $lang && ! empty( trim( $lang ) ) ) {
        $lang = str_replace( '_', '-', sanitize_text_field( $lang ) );
        $output = preg_replace( '/lang="[^"]*"/', 'lang="' . esc_attr( $lang ) . '"', $output );
    }
    return $output;
}

/* ── Meta Boxes ───────────────────────────────────────────────────── */

add_action( 'add_meta_boxes', 'hrefmaster_register_meta_boxes' );

function hrefmaster_register_meta_boxes() {
    $types = get_option( 'hrefmaster_post_types', array() );
    if ( ! is_array( $types ) || empty( $types ) ) {
        return;
    }
    foreach ( $types as $type ) {
        if ( post_type_exists( $type ) ) {
            add_meta_box(
                'hrefmaster-meta-box',
                __( 'HrefMaster — Hreflang Tags', 'hrefmaster' ),
                'hrefmaster_meta_box_callback',
                $type,
                'advanced',
                'high'
            );

            // HTML lang attribute box.
            if ( get_option( 'hrefmaster_enable_html_lang', 'false' ) === 'true' ) {
                add_meta_box(
                    'hrefmaster-html-lang-box',
                    __( 'HrefMaster — HTML Language', 'hrefmaster' ),
                    'hrefmaster_html_lang_meta_box',
                    $type,
                    'side',
                    'default'
                );
            }
        }
    }
}

/**
 * Maximum number of alternate hreflang URLs Google recommends per page.
 * Used by the meta box counter and the single-URL validator.
 */
if ( ! defined( 'HREFMASTER_ALTERNATE_LIMIT' ) ) {
    define( 'HREFMASTER_ALTERNATE_LIMIT', 100 );
}

/**
 * Deduplicate a set of hreflang tags by language code.
 *
 * When the same lang code appears more than once (e.g. from legacy mixed
 * underscore/hyphen meta keys or from accidental double-entry), only the
 * first occurrence is kept. Called before rendering any tag row set so the
 * UI never shows duplicates regardless of what is in the database.
 *
 * @param array $tags Array of [ 'lang' => string, 'href' => string ] pairs.
 * @return array Deduplicated array preserving original order.
 */
function hrefmaster_dedup_tags( $tags ) {
    $seen   = array();
    $result = array();
    foreach ( $tags as $tag ) {
        $lang = isset( $tag['lang'] ) ? strtolower( trim( $tag['lang'] ) ) : '';
        if ( $lang === '' || isset( $seen[ $lang ] ) ) {
            continue;
        }
        $seen[ $lang ] = true;
        $result[]      = $tag;
    }
    return $result;
}

function hrefmaster_meta_box_callback( $post ) {
    global $hrefmaster_languages;
    wp_nonce_field( 'hrefmaster_save_meta', 'hrefmaster_nonce' );

    $keys   = array();
    $values = array();
    $meta   = get_post_meta( $post->ID );

    if ( is_array( $meta ) && ! empty( $meta ) ) {
        foreach ( $meta as $key => $value ) {
            if ( strncmp( $key, 'hreflang-', 9 ) === 0 ) {
                $keys[]   = $key;
                $values[] = $value;
            }
        }
    }

    // Build tag list, deduplicate by lang code, then render.
    $raw_tags = array();
    $n        = 0;
    foreach ( $keys as $key ) {
        $raw_tags[] = array(
            'lang' => substr( $key, 9 ),
            'href' => isset( $values[ $n ][0] ) ? $values[ $n ][0] : '',
        );
        $n++;
    }
    $tags = hrefmaster_dedup_tags( $raw_tags );

    $tag_count = count( $tags );
    $at_limit  = $tag_count >= HREFMASTER_ALTERNATE_LIMIT;

    echo '<div class="hrefmaster-metabox-wrap">';

    // Counter bar — always shown when at least one tag exists.
    if ( $tag_count > 0 ) {
        $counter_class = $at_limit ? 'hrefmaster-tag-counter hrefmaster-tag-counter--warning' : 'hrefmaster-tag-counter';
        printf(
            '<p class="%s">%s</p>',
            esc_attr( $counter_class ),
            $at_limit
                ? esc_html( sprintf(
                    /* translators: %d: tag count, %d: limit */
                    __( '%1$d / %2$d alternate tags — Google\'s recommended limit reached. Additional tags may be ignored.', 'hrefmaster' ),
                    $tag_count,
                    HREFMASTER_ALTERNATE_LIMIT
                ) )
                : esc_html( sprintf(
                    /* translators: %d: tag count, %d: limit */
                    __( '%1$d / %2$d alternate tags', 'hrefmaster' ),
                    $tag_count,
                    HREFMASTER_ALTERNATE_LIMIT
                ) )
        );
    }

    echo '<div class="href-container">';

    if ( empty( $tags ) ) {
        hrefmaster_render_tag_row( 1, '', '', $hrefmaster_languages );
    } else {
        $total = count( $tags );
        foreach ( $tags as $idx => $tag ) {
            hrefmaster_render_tag_row( $idx + 1, $tag['href'], $tag['lang'], $hrefmaster_languages, ( $idx + 1 === $total ) );
        }
    }

    echo '</div></div>';
}

function hrefmaster_render_tag_row( $index, $href, $selected_lang, $languages, $is_last = true ) {
    echo '<div id="hreflang-' . intval( $index ) . '" class="href-lang hrefmaster-row">';
    echo '<label>' . esc_html__( 'URL', 'hrefmaster' ) . '</label>';
    echo '<input name="hreflang-href[]" type="url" value="' . esc_attr( $href ) . '" placeholder="https://" class="hrefmaster-url-input" />';
    echo '<label>' . esc_html__( 'Language', 'hrefmaster' ) . '</label>';
    echo '<select name="hreflang-lang[]" class="hrefmaster-lang-select">';
    echo '<option value="">' . esc_html__( 'Select one', 'hrefmaster' ) . '</option>';
    if ( is_array( $languages ) && ! empty( $languages ) ) {
        foreach ( $languages as $lang => $data ) {
            $name      = isset( $data['english_name'] ) ? $data['english_name'] : $lang;
            $lang_norm = str_replace( '_', '-', $lang ); // Always store/compare as hyphenated BCP 47.
            printf(
                '<option value="%s"%s>%s</option>',
                esc_attr( $lang_norm ),
                selected( $lang_norm, $selected_lang, false ),
                esc_html( $name )
            );
        }
    }
    echo '</select>';
    if ( $is_last ) {
        echo '<button type="button" class="button add-new-hreflang-tag" title="' . esc_attr__( 'Add', 'hrefmaster' ) . '"><span class="dashicons dashicons-plus-alt2"></span></button>';
        if ( $index > 1 ) {
            echo ' <button type="button" class="button remove-new-hreflang-tag" title="' . esc_attr__( 'Remove', 'hrefmaster' ) . '"><span class="dashicons dashicons-minus"></span></button>';
        }
    }
    echo '</div>';
}

function hrefmaster_html_lang_meta_box( $post ) {
    $lang = get_post_meta( $post->ID, '_hrefmaster_html_lang', true );
    echo '<label for="hrefmaster_html_lang">' . esc_html__( 'Override the HTML lang attribute for this page:', 'hrefmaster' ) . '</label>';
    echo '<input type="text" id="hrefmaster_html_lang" name="hrefmaster_html_lang" value="' . esc_attr( $lang ) . '" placeholder="en-US" class="widefat" style="margin-top:6px" />';
    echo '<p class="description">' . esc_html__( 'e.g. en-US, fr-FR, de-DE. Leave blank to use the site default.', 'hrefmaster' ) . '</p>';
}

/* ── Save Post Meta ───────────────────────────────────────────────── */

add_action( 'save_post', 'hrefmaster_save_post_meta', 10, 2 );

function hrefmaster_save_post_meta( $post_id, $post ) {
    if ( ! isset( $_POST['hrefmaster_nonce'] )
         || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['hrefmaster_nonce'] ) ), 'hrefmaster_save_meta' ) ) {
        return;
    }
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }
    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    // Delete existing hreflang keys first.
    $existing = get_post_meta( $post_id );
    if ( is_array( $existing ) ) {
        foreach ( $existing as $key => $val ) {
            if ( strncmp( $key, 'hreflang-', 9 ) === 0 ) {
                delete_post_meta( $post_id, $key );
            }
        }
    }

    // Save new — normalise to hyphens, deduplicate by lang (last entry wins).
    if ( isset( $_POST['hreflang-href'] ) && is_array( $_POST['hreflang-href'] ) ) {
        $hrefs    = array_map( 'sanitize_text_field', wp_unslash( $_POST['hreflang-href'] ) );
        $langs    = isset( $_POST['hreflang-lang'] )
            ? array_map( 'sanitize_text_field', wp_unslash( $_POST['hreflang-lang'] ) )
            : array();
        $deduped  = array(); // lang => href, last-write-wins.
        foreach ( $hrefs as $i => $href ) {
            $href = esc_url_raw( trim( $href ) );
            $lang = isset( $langs[ $i ] ) ? str_replace( '_', '-', $langs[ $i ] ) : '';
            if ( empty( $href ) || empty( $lang ) || ! hrefmaster_is_valid_lang_code( $lang ) ) {
                continue;
            }
            $deduped[ $lang ] = $href;
        }
        foreach ( $deduped as $lang => $href ) {
            update_post_meta( $post_id, 'hreflang-' . $lang, $href );
        }
    }

    // HTML lang.
    if ( isset( $_POST['hrefmaster_html_lang'] ) ) {
        $html_lang = sanitize_text_field( wp_unslash( $_POST['hrefmaster_html_lang'] ) );
        update_post_meta( $post_id, '_hrefmaster_html_lang', $html_lang );
    }
}

/* ── Save Term Meta ───────────────────────────────────────────────── */

add_action( 'create_term', 'hrefmaster_save_term_meta' );
add_action( 'edit_term',   'hrefmaster_save_term_meta' );

function hrefmaster_save_term_meta( $term_id ) {
    if ( ! isset( $_POST['hreflang-href'] ) || ! is_array( $_POST['hreflang-href'] ) ) {
        return;
    }
    if ( ! current_user_can( 'manage_categories' ) ) {
        return;
    }

    // Verify nonce (shared with post meta box or taxonomy form).
    $nonce_valid = false;
    if ( isset( $_POST['hrefmaster_nonce'] ) ) {
        $nonce_valid = wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['hrefmaster_nonce'] ) ), 'hrefmaster_save_meta' );
    }
    if ( isset( $_POST['hrefmaster_term_nonce'] ) ) {
        $nonce_valid = wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['hrefmaster_term_nonce'] ) ), 'hrefmaster_save_term_meta' );
    }
    if ( ! $nonce_valid ) {
        return;
    }

    // Delete existing.
    $existing = get_term_meta( $term_id );
    if ( is_array( $existing ) ) {
        foreach ( $existing as $key => $val ) {
            if ( strncmp( $key, 'hreflang-', 9 ) === 0 ) {
                delete_term_meta( $term_id, $key );
            }
        }
    }

    // Save new — normalise to hyphens, deduplicate by lang (last entry wins).
    $hrefs   = array_map( 'sanitize_text_field', wp_unslash( $_POST['hreflang-href'] ) );
    $langs   = isset( $_POST['hreflang-lang'] )
        ? array_map( 'sanitize_text_field', wp_unslash( $_POST['hreflang-lang'] ) )
        : array();
    $deduped = array();
    foreach ( $hrefs as $i => $href ) {
        $href = esc_url_raw( trim( $href ) );
        $lang = isset( $langs[ $i ] ) ? str_replace( '_', '-', $langs[ $i ] ) : '';
        if ( empty( $href ) || empty( $lang ) || ! hrefmaster_is_valid_lang_code( $lang ) ) {
            continue;
        }
        $deduped[ $lang ] = $href;
    }
    foreach ( $deduped as $lang => $href ) {
        update_term_meta( $term_id, 'hreflang-' . $lang, $href );
    }
}

/* ── Taxonomy Form Fields ─────────────────────────────────────────── */

add_action( 'plugins_loaded', 'hrefmaster_register_taxonomy_fields' );

function hrefmaster_register_taxonomy_fields() {
    $types = get_option( 'hrefmaster_post_types', array() );
    if ( ! is_array( $types ) || empty( $types ) ) {
        return;
    }
    foreach ( $types as $type ) {
        if ( ! post_type_exists( $type ) ) {
            add_action( $type . '_add_form_fields',  'hrefmaster_taxonomy_add_form', 99 );
            add_action( $type . '_edit_form_fields', 'hrefmaster_taxonomy_edit_form', 10, 1 );
        }
    }
}

function hrefmaster_taxonomy_add_form() {
    global $hrefmaster_languages;
    wp_nonce_field( 'hrefmaster_save_term_meta', 'hrefmaster_term_nonce' );
    echo '<div class="href-container-cat">';
    echo '<h3>' . esc_html__( 'HrefMaster — Hreflang Tags', 'hrefmaster' ) . '</h3>';
    hrefmaster_render_cat_row( 1, '', '', $hrefmaster_languages, true, 'cat' );
    echo '</div><br><br>';
}

function hrefmaster_taxonomy_edit_form( $term ) {
    global $hrefmaster_languages;
    $keys   = array();
    $values = array();
    $meta   = get_term_meta( $term->term_id );

    if ( is_array( $meta ) && ! empty( $meta ) ) {
        foreach ( $meta as $key => $value ) {
            if ( strncmp( $key, 'hreflang-', 9 ) === 0 ) {
                $keys[]   = $key;
                $values[] = $value;
            }
        }
    }

    echo '<tr class="term-hreflang-wrap"><th scope="row"><label>' . esc_html__( 'HrefMaster — Hreflang Tags', 'hrefmaster' ) . '</label></th>';
    echo '<td class="term-hreflang-data">';
    wp_nonce_field( 'hrefmaster_save_term_meta', 'hrefmaster_term_nonce' );

    // Build tag list, deduplicate by lang code, then render.
    $raw_tags = array();
    $n        = 0;
    foreach ( $keys as $key ) {
        $raw_tags[] = array(
            'lang' => substr( $key, 9 ),
            'href' => isset( $values[ $n ][0] ) ? $values[ $n ][0] : '',
        );
        $n++;
    }
    $tags  = hrefmaster_dedup_tags( $raw_tags );
    $total = count( $tags );

    if ( empty( $tags ) ) {
        hrefmaster_render_cat_row( 1, '', '', $hrefmaster_languages, true, 'cat-edit' );
    } else {
        foreach ( $tags as $idx => $tag ) {
            hrefmaster_render_cat_row( $idx + 1, $tag['href'], $tag['lang'], $hrefmaster_languages, ( $idx + 1 === $total ), 'cat-edit' );
        }
    }
    echo '</td></tr>';
}

function hrefmaster_render_cat_row( $index, $href, $selected_lang, $languages, $is_last, $prefix ) {
    echo '<div id="hreflang-' . esc_attr( $prefix ) . '-' . intval( $index ) . '" class="href-lang hrefmaster-row">';
    echo '<label>' . esc_html__( 'URL', 'hrefmaster' ) . '</label>';
    echo '<input name="hreflang-href[]" type="url" value="' . esc_attr( $href ) . '" placeholder="https://" />';
    echo '<label>' . esc_html__( 'Language', 'hrefmaster' ) . '</label>';
    echo '<select name="hreflang-lang[]">';
    echo '<option value="">' . esc_html__( 'Select one', 'hrefmaster' ) . '</option>';
    if ( is_array( $languages ) ) {
        foreach ( $languages as $lang => $data ) {
            $name      = isset( $data['english_name'] ) ? $data['english_name'] : $lang;
            $lang_norm = str_replace( '_', '-', $lang );
            printf(
                '<option value="%s"%s>%s</option>',
                esc_attr( $lang_norm ),
                selected( $lang_norm, $selected_lang, false ),
                esc_html( $name )
            );
        }
    }
    echo '</select>';
    if ( $is_last ) {
        echo '<button type="button" class="button add-new-' . esc_attr( $prefix ) . '-hreflang-tag"><span class="dashicons dashicons-plus-alt2"></span></button>';
        if ( $index > 1 ) {
            echo ' <button type="button" class="button remove-new-' . esc_attr( $prefix ) . '-hreflang-tag"><span class="dashicons dashicons-minus"></span></button>';
        }
    }
    echo '</div>';
}

/* ── AJAX: Delete All Data ────────────────────────────────────────── */

add_action( 'wp_ajax_hrefmaster_delete_all_data', 'hrefmaster_ajax_delete_all' );

function hrefmaster_ajax_delete_all() {
    check_ajax_referer( 'hrefmaster_nonce', 'nonce' );
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( __( 'Unauthorised.', 'hrefmaster' ) );
    }

    $all_types  = get_option( 'hrefmaster_post_types', array() );
    $post_types = array();
    $tax_types  = array();
    $taxonomies = get_taxonomies( array( 'public' => true ), 'objects' );

    foreach ( $taxonomies as $tax ) {
        if ( in_array( $tax->name, $all_types, true ) ) {
            $tax_types[] = $tax->name;
        }
    }
    $post_types = array_diff( $all_types, $tax_types );

    $n = 0;

    // Posts.
    if ( ! empty( $post_types ) ) {
        $query = new WP_Query( array(
            'post_type'      => $post_types,
            'posts_per_page' => -1,
            'fields'         => 'ids',
        ) );
        foreach ( $query->posts as $pid ) {
            $meta = get_post_meta( $pid );
            if ( is_array( $meta ) ) {
                foreach ( $meta as $key => $val ) {
                    if ( strncmp( $key, 'hreflang-', 9 ) === 0 ) {
                        if ( delete_post_meta( $pid, $key ) ) {
                            $n++;
                        }
                    }
                }
            }
        }
    }

    // Terms.
    if ( ! empty( $tax_types ) ) {
        $terms = get_terms( array(
            'taxonomy'   => $tax_types,
            'hide_empty' => false,
        ) );
        if ( is_array( $terms ) ) {
            foreach ( $terms as $term ) {
                $meta = get_term_meta( $term->term_id );
                if ( is_array( $meta ) ) {
                    foreach ( $meta as $key => $val ) {
                        if ( strncmp( $key, 'hreflang-', 9 ) === 0 ) {
                            if ( delete_term_meta( $term->term_id, $key ) ) {
                                $n++;
                            }
                        }
                    }
                }
            }
        }
    }

    wp_send_json_success( array(
        /* translators: %d: number of deleted tags */
        'message' => sprintf( __( '%d hreflang tags deleted.', 'hrefmaster' ), $n ),
    ) );
}

/* ── AJAX: Bulk Save ──────────────────────────────────────────────── */

add_action( 'wp_ajax_hrefmaster_bulk_save', 'hrefmaster_ajax_bulk_save' );

function hrefmaster_ajax_bulk_save() {
    check_ajax_referer( 'hrefmaster_nonce', 'nonce' );
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( __( 'Unauthorised.', 'hrefmaster' ) );
    }

    // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- deep array; sanitised per-field below.
    $entries = isset( $_POST['entries'] ) ? wp_unslash( $_POST['entries'] ) : array();
    $saved   = 0;

    if ( ! is_array( $entries ) ) {
        wp_send_json_error( __( 'Invalid data.', 'hrefmaster' ) );
    }

    foreach ( $entries as $entry ) {
        if ( ! is_array( $entry ) || ! isset( $entry['id'], $entry['type'] ) ) {
            continue;
        }

        $object_id   = absint( $entry['id'] );
        $object_type = sanitize_text_field( $entry['type'] );

        // Whitelist object type.
        if ( ! in_array( $object_type, array( 'post', 'term' ), true ) ) {
            continue;
        }

        $tags = isset( $entry['tags'] ) && is_array( $entry['tags'] ) ? $entry['tags'] : array();

        // Clear existing.
        if ( $object_type === 'post' ) {
            $meta = get_post_meta( $object_id );
            foreach ( (array) $meta as $k => $v ) {
                if ( strncmp( $k, 'hreflang-', 9 ) === 0 ) {
                    delete_post_meta( $object_id, $k );
                }
            }
        } else {
            $meta = get_term_meta( $object_id );
            foreach ( (array) $meta as $k => $v ) {
                if ( strncmp( $k, 'hreflang-', 9 ) === 0 ) {
                    delete_term_meta( $object_id, $k );
                }
            }
        }

        // Save new — always normalise lang codes to hyphen format.
        foreach ( $tags as $tag ) {
            if ( ! is_array( $tag ) || ! isset( $tag['href'], $tag['lang'] ) ) {
                continue;
            }
            $href = esc_url_raw( trim( sanitize_text_field( $tag['href'] ) ) );
            $lang = str_replace( '_', '-', sanitize_text_field( $tag['lang'] ) );
            if ( empty( $href ) || empty( $lang ) || ! hrefmaster_is_valid_lang_code( $lang ) ) {
                continue;
            }
            if ( $object_type === 'post' ) {
                update_post_meta( $object_id, 'hreflang-' . $lang, $href );
            } else {
                update_term_meta( $object_id, 'hreflang-' . $lang, $href );
            }
            $saved++;
        }
    }

    wp_send_json_success( array(
        /* translators: %d: number of saved tags */
        'message' => sprintf( __( '%d tags saved.', 'hrefmaster' ), $saved ),
    ) );
}

/* ── AJAX: Validate URL ───────────────────────────────────────────── */

add_action( 'wp_ajax_hrefmaster_validate_url', 'hrefmaster_ajax_validate_url' );

function hrefmaster_ajax_validate_url() {
    check_ajax_referer( 'hrefmaster_nonce', 'nonce' );
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( __( 'Unauthorised.', 'hrefmaster' ) );
    }

    $url = isset( $_POST['url'] )
        ? esc_url_raw( wp_unslash( $_POST['url'] ) )
        : '';
    if ( empty( $url ) ) {
        wp_send_json_error( __( 'No URL provided.', 'hrefmaster' ) );
    }

    // SSRF protection: only allow http/https and block internal IPs.
    $parsed = wp_parse_url( $url );
    if ( ! $parsed || ! isset( $parsed['scheme'] ) || ! in_array( $parsed['scheme'], array( 'http', 'https' ), true ) ) {
        wp_send_json_error( __( 'Only http and https URLs are allowed.', 'hrefmaster' ) );
    }
    if ( isset( $parsed['host'] ) ) {
        $host = strtolower( $parsed['host'] );
        $blocked = array( 'localhost', '127.0.0.1', '0.0.0.0', '[::1]' );
        if ( in_array( $host, $blocked, true )
             || preg_match( '/^(10\.|172\.(1[6-9]|2\d|3[01])\.|192\.168\.|169\.254\.)/', $host ) ) {
            wp_send_json_error( __( 'Internal or reserved IP addresses are not allowed.', 'hrefmaster' ) );
        }
    }

    // ── Step 1: Redirect detection ────────────────────────────────
    // Probe the URL without following redirects so we can surface
    // any 3xx chain before fetching the final page content.
    $redirect_code = 0;
    $redirect_to   = '';

    $probe = wp_remote_head( $url, array(
        'timeout'     => 10,
        'sslverify'   => true,
        'redirection' => 0,       // Do NOT follow — we want the raw 3xx.
    ) );

    if ( ! is_wp_error( $probe ) ) {
        $probe_code = (int) wp_remote_retrieve_response_code( $probe );
        if ( in_array( $probe_code, array( 301, 302, 303, 307, 308 ), true ) ) {
            $redirect_code = $probe_code;
            $redirect_to   = esc_url_raw( wp_remote_retrieve_header( $probe, 'location' ) );
        }
    }

    // ── Step 2: Full fetch (follows redirects) ────────────────────
    $response = wp_remote_get( $url, array(
        'timeout'     => 15,
        'sslverify'   => true,
        'redirection' => 5,
    ) );

    if ( is_wp_error( $response ) ) {
        wp_send_json_error( $response->get_error_message() );
    }

    $body = wp_remote_retrieve_body( $response );
    $code = wp_remote_retrieve_response_code( $response );

    // ── Step 3: Parse hreflang tags ───────────────────────────────
    $found_tags = array();
    if ( preg_match_all( '/<link[^>]+hreflang=["\']([^"\']+)["\'][^>]+href=["\']([^"\']+)["\'][^>]*>/i', $body, $matches, PREG_SET_ORDER ) ) {
        foreach ( $matches as $m ) {
            $found_tags[] = array(
                'lang' => sanitize_text_field( $m[1] ),
                'href' => esc_url_raw( $m[2] ),
            );
        }
    }
    // Also try reverse attribute order (href before hreflang).
    if ( preg_match_all( '/<link[^>]+href=["\']([^"\']+)["\'][^>]+hreflang=["\']([^"\']+)["\'][^>]*>/i', $body, $matches, PREG_SET_ORDER ) ) {
        foreach ( $matches as $m ) {
            $found_tags[] = array(
                'lang' => sanitize_text_field( $m[2] ),
                'href' => esc_url_raw( $m[1] ),
            );
        }
    }

    // Deduplicate by lang|href pair.
    $seen        = array();
    $unique_tags = array();
    foreach ( $found_tags as $tag ) {
        $key = $tag['lang'] . '|' . $tag['href'];
        if ( ! isset( $seen[ $key ] ) ) {
            $unique_tags[] = $tag;
            $seen[ $key ]  = true;
        }
    }

    // ── Step 4: Canonical conflict detection ──────────────────────
    // Parse the page's <link rel="canonical"> and check whether it
    // appears as one of the hreflang alternate URLs. If the canonical
    // points somewhere outside the hreflang cluster, Google may ignore
    // the hreflang tags entirely for this page.
    $canonical          = '';
    $canonical_conflict = false;

    // Match canonical in either attribute order.
    if ( preg_match( '/<link[^>]+rel=["\']canonical["\'][^>]+href=["\']([^"\']+)["\'][^>]*>/i', $body, $cm ) ) {
        $canonical = esc_url_raw( $cm[1] );
    } elseif ( preg_match( '/<link[^>]+href=["\']([^"\']+)["\'][^>]+rel=["\']canonical["\'][^>]*>/i', $body, $cm ) ) {
        $canonical = esc_url_raw( $cm[1] );
    }

    if ( $canonical && ! empty( $unique_tags ) ) {
        $canon_norm  = rtrim( strtolower( $canonical ), '/' );
        $in_cluster  = false;
        foreach ( $unique_tags as $tag ) {
            if ( rtrim( strtolower( $tag['href'] ), '/' ) === $canon_norm ) {
                $in_cluster = true;
                break;
            }
        }
        // Also check against the originally requested URL itself.
        if ( ! $in_cluster ) {
            if ( rtrim( strtolower( $url ), '/' ) === $canon_norm ) {
                $in_cluster = true;
            }
        }
        $canonical_conflict = ! $in_cluster;
    }

    // ── Step 5: x-default URL reachability ───────────────────────────
    // Verify that the x-default URL actually returns a successful HTTP
    // response. Country-selector pages and homepages used as x-default
    // targets can silently break — this catches it during validation.
    $xdefault_url    = '';
    $xdefault_status = null;

    foreach ( $unique_tags as $tag ) {
        if ( 'x-default' === $tag['lang'] && ! empty( $tag['href'] ) ) {
            $xdefault_url = $tag['href'];
            break;
        }
    }

    if ( $xdefault_url ) {
        $xd_parsed = wp_parse_url( $xdefault_url );
        $xd_safe   = (
            $xd_parsed
            && isset( $xd_parsed['scheme'] )
            && in_array( $xd_parsed['scheme'], array( 'http', 'https' ), true )
        );
        if ( $xd_safe && isset( $xd_parsed['host'] ) ) {
            $xd_host    = strtolower( $xd_parsed['host'] );
            $xd_blocked = array( 'localhost', '127.0.0.1', '0.0.0.0', '[::1]' );
            if ( in_array( $xd_host, $xd_blocked, true )
                 || preg_match( '/^(10\.|172\.(1[6-9]|2\d|3[01])\.|192\.168\.|169\.254\.)/', $xd_host ) ) {
                $xd_safe = false;
            }
        }
        if ( $xd_safe ) {
            $xd_resp         = wp_remote_head( $xdefault_url, array( 'timeout' => 10, 'sslverify' => true, 'redirection' => 5 ) );
            $xdefault_status = is_wp_error( $xd_resp ) ? 0 : (int) wp_remote_retrieve_response_code( $xd_resp );
        }
    }

    wp_send_json_success( array(
        'status_code'        => intval( $code ),
        'tags'               => $unique_tags,
        'url'                => esc_url( $url ),
        'redirect_code'      => $redirect_code,
        'redirect_to'        => $redirect_to,
        'canonical'          => $canonical,
        'canonical_conflict' => $canonical_conflict,
        'xdefault_status'    => $xdefault_status,
    ) );
}

/* ── AJAX: Bulk Validate ──────────────────────────────────────────── */

add_action( 'wp_ajax_hrefmaster_bulk_validate', 'hrefmaster_ajax_bulk_validate' );

function hrefmaster_ajax_bulk_validate() {
    check_ajax_referer( 'hrefmaster_nonce', 'nonce' );
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( __( 'Unauthorised.', 'hrefmaster' ) );
    }

    $all_types  = get_option( 'hrefmaster_post_types', array() );
    $results    = array();
    $post_types = array();
    $tax_types  = array();
    $taxonomies = get_taxonomies( array( 'public' => true ), 'objects' );

    foreach ( $taxonomies as $tax ) {
        if ( in_array( $tax->name, $all_types, true ) ) {
            $tax_types[] = $tax->name;
        }
    }
    $post_types = array_diff( $all_types, $tax_types );

    if ( ! empty( $post_types ) ) {
        $query = new WP_Query( array(
            'post_type'      => array_values( $post_types ),
            'posts_per_page' => -1,
        ) );
        foreach ( $query->posts as $p ) {
            $meta = get_post_meta( $p->ID );
            $tags = array();
            foreach ( (array) $meta as $k => $v ) {
                if ( strncmp( $k, 'hreflang-', 9 ) === 0 ) {
                    $lang   = substr( $k, 9 );
                    $tags[] = array( 'lang' => $lang, 'href' => $v[0] );
                }
            }
            if ( ! empty( $tags ) ) {
                $results[] = array(
                    'id'    => $p->ID,
                    'title' => $p->post_title,
                    'type'  => 'post',
                    'url'   => get_permalink( $p->ID ),
                    'tags'  => $tags,
                );
            }
        }
    }

    wp_send_json_success( array( 'items' => $results ) );
}

/* ── AJAX: Paginated Bulk Load ────────────────────────────────────── */

add_action( 'wp_ajax_hrefmaster_bulk_load', 'hrefmaster_ajax_bulk_load' );

function hrefmaster_ajax_bulk_load() {
    check_ajax_referer( 'hrefmaster_nonce', 'nonce' );
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( __( 'Unauthorised.', 'hrefmaster' ) );
    }

    $page     = isset( $_POST['page'] ) ? absint( $_POST['page'] ) : 1;
    $per_page = isset( $_POST['per_page'] ) ? absint( $_POST['per_page'] ) : 50;
    $search   = isset( $_POST['search'] ) ? sanitize_text_field( wp_unslash( $_POST['search'] ) ) : '';

    $result = hrefmaster_get_items( array(
        'page'     => max( 1, $page ),
        'per_page' => min( 200, max( 10, $per_page ) ),
        'search'   => $search,
    ) );

    wp_send_json_success( $result );
}

/* ── AJAX: Reciprocal Validation ──────────────────────────────────── */

add_action( 'wp_ajax_hrefmaster_validate_reciprocal', 'hrefmaster_ajax_validate_reciprocal' );

function hrefmaster_ajax_validate_reciprocal() {
    check_ajax_referer( 'hrefmaster_nonce', 'nonce' );
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( __( 'Unauthorised.', 'hrefmaster' ) );
    }

    $source_url = isset( $_POST['source_url'] ) ? esc_url_raw( wp_unslash( $_POST['source_url'] ) ) : '';
    $target_url = isset( $_POST['target_url'] ) ? esc_url_raw( wp_unslash( $_POST['target_url'] ) ) : '';
    $target_lang = isset( $_POST['target_lang'] ) ? sanitize_text_field( wp_unslash( $_POST['target_lang'] ) ) : '';

    if ( empty( $target_url ) || empty( $source_url ) ) {
        wp_send_json_error( __( 'Missing URLs.', 'hrefmaster' ) );
    }

    // SSRF protection.
    $parsed = wp_parse_url( $target_url );
    if ( ! $parsed || ! isset( $parsed['scheme'] ) || ! in_array( $parsed['scheme'], array( 'http', 'https' ), true ) ) {
        wp_send_json_success( array( 'reciprocal' => false, 'reason' => 'non_http' ) );
    }
    if ( isset( $parsed['host'] ) ) {
        $host    = strtolower( $parsed['host'] );
        $blocked = array( 'localhost', '127.0.0.1', '0.0.0.0', '[::1]' );
        if ( in_array( $host, $blocked, true )
             || preg_match( '/^(10\.|172\.(1[6-9]|2\d|3[01])\.|192\.168\.|169\.254\.)/', $host ) ) {
            wp_send_json_success( array( 'reciprocal' => false, 'reason' => 'internal_ip' ) );
        }
    }

    $response = wp_remote_get( $target_url, array( 'timeout' => 10, 'sslverify' => true ) );

    if ( is_wp_error( $response ) ) {
        wp_send_json_success( array(
            'reciprocal' => false,
            'reason'     => 'fetch_failed',
            'detail'     => $response->get_error_message(),
        ) );
    }

    $body = wp_remote_retrieve_body( $response );
    $code = wp_remote_retrieve_response_code( $response );

    if ( $code < 200 || $code >= 400 ) {
        wp_send_json_success( array( 'reciprocal' => false, 'reason' => 'http_' . $code ) );
    }

    // Parse all hreflang tags from the target page.
    $found_hrefs = array();
    if ( preg_match_all( '/<link[^>]+hreflang=["\'][^"\']+["\'][^>]+href=["\']([^"\']+)["\'][^>]*>/i', $body, $m ) ) {
        $found_hrefs = array_merge( $found_hrefs, $m[1] );
    }
    if ( preg_match_all( '/<link[^>]+href=["\']([^"\']+)["\'][^>]+hreflang=["\'][^"\']+["\'][^>]*>/i', $body, $m ) ) {
        $found_hrefs = array_merge( $found_hrefs, $m[1] );
    }

    // Normalise URLs for comparison (strip trailing slash, lowercase scheme+host).
    $normalise = function ( $url ) {
        $url = strtolower( trim( $url ) );
        $url = rtrim( $url, '/' );
        return $url;
    };

    $source_norm = $normalise( $source_url );
    $reciprocal  = false;
    foreach ( $found_hrefs as $href ) {
        if ( $normalise( $href ) === $source_norm ) {
            $reciprocal = true;
            break;
        }
    }

    wp_send_json_success( array(
        'reciprocal'  => $reciprocal,
        'target_url'  => esc_url( $target_url ),
        'target_lang' => $target_lang,
        'status_code' => intval( $code ),
        'tags_found'  => count( $found_hrefs ),
    ) );
}

/* ── AJAX: Export CSV ─────────────────────────────────────────────── */

add_action( 'wp_ajax_hrefmaster_export_csv', 'hrefmaster_ajax_export_csv' );

function hrefmaster_ajax_export_csv() {
    check_ajax_referer( 'hrefmaster_nonce', '_wpnonce' );
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'Unauthorised.', 'hrefmaster' ) );
    }

    $rows = hrefmaster_build_csv_data();

    header( 'Content-Type: text/csv; charset=utf-8' );
    header( 'Content-Disposition: attachment; filename="hrefmaster-export-' . gmdate( 'Y-m-d' ) . '.csv"' );
    header( 'Pragma: no-cache' );
    header( 'Expires: 0' );

    $out = fopen( 'php://output', 'w' );
    foreach ( $rows as $row ) {
        fputcsv( $out, $row );
    }
    fclose( $out );
    exit;
}

/* ── AJAX: Import CSV ─────────────────────────────────────────────── */

add_action( 'wp_ajax_hrefmaster_import_csv', 'hrefmaster_ajax_import_csv' );

function hrefmaster_ajax_import_csv() {
    check_ajax_referer( 'hrefmaster_nonce', 'nonce' );
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( __( 'Unauthorised.', 'hrefmaster' ) );
    }

    if ( empty( $_FILES['csv_file'] ) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK ) {
        wp_send_json_error( __( 'No file uploaded or upload error.', 'hrefmaster' ) );
    }

    $file = $_FILES['csv_file']['tmp_name'];
    $ext  = pathinfo( $_FILES['csv_file']['name'], PATHINFO_EXTENSION );
    if ( strtolower( $ext ) !== 'csv' ) {
        wp_send_json_error( __( 'Only CSV files are accepted.', 'hrefmaster' ) );
    }

    $handle  = fopen( $file, 'r' );
    if ( ! $handle ) {
        wp_send_json_error( __( 'Cannot read file.', 'hrefmaster' ) );
    }

    $header  = fgetcsv( $handle );
    if ( ! $header || count( $header ) < 6 ) {
        fclose( $handle );
        wp_send_json_error( __( 'Invalid CSV format. Expected columns: object_id, object_type, title, page_url, hreflang_lang, hreflang_url', 'hrefmaster' ) );
    }

    $imported = 0;
    $skipped  = 0;

    while ( ( $row = fgetcsv( $handle ) ) !== false ) {
        if ( count( $row ) < 6 ) {
            $skipped++;
            continue;
        }

        $object_id   = absint( $row[0] );
        $object_type = sanitize_text_field( $row[1] );
        $lang        = str_replace( '_', '-', sanitize_text_field( $row[4] ) );
        $href        = esc_url_raw( trim( $row[5] ) );

        if ( empty( $object_id ) || empty( $lang ) || empty( $href ) ) {
            $skipped++;
            continue;
        }
        if ( ! in_array( $object_type, array( 'post', 'term' ), true ) ) {
            $skipped++;
            continue;
        }
        if ( ! hrefmaster_is_valid_lang_code( $lang ) ) {
            $skipped++;
            continue;
        }

        if ( $object_type === 'post' ) {
            update_post_meta( $object_id, 'hreflang-' . $lang, $href );
        } else {
            update_term_meta( $object_id, 'hreflang-' . $lang, $href );
        }
        $imported++;
    }

    fclose( $handle );

    wp_send_json_success( array(
        'message' => sprintf(
            /* translators: 1: imported count, 2: skipped count */
            __( '%1$d tag(s) imported, %2$d row(s) skipped.', 'hrefmaster' ),
            $imported,
            $skipped
        ),
    ) );
}

/* ── AJAX: Apply Language Cluster ─────────────────────────────────── */

add_action( 'wp_ajax_hrefmaster_apply_cluster', 'hrefmaster_ajax_apply_cluster' );

/**
 * Apply a set of language/URL-pattern pairs to all posts of selected types.
 *
 * Patterns support three tokens:
 *   {slug}  — post slug (post_name)
 *   {path}  — URL path component of the permalink (e.g. /blog/my-post/)
 *   {id}    — numeric post ID
 *
 * Mode "merge"     — skip posts that already have a tag for the given lang.
 * Mode "overwrite" — overwrite any existing tag for the given lang; other
 *                    langs on the same post are left untouched.
 */
function hrefmaster_ajax_apply_cluster() {
    check_ajax_referer( 'hrefmaster_nonce', 'nonce' );
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( __( 'Unauthorised.', 'hrefmaster' ) );
    }

    $cluster        = isset( $_POST['cluster'] )        ? wp_unslash( $_POST['cluster'] )    : array();
    $post_types     = isset( $_POST['post_types'] )     ? wp_unslash( $_POST['post_types'] ) : array();
    $taxonomies     = isset( $_POST['taxonomies'] )     ? wp_unslash( $_POST['taxonomies'] ) : array();
    $mode           = isset( $_POST['mode'] )           ? sanitize_text_field( wp_unslash( $_POST['mode'] ) ) : 'merge';
    $apply_xdefault = isset( $_POST['apply_xdefault'] ) && $_POST['apply_xdefault'] === 'true';

    if ( ! is_array( $cluster ) || empty( $cluster ) ) {
        wp_send_json_error( __( 'No cluster entries provided.', 'hrefmaster' ) );
    }
    if ( ! is_array( $post_types ) ) { $post_types = array(); }
    if ( ! is_array( $taxonomies ) ) { $taxonomies = array(); }
    if ( empty( $post_types ) && empty( $taxonomies ) ) {
        wp_send_json_error( __( 'No content types selected.', 'hrefmaster' ) );
    }

    // Validate and sanitise cluster entries.
    $clean_cluster = array();
    foreach ( $cluster as $entry ) {
        if ( ! is_array( $entry ) ) {
            continue;
        }
        $lang     = sanitize_text_field( isset( $entry['lang'] )     ? $entry['lang']     : '' );
        $base_url = esc_url_raw(         isset( $entry['base_url'] ) ? $entry['base_url'] : '' );
        if ( empty( $lang ) || empty( $base_url ) ) {
            continue;
        }
        if ( ! hrefmaster_is_valid_lang_code( $lang ) ) {
            continue;
        }
        // Strip trailing slash from base URL for clean concatenation.
        $base_url = rtrim( $base_url, '/' );
        $clean_cluster[] = array( 'lang' => $lang, 'base_url' => $base_url );
    }

    if ( empty( $clean_cluster ) ) {
        wp_send_json_error( __( 'No valid entries after validation.', 'hrefmaster' ) );
    }

    // Whitelist post types and taxonomies against those enabled in HrefMaster.
    $enabled_types = get_option( 'hrefmaster_post_types', array() );
    $post_types    = array_values( array_filter(
        array_map( 'sanitize_text_field', (array) $post_types ),
        function ( $t ) use ( $enabled_types ) {
            return in_array( $t, $enabled_types, true ) && post_type_exists( $t );
        }
    ) );
    $taxonomies    = array_values( array_filter(
        array_map( 'sanitize_text_field', (array) $taxonomies ),
        function ( $t ) use ( $enabled_types ) {
            return in_array( $t, $enabled_types, true ) && taxonomy_exists( $t );
        }
    ) );

    if ( empty( $post_types ) && empty( $taxonomies ) ) {
        wp_send_json_error( __( 'No valid content types after validation.', 'hrefmaster' ) );
    }

    $updated = 0;
    $skipped = 0;

    // ── Process posts ────────────────────────────────────────────
    if ( ! empty( $post_types ) ) {
        $query = new WP_Query( array(
            'post_type'      => $post_types,
            'posts_per_page' => -1,
            'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
            'fields'         => 'ids',
        ) );

    foreach ( $query->posts as $post_id ) {
        // Get the post's permalink path (e.g. /2026/04/09/my-post/).
        $permalink = get_permalink( $post_id );
        $parsed    = $permalink ? wp_parse_url( $permalink ) : array();
        $path      = isset( $parsed['path'] ) ? $parsed['path'] : '/';

        $post_touched = false;

        foreach ( $clean_cluster as $entry ) {
            // Combine base URL + post's own path.
            $href     = esc_url_raw( $entry['base_url'] . $path );
            $meta_key = 'hreflang-' . $entry['lang'];

            if ( empty( $href ) ) {
                $skipped++;
                continue;
            }

            if ( 'merge' === $mode ) {
                $existing = get_post_meta( $post_id, $meta_key, true );
                if ( ! empty( $existing ) ) {
                    $skipped++;
                    continue;
                }
            }

            update_post_meta( $post_id, $meta_key, $href );
            $post_touched = true;
        }

        if ( $post_touched ) {
            $updated++;
        }

        // Auto-apply x-default pointing to the post's own permalink.
        if ( $apply_xdefault ) {
            $xd_existing = get_post_meta( $post_id, 'hreflang-x-default', true );
            if ( 'merge' !== $mode || empty( $xd_existing ) ) {
                update_post_meta( $post_id, 'hreflang-x-default', $permalink );
            }
        }
    }
    } // end post types block.

    // ── Process taxonomy terms ───────────────────────────────────
    if ( ! empty( $taxonomies ) ) {
        $terms = get_terms( array(
            'taxonomy'   => $taxonomies,
            'hide_empty' => false,
            'fields'     => 'all',
        ) );
        if ( is_array( $terms ) ) {
            foreach ( $terms as $term ) {
                $term_link = get_term_link( $term );
                if ( is_wp_error( $term_link ) ) {
                    continue;
                }
                $parsed = wp_parse_url( $term_link );
                $path   = isset( $parsed['path'] ) ? $parsed['path'] : '/';

                $term_touched = false;

                foreach ( $clean_cluster as $entry ) {
                    $href     = esc_url_raw( $entry['base_url'] . $path );
                    $meta_key = 'hreflang-' . $entry['lang'];

                    if ( empty( $href ) ) {
                        $skipped++;
                        continue;
                    }

                    if ( 'merge' === $mode ) {
                        $existing = get_term_meta( $term->term_id, $meta_key, true );
                        if ( ! empty( $existing ) ) {
                            $skipped++;
                            continue;
                        }
                    }

                    update_term_meta( $term->term_id, $meta_key, $href );
                    $term_touched = true;
                }

                if ( $term_touched ) {
                    $updated++;
                }

                if ( $apply_xdefault ) {
                    $xd_existing = get_term_meta( $term->term_id, 'hreflang-x-default', true );
                    if ( 'merge' !== $mode || empty( $xd_existing ) ) {
                        update_term_meta( $term->term_id, 'hreflang-x-default', $term_link );
                    }
                }
            }
        }
    }

    wp_send_json_success( array(
        /* translators: 1: items updated, 2: tags skipped */
        'message' => sprintf( __( '%1$d item(s) updated, %2$d tag(s) skipped (already set).', 'hrefmaster' ), $updated, $skipped ),
        'updated' => $updated,
        'skipped' => $skipped,
    ) );
}

/* ── AJAX: Check Duplicate URLs Across Posts ──────────────────────── */

add_action( 'wp_ajax_hrefmaster_check_duplicate_urls', 'hrefmaster_ajax_check_duplicate_urls' );

/**
 * Scan every hreflang tag across all content and surface any alternate URL
 * that is claimed by more than one post or term.
 *
 * Two posts pointing Google at the same alternate URL for the same language
 * creates contradictory hreflang signals — Google cannot know which page to
 * serve for that locale.
 */
function hrefmaster_ajax_check_duplicate_urls() {
    check_ajax_referer( 'hrefmaster_nonce', 'nonce' );
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( __( 'Unauthorised.', 'hrefmaster' ) );
    }

    $items   = hrefmaster_get_all_tagged_items();
    $url_map = array();

    foreach ( $items as $item ) {
        if ( empty( $item['tags'] ) ) {
            continue;
        }
        foreach ( $item['tags'] as $tag ) {
            if ( empty( $tag['href'] ) ) {
                continue;
            }
            // Normalise: lowercase, strip trailing slash.
            $norm = rtrim( strtolower( trim( $tag['href'] ) ), '/' );
            if ( ! isset( $url_map[ $norm ] ) ) {
                $url_map[ $norm ] = array();
            }
            $url_map[ $norm ][] = array(
                'id'    => $item['id'],
                'title' => $item['title'],
                'type'  => $item['type'],
                'lang'  => $tag['lang'],
                'href'  => $tag['href'],
            );
        }
    }

    // Conflicts: the same URL is claimed by two or more distinct items.
    $conflicts = array();
    foreach ( $url_map as $norm => $claimants ) {
        $unique_ids = array_unique( array_column( $claimants, 'id' ) );
        if ( count( $unique_ids ) > 1 ) {
            $conflicts[] = array(
                'url'       => $claimants[0]['href'],
                'claimants' => $claimants,
            );
        }
    }

    wp_send_json_success( array(
        'conflicts' => $conflicts,
        'count'     => count( $conflicts ),
        'scanned'   => count( $items ),
    ) );
}

/* ── AJAX: Persistent Validation Log ─────────────────────────────── */

add_action( 'wp_ajax_hrefmaster_save_validation_log',  'hrefmaster_ajax_save_validation_log' );
add_action( 'wp_ajax_hrefmaster_clear_validation_log', 'hrefmaster_ajax_clear_validation_log' );

/**
 * Persist the final bulk validation results so they survive page navigation.
 * Stored as a 7-day transient; overwritten on every new run.
 */
function hrefmaster_ajax_save_validation_log() {
    check_ajax_referer( 'hrefmaster_nonce', 'nonce' );
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( __( 'Unauthorised.', 'hrefmaster' ) );
    }

    $raw_results = isset( $_POST['results'] ) ? wp_unslash( $_POST['results'] ) : array();
    $total       = isset( $_POST['total'] )   ? absint( $_POST['total'] )        : 0;

    if ( ! is_array( $raw_results ) ) {
        wp_send_json_error( __( 'Invalid data.', 'hrefmaster' ) );
    }

    $clean = array();
    foreach ( $raw_results as $r ) {
        if ( ! is_array( $r ) ) {
            continue;
        }
        $clean[] = array(
            'title'     => sanitize_text_field( isset( $r['title'] )     ? $r['title']     : '' ),
            'url'       => esc_url_raw(          isset( $r['url'] )       ? $r['url']       : '' ),
            'tag_count' => absint(               isset( $r['tag_count'] ) ? $r['tag_count'] : 0  ),
            'issues'    => array_map( 'sanitize_text_field', (array) ( isset( $r['issues'] ) ? $r['issues'] : array() ) ),
        );
    }

    set_transient( 'hrefmaster_validation_log', array(
        'timestamp' => time(),
        'total'     => $total,
        'results'   => $clean,
    ), 7 * DAY_IN_SECONDS );

    wp_send_json_success( array( 'saved' => true ) );
}

/**
 * Delete the stored validation log transient.
 */
function hrefmaster_ajax_clear_validation_log() {
    check_ajax_referer( 'hrefmaster_nonce', 'nonce' );
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( __( 'Unauthorised.', 'hrefmaster' ) );
    }
    delete_transient( 'hrefmaster_validation_log' );
    wp_send_json_success( array( 'message' => __( 'Validation log cleared.', 'hrefmaster' ) ) );
}

/* ── AJAX: Export Plugin Configuration ────────────────────────────── */

add_action( 'wp_ajax_hrefmaster_export_config', 'hrefmaster_ajax_export_config' );

/**
 * Stream a JSON file containing all hrefmaster_* plugin options.
 * Excludes tag data (handled by CSV export) and internal migration flags.
 */
function hrefmaster_ajax_export_config() {
    check_ajax_referer( 'hrefmaster_nonce', '_wpnonce' );
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'Unauthorised.', 'hrefmaster' ) );
    }

    $export_keys = array(
        'hrefmaster_post_types',
        'hrefmaster_enable_admin_bar',
        'hrefmaster_enable_html_lang',
        'hrefmaster_woo_shop_page',
        'hrefmaster_color_scheme',
        'hrefmaster_front_page_tags',
        'hrefmaster_rankmath_sitemap',
        'hrefmaster_bulk_per_page',
    );

    $config = array(
        '_hrefmaster_export_version' => HREFMASTER_VERSION,
        '_hrefmaster_export_date'    => gmdate( 'Y-m-d\TH:i:s\Z' ),
        '_hrefmaster_site_url'       => get_option( 'siteurl' ),
    );

    foreach ( $export_keys as $key ) {
        $config[ $key ] = get_option( $key );
    }

    $json = wp_json_encode( $config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );

    header( 'Content-Type: application/json; charset=utf-8' );
    header( 'Content-Disposition: attachment; filename="hrefmaster-config-' . gmdate( 'Y-m-d' ) . '.json"' );
    header( 'Pragma: no-cache' );
    header( 'Expires: 0' );
    echo $json; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON output for download.
    exit;
}

/* ── AJAX: Import Plugin Configuration ────────────────────────────── */

add_action( 'wp_ajax_hrefmaster_import_config', 'hrefmaster_ajax_import_config' );

/**
 * Accept a JSON config file and restore plugin options from it.
 *
 * Only the known option keys are written — unknown keys in the JSON
 * are silently ignored. Validates each value's type before saving.
 */
function hrefmaster_ajax_import_config() {
    check_ajax_referer( 'hrefmaster_nonce', 'nonce' );
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( __( 'Unauthorised.', 'hrefmaster' ) );
    }

    if ( empty( $_FILES['config_file'] ) || $_FILES['config_file']['error'] !== UPLOAD_ERR_OK ) {
        wp_send_json_error( __( 'No file uploaded or upload error.', 'hrefmaster' ) );
    }

    $ext = strtolower( pathinfo( $_FILES['config_file']['name'], PATHINFO_EXTENSION ) );
    if ( $ext !== 'json' ) {
        wp_send_json_error( __( 'Only JSON files are accepted.', 'hrefmaster' ) );
    }

    $raw = file_get_contents( $_FILES['config_file']['tmp_name'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions
    if ( ! $raw ) {
        wp_send_json_error( __( 'Cannot read file.', 'hrefmaster' ) );
    }

    $data = json_decode( $raw, true );
    if ( ! is_array( $data ) ) {
        wp_send_json_error( __( 'Invalid JSON file.', 'hrefmaster' ) );
    }

    // Whitelist of keys and their expected types.
    $allowed = array(
        'hrefmaster_post_types'        => 'array',
        'hrefmaster_enable_admin_bar'  => 'string',
        'hrefmaster_enable_html_lang'  => 'string',
        'hrefmaster_woo_shop_page'     => 'string',
        'hrefmaster_color_scheme'      => 'string',
        'hrefmaster_front_page_tags'   => 'array',
        'hrefmaster_rankmath_sitemap'  => 'string',
        'hrefmaster_bulk_per_page'     => 'integer',
    );

    $imported = 0;
    foreach ( $allowed as $key => $type ) {
        if ( ! array_key_exists( $key, $data ) ) {
            continue;
        }
        $val = $data[ $key ];
        // Type coercion.
        if ( $type === 'array' && ! is_array( $val ) ) {
            continue;
        }
        if ( $type === 'string' ) {
            $val = sanitize_text_field( (string) $val );
        }
        if ( $type === 'integer' ) {
            $val = absint( $val );
        }
        // Extra sanitisation per key.
        if ( $key === 'hrefmaster_post_types' ) {
            $val = array_map( 'sanitize_text_field', $val );
        }
        if ( $key === 'hrefmaster_front_page_tags' ) {
            $clean = array();
            foreach ( $val as $lang => $url ) {
                $lang = sanitize_text_field( $lang );
                $url  = esc_url_raw( $url );
                if ( $lang && $url && hrefmaster_is_valid_lang_code( $lang ) ) {
                    $clean[ $lang ] = $url;
                }
            }
            $val = $clean;
        }
        if ( $key === 'hrefmaster_color_scheme' ) {
            $val = in_array( $val, array( 'ocean', 'slate', 'emerald', 'midnight' ), true ) ? $val : 'ocean';
        }
        if ( $key === 'hrefmaster_bulk_per_page' ) {
            $val = in_array( $val, array( 25, 50, 100 ), true ) ? $val : 50;
        }
        update_option( $key, $val );
        $imported++;
    }

    wp_send_json_success( array(
        /* translators: %d: number of settings restored */
        'message' => sprintf( __( '%d setting(s) restored successfully.', 'hrefmaster' ), $imported ),
    ) );
}

/* ── AJAX: Multisite Sync ─────────────────────────────────────────── */

add_action( 'wp_ajax_hrefmaster_sync_to_sites', 'hrefmaster_ajax_sync_to_sites' );

/**
 * Copy hreflang tag data for a set of posts from the current site to one or
 * more other sites on the same Multisite network.
 *
 * The sync writes the calling site's hreflang meta to the target site's post
 * whose slug matches the source post's slug. Posts that don't exist on the
 * target site are skipped and reported.
 *
 * Only available on Multisite; returns an error immediately on single-site.
 */
function hrefmaster_ajax_sync_to_sites() {
    check_ajax_referer( 'hrefmaster_nonce', 'nonce' );
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( __( 'Unauthorised.', 'hrefmaster' ) );
    }
    if ( ! is_multisite() ) {
        wp_send_json_error( __( 'Multisite is not active.', 'hrefmaster' ) );
    }

    $target_blog_ids = isset( $_POST['blog_ids'] )
        ? array_map( 'absint', (array) wp_unslash( $_POST['blog_ids'] ) )
        : array();
    $source_blog_id  = get_current_blog_id();

    if ( empty( $target_blog_ids ) ) {
        wp_send_json_error( __( 'No target sites selected.', 'hrefmaster' ) );
    }

    // Remove current site from targets to prevent self-sync.
    $target_blog_ids = array_values( array_filter( $target_blog_ids, function ( $id ) use ( $source_blog_id ) {
        return $id !== $source_blog_id && get_blog_details( $id ) !== false;
    } ) );

    if ( empty( $target_blog_ids ) ) {
        wp_send_json_error( __( 'No valid target sites after validation.', 'hrefmaster' ) );
    }

    // Collect all hreflang-tagged posts from the current site.
    $source_items = hrefmaster_get_all_tagged_items();
    $post_items   = array_filter( $source_items, function ( $i ) { return $i['type'] === 'post'; } );

    if ( empty( $post_items ) ) {
        wp_send_json_error( __( 'No hreflang-tagged posts found on this site.', 'hrefmaster' ) );
    }

    $results = array();

    foreach ( $target_blog_ids as $target_id ) {
        $blog     = get_blog_details( $target_id );
        $synced   = 0;
        $skipped  = 0;

        switch_to_blog( $target_id );

        foreach ( $post_items as $item ) {
            // Match by slug within the same post type.
            $slug      = get_post_field( 'post_name', $item['id'] );
            $post_type = isset( $item['post_type'] ) ? $item['post_type'] : 'post';

            if ( empty( $slug ) || empty( $item['tags'] ) ) {
                $skipped++;
                continue;
            }

            $query = new WP_Query( array(
                'name'           => $slug,
                'post_type'      => $post_type,
                'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
                'posts_per_page' => 1,
                'fields'         => 'ids',
            ) );

            if ( empty( $query->posts ) ) {
                $skipped++;
                continue;
            }

            $target_post_id = $query->posts[0];

            // Clear existing hreflang meta on the target post.
            $existing = get_post_meta( $target_post_id );
            foreach ( (array) $existing as $k => $v ) {
                if ( strncmp( $k, 'hreflang-', 9 ) === 0 ) {
                    delete_post_meta( $target_post_id, $k );
                }
            }

            // Write source tags to target post.
            foreach ( $item['tags'] as $tag ) {
                $lang = str_replace( '_', '-', sanitize_text_field( $tag['lang'] ) );
                $href = esc_url_raw( $tag['href'] );
                if ( $lang && $href && hrefmaster_is_valid_lang_code( $lang ) ) {
                    update_post_meta( $target_post_id, 'hreflang-' . $lang, $href );
                }
            }
            $synced++;
        }

        restore_current_blog();

        $results[] = array(
            'blog_id' => $target_id,
            'name'    => $blog ? $blog->blogname : 'Site ' . $target_id,
            'synced'  => $synced,
            'skipped' => $skipped,
        );
    }

    wp_send_json_success( array( 'results' => $results ) );
}

/* ── Network Admin: Multisite Sync Page ───────────────────────────── */

if ( is_multisite() ) {
    add_action( 'network_admin_menu', 'hrefmaster_network_admin_menu' );
}

function hrefmaster_network_admin_menu() {
    add_menu_page(
        __( 'HrefMaster Sync', 'hrefmaster' ),
        __( 'HrefMaster Sync', 'hrefmaster' ),
        'manage_network_options',
        'hrefmaster-network-sync',
        'hrefmaster_render_network_sync_page',
        'dashicons-translation',
        80
    );
}

function hrefmaster_render_network_sync_page() {
    if ( ! current_user_can( 'manage_network_options' ) ) {
        wp_die( esc_html__( 'Unauthorised.', 'hrefmaster' ) );
    }

    $sites      = get_sites( array( 'number' => 200 ) );
    $source_id  = get_current_blog_id();
    $nonce      = wp_create_nonce( 'hrefmaster_nonce' );
    $ajax_url   = admin_url( 'admin-ajax.php' );

    echo '<div class="wrap">';
    echo '<h1>' . esc_html__( 'HrefMaster — Multisite Sync', 'hrefmaster' ) . '</h1>';
    echo '<p>' . esc_html__( 'Copy hreflang tag data from this site to other sites in the network. Posts are matched by slug and post type. Posts that do not exist on a target site are skipped.', 'hrefmaster' ) . '</p>';

    echo '<div class="hrefmaster-card" style="max-width:700px;">';
    echo '<h2>' . esc_html__( 'Target Sites', 'hrefmaster' ) . '</h2>';
    echo '<p class="description">' . esc_html__( 'Select which sites should receive hreflang data from this site. The current site is excluded.', 'hrefmaster' ) . '</p>';
    echo '<div class="hrefmaster-checkbox-grid">';
    foreach ( $sites as $site ) {
        if ( (int) $site->blog_id === $source_id ) {
            continue;
        }
        $details = get_blog_details( $site->blog_id );
        printf(
            '<label class="hrefmaster-checkbox"><input type="checkbox" class="hrefmaster-sync-target" value="%d" /> <span>%s <small>(%s)</small></span></label>',
            intval( $site->blog_id ),
            esc_html( $details ? $details->blogname : 'Site ' . $site->blog_id ),
            esc_html( $details ? $details->siteurl : '' )
        );
    }
    echo '</div>';

    echo '<p style="margin-top:16px;">';
    printf(
        '<button type="button" class="button button-primary" id="hrefmaster-sync-btn">%s</button>',
        esc_html__( 'Sync to Selected Sites', 'hrefmaster' )
    );
    echo '</p>';
    echo '<div id="hrefmaster-sync-result" style="margin-top:12px;"></div>';
    echo '</div>'; // .hrefmaster-card

    // Inline script for the network admin page.
    printf(
        '<script>
        (function($){
            $("#hrefmaster-sync-btn").on("click", function(){
                var ids = [];
                $(".hrefmaster-sync-target:checked").each(function(){ ids.push($(this).val()); });
                if (!ids.length) { alert(%s); return; }
                if (!confirm(%s)) return;
                var $btn = $(this).prop("disabled", true).text(%s);
                $.post(%s, { action: "hrefmaster_sync_to_sites", nonce: %s, blog_ids: ids }, function(res){
                    $btn.prop("disabled", false).text(%s);
                    if (!res.success) { $("#hrefmaster-sync-result").html("<p class=\'notice notice-error\' style=\'padding:8px;\'>" + (res.data || "Error") + "</p>"); return; }
                    var html = "<table class=\'widefat striped\' style=\'margin-top:8px\'><thead><tr><th>Site</th><th>Synced</th><th>Skipped</th></tr></thead><tbody>";
                    res.data.results.forEach(function(r){ html += "<tr><td>" + r.name + "</td><td>" + r.synced + "</td><td>" + r.skipped + "</td></tr>"; });
                    html += "</tbody></table>";
                    $("#hrefmaster-sync-result").html(html);
                }).fail(function(){ $btn.prop("disabled", false).text(%s); alert("Request failed."); });
            });
        })(jQuery);
        </script>',
        wp_json_encode( __( 'Select at least one target site.', 'hrefmaster' ) ),
        wp_json_encode( __( 'This will overwrite existing hreflang data on the target sites. Continue?', 'hrefmaster' ) ),
        wp_json_encode( __( 'Syncing…', 'hrefmaster' ) ),
        wp_json_encode( $ajax_url ),
        wp_json_encode( $nonce ),
        wp_json_encode( __( 'Sync to Selected Sites', 'hrefmaster' ) ),
        wp_json_encode( __( 'Sync to Selected Sites', 'hrefmaster' ) )
    );

    echo '</div>'; // .wrap
}

/* ── Rank Math Sitemap Integration ────────────────────────────────── */

/*
 * CONFIRMED REAL RANK MATH FILTERS (verified against Rank Math 1.0.267 source):
 *
 * rank_math/sitemap/enable_caching     — disable cache (class-sitemap.php:273)
 * rank_math/sitemap/{type}_urlset      — filter the <urlset ...> opening tag string
 *                                        (class-generator.php:241 get_sitemap())
 * rank_math/sitemap/url                — filter each complete <url>...</url> XML block
 *                                        (class-generator.php:313 sitemap_url())
 *                                        args: ( $output_string, $url_array )
 *                                        $url_array keys: loc, mod, images — NO post ID
 *
 * FILTERS THAT DO NOT EXIST IN RANK MATH (were used in prior versions — now removed):
 *   rank_math/sitemap/entry           — never fired; removed
 *   rank_math/sitemap/{type}/content  — fires only for UNKNOWN types; wrong for post/page
 *   rank_math/sitemap/namespace       — never fired
 *
 * STRATEGY:
 * 1. Hook rank_math/sitemap/{type}_urlset for every enabled post type + taxonomy to
 *    inject xmlns:xhtml into the <urlset> opening tag. Required for xhtml:link validity.
 * 2. Pre-build a normalised-URL → hreflang-tags lookup map (once per sitemap request,
 *    stored in a static variable) using hrefmaster_get_all_tagged_items().
 * 3. Hook rank_math/sitemap/url to inject <xhtml:link> entries by looking up the URL
 *    in that map. Zero additional DB queries per URL entry.
 */

add_action( 'init', 'hrefmaster_rankmath_sitemap_init' );

function hrefmaster_rankmath_sitemap_init() {
    if ( get_option( 'hrefmaster_rankmath_sitemap', 'false' ) !== 'true' ) {
        return;
    }
    if ( ! hrefmaster_is_rank_math_active() ) {
        return;
    }

    // Disable Rank Math sitemap cache so changes appear immediately.
    add_filter( 'rank_math/sitemap/enable_caching', '__return_false' );

    // ── Namespace injection ──────────────────────────────────────────
    // rank_math/sitemap/{type}_urlset (underscore, not slash) passes the
    // raw <urlset ...> opening tag string. We add xmlns:xhtml here so
    // <xhtml:link> elements are valid XML.
    $enabled_types = get_option( 'hrefmaster_post_types', array() );
    $all_types     = is_array( $enabled_types ) ? $enabled_types : array();
    $all_types     = array_unique( array_merge( $all_types, array( 'post', 'page' ) ) );

    foreach ( $all_types as $type ) {
        add_filter( 'rank_math/sitemap/' . $type . '_urlset', 'hrefmaster_rankmath_add_namespace_to_urlset' );
    }
    add_filter( 'rank_math/sitemap/author_urlset', 'hrefmaster_rankmath_add_namespace_to_urlset' );

    // ── Per-URL hreflang injection ───────────────────────────────────
    add_filter( 'rank_math/sitemap/url', 'hrefmaster_rankmath_inject_hreflang', 10, 2 );
}

/**
 * Add xmlns:xhtml namespace declaration to a Rank Math <urlset> opening tag.
 *
 * Rank Math fires rank_math/sitemap/{type}_urlset passing the raw
 * <urlset ... xmlns="..."> opening tag string. We append xmlns:xhtml so
 * the <xhtml:link> hreflang elements we inject are valid XML.
 *
 * @param string $urlset The <urlset ...> opening tag string.
 * @return string
 */
function hrefmaster_rankmath_add_namespace_to_urlset( $urlset ) {
    if ( strpos( $urlset, 'xmlns:xhtml' ) !== false ) {
        return $urlset;
    }
    return str_replace(
        'xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"',
        'xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml"',
        $urlset
    );
}

/**
 * Build and cache a normalised-URL → hreflang-tags lookup map.
 *
 * Queries all hreflang-tagged items once per sitemap request and indexes
 * them by normalised permalink (lowercase, trailing slash stripped).
 * The static variable ensures this only runs once regardless of sitemap size.
 *
 * @return array Keyed by normalised URL. Each value: { tags[], id, type }.
 */
function hrefmaster_rankmath_get_url_map() {
    static $map = null;
    if ( $map !== null ) {
        return $map;
    }

    $map   = array();
    $items = hrefmaster_get_all_tagged_items();

    foreach ( $items as $item ) {
        if ( empty( $item['tags'] ) || empty( $item['permalink'] ) ) {
            continue;
        }
        if ( is_wp_error( $item['permalink'] ) ) {
            continue;
        }
        $norm         = rtrim( strtolower( trim( $item['permalink'] ) ), '/' );
        $map[ $norm ] = array(
            'tags' => $item['tags'],
            'id'   => $item['id'],
            'type' => $item['type'],
        );
    }

    return $map;
}

/**
 * Inject <xhtml:link> hreflang entries into each Rank Math sitemap <url> block.
 *
 * Fired by rank_math/sitemap/url (class-generator.php sitemap_url() method).
 * Uses the pre-built URL map — no url_to_postid() calls, no per-URL DB queries.
 *
 * @param string $url_output The complete <url>...</url> XML string.
 * @param array  $url_data   Rank Math URL data array (keys: loc, mod, images).
 * @return string
 */
function hrefmaster_rankmath_inject_hreflang( $url_output, $url_data ) {
    if ( empty( $url_data['loc'] ) ) {
        return $url_output;
    }

    $map      = hrefmaster_rankmath_get_url_map();
    $loc_norm = rtrim( strtolower( trim( $url_data['loc'] ) ), '/' );

    if ( ! isset( $map[ $loc_norm ] ) ) {
        return $url_output;
    }

    $entry    = $map[ $loc_norm ];
    $tags     = $entry['tags'];
    $post_id  = ( $entry['type'] === 'post' ) ? (int) $entry['id'] : 0;
    $links    = '';
    $has_self = false;

    foreach ( $tags as $tag ) {
        $lang = str_replace( '_', '-', $tag['lang'] );
        $href = $tag['href'];
        if ( empty( $lang ) || empty( $href ) ) {
            continue;
        }
        if ( rtrim( strtolower( trim( $href ) ), '/' ) === $loc_norm ) {
            $has_self = true;
        }
        $links .= sprintf(
            "\t\t<xhtml:link rel=\"alternate\" hreflang=\"%s\" href=\"%s\" />\n",
            esc_attr( $lang ),
            esc_url( $href )
        );
    }

    // Auto-inject self-referencing tag if missing (Google requirement).
    if ( ! empty( $links ) && ! $has_self ) {
        $self_lang = hrefmaster_get_self_lang( $post_id );
        $links .= sprintf(
            "\t\t<xhtml:link rel=\"alternate\" hreflang=\"%s\" href=\"%s\" />\n",
            esc_attr( $self_lang ),
            esc_url( $url_data['loc'] )
        );
    }

    if ( ! empty( $links ) ) {
        // Rank Math's sitemap_url() uses \t</url> — match that indent.
        $url_output = str_replace( "\t</url>", $links . "\t</url>", $url_output );
    }

    return $url_output;
}

/* ── Version fix (legacy compat) ──────────────────────────────────── */

add_action( 'admin_init', 'hrefmaster_version_fix' );

function hrefmaster_version_fix() {
    // Migrate old option names if upgrading from legacy plugin.
    $old_types = get_option( 'hreflang_post_types' );
    if ( $old_types !== false && get_option( 'hrefmaster_post_types' ) === false ) {
        update_option( 'hrefmaster_post_types', $old_types );
    }

    // Fix legacy "categories" → "category".
    $types = get_option( 'hrefmaster_post_types', array() );
    if ( is_array( $types ) ) {
        $fixed = array_map( function ( $t ) {
            return $t === 'categories' ? 'category' : $t;
        }, $types );
        if ( $fixed !== $types ) {
            update_option( 'hrefmaster_post_types', $fixed );
        }
    }

    // ── 3.5.0: Migrate underscore meta keys to hyphen format ──────────
    // Prior to 3.5.0 the meta box stored lang codes with underscores
    // (e.g. hreflang-ms_MY) because it used raw $hrefmaster_languages
    // array keys. All keys are now normalised to hyphens on write, and
    // the read-back parser uses prefix-stripping rather than explode/count,
    // so existing underscore keys must be renamed once during upgrade.
    // We gate on a version option so this only runs once.
    if ( get_option( 'hrefmaster_meta_key_migrated' ) ) {
        return;
    }

    global $wpdb;

    // Post meta: find any hreflang-* key containing an underscore after position 9.
    $post_rows = $wpdb->get_results(
        "SELECT post_id, meta_key, meta_value
         FROM {$wpdb->postmeta}
         WHERE meta_key LIKE 'hreflang-%'
           AND meta_key LIKE '%\_%'",
        ARRAY_A
    );

    foreach ( (array) $post_rows as $row ) {
        $old_key = $row['meta_key'];
        $new_key = 'hreflang-' . str_replace( '_', '-', substr( $old_key, 9 ) );
        if ( $new_key === $old_key ) {
            continue; // Already correct (shouldn't happen given the LIKE, but be safe).
        }
        // Only migrate if the hyphenated key doesn't already exist.
        $exists = $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->postmeta}
             WHERE post_id = %d AND meta_key = %s",
            $row['post_id'],
            $new_key
        ) );
        if ( ! $exists ) {
            $wpdb->update(
                $wpdb->postmeta,
                array( 'meta_key' => $new_key ),
                array( 'post_id' => $row['post_id'], 'meta_key' => $old_key ),
                array( '%s' ),
                array( '%d', '%s' )
            );
        } else {
            // Hyphenated key already present (set by Apply Cluster) — remove the duplicate underscore key.
            $wpdb->delete(
                $wpdb->postmeta,
                array( 'post_id' => $row['post_id'], 'meta_key' => $old_key ),
                array( '%d', '%s' )
            );
        }
    }

    // Term meta: same pattern.
    $term_rows = $wpdb->get_results(
        "SELECT term_id, meta_key, meta_value
         FROM {$wpdb->termmeta}
         WHERE meta_key LIKE 'hreflang-%'
           AND meta_key LIKE '%\_%'",
        ARRAY_A
    );

    foreach ( (array) $term_rows as $row ) {
        $old_key = $row['meta_key'];
        $new_key = 'hreflang-' . str_replace( '_', '-', substr( $old_key, 9 ) );
        if ( $new_key === $old_key ) {
            continue;
        }
        $exists = $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->termmeta}
             WHERE term_id = %d AND meta_key = %s",
            $row['term_id'],
            $new_key
        ) );
        if ( ! $exists ) {
            $wpdb->update(
                $wpdb->termmeta,
                array( 'meta_key' => $new_key ),
                array( 'term_id' => $row['term_id'], 'meta_key' => $old_key ),
                array( '%s' ),
                array( '%d', '%s' )
            );
        } else {
            $wpdb->delete(
                $wpdb->termmeta,
                array( 'term_id' => $row['term_id'], 'meta_key' => $old_key ),
                array( '%d', '%s' )
            );
        }
    }

    update_option( 'hrefmaster_meta_key_migrated', '3.5.0' );
}
