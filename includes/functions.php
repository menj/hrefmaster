<?php
/**
 * HrefMaster – Helper Functions
 *
 * @package HrefMaster
 * @since   3.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Get all content items (posts + terms) that have hreflang tags.
 *
 * Used by Bulk Editor and Bulk Validation tabs.
 *
 * @param array $args {
 *     Optional. Query arguments.
 *     @type int    $page     Page number (1-based). Default 1.
 *     @type int    $per_page Items per page. -1 for all. Default 50.
 *     @type string $search   Search term to filter titles. Default ''.
 * }
 * @return array { 'items' => array, 'total' => int, 'pages' => int }
 */
function hrefmaster_get_items( $args = array() ) {
    $defaults = array(
        'page'     => 1,
        'per_page' => 50,
        'search'   => '',
    );
    $args = wp_parse_args( $args, $defaults );

    $all_types  = get_option( 'hrefmaster_post_types', array() );
    $items      = array();
    $post_types = array();
    $tax_types  = array();

    if ( ! is_array( $all_types ) || empty( $all_types ) ) {
        return array( 'items' => array(), 'total' => 0, 'pages' => 0 );
    }

    $taxonomies = get_taxonomies( array( 'public' => true ), 'objects' );
    foreach ( $taxonomies as $tax ) {
        if ( in_array( $tax->name, $all_types, true ) ) {
            $tax_types[] = $tax->name;
        }
    }
    $post_types = array_values( array_diff( $all_types, $tax_types ) );

    // Posts.
    if ( ! empty( $post_types ) ) {
        $query_args = array(
            'post_type'      => $post_types,
            'posts_per_page' => -1,
            'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
        );
        if ( ! empty( $args['search'] ) ) {
            $query_args['s'] = $args['search'];
        }
        $query = new WP_Query( $query_args );
        foreach ( $query->posts as $p ) {
            $meta = get_post_meta( $p->ID );
            $tags = array();
            foreach ( (array) $meta as $k => $v ) {
                if ( strncmp( $k, 'hreflang-', 9 ) === 0 ) {
                    $lang   = substr( $k, 9 ); // Strip 'hreflang-' prefix; remainder is the BCP 47 code.
                    $tags[] = array( 'lang' => $lang, 'href' => $v[0] );
                }
            }
            $items[] = array(
                'id'         => $p->ID,
                'title'      => $p->post_title,
                'type'       => 'post',
                'post_type'  => $p->post_type,
                'status'     => $p->post_status,
                'edit_url'   => get_edit_post_link( $p->ID, 'raw' ),
                'permalink'  => get_permalink( $p->ID ),
                'tags'       => $tags,
            );
        }
    }

    // Terms.
    if ( ! empty( $tax_types ) ) {
        $term_args = array(
            'taxonomy'   => $tax_types,
            'hide_empty' => false,
        );
        if ( ! empty( $args['search'] ) ) {
            $term_args['search'] = $args['search'];
        }
        $terms = get_terms( $term_args );
        if ( is_array( $terms ) ) {
            foreach ( $terms as $term ) {
                $meta = get_term_meta( $term->term_id );
                $tags = array();
                foreach ( (array) $meta as $k => $v ) {
                    if ( strncmp( $k, 'hreflang-', 9 ) === 0 ) {
                        $lang   = substr( $k, 9 );
                        $tags[] = array( 'lang' => $lang, 'href' => $v[0] );
                    }
                }
                $items[] = array(
                    'id'        => $term->term_id,
                    'title'     => $term->name,
                    'type'      => 'term',
                    'taxonomy'  => $term->taxonomy,
                    'edit_url'  => get_edit_term_link( $term->term_id ),
                    'permalink' => get_term_link( $term ),
                    'tags'      => $tags,
                );
            }
        }
    }

    $total = count( $items );

    // Paginate.
    if ( $args['per_page'] > 0 ) {
        $pages  = (int) ceil( $total / $args['per_page'] );
        $offset = ( max( 1, $args['page'] ) - 1 ) * $args['per_page'];
        $items  = array_slice( $items, $offset, $args['per_page'] );
    } else {
        $pages = 1;
    }

    return array(
        'items' => $items,
        'total' => $total,
        'pages' => $pages,
    );
}

/**
 * Legacy wrapper — returns flat array for backward compat.
 */
function hrefmaster_get_all_tagged_items() {
    $result = hrefmaster_get_items( array( 'per_page' => -1 ) );
    return $result['items'];
}

/**
 * Build CSV rows from all hreflang data.
 *
 * @return array Each row: [ post_id/term_id, type, title, permalink, lang, href ]
 */
