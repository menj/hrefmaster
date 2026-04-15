<?php
/**
 * Plugin Name: HrefMaster
 * Plugin URI:  https://github.com/hrefmaster/hrefmaster
 * Description: The definitive hreflang tags manager for WordPress — meta boxes, bulk editor, validation tools, WooCommerce support, and HTML lang attribute control.
 * Version:     3.6.2
 * Author:      MENJ
 * Author URI:  https://github.com/menj
 * Donate link: https://www.paypal.com/paypalme/menj
 * License:     GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: hrefmaster
 * Domain Path: /languages
 * Requires at least: 5.0
 * Requires PHP: 7.4
 * Tested up to: 6.9
 *
 * @package HrefMaster
 * @since   3.0.0
 *
 * Copyright 2016-2026 MENJ
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ── Constants ────────────────────────────────────────────────────── */

if ( ! defined( 'HREFMASTER_VERSION' ) ) {
    define( 'HREFMASTER_VERSION', '3.6.2' );
}

if ( ! defined( 'HREFMASTER_FILE' ) ) {
    define( 'HREFMASTER_FILE', __FILE__ );
}

if ( ! defined( 'HREFMASTER_PATH' ) ) {
    define( 'HREFMASTER_PATH', plugin_dir_path( __FILE__ ) );
}

if ( ! defined( 'HREFMASTER_URL' ) ) {
    define( 'HREFMASTER_URL', plugin_dir_url( __FILE__ ) );
}

if ( ! defined( 'HREFMASTER_BASENAME' ) ) {
    define( 'HREFMASTER_BASENAME', plugin_basename( __FILE__ ) );
}

/* ── Bootstrap ────────────────────────────────────────────────────── */

require_once HREFMASTER_PATH . 'hrefmaster-init.php';
