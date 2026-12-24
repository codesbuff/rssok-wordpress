<?php
/**
 * Plugin Name:       RSSOK
 * Plugin URI:        https://rss.xxmd.com
 * Description:       Turn any RSSOK username into a clean, fast, self-hosted RSS reading page. Theme-independent, responsive, with day/night mode and a latest-articles view.
 * Version:           1.3.3
 * Requires at least: 7.1
 * Requires PHP:      8.0
 * Author:            feiyu
 * Author URI:        https://rss.xxmd.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       rssok
 * Domain Path:       /languages
 */

defined( 'ABSPATH' ) || exit;

define( 'RSSOK_VERSION', '1.3.3' );
define( 'RSSOK_FILE', __FILE__ );
define( 'RSSOK_PATH', plugin_dir_path( __FILE__ ) );
define( 'RSSOK_URL', plugin_dir_url( __FILE__ ) );

require_once RSSOK_PATH . 'includes/class-rssok-files.php';
require_once RSSOK_PATH . 'includes/class-rssok-plugin.php';
require_once RSSOK_PATH . 'includes/class-rssok-settings.php';
require_once RSSOK_PATH . 'includes/class-rssok-feed.php';
require_once RSSOK_PATH . 'includes/class-rssok-front.php';
require_once RSSOK_PATH . 'includes/class-rssok-admin.php';

RSSOK\Plugin::init();