function hrefmaster_build_csv_data() {
    $items = hrefmaster_get_all_tagged_items();
    $rows  = array();
    $rows[] = array( 'object_id', 'object_type', 'title', 'page_url', 'hreflang_lang', 'hreflang_url' );
    foreach ( $items as $item ) {
        $permalink = ( ! empty( $item['permalink'] ) && ! is_wp_error( $item['permalink'] ) ) ? $item['permalink'] : '';
        if ( empty( $item['tags'] ) ) {
            $rows[] = array( $item['id'], $item['type'], $item['title'], $permalink, '', '' );
        } else {
            foreach ( $item['tags'] as $tag ) {
                $rows[] = array( $item['id'], $item['type'], $item['title'], $permalink, $tag['lang'], $tag['href'] );
            }
        }
    }
    return $rows;
}

/**
 * Check if Rank Math SEO is active.
 *
 * @return bool
 */
function hrefmaster_is_rank_math_active() {
    return defined( 'RANK_MATH_VERSION' ) || class_exists( 'RankMath' );
}

/**
 * Validate a BCP 47 language tag as used by hreflang.
 *
 * Supported formats per Google's spec (ISO 639-1 + ISO 3166-1 + ISO 15924):
 *   - language:                en, de, zh
 *   - language-region:         en-US, de-CH
 *   - language-script:         zh-Hant, zh-Hans
 *   - language-script-region:  zh-Hans-US
 *   - x-default
 *
 * @param string $code e.g. "en", "en-US", "zh-Hans-US", "x-default".
 * @return bool
 */
function hrefmaster_is_valid_lang_code( $code ) {
    if ( $code === 'x-default' ) {
        return true;
    }
    $code = str_replace( '_', '-', $code );
    // language (2-3 chars), optional script (4 chars), optional region (2 chars).
    return (bool) preg_match( '/^[a-z]{2,3}(-[A-Z][a-z]{3})?(-[A-Za-z]{2})?$/i', $code );
}

/**
 * Get colour scheme CSS variables for a given scheme name.
 *
 * @param string $scheme Scheme identifier.
 * @return array Associative array of CSS variable names => values.
 */
function hrefmaster_get_color_scheme( $scheme = 'ocean' ) {
    $schemes = array(
        'ocean' => array(
            '--hm-primary'    => '#0f5e8a',
            '--hm-primary-lt' => '#e8f2f8',
            '--hm-accent'     => '#f97316',
            '--hm-accent-lt'  => '#fff5eb',
            '--hm-success'    => '#16a34a',
            '--hm-danger'     => '#dc2626',
            '--hm-bg'         => '#f8fafc',
            '--hm-card'       => '#ffffff',
            '--hm-border'     => '#e2e8f0',
            '--hm-text'       => '#1e293b',
            '--hm-muted'      => '#64748b',
        ),
        'slate' => array(
            '--hm-primary'    => '#475569',
            '--hm-primary-lt' => '#f1f5f9',
            '--hm-accent'     => '#6366f1',
            '--hm-accent-lt'  => '#eef2ff',
            '--hm-success'    => '#16a34a',
            '--hm-danger'     => '#dc2626',
            '--hm-bg'         => '#f8fafc',
            '--hm-card'       => '#ffffff',
            '--hm-border'     => '#e2e8f0',
            '--hm-text'       => '#0f172a',
            '--hm-muted'      => '#64748b',
        ),
        'emerald' => array(
            '--hm-primary'    => '#065f46',
            '--hm-primary-lt' => '#ecfdf5',
            '--hm-accent'     => '#d97706',
            '--hm-accent-lt'  => '#fffbeb',
            '--hm-success'    => '#16a34a',
            '--hm-danger'     => '#dc2626',
            '--hm-bg'         => '#f8faf9',
            '--hm-card'       => '#ffffff',
            '--hm-border'     => '#d1e7dd',
            '--hm-text'       => '#1a2e25',
            '--hm-muted'      => '#5a7a6e',
        ),
        'midnight' => array(
            '--hm-primary'    => '#7c3aed',
            '--hm-primary-lt' => '#f5f3ff',
            '--hm-accent'     => '#ec4899',
            '--hm-accent-lt'  => '#fdf2f8',
            '--hm-success'    => '#16a34a',
            '--hm-danger'     => '#dc2626',
            '--hm-bg'         => '#faf5ff',
            '--hm-card'       => '#ffffff',
            '--hm-border'     => '#e9d5ff',
            '--hm-text'       => '#1e1b3a',
            '--hm-muted'      => '#6b668a',
        ),
    );

    return isset( $schemes[ $scheme ] ) ? $schemes[ $scheme ] : $schemes['ocean'];
}
