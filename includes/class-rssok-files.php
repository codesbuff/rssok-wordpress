<?php
/**
 * 文件与图像操作的安全封装。
 *
 * 缓存读写、图标解码这类操作失败是常态（目录不可写、远端图片损坏），
 * 不应该往访客页面或错误日志里抛 PHP 警告，也不应该用 @ 抑制符掩盖真实问题。
 * 这里统一用临时错误处理器吞掉警告并返回明确的结果。
 *
 * @package RSSOK
 */

namespace RSSOK;

defined( 'ABSPATH' ) || exit;

/**
 * 安全文件操作。
 */
final class Files {

	/**
	 * 执行可能触发 PHP 警告的调用，吞掉警告后返回结果或回退值。
	 *
	 * @param callable $callback 要执行的调用。
	 * @param mixed    $fallback 出错时的回退值。
	 * @return mixed
	 */
	public static function quietly( $callback, $fallback = false ) {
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
	 * 写文件（失败返回 false）。
	 *
	 * @param string   $file  目标文件。
	 * @param string   $data  内容。
	 * @param int|null $flags file_put_contents 的附加标志。
	 * @return bool
	 */
	public static function put( $file, $data, $flags = 0 ) {
		$bytes = self::quietly(
			static function () use ( $file, $data, $flags ) {
				return file_put_contents( $file, $data, $flags ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			},
			false
		);

		return false !== $bytes;
	}

	/**
	 * 读文件（失败返回 null）。
	 *
	 * @param string $file 文件路径。
	 * @param int    $max  最多读取字节数，0 表示不限。
	 * @return string|null
	 */
	public static function get( $file, $max = 0 ) {
		if ( ! is_file( $file ) ) {
			return null;
		}

		$body = self::quietly(
			static function () use ( $file, $max ) {
				if ( $max > 0 ) {
					return file_get_contents( $file, false, null, 0, $max ); // phpcs:ignore WordPress.WP.AlternativeFunctions
				}

				return file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			},
			false
		);

		return false === $body ? null : (string) $body;
	}

	/**
	 * 原子重命名（同分区内 rename 是原子的）。
	 *
	 * @param string $from 源。
	 * @param string $to   目标。
	 * @return bool
	 */
	public static function move( $from, $to ) {
		return (bool) self::quietly(
			static function () use ( $from, $to ) {
				return rename( $from, $to ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			},
			false
		);
	}

	/**
	 * 删除文件（不存在视为成功）。
	 *
	 * @param string $file 文件。
	 * @return bool
	 */
	public static function delete( $file ) {
		if ( ! is_file( $file ) ) {
			return true;
		}

		return (bool) self::quietly(
			static function () use ( $file ) {
				return unlink( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			},
			false
		);
	}

	/**
	 * 删除空目录。
	 *
	 * @param string $dir 目录。
	 * @return bool
	 */
	public static function rmdir( $dir ) {
		if ( ! is_dir( $dir ) ) {
			return false;
		}

		return (bool) self::quietly(
			static function () use ( $dir ) {
				return rmdir( $dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			},
			false
		);
	}

	/**
	 * 创建临时文件，返回空串表示失败。
	 *
	 * @param string $prefix 前缀。
	 * @return string
	 */
	public static function tempfile( $prefix ) {
		$path = self::quietly(
			static function () use ( $prefix ) {
				return tempnam( sys_get_temp_dir(), $prefix ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			},
			false
		);

		return $path ? $path : '';
	}
}
