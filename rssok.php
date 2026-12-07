<?php
/**
 * Plugin Name:       RSS聚合阅读器
 * Plugin URI:        https://rss.xxmd.com
 * Description:       填写一个 RSSOK 用户名，即可得到一个漂亮、专业、免维护的 RSS 订阅聚合阅读页；不依赖主题样式，自适应不同终端。
 * Version:           1.2.2
 * Requires at least: 7.1
 * Requires PHP:      8.0
 * Author:            飞鱼
 * Author URI:        https://rss.xxmd.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       rssok
 * Domain Path:       /languages
 * Update URI:        false
 */

defined( 'ABSPATH' ) || exit;

define( 'RSSOK_VERSION', '1.2.2' );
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
