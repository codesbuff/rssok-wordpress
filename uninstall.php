<?php
/**
 * 卸载插件：清空 options、临时数据、缓存目录与旧版本遗留文件。
 *
 * 优先走 WP_Filesystem；宿主不允许直连文件系统时退回 PHP 原生调用，
 * 并用临时错误处理器吞掉权限类警告（不使用 @ 抑制符）。
 *
 * @package RSSOK
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * 执行可能告警的调用。
 *
 * @param callable $callback 调用。
 * @param mixed    $fallback 回退值。
 * @return mixed
 */
function rssok_uninstall_quietly( $callback, $fallback = false ) {
	if ( ! is_callable( $callback ) ) {
		return $fallback;
	}

	set_error_handler( static function () { // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler
		return true;
	} );

	try {
		return call_user_func( $callback );
	} catch ( \Throwable $e ) {
		return $fallback;
	} finally {
		restore_error_handler();
	}
}

/**
 * 初始化 WP_Filesystem（失败返回 false）。
 *
 * @return bool
 */
function rssok_uninstall_filesystem() {
	if ( ! function_exists( 'WP_Filesystem' ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
	}

	if ( ! WP_Filesystem( false, false, true ) ) {
		return false;
	}

	global $wp_filesystem;

	return $wp_filesystem instanceof WP_Filesystem_Base;
}

/**
 * 递归删除目录。
 *
 * @param string $dir 目录。
 * @return void
 */
function rssok_uninstall_rmdir( $dir ) {
	if ( ! is_dir( $dir ) ) {
		return;
	}

	global $wp_filesystem;

	if ( $wp_filesystem instanceof WP_Filesystem_Base && $wp_filesystem->delete( $dir, true ) ) {
		return;
	}

	$items = array_merge( (array) glob( $dir . '/*' ), (array) glob( $dir . '/.*' ) );

	foreach ( $items as $item ) {
		$name = basename( $item );

		if ( '.' === $name || '..' === $name ) {
			continue;
		}

		if ( is_dir( $item ) ) {
			rssok_uninstall_rmdir( $item );
			continue;
		}

		if ( is_file( $item ) ) {
			wp_delete_file( $item );
		}
	}

	rssok_uninstall_quietly(
		static function () use ( $dir ) {
			return rmdir( $dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
	);
}

/**
 * 清理单个站点。
 *
 * @return void
 */
function rssok_uninstall_site() {
	delete_option( 'rssok_settings' );
	delete_option( 'rssok_version' );
	delete_metadata( 'user', 0, 'rssok_demo_notice_dismissed', '', true );

	global $wpdb;

	// 刷新锁等临时数据。
	$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE '\_transient\_rssok\_%' OR option_name LIKE '\_transient\_timeout\_rssok\_%'"
	);

	// 缓存目录：uploads/rssok-cache。
	$uploads = wp_upload_dir( null, false );
	$base    = ! empty( $uploads['basedir'] ) ? $uploads['basedir'] : WP_CONTENT_DIR . '/uploads';

	rssok_uninstall_rmdir( trailingslashit( $base ) . 'rssok-cache' );

	// 旧版本写在插件目录里的配置与缓存。
	$plugin_dir = plugin_dir_path( __FILE__ );

	rssok_uninstall_rmdir( $plugin_dir . 'cache' );
	rssok_uninstall_rmdir( $plugin_dir . 'data' );
}

rssok_uninstall_filesystem();

if ( is_multisite() ) {
	$rssok_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $rssok_sites as $rssok_site_id ) {
		switch_to_blog( (int) $rssok_site_id );
		rssok_uninstall_site();
		restore_current_blog();
	}
} else {
	rssok_uninstall_site();
}
