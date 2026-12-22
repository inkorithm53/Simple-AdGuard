<?php
/**
 * Plugin Name: Simple AdGuard
 * Description: Ad blocker recovery, privacy-conscious traffic signals and guarded manual AdSense placements.
 * Version: 1.1.1
 * Author: Sourabh Singh
 * Author URI: https://github.com/inkorithm53
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Text Domain: simple-adguard
 */
if (!defined('ABSPATH')) exit;
define('SAG_VERSION', '1.1.1');
define('SAG_FILE', __FILE__);
require_once __DIR__ . '/includes/core.php';
require_once __DIR__ . '/includes/admin.php';
register_activation_hook(__FILE__, 'sag_activate');
register_deactivation_hook(__FILE__, 'sag_deactivate');
add_action('wp_initialize_site', 'sag_new_site', 20);
add_action('sag_daily_cleanup', 'sag_cleanup');
add_action('wp_enqueue_scripts', 'sag_enqueue');
add_action('wp_head', 'sag_watch_loader', 0);
add_action('wp_head', 'sag_google_tag', 2);
add_action('wp_footer', 'sag_support_notice', 5);
add_action('wp_ajax_sag_gate', 'sag_gate');
add_action('wp_ajax_nopriv_sag_gate', 'sag_gate');
add_shortcode('simple_adguard_ad', 'sag_shortcode');
