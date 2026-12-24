<?php
/**
 * RSSOK 收藏夹 Feed 抓取、解析与文件缓存。
 *
 * 缓存落在 uploads/rssok-cache/（不写插件目录，插件升级不丢，权限正常）；
 * 过期后由单个请求抢锁刷新，其余访客直接读旧数据，避免源站故障时惊群。
 *
 * @package RSSOK
 */

namespace RSSOK;

defined( 'ABSPATH' ) || exit;

final class Feed {

	/** 缓存有效期（秒），默认 6 小时，避免频繁请求源站 */
	const CACHE_TTL = 21600;

	/** 刷新锁有效期（秒） */
	const LOCK_TTL = 30;

	/** 单次抓取最大体积（字节） */
	const MAX_BODY_SIZE = 4194304;

	/** 缓存目录名（位于 uploads 下） */
	const CACHE_DIR_NAME = 'rssok-cache';

	/** 缓存数据结构版本：字段变化时自增，旧缓存自动作废重抓 */
	const CACHE_SCHEMA = 2;

	const NS_RSSOK = 'urn:rssok:favorites:1';
	const NS_MEDIA = 'http://search.yahoo.com/mrss/';

	/**
	 * 缓存目录绝对路径。
	 *
	 * @return string
	 */
	public static function cache_dir() {
		$uploads = wp_upload_dir( null, false );
		$base    = ! empty( $uploads['basedir'] ) ? $uploads['basedir'] : WP_CONTENT_DIR . '/uploads';

		return trailingslashit( $base ) . self::CACHE_DIR_NAME;
	}

	/**
	 * 缓存目录是否可用。
	 *
	 * @return bool
	 */
	public static function cache_writable() {
		return self::ensure_cache_dir() && wp_is_writable( self::cache_dir() );
	}

	/**
	 * 确保缓存目录存在，并写入访问兜底文件。
	 *
	 * @return bool
	 */
	public static function ensure_cache_dir() {
		$dir = self::cache_dir();

		if ( ! is_dir( $dir ) ) {
			wp_mkdir_p( $dir );
		}

		if ( ! is_dir( $dir ) ) {
			return false;
		}

		$guard = $dir . '/index.php';

		if ( ! is_file( $guard ) ) {
			Files::put( $guard, "<?php\n// Silence is golden.\n" );
		}

		$htaccess = $dir . '/.htaccess';

		if ( ! is_file( $htaccess ) ) {
			Files::put( $htaccess, "<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n" );
		}

		return is_dir( $dir );
	}

	/**
	 * 读取并聚合 Feed 数据。
	 *
	 * @param string $feed_url 收藏夹 Feed 地址。
	 * @param bool   $force    是否强制回源。
	 * @return array
	 */
	public static function load( $feed_url, $force = false ) {
		$feed_url = trim( (string) $feed_url );

		if ( '' === $feed_url ) {
			return self::empty_data();
		}

		$ttl  = max( 0, (int) apply_filters( 'rssok_cache_ttl', self::CACHE_TTL ) );
		$file = self::cache_file( $feed_url );

		$cached = self::read_cache( $file );
		$age    = $cached ? ( time() - (int) filemtime( $file ) ) : PHP_INT_MAX;

		if ( $cached && ! $force && $age < $ttl ) {
			return $cached;
		}

		$lock = 'rssok_lock_' . md5( $feed_url );

		if ( ! $force && get_transient( $lock ) ) {
			// 已经有请求在刷新：有旧数据就直接给旧数据，没有就短暂等一下再看。
			if ( $cached ) {
				return $cached;
			}

			usleep( 300000 );

			$retry = self::read_cache( $file );

			return $retry ? $retry : self::empty_data();
		}

		if ( ! $force ) {
			set_transient( $lock, 1, self::LOCK_TTL );
		}

		$data = self::fetch( $feed_url );

		if ( ! $force ) {
			delete_transient( $lock );
		}

		if ( null === $data ) {
			// 抓取失败：旧缓存兜底，避免页面突然变空；没有旧缓存就返回空结构。
			return $cached ? $cached : self::empty_data();
		}

		// 抓取成功即缓存（含「收藏夹未公开」这类空结果），避免正常访问反复回源。
		self::write_cache( $file, $data );

		return $data;
	}

	/**
	 * 强制刷新（供设置页「清空缓存」后与后台操作使用）。
	 *
	 * @param string $feed_url Feed 地址。
	 * @return array
	 */
	public static function refresh( $feed_url ) {
		return self::load( $feed_url, true );
	}

