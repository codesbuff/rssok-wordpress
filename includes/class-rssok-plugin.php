<?php
/**
 * 插件主类：常量、启用/停用、升级检查、插件列表入口。
 *
 * @package RSSOK
 */

namespace RSSOK;

defined( 'ABSPATH' ) || exit;

final class Plugin {

	/**
	 * RSSOK 平台默认域名。可在 wp-config.php 里 define( 'RSSOK_SITE', 'https://你的域名' ) 覆盖，
	 * 也可用 rssok_site_url 过滤器动态改写。
	 */
	const SITE = 'https://rss.xxmd.com';

	/**
	 * 插件仓库地址（使用教程、更新日志、问题反馈都在这里）。
	 * 可用 rssok_github_url 过滤器改写，便于二次分发。
	 */
	const GITHUB = 'https://github.com/codesbuff/rssok-wordpress';

	/** 记录已安装版本，用于升级时刷新路由 */
	const VERSION_OPTION = 'rssok_version';

	/**
	 * 注册钩子。
	 */
	public static function init() {
		register_activation_hook( RSSOK_FILE, array( __CLASS__, 'activate' ) );
		register_deactivation_hook( RSSOK_FILE, array( __CLASS__, 'deactivate' ) );

		add_action( 'plugins_loaded', array( __CLASS__, 'load' ) );
		add_action( 'wp_loaded', array( __CLASS__, 'maybe_upgrade' ) );
	}

	/**
	 * 插件加载完成后装配前台与后台。
	 */
	public static function load() {
		load_plugin_textdomain( 'rssok', false, dirname( plugin_basename( RSSOK_FILE ) ) . '/languages' );

		// 老版本把用户名写在 data/settings.php 里，这里一次性搬到 options 表。
		Settings::migrate_legacy();

		Front::init();
		Admin::init();
	}

	/**
	 * 平台根地址（去掉末尾斜杠）。
	 *
	 * @return string
	 */
	public static function site_url() {
		$site = defined( 'RSSOK_SITE' ) ? RSSOK_SITE : self::SITE;
		$site = apply_filters( 'rssok_site_url', $site );

		return untrailingslashit( (string) $site );
	}

	/**
	 * 插件仓库地址。
	 *
	 * @return string
	 */
	public static function github_url() {
		return untrailingslashit( (string) apply_filters( 'rssok_github_url', self::GITHUB ) );
	}

	/**
	 * 启用插件。
	 */
	public static function activate() {
		if ( ! extension_loaded( 'simplexml' ) ) {
			deactivate_plugins( plugin_basename( RSSOK_FILE ) );
			wp_die(
				esc_html__( 'RSS聚合阅读器 需要 PHP 的 simplexml 扩展，插件未能启用。', 'rssok' ),
				esc_html__( '插件启用失败', 'rssok' ),
				array( 'back_link' => true )
			);
		}

		$migrated = Settings::migrate_legacy();

		if ( ! $migrated ) {
			Settings::ensure_defaults();
		}

		Feed::ensure_cache_dir();

		Front::register_rules();
		flush_rewrite_rules();

		update_option( self::VERSION_OPTION, RSSOK_VERSION, false );
	}

	/**
	 * 停用插件：撤销前台路由，清掉刷新锁。
	 */
	public static function deactivate() {
		flush_rewrite_rules();

		delete_option( self::VERSION_OPTION );
	}

	/**
	 * 版本变化时刷新一次伪静态规则（换服务器、改路由都能自动生效）。
	 *
	 * 必须挂在 wp_loaded：$wp_rewrite 在 init 之后才可用，且要等 Front 的路由注册完再 flush。
	 */
	public static function maybe_upgrade() {
		if ( RSSOK_VERSION === get_option( self::VERSION_OPTION ) ) {
			return;
		}

		Settings::migrate_legacy();
		Settings::ensure_defaults();

		Feed::ensure_cache_dir();

		// 老版本的缓存写在插件目录里，升级后直接丢掉，避免残留。
		Feed::delete_legacy_cache();

		Front::register_rules();
		flush_rewrite_rules( false );

		update_option( self::VERSION_OPTION, RSSOK_VERSION, false );
	}

	/**
	 * 校验用户名：仅允许英文字母、数字（或二者组合）。
	 *
	 * @param string $username 待校验的用户名。
	 * @return bool
	 */
	public static function validate_username( $username ) {
		$username = trim( (string) $username );

		if ( '' === $username ) {
			return true;
		}

		return (bool) preg_match( '/^[A-Za-z0-9]+$/', $username );
	}

	/**
	 * 根据用户名拼接收藏夹 Feed 地址。
	 *
	 * @param string $username RSSOK 平台用户名。
	 * @return string
	 */
	public static function build_feed_url( $username ) {
		$username = trim( (string) $username );

		if ( '' === $username ) {
			return '';
		}

		return self::site_url() . '/favorites/' . rawurlencode( $username ) . '/feed.xml';
	}

	/**
	 * 当前配置对应的 Feed 地址；未配置时为空字符串。
	 *
	 * @return string
	 */
	public static function feed_url() {
		return self::build_feed_url( Settings::username() );
	}

}
