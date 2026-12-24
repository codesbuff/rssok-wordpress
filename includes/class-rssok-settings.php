<?php
/**
 * 配置存储：保存到 options 表（rssok_settings），不写插件目录，插件升级不会丢配置。
 *
 * @package RSSOK
 */

namespace RSSOK;

defined( 'ABSPATH' ) || exit;

final class Settings {

	/** 选项名 */
	const OPTION = 'rssok_settings';

	/** 旧版本遗留的本地配置文件（仅用于迁移与清理） */
	const LEGACY_FILE = 'data/settings.php';

	/** 默认配置 */
	const DEFAULTS = array(
		'username'    => '',
		'show_credit' => false,
	);

	/**
	 * 运行时缓存。
	 *
	 * @var array|null
	 */
	private static $cache = null;

	/**
	 * 旧版本数据目录。
	 *
	 * @return string
	 */
	public static function legacy_dir() {
		return RSSOK_PATH . 'data';
	}

	/**
	 * 旧版本配置文件。
	 *
	 * @return string
	 */
	public static function legacy_file() {
		return RSSOK_PATH . self::LEGACY_FILE;
	}

	/**
	 * 读取全部配置。
	 *
	 * @return array
	 */
	public static function all() {
		if ( null !== self::$cache ) {
			return self::$cache;
		}

		$saved = get_option( self::OPTION, array() );
		$data  = is_array( $saved ) ? array_merge( self::DEFAULTS, $saved ) : self::DEFAULTS;

		self::$cache = $data;

		return $data;
	}

	/**
	 * 读取单项配置。
	 *
	 * @param string $key      配置键。
	 * @param mixed  $fallback 默认值。
	 * @return mixed
	 */
	public static function get( $key, $fallback = '' ) {
		$all = self::all();

		return array_key_exists( $key, $all ) ? $all[ $key ] : $fallback;
	}

	/**
	 * 当前用户名。
	 *
	 * @return string
	 */
	public static function username() {
		return trim( (string) self::get( 'username' ) );
	}

	/**
	 * 清空内存缓存。
	 */
	public static function flush() {
		self::$cache = null;
	}

	/**
	 * 保存配置。
	 *
	 * @param array $input 待保存的数据。
	 * @return true|\WP_Error
	 */
	public static function save( $input ) {
		$sanitized = self::sanitize( (array) $input );

		if ( is_wp_error( $sanitized ) ) {
			return $sanitized;
		}

		$data = array_merge( self::DEFAULTS, $sanitized );

		update_option( self::OPTION, $data, false );

		self::$cache = $data;

		return true;
	}

	/**
	 * 首次启用时写入默认配置。
	 */
	public static function ensure_defaults() {
		if ( false === get_option( self::OPTION, false ) ) {
			update_option( self::OPTION, self::DEFAULTS, false );
		}
	}

	/**
	 * 把旧版本 data/settings.php 里的用户名迁移到 options 表，并清掉旧文件。
	 *
	 * @return bool 是否发生了迁移。
	 */
	public static function migrate_legacy() {
		if ( false !== get_option( self::OPTION, false ) ) {
			return false;
		}

		$file = self::legacy_file();

		if ( ! is_file( $file ) ) {
			return false;
		}

		$legacy = include $file;

		if ( ! is_array( $legacy ) ) {
			return false;
		}

		$username  = isset( $legacy['username'] ) ? trim( sanitize_text_field( (string) $legacy['username'] ) ) : '';
		$sanitized = self::sanitize( array( 'username' => $username ) );

		if ( is_wp_error( $sanitized ) ) {
			$sanitized = self::DEFAULTS;
		}

		update_option( self::OPTION, array_merge( self::DEFAULTS, $sanitized ), false );

		self::$cache = null;

		self::delete_legacy_files();

		return true;
	}

	/**
	 * 删除旧版本写在插件目录里的配置与空目录。
	 *
	 * @return void
	 */
	public static function delete_legacy_files() {
		$files = array( self::legacy_file(), self::legacy_file() . '.tmp' );

		foreach ( $files as $file ) {
			if ( is_file( $file ) ) {
				wp_delete_file( $file );
			}
		}

		$guard = self::legacy_dir() . '/index.php';

		if ( is_file( $guard ) ) {
			wp_delete_file( $guard );
		}

		if ( is_dir( self::legacy_dir() ) ) {
			Files::rmdir( self::legacy_dir() );
		}
	}

	/**
	 * 清洗数据。
	 *
	 * @param array $input 原始数据。
	 * @return array|\WP_Error
	 */
	private static function sanitize( $input ) {
		$raw      = isset( $input['username'] ) ? wp_unslash( (string) $input['username'] ) : '';
		$username = trim( sanitize_text_field( $raw ) );

		if ( '' !== $username && ! preg_match( '/^[A-Za-z0-9]+$/', $username ) ) {
			return new \WP_Error(
				'rssok_username',
				__( '用户名只能包含英文字母或数字，不能包含斜杠、空格、中文等字符。', 'rssok' )
			);
		}

		$show_credit = ! empty( $input['show_credit'] );

		return array(
			'username'    => $username,
			'show_credit' => (bool) $show_credit,
		);
	}
}