	/**
	 * 缓存文件路径。
	 *
	 * @param string $feed_url Feed 地址。
	 * @return string
	 */
	public static function cache_file( $feed_url ) {
		if ( ! self::ensure_cache_dir() ) {
			return '';
		}

		// 用站点盐值参与哈希：外人无法凭 Feed 地址算出你的缓存文件名。
		return self::cache_dir() . '/feed-' . wp_hash( 'feed|' . $feed_url ) . '.json';
	}

	/**
	 * 读取缓存文件。
	 *
	 * @param string $file 缓存文件。
	 * @return array|null
	 */
	private static function read_cache( $file ) {
		if ( '' === $file || ! is_file( $file ) ) {
			return null;
		}

		$raw = Files::get( $file );

		if ( null === $raw || '' === $raw ) {
			return null;
		}

		$data = json_decode( $raw, true );

		if ( ! is_array( $data ) || ! isset( $data['categories'] ) || ! is_array( $data['categories'] ) ) {
			return null;
		}

		// 旧版本缓存缺少新字段（如 go 跳转地址）：直接作废，让下一次请求重新抓取。
		if ( ! isset( $data['v'] ) || self::CACHE_SCHEMA !== (int) $data['v'] ) {
			return null;
		}

		if ( ! isset( $data['meta'] ) || ! is_array( $data['meta'] ) ) {
			$data['meta'] = self::empty_data()['meta'];
		}

		return $data;
	}

	/**
	 * 写入缓存文件（临时文件 + rename，避免并发读到半截内容）。
	 *
	 * @param string $file 缓存文件。
	 * @param array  $data 数据。
	 * @return bool
	 */
	private static function write_cache( $file, $data ) {
		if ( '' === $file || ! self::ensure_cache_dir() ) {
			return false;
		}

		$payload = wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );

		if ( false === $payload ) {
			return false;
		}

		$tmp = $file . '.' . wp_rand( 1000, 9999 ) . '.tmp';

		if ( ! Files::put( $tmp, $payload, LOCK_EX ) ) {
			Files::delete( $tmp );
			return false;
		}

		if ( ! Files::move( $tmp, $file ) ) {
			Files::delete( $tmp );
			return false;
		}

		self::maybe_gc();

		return true;
	}

	/**
	 * 顺带清理过期缓存文件（1% 概率触发，避免每次请求都扫目录）。
	 *
	 * @return void
	 */
	private static function maybe_gc() {
		if ( 1 !== wp_rand( 1, 100 ) ) {
			return;
		}

		$dir = self::cache_dir();

		$groups = array(
			$dir . '/feed-*.json'       => 30 * DAY_IN_SECONDS,
			$dir . '/icon-color-*.json' => 120 * DAY_IN_SECONDS,
			$dir . '/*.tmp'             => HOUR_IN_SECONDS,
		);

		foreach ( $groups as $pattern => $max_age ) {
			$files = glob( $pattern );

			if ( ! $files ) {
				continue;
			}

			foreach ( $files as $file ) {
				$mtime = (int) filemtime( $file );

				if ( $mtime && ( time() - $mtime ) > $max_age ) {
					wp_delete_file( $file );
				}
			}
		}
	}

	/**
	 * 抓取并解析。
	 *
	 * @param string $url Feed 地址。
	 * @return array|null 失败返回 null。
	 */
	private static function fetch( $url ) {
		$body = self::http_get( $url );

		if ( null === $body ) {
			return null;
		}

		return self::parse( $body );
	}

	/**
	 * 通过 WordPress HTTP API 抓取，失败回退到 stream。
	 *
	 * @param string $url Feed 地址。
	 * @return string|null
	 */
	private static function http_get( $url ) {
		$response = wp_remote_get(
			$url,
			array(
				'timeout'             => 10,
				'redirection'         => 3,
				'sslverify'           => true,
				'limit_response_size' => self::MAX_BODY_SIZE,
				'user-agent'          => 'RSSOK Plugin/' . RSSOK_VERSION . ' (WordPress)',
				'headers'             => array(
					'Accept' => 'application/rss+xml, application/xml, text/xml, */*',
				),
			)
		);

		if ( ! is_wp_error( $response ) ) {
			$status = (int) wp_remote_retrieve_response_code( $response );
			$body   = (string) wp_remote_retrieve_body( $response );

			if ( $status >= 200 && $status < 300 && '' !== $body ) {
				return $body;
			}
		}

		return self::http_fallback( $url );
	}

	/**
	 * stream 兜底抓取。
	 *
	 * @param string $url Feed 地址。
	 * @return string|null
	 */
	private static function http_fallback( $url ) {
		if ( ! function_exists( 'file_get_contents' ) || ! filter_var( $url, FILTER_VALIDATE_URL ) ) {
			return null;
		}

		$context = stream_context_create(
			array(
				'http' => array(
					'timeout' => 10,
					'header'  => "User-Agent: RSSOK Plugin/" . RSSOK_VERSION . " (WordPress)\r\n",
				),
			)
		);

		$body = Files::quietly(
			static function () use ( $url, $context ) {
				return file_get_contents( $url, false, $context, 0, self::MAX_BODY_SIZE ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			},
			false
		);

		return false === $body ? null : (string) $body;
	}

	/**
	 * 解析 RSS 2.0 / RSSOK 收藏夹 Feed。
	 *
	 * @param string $body Feed 原文。
	 * @return array
	 */
	private static function parse( $body ) {
		$body = trim( (string) $body );

		if ( '' === $body ) {
			return self::empty_data();
		}

		$previous = libxml_use_internal_errors( true );
		$xml      = simplexml_load_string(
			$body,
			'SimpleXMLElement',
			LIBXML_NOCDATA | LIBXML_NONET | LIBXML_NOWARNING | LIBXML_NOERROR
		);
		libxml_clear_errors();
		libxml_use_internal_errors( $previous );

		if ( ! $xml ) {
			return self::empty_data();
		}

		$channel = isset( $xml->channel ) ? $xml->channel : $xml;

		$rx      = $channel->children( self::NS_RSSOK );
		$private = '1' === trim( (string) $rx->private );
		$reason  = self::decode( (string) $rx->reason );

		$meta = array(
			'title'       => self::decode( (string) $channel->title ),
			'link'        => trim( (string) $channel->link ),
			'description' => self::decode( (string) $channel->description ),
			'updated'     => trim( (string) $channel->lastBuildDate ),
			'private'     => $private,
			'reason'      => $reason,
		);

		// 订阅源元数据（rssok:feed）。
		$feeds       = array();
		$history_map = array();

		foreach ( $rx->feed as $feed_node ) {
			$attrs = $feed_node->attributes();
			$fid   = trim( (string) ( isset( $attrs['id'] ) ? $attrs['id'] : '' ) );

			if ( '' === $fid ) {
				continue;
			}

			$fx      = $feed_node->children( self::NS_RSSOK );
			$history = trim( (string) $fx->{'history-url'} );

			$feeds[ $fid ] = array(
				'id'         => $fid,
				'name'       => self::decode( (string) $fx->name ),
				'history'    => $history,
				'icon'       => trim( (string) $fx->icon ),
				'screenshot' => trim( (string) $fx->screenshot ),
				'category'   => trim( (string) $fx->category ) ? trim( (string) $fx->category ) : __( '未分类', 'rssok' ),
				'articles'   => array(),
			);

			if ( '' !== $history ) {
				$history_map[ $history ] = $fid;
			}
		}

		// 文章条目（item）。
		foreach ( $channel->item as $item ) {
			$ix          = $item->children( self::NS_RSSOK );
			$feed_id     = trim( (string) $ix->{'feed-id'} );
			$source_node = $item->source;
			$source_url  = $source_node ? trim( (string) $source_node['url'] ) : '';

			if ( '' === $feed_id && isset( $history_map[ $source_url ] ) ) {
				$feed_id = $history_map[ $source_url ];
			}

			$category = trim( (string) $item->category );

			if ( '' === $category ) {
				$category = __( '未分类', 'rssok' );
			}

			if ( '' === $feed_id || ! isset( $feeds[ $feed_id ] ) ) {
				// 兜底：无对应源元数据时按分类建一个虚拟源。
				$feed_id = 'cat:' . $category;

				if ( ! isset( $feeds[ $feed_id ] ) ) {
					$feeds[ $feed_id ] = array(
						'id'         => $feed_id,
						'name'       => self::decode( (string) $source_node ),
						'history'    => $source_url,
						'icon'       => '',
						'screenshot' => '',
						'category'   => $category,
						'articles'   => array(),
					);
				}
			}

			// 跳转页与摘要页：标题优先走 go-url（直接跳原文），没有才退回 summary-url / link。
			$go_url      = self::absolute_url( (string) $ix->{'go-url'} );
			$summary_url = self::absolute_url( (string) $ix->{'summary-url'} );

			$cover      = trim( (string) $ix->cover );
			$thumb      = '';
			$thumb_node = $item->children( self::NS_MEDIA )->thumbnail;

			if ( $thumb_node ) {
				$thumb_attrs = $thumb_node->attributes();
				$thumb       = trim( (string) ( isset( $thumb_attrs['url'] ) ? $thumb_attrs['url'] : '' ) );
			}

			$pub_date = trim( (string) $item->pubDate );

			$feeds[ $feed_id ]['articles'][] = array(
				'title'       => self::decode( (string) $item->title ),
				'link'        => trim( (string) $item->link ),
				'summary'     => '' !== $summary_url ? $summary_url : trim( (string) $item->link ),
				'go'          => $go_url,
				'guid'        => trim( (string) $item->guid ),
				'description' => self::decode( (string) $item->description ),
				'time'        => $pub_date,
				'timestamp'   => $pub_date ? ( strtotime( $pub_date ) ?: 0 ) : 0,
				'cover'       => '' !== $cover ? $cover : $thumb,
			);
		}

		// 每个源内文章按时间倒序。
		foreach ( $feeds as &$feed ) {
			usort(
				$feed['articles'],
				static function ( $a, $b ) {
					return $b['timestamp'] <=> $a['timestamp'];
				}
			);
		}
		unset( $feed );

		// 按分类分组，无文章的空源不展示。
		$categories = array();

		foreach ( $feeds as $feed ) {
			if ( array() === $feed['articles'] ) {
				continue;
			}

			$latest = 0;
			foreach ( $feed['articles'] as $article ) {
				$latest = max( $latest, (int) $article['timestamp'] );
			}

			$feed['latest']                              = $latest;
			$categories[ $feed['category'] ]['feeds'][] = $feed;
		}

		foreach ( $categories as &$category ) {
			usort(
				$category['feeds'],
				static function ( $a, $b ) {
					return $b['latest'] <=> $a['latest'];
				}
			);
		}
		unset( $category );

		ksort( $categories );

		return array(
			'v'          => self::CACHE_SCHEMA,
			'meta'       => $meta,
			'categories' => $categories,
		);
	}

	/**
	 * 解码 Feed 中已有的 HTML 实体（避免输出时双重编码）。
	 *
	 * @param string $text 原文。
	 * @return string
	 */
	private static function decode( $text ) {
		return trim( htmlspecialchars_decode( (string) $text, ENT_QUOTES ) );
	}

	/**
	 * 校验 Feed 里的绝对链接，只放行 http/https。
	 *
	 * @param string $url 原始链接。
	 * @return string 合法返回清洗后的地址，否则空串。
	 */
	private static function absolute_url( $url ) {
		$url = trim( (string) $url );

		if ( '' === $url ) {
			return '';
		}

		$url = esc_url_raw( $url );
		$scheme = strtolower( (string) wp_parse_url( $url, PHP_URL_SCHEME ) );

		if ( ! in_array( $scheme, array( 'http', 'https' ), true ) || '' === (string) wp_parse_url( $url, PHP_URL_HOST ) ) {
			return '';
		}

		return $url;
	}

	/**
	 * 空数据结构。
	 *
	 * @return array
	 */
	private static function empty_data() {
		return array(
			'v'          => self::CACHE_SCHEMA,
			'meta'       => array(
				'title'       => '',
				'link'        => '',
				'description' => '',
				'updated'     => '',
				'private'     => false,
				'reason'      => '',
			),
			'categories' => array(),
		);
	}

	/**
	 * 删除旧版本写在插件目录里的 cache/ 目录。
	 *
	 * @return void
	 */
	public static function delete_legacy_cache() {
		$dir = RSSOK_PATH . 'cache';

		if ( ! is_dir( $dir ) ) {
			return;
		}

		$files = glob( $dir . '/*' );

		foreach ( (array) $files as $file ) {
			if ( is_file( $file ) ) {
				wp_delete_file( $file );
			}
		}

		Files::rmdir( $dir );
	}

	/**
	 * 缓存概况（后台状态展示用）。
	 *
	 * @return array
	 */
	public static function stats() {
		$dir   = self::cache_dir();
		$files = glob( $dir . '/*.json' );
		$files = $files ? $files : array();

		$bytes = 0;
		$newest = 0;

		foreach ( $files as $file ) {
			$bytes += (int) filesize( $file );
			$newest = max( $newest, (int) filemtime( $file ) );
		}

		return array(
			'dir'        => $dir,
			'writable'   => is_dir( $dir ) ? wp_is_writable( $dir ) : false,
			'files'      => count( $files ),
			'bytes'      => $bytes,
			'newest'     => $newest,
			'ttl'        => max( 0, (int) apply_filters( 'rssok_cache_ttl', self::CACHE_TTL ) ),
		);
	}

	/**
	 * 清空缓存文件。
	 *
	 * @return int 删除的文件数。
	 */
	public static function clear_cache() {
		$dir = self::cache_dir();

		$files = array_merge(
			(array) glob( $dir . '/feed-*.json' ),
			(array) glob( $dir . '/icon-color-*.json' ),
			(array) glob( $dir . '/*.tmp' )
		);

		$deleted = 0;

		if ( ! $files ) {
			return 0;
		}

		foreach ( $files as $file ) {
			if ( ! is_file( $file ) ) {
				continue;
			}

			wp_delete_file( $file );

			if ( ! is_file( $file ) ) {
				++$deleted;
			}
		}

		return $deleted;
	}
}
