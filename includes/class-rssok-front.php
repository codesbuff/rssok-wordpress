<?php
/**
 * 前台 /rssok 页面：路由注册与渲染。
 *
 * @package RSSOK
 */

namespace RSSOK;

defined( 'ABSPATH' ) || exit;

final class Front {

	/** 路由查询变量 */
	const QUERY_VAR = 'rssok_page';

	/** 路由别名 */
	const SLUG = 'rssok';

	/** 最新文章页别名（/rssok/latest） */
	const LATEST = 'latest';

	/** 最新文章页每页条数 */
	const LATEST_PER_PAGE = 10;

	/** 每个分类初始展示的卡片数 */
	const PER_PAGE = 6;

	/** 单次请求最多新抓几个图标算主色（避免首屏被串行下载拖慢） */
	private static $color_budget = null;

	/** 卡片配色板 */
	const PALETTE = array( '#60a5fa', '#f14d42', '#34c17a', '#f59e0b', '#a78bfa', '#06b6d4', '#ec4899', '#84cc16' );

	/**
	 * 注册钩子。
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_rules' ) );
		add_filter( 'query_vars', array( __CLASS__, 'add_query_var' ) );
		add_action( 'template_redirect', array( __CLASS__, 'maybe_render' ), 0 );
		add_action( 'wp_ajax_rssok_cards', array( __CLASS__, 'ajax_cards' ) );
		add_action( 'wp_ajax_nopriv_rssok_cards', array( __CLASS__, 'ajax_cards' ) );
	}

	/**
	 * 注册前台路由。
	 *
	 * 说明：伪静态开启时 /rssok 直接可用；伪静态关闭时通过 ?rssok=1 访问，
	 * 也可以访问 /index.php/rssok（服务器允许 PATH_INFO 时）。
	 */
	public static function register_rules() {
		add_rewrite_rule( '^' . self::SLUG . '/?$', 'index.php?' . self::QUERY_VAR . '=1', 'top' );
		add_rewrite_rule( '^index\.php/' . self::SLUG . '/?$', 'index.php?' . self::QUERY_VAR . '=1', 'top' );
		add_rewrite_rule( '^' . self::SLUG . '/' . self::LATEST . '/?$', 'index.php?' . self::QUERY_VAR . '=' . self::LATEST, 'top' );
		add_rewrite_rule( '^index\.php/' . self::SLUG . '/' . self::LATEST . '/?$', 'index.php?' . self::QUERY_VAR . '=' . self::LATEST, 'top' );
	}

	/**
	 * 注册查询变量。
	 *
	 * @param array $vars 查询变量列表。
	 * @return array
	 */
	public static function add_query_var( $vars ) {
		$vars[] = self::QUERY_VAR;

		return $vars;
	}

	/**
	 * 取静态资源版本号（文件修改时间，取不到则回落插件版本）。
	 *
	 * @param string $relative 相对插件目录的路径。
	 * @return string
	 */
	public static function asset_version( $relative ) {
		$file = RSSOK_PATH . $relative;
		$time = is_readable( $file ) ? (int) filemtime( $file ) : 0;

		return $time ? (string) $time : RSSOK_VERSION;
	}

	/**
	 * 登记前台样式与脚本，模板中只打印本插件句柄。
	 */
	private static function enqueue_assets() {
		wp_enqueue_style(
			'rssok-front',
			RSSOK_URL . 'assets/style.css',
			array(),
			self::asset_version( 'assets/style.css' )
		);
		wp_enqueue_script(
			'rssok-front',
			RSSOK_URL . 'assets/rssok.js',
			array(),
			self::asset_version( 'assets/rssok.js' ),
			true
		);
	}

	/**
	 * 卡片主题色：优先取订阅源图标的主色，取不到才回落配色板。
	 *
	 * @param string $id   订阅源 ID。
	 * @param string $icon 图标地址。
	 * @return string
	 */
	public static function card_color( $id, $icon = '' ) {
		if ( '' !== (string) $icon ) {
			$color = self::icon_color( (string) $icon );

			if ( '' !== $color ) {
				return $color;
			}
		}

		$palette = self::PALETTE;

		return $palette[ abs( crc32( (string) $id ) ) % count( $palette ) ];
	}

	/**
	 * 图标主色缓存路径。
	 *
	 * @param string $url 图标地址。
	 * @return string
	 */
	private static function icon_color_file( $url ) {
		return Feed::cache_dir() . '/icon-color-' . wp_hash( 'icon|' . (string) $url ) . '.json';
	}

	/**
	 * 读取 / 计算图标主色（结果落盘，30 天内不重复请求）。
	 *
	 * @param string $url 图标地址。
	 * @return string 形如 #rrggbb，失败返回空串。
	 */
	public static function icon_color( $url ) {
		$cached = self::cached_icon_color( $url );

		if ( null !== $cached ) {
			return $cached;
		}

		// 单次请求额度用完就先回落配色板，下次请求继续算，避免首屏被串行下载拖慢。
		if ( self::color_budget() <= 0 ) {
			return '';
		}

		--self::$color_budget;

		$color = self::extract_icon_color( $url );

		self::write_icon_color( self::icon_color_file( $url ), $url, $color );

		return $color;
	}

	/**
	 * 读缓存结果。
	 *
	 * @param string $url 图标地址。
	 * @return string|null 没缓存或已过期返回 null（空串是「算过但没取到颜色」的合法结果）。
	 */
	private static function cached_icon_color( $url ) {
		$file = self::icon_color_file( $url );

		if ( ! is_readable( $file ) ) {
			return null;
		}

		$data = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions

		if ( ! is_array( $data ) || ! array_key_exists( 'color', $data ) || ! isset( $data['time'] ) ) {
			return null;
		}

		$age   = time() - (int) $data['time'];
		$limit = '' === $data['color'] ? 7 * DAY_IN_SECONDS : 30 * DAY_IN_SECONDS;

		return $age < $limit ? (string) $data['color'] : null;
	}

	/**
	 * 单次请求允许新抓几个图标。
	 *
	 * @return int
	 */
	private static function color_budget() {
		if ( null === self::$color_budget ) {
			self::$color_budget = max( 0, (int) apply_filters( 'rssok_color_budget', 8 ) );
		}

		return self::$color_budget;
	}

	/**
	 * 首屏预热：一次并发把还没算过的图标下载回来，避免串行等待把首屏拖到几秒。
	 *
	 * @param array $urls 图标地址列表。
	 * @return void
	 */
	public static function warm_icon_colors( $urls ) {
		$budget = self::color_budget();

		if ( $budget <= 0 ) {
			return;
		}

		$missing = array();

		foreach ( array_unique( array_filter( array_map( 'strval', (array) $urls ) ) ) as $url ) {
			if ( '' === $url || null !== self::cached_icon_color( $url ) ) {
				continue;
			}

			$missing[] = $url;

			if ( count( $missing ) >= $budget ) {
				break;
			}
		}

		if ( empty( $missing ) ) {
			return;
		}

		foreach ( self::fetch_many( $missing ) as $url => $body ) {
			$color = self::color_from_bytes( $body );

			self::write_icon_color( self::icon_color_file( $url ), $url, $color );

			--self::$color_budget;
		}

		// 预热结束，渲染阶段不再单独回源，没算出来的走配色板。
		if ( self::$color_budget < 0 ) {
			self::$color_budget = 0;
		}
	}

	/**
	 * 并发下载多张图标。
	 *
	 * @param array $urls 图标地址。
	 * @return array url => body（失败的直接缺省）。
	 */
	private static function fetch_many( $urls ) {
		$urls = array_slice( array_values( array_filter( (array) $urls, 'wp_http_validate_url' ) ), 0, 20 );

		if ( empty( $urls ) ) {
			return array();
		}

		$class = '';

		if ( class_exists( 'WpOrg\Requests\Requests' ) ) {
			$class = 'WpOrg\Requests\Requests';
		} elseif ( class_exists( 'Requests' ) ) {
			$class = 'Requests';
		}

		$bodies = array();

		if ( '' === $class ) {
			foreach ( $urls as $url ) {
				$body = self::download_icon( $url );

				if ( null !== $body ) {
					$bodies[ $url ] = $body;
				}
			}

			return $bodies;
		}

		$requests = array();

		foreach ( $urls as $i => $url ) {
			$requests[ $i ] = array(
				'url'     => $url,
				'type'    => 'GET',
				'headers' => array( 'Accept' => 'image/*' ),
			);
		}

		$responses = $class::request_multiple(
			$requests,
			array(
				'timeout'   => 8,
				'redirects' => 3,
			)
		);

		foreach ( (array) $responses as $i => $response ) {
			if ( ! isset( $urls[ $i ] ) || is_wp_error( $response ) || $response instanceof \Exception ) {
				continue;
			}

			if ( ! isset( $response->status_code, $response->body ) || 200 !== (int) $response->status_code ) {
				continue;
			}

			if ( strlen( (string) $response->body ) > 524288 ) {
				continue;
			}

			$bodies[ $urls[ $i ] ] = (string) $response->body;
		}

		return $bodies;
	}

	/**
	 * 下载单张图标。
	 *
	 * @param string $url 图标地址。
	 * @return string|null
	 */
	private static function download_icon( $url ) {
		if ( ! wp_http_validate_url( $url ) ) {
			return null;
		}

		$response = wp_remote_get(
			$url,
			array(
				'timeout'             => 8,
				'redirection'         => 3,
				'limit_response_size' => 524288,
				'headers'             => array( 'Accept' => 'image/*' ),
			)
		);

		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return null;
		}

		$body = (string) wp_remote_retrieve_body( $response );

		return '' === $body ? null : $body;
	}

	/**
	 * 写入图标主色缓存（临时文件 + rename，避免并发读到半截内容）。
	 *
	 * @param string $file  缓存文件。
	 * @param string $url   图标地址。
	 * @param string $color 颜色，失败时为空串。
	 * @return void
	 */
	private static function write_icon_color( $file, $url, $color ) {
		$payload = wp_json_encode(
			array(
				'url'   => $url,
				'color' => (string) $color,
				'time'  => time(),
			)
		);

		$tmp = $file . '.' . wp_rand( 1000, 9999 ) . '.tmp';

		if ( Files::put( $tmp, $payload ) ) {
			Files::move( $tmp, $file );
		} else {
			Files::delete( $tmp );
		}
	}

	/**
	 * 下载图标并计算主色（饱和度加权平均，再按明度归一化）。
	 *
	 * @param string $url 图标地址。
	 * @return string
	 */
	private static function extract_icon_color( $url ) {
		if ( ! function_exists( 'imagecreatefromstring' ) ) {
			return '';
		}

		// 图标地址来自远端 Feed，必须先做 URL 安全校验，避免被当成探针访问内网。
		if ( ! wp_http_validate_url( $url ) ) {
			return '';
		}

		$response = wp_remote_get(
			$url,
			array(
				'timeout'             => 8,
				'redirection'         => 3,
				'limit_response_size' => 524288,
				'headers'             => array( 'Accept' => 'image/*' ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return '';
		}

		$code = (int) wp_remote_retrieve_response_code( $response );

		if ( 200 !== $code ) {
			return '';
		}

		$body = (string) wp_remote_retrieve_body( $response );

		return self::color_from_bytes( $body );
	}

	/**
	 * 从图片二进制里算主色（饱和度加权平均，再按明度归一化）。
	 *
	 * @param string $body 图片内容。
	 * @return string
	 */
	private static function color_from_bytes( $body ) {
		$body = (string) $body;

		if ( '' === $body || strlen( $body ) > 524288 ) {
			return '';
		}

		// 解码前先看尺寸：小体积的“图片炸弹”能在解码瞬间吃光内存。
		$info = Files::quietly(
			static function () use ( $body ) {
				return getimagesizefromstring( $body );
			},
			false
		);

		if ( ! $info || empty( $info[0] ) || empty( $info[1] ) ) {
			return '';
		}

		if ( $info[0] < 2 || $info[1] < 2 || $info[0] > 512 || $info[1] > 512 ) {
			return '';
		}

		$image = self::image_from_bytes( $body );

		if ( ! $image ) {
			return '';
		}

		$width  = imagesx( $image );
		$height = imagesy( $image );

		if ( $width < 2 || $height < 2 ) {
			return '';
		}

		$truecolor = imageistruecolor( $image );
		$step      = max( 1, (int) ceil( max( $width, $height ) / 40 ) );

		$weight_sum = 0.0;
		$r_sum      = 0.0;
		$g_sum      = 0.0;
		$b_sum      = 0.0;

		$gray_sum   = 0.0;
		$gray_count = 0;

		for ( $y = 0; $y < $height; $y += $step ) {
			for ( $x = 0; $x < $width; $x += $step ) {
				$rgb = imagecolorat( $image, $x, $y );

				if ( $truecolor ) {
					$alpha = ( $rgb >> 24 ) & 0x7F;
					$red   = ( $rgb >> 16 ) & 0xFF;
					$green = ( $rgb >> 8 ) & 0xFF;
					$blue  = $rgb & 0xFF;
				} else {
					$index = imagecolorsforindex( $image, $rgb );
					$alpha = (int) $index['alpha'];
					$red   = (int) $index['red'];
					$green = (int) $index['green'];
					$blue  = (int) $index['blue'];
				}

				if ( $alpha > 62 ) {
					continue; // 基本透明，忽略。
				}

				list( , $sat, $val ) = self::rgb_to_hsl( $red, $green, $blue );

				$gray_sum += ( $red + $green + $blue ) / 3.0;
				$gray_count++;

				if ( $val > 0.99 || $val < 0.06 || $sat < 0.12 ) {
					continue; // 接近纯白 / 纯黑 / 灰阶的像素不参与主色。
				}

				$weight = $sat * $sat * ( 1 - abs( $val - 0.55 ) );

				$r_sum += $red * $weight;
				$g_sum += $green * $weight;
				$b_sum += $blue * $weight;
				$weight_sum += $weight;
			}
		}

		if ( $weight_sum < 1 || $gray_count < 1 ) {
			return '';
		}

		$red   = (int) round( $r_sum / $weight_sum );
		$green = (int) round( $g_sum / $weight_sum );
		$blue  = (int) round( $b_sum / $weight_sum );

		list( $hue, $sat, $val ) = self::rgb_to_hsl( $red, $green, $blue );

		// 归一化：保证在浅色 / 深色卡片上都够清晰，同时压掉过艳的荧光色。
		$sat = max( 0.50, min( 0.72, $sat ) );
		$val = max( 0.45, min( 0.57, $val ) );

		list( $red, $green, $blue ) = self::hsl_to_rgb( $hue, $sat, $val );

		return sprintf( '#%02x%02x%02x', $red, $green, $blue );
	}

	/**
	 * 把图片二进制解析成 GD 资源（GD 不支持 ICO，这里自己拆 ICO）。
	 *
	 * @param string $body 图片内容。
	 * @return resource|\GdImage|null
	 */
	private static function image_from_bytes( $body ) {
		if ( '' === $body ) {
			return null;
		}

		$image = Files::quietly(
			static function () use ( $body ) {
				return imagecreatefromstring( $body );
			},
			false
		);

		if ( $image ) {
			return $image;
		}

		if ( "\x00\x00\x01\x00" === substr( $body, 0, 4 ) ) {
			return self::image_from_ico( $body );
		}

		return null;
	}

	/**
	 * 解析 ICO：取最大尺寸的一帧，支持 PNG / BMP 两种内嵌格式。
	 *
	 * @param string $body ICO 文件内容。
	 * @return resource|\GdImage|null
	 */
	private static function image_from_ico( $body ) {
		if ( strlen( $body ) < 22 ) {
			return null;
		}

		$count   = (int) unpack( 'v', substr( $body, 4, 2 ) )[1];
		$best    = null;
		$best_ar = -1;

		for ( $i = 0; $i < $count; $i++ ) {
			$entry = substr( $body, 6 + $i * 16, 16 );

			if ( strlen( $entry ) < 16 ) {
				break;
			}

			$width  = ord( $entry[0] );
			$height = ord( $entry[1] );

			if ( 0 === $width ) {
				$width = 256;
			}
			if ( 0 === $height ) {
				$height = 256;
			}

			$size   = (int) unpack( 'V', substr( $entry, 8, 4 ) )[1];
			$offset = (int) unpack( 'V', substr( $entry, 12, 4 ) )[1];

			if ( $size < 8 || $offset < 0 || ( $offset + $size ) > strlen( $body ) ) {
				continue;
			}

			$area = $width * $height;

			if ( $area > $best_ar ) {
				$best_ar = $area;
				$best    = array( $offset, $size );
			}
		}

		if ( null === $best ) {
			return null;
		}

		$payload = substr( $body, $best[0], $best[1] );

		if ( "\x89PNG\r\n\x1a\n" === substr( $payload, 0, 8 ) ) {
			$png = Files::quietly(
				static function () use ( $payload ) {
					return imagecreatefromstring( $payload );
				},
				false
			);

			return $png ? $png : null;
		}

		if ( ! function_exists( 'imagecreatefrombmp' ) || strlen( $payload ) < 40 ) {
			return null;
		}

		// 内嵌 BMP（DIB）：ICO 里的高度是双倍（含 AND 掩码），补 BMP 文件头后交给 GD。
		$dib_size = (int) unpack( 'V', substr( $payload, 0, 4 ) )[1];
		$height   = (int) unpack( 'l', substr( $payload, 8, 4 ) )[1];

		if ( $dib_size <= 0 || $height <= 0 ) {
			return null;
		}

		$fixed  = substr_replace( $payload, pack( 'l', (int) ( $height / 2 ) ), 8, 4 );
		$header = 'BM' . pack( 'V', 14 + strlen( $fixed ) ) . pack( 'vv', 0, 0 ) . pack( 'V', 14 + $dib_size );

		$tmp = Files::tempfile( 'rssokico' );
		$img = null;

		if ( '' !== $tmp ) {
			Files::put( $tmp, $header . $fixed );
			$img = Files::quietly(
				static function () use ( $tmp ) {
					return imagecreatefrombmp( $tmp );
				},
				false
			);
			Files::delete( $tmp );
		}

		return $img ? $img : null;
	}

	/**
	 * RGB → HSL（H 0-360，S/L 0-1）。
	 *
	 * @param float|int $red   红。
	 * @param float|int $green 绿。
	 * @param float|int $blue  蓝。
	 * @return array
	 */
	private static function rgb_to_hsl( $red, $green, $blue ) {
		$r = $red / 255.0;
		$g = $green / 255.0;
		$b = $blue / 255.0;

		$max = max( $r, $g, $b );
		$min = min( $r, $g, $b );
		$val = $max;
		$lit = ( $max + $min ) / 2.0;

		$hue = 0.0;
		$sat = 0.0;

		if ( $max !== $min ) {
			$delta = $max - $min;
			$sat   = $lit > 0.5 ? $delta / ( 2.0 - $max - $min ) : $delta / ( $max + $min );

			if ( $max === $r ) {
				$hue = ( $g - $b ) / $delta + ( $g < $b ? 6 : 0 );
			} elseif ( $max === $g ) {
				$hue = ( $b - $r ) / $delta + 2;
			} else {
				$hue = ( $r - $g ) / $delta + 4;
			}

			$hue *= 60;
		}

		return array( $hue, $sat, $val );
	}

	/**
	 * HSL → RGB。
	 *
	 * @param float $hue        色相 0-360。
	 * @param float $sat        饱和度 0-1。
	 * @param float $lit        明度 0-1。
	 * @return array
	 */
	private static function hsl_to_rgb( $hue, $sat, $lit ) {
		$hue = fmod( $hue, 360.0 ) / 360.0;

		if ( $sat <= 0.0 || $lit <= 0.0 || $lit >= 1.0 ) {
			$val = (int) round( $lit * 255 );

			return array( $val, $val, $val );
		}

		$q = $lit < 0.5 ? $lit * ( 1 + $sat ) : $lit + $sat - $lit * $sat;
		$p = 2 * $lit - $q;

		$to_rgb = static function ( $t ) use ( $p, $q ) {
			if ( $t < 0 ) {
				$t += 1;
			}
			if ( $t > 1 ) {
				$t -= 1;
			}
			if ( $t < 1 / 6 ) {
				return $p + ( $q - $p ) * 6 * $t;
			}
			if ( $t < 1 / 2 ) {
				return $q;
			}
			if ( $t < 2 / 3 ) {
				return $p + ( $q - $p ) * ( 2 / 3 - $t ) * 6;
			}

			return $p;
		};

		return array(
			(int) round( $to_rgb( $hue + 1 / 3 ) * 255 ),
			(int) round( $to_rgb( $hue ) * 255 ),
			(int) round( $to_rgb( $hue - 1 / 3 ) * 255 ),
		);
	}

	/**
	 * 取名称首字（用于图标兜底）。
	 *
	 * @param string $text 名称。
	 * @return string
	 */
	public static function initial( $text ) {
		$text = trim( (string) $text );

		if ( '' === $text ) {
			return 'R';
		}

		if ( function_exists( 'mb_substr' ) ) {
			return mb_substr( $text, 0, 1, 'UTF-8' );
		}

		return substr( $text, 0, 1 );
	}

	/**
	 * 渲染单张卡片 HTML。
	 *
	 * @param array $feed 订阅源数据。
	 * @return string
	 */
	public static function card_html( $feed ) {
		ob_start();
		$rssok_feed = $feed;
		include RSSOK_PATH . 'views/card.php';

		return (string) ob_get_clean();
	}

	/**
	 * AJAX：按分类分页返回卡片 HTML。
	 */
	public static function ajax_cards() {
		if ( ! check_ajax_referer( 'rssok_cards', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( '请求校验失败，请刷新页面后重试。', 'rssok' ) ), 403 );
		}

		$feed_url = Plugin::feed_url();

		if ( '' === $feed_url ) {
			wp_send_json_error( array( 'message' => __( '尚未配置用户名', 'rssok' ) ), 400 );
		}

		$cat    = isset( $_POST['cat'] ) ? sanitize_text_field( wp_unslash( $_POST['cat'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$offset = isset( $_POST['offset'] ) ? max( 0, (int) $_POST['offset'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$limit  = isset( $_POST['limit'] ) ? (int) $_POST['limit'] : self::PER_PAGE; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$limit  = max( 1, min( 20, $limit ) );

		$data = Feed::load( $feed_url );

		if ( '' === $cat || ! isset( $data['categories'][ $cat ]['feeds'] ) ) {
			wp_send_json_error( array( 'message' => __( '分类不存在', 'rssok' ) ), 404 );
		}

		$feeds = $data['categories'][ $cat ]['feeds'];
		$total = count( $feeds );
		$slice = array_slice( $feeds, $offset, $limit );

		$icons = array();

		foreach ( $slice as $feed ) {
			if ( ! empty( $feed['icon'] ) ) {
				$icons[] = $feed['icon'];
			}
		}

		self::warm_icon_colors( $icons );

		$html = '';
		foreach ( $slice as $feed ) {
			$html .= self::card_html( $feed );
		}

		$next = $offset + count( $slice );

		wp_send_json_success(
			array(
				'html'     => $html,
				'next'     => $next,
				'total'    => $total,
				'has_more' => $next < $total,
			)
		);
	}

	/**
	 * 是否启用了伪静态（WordPress 固定链接里没有 index.php 前缀）。
	 *
	 * @return bool
	 */
	public static function is_pretty_permalink() {
		$structure = (string) get_option( 'permalink_structure' );

		return '' !== $structure && false === strpos( $structure, 'index.php' );
	}

	/**
	 * 当前站点可用的前台入口地址。
	 *
	 * 伪静态开启时用 /rssok；未开启时用只要站点能跑就能打开的 ?rssok 兜底入口。
	 *
	 * @return string
	 */
	public static function entry_url() {
		if ( self::is_pretty_permalink() ) {
			return home_url( '/' . self::SLUG );
		}

		$url = home_url( '/' );

		return $url . ( false === strpos( $url, '?' ) ? '?rssok' : '&rssok' );
	}

	/**
	 * 判断当前请求对应哪个前台页面。
	 *
	 * @return string home | latest | ''（不是插件页面）
	 */
	public static function current_view() {
		if ( is_admin() || wp_doing_ajax() ) {
			return '';
		}

		if ( function_exists( 'wp_doing_cron' ) && wp_doing_cron() ) {
			return '';
		}

		if ( ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) ) {
			return '';
		}

		$var = (string) get_query_var( self::QUERY_VAR );

		if ( '' !== $var ) {
			return self::LATEST === $var ? self::LATEST : 'home';
		}

		// ?rssok 参数入口（伪静态未开启时同样可用）：只认首页、/rssok 与 /rssok/latest，不劫持站内其他页面。
		if ( isset( $_GET['rssok'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$param_path = self::current_path();
			$allowed    = array( '', self::SLUG, self::SLUG . '/' . self::LATEST );

			if ( ! in_array( $param_path, $allowed, true ) ) {
				return '';
			}

			if ( '' === $param_path && ! ( is_home() || is_front_page() ) ) {
				return '';
			}

			$param = sanitize_key( wp_unslash( (string) $_GET['rssok'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

			return self::LATEST === $param ? self::LATEST : 'home';
		}

		$path = self::current_path();

		if ( '' === $path ) {
			return '';
		}

		if ( self::SLUG . '/' . self::LATEST === $path ) {
			return self::LATEST;
		}

		$segments = explode( '/', $path );

		return self::SLUG === end( $segments ) ? 'home' : '';
	}

	/**
	 * 判断当前请求是否为插件前台页面。
	 *
	 * @return bool
	 */
	public static function is_route_request() {
		return '' !== self::current_view();
	}

	/**
	 * 最新文章页地址。
	 *
	 * @param array $args 查询参数（cat / paged，空值自动省略）。
	 * @return string
	 */
	public static function latest_url( $args = array() ) {
		$url = self::is_pretty_permalink()
			? home_url( '/' . self::SLUG . '/' . self::LATEST )
			: add_query_arg( 'rssok', self::LATEST, home_url( '/' ) );

		$args = array_filter(
			(array) $args,
			static function ( $value ) {
				return null !== $value && '' !== $value;
			}
		);

		// 第一页用干净地址，避免同一内容两个 URL。
		if ( isset( $args['paged'] ) && 1 === (int) $args['paged'] ) {
			unset( $args['paged'] );
		}

		return empty( $args ) ? $url : add_query_arg( $args, $url );
	}

	/**
	 * 按名称取配色板里的颜色（分类色、兜底色）。
	 *
	 * @param string $key 名称。
	 * @return string
	 */
	public static function palette_color( $key ) {
		$palette = self::PALETTE;

		return $palette[ abs( crc32( (string) $key ) ) % count( $palette ) ];
	}

	/**
	 * 分页按钮序列（超出范围用 null 表示省略号）。
	 *
	 * @param int $page  当前页。
	 * @param int $pages 总页数。
	 * @return array
	 */
	private static function pager_numbers( $page, $pages ) {
		$pages = max( 0, (int) $pages );

		if ( $pages <= 0 ) {
			return array();
		}

		if ( $pages <= 7 ) {
			return range( 1, $pages );
		}

		$out   = array( 1 );
		$start = max( 2, $page - 2 );
		$end   = min( $pages - 1, $page + 2 );

		if ( $start > 2 ) {
			$out[] = null;
		}

		for ( $i = $start; $i <= $end; $i++ ) {
			$out[] = $i;
		}

		if ( $end < $pages - 1 ) {
			$out[] = null;
		}

		$out[] = $pages;

		return $out;
	}

	/**
	 * 汇总「用户收藏的各订阅源」里的全部文章，按发布时间倒序。
	 *
	 * 只聚合用户自己收藏夹里的源，不去平台抓别的站点。
	 *
	 * @param array $data Feed 数据。
	 * @return array 文章列表（每项含 article / feed / category）。
	 */
	private static function latest_items( $data ) {
		$items = array();
		$seen  = array();
		$twins = array();

		foreach ( (array) $data['categories'] as $cat_name => $cat ) {
			foreach ( (array) $cat['feeds'] as $feed ) {
				$feed_id = isset( $feed['id'] ) ? (string) $feed['id'] : '';

				foreach ( (array) $feed['articles'] as $article ) {
					// 同一篇文章可能被多个收藏源同时收录：按 guid / 跳转地址去重，只留一条。
					$key = '';

					foreach ( array( 'guid', 'go', 'summary', 'link' ) as $field ) {
						if ( ! empty( $article[ $field ] ) ) {
							$key = $field . '|' . $article[ $field ];
							break;
						}
					}

					if ( '' === $key ) {
						$key = 'title|' . $article['title'] . '|' . $cat_name;
					}

					if ( isset( $seen[ $key ] ) ) {
						continue;
					}

					// 同一订阅源里偶尔会重复收录同一篇稿子（guid 不同但标题、摘要一致），只留最新一条。
					$twin = md5( $feed_id . '|' . $article['title'] . '|' . ( isset( $article['description'] ) ? $article['description'] : '' ) );

					if ( '' !== $feed_id && isset( $twins[ $twin ] ) ) {
						continue;
					}

					$seen[ $key ] = true;

					if ( '' !== $feed_id ) {
						$twins[ $twin ] = true;
					}

					$items[] = array(
						'article'  => $article,
						'feed'     => array(
							'id'         => $feed_id,
							'name'       => isset( $feed['name'] ) ? $feed['name'] : '',
							'icon'       => isset( $feed['icon'] ) ? $feed['icon'] : '',
							'history'    => isset( $feed['history'] ) ? $feed['history'] : '',
							'screenshot' => isset( $feed['screenshot'] ) ? $feed['screenshot'] : '',
						),
						'category' => $cat_name,
					);
				}
			}
		}

		usort(
			$items,
			static function ( $a, $b ) {
				$ta = (int) $a['article']['timestamp'];
				$tb = (int) $b['article']['timestamp'];

				if ( $ta === $tb ) {
					return strcmp( (string) $a['article']['title'], (string) $b['article']['title'] );
				}

				return $tb <=> $ta;
			}
		);

		// 极端情况下（收藏了几百个源）避免把内存打满，可用过滤器调整上限。
		$max = (int) apply_filters( 'rssok_latest_max_items', 3000 );

		if ( $max > 0 && count( $items ) > $max ) {
			$items = array_slice( $items, 0, $max );
		}

		return $items;
	}

	/**
	 * 当前请求相对站点根目录的路径（已去掉站点子目录与 index.php 前缀）。
	 *
	 * @return string
	 */
	private static function current_path() {
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';

		if ( '' === $uri ) {
			return '';
		}

		$path = (string) wp_parse_url( $uri, PHP_URL_PATH );
		$path = rawurldecode( $path );
		$path = str_replace( '\\', '/', $path );

		$home = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		$home = ( '/' === $home || '' === $home ) ? '' : rtrim( $home, '/' );

		if ( '' !== $home && 0 === strpos( $path, $home ) ) {
			$path = substr( $path, strlen( $home ) );
		}

		$path = trim( $path, '/' );

		if ( 0 === strpos( $path, 'index.php/' ) ) {
			$path = substr( $path, strlen( 'index.php/' ) );
		}

		return trim( $path, '/' );
	}

	/**
	 * 命中路由时直接输出聚合页并结束请求。
	 */
	public static function maybe_render() {
		if ( ! self::is_route_request() ) {
			return;
		}

		self::render();

		exit;
	}

	/**
	 * 渲染聚合阅读页面。
	 */
	public static function render() {
		global $wp_query;

		if ( $wp_query instanceof \WP_Query ) {
			$wp_query->is_404 = false;
		}

		status_header( 200 );

		// 样式与脚本走 WordPress 资源队列登记，再在独立模板里只打印本插件句柄。
		self::enqueue_assets();

		// 内容本身有 Feed 缓存兜底，这里给浏览器/代理一个短缓存，避免每次访问都回源 PHP。
		$page_ttl = (int) apply_filters( 'rssok_page_cache_ttl', 60 );

		if ( $page_ttl > 0 ) {
			header( 'Cache-Control: public, max-age=' . $page_ttl );
			header( 'Expires: ' . gmdate( 'D, d M Y H:i:s', time() + $page_ttl ) . ' GMT' );
		} else {
			nocache_headers();
		}

		$username   = Settings::username();
		$has_config = '' !== $username;
		$feed_url   = Plugin::build_feed_url( $username );
		$data       = Feed::load( $feed_url );

		$site_url   = untrailingslashit( home_url( '/' ) );
		$site_name  = trim( wp_strip_all_tags( (string) get_bloginfo( 'name' ) ) );
		$site_name  = '' !== $site_name ? $site_name : 'RSSOK';

		$plugin_base = untrailingslashit( RSSOK_URL );
		$asset_base  = $plugin_base . '/assets';
		$entry_url   = self::entry_url();
		$latest_url  = self::latest_url();

		// 站点图标由用户自行上传（外观 → 自定义 → 站点图标），插件自带的只做兜底。
		$site_icon = get_site_icon_url( 180 );
		$favicon   = $site_icon ? $site_icon : $asset_base . '/favicon.ico';
		$logo      = $site_icon ? $site_icon : $asset_base . '/logo.png';

		$meta              = $data['meta'];
		$categories        = $data['categories'];
		$palette           = self::PALETTE;
		$per_page          = max( 1, (int) apply_filters( 'rssok_per_page', self::PER_PAGE ) );
		$rssok_show_credit = (bool) Settings::get( 'show_credit', false );

		if ( self::LATEST === self::current_view() ) {
			self::render_latest( $data );
			return;
		}

		$page_title = '' !== $meta['title'] ? $meta['title'] : $site_name . ' · RSSOK';

		// 首屏图标一次性并发预热，避免逐张串行下载把首屏拖到几秒。
		$icons = array();

		foreach ( $categories as $cat ) {
			foreach ( array_slice( $cat['feeds'], 0, $per_page ) as $feed ) {
				if ( ! empty( $feed['icon'] ) ) {
					$icons[] = $feed['icon'];
				}
			}
		}

		self::warm_icon_colors( $icons );

		include RSSOK_PATH . 'views/home.php';
	}

	/**
	 * 渲染「最新文章」页：全部订阅源文章按时间倒序，分类筛选 + 分页。
	 *
	 * @param array $data Feed 数据。
	 */
	private static function render_latest( $data ) {
		$items_all  = self::latest_items( $data );
		$cat_counts = array();
		$feed_total = 0;

		// 分类计数按去重后的文章数统计，保证筛选条的角标与列表条数一致。
		foreach ( $items_all as $item ) {
			$cat_counts[ $item['category'] ] = isset( $cat_counts[ $item['category'] ] ) ? $cat_counts[ $item['category'] ] + 1 : 1;
		}

		foreach ( (array) $data['categories'] as $cat ) {
			$feed_total += count( (array) $cat['feeds'] );
		}

		// 分类按文章数从多到少排列，和筛选条的观感保持一致。
		arsort( $cat_counts );

		// 分类参数只接受真实存在的分类名，其余情况一律当「全部」。
		$active_cat = isset( $_GET['cat'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['cat'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( '' !== $active_cat && ! isset( $cat_counts[ $active_cat ] ) ) {
			$active_cat = '';
		}

		if ( '' === $active_cat ) {
			$items = $items_all;
		} else {
			$items = array_values(
				array_filter(
					$items_all,
					static function ( $item ) use ( $active_cat ) {
						return $active_cat === $item['category'];
					}
				)
			);

			// 计数按分类统计的是全量，筛选后需重算总数。
			$cat_counts[ $active_cat ] = count( $items );
		}

		$total_items = count( $items );
		$per_page    = max( 1, (int) apply_filters( 'rssok_latest_per_page', self::LATEST_PER_PAGE ) );
		$pages       = max( 1, (int) ceil( $total_items / $per_page ) );
		$page        = isset( $_GET['paged'] ) ? max( 1, (int) $_GET['paged'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page        = min( $page, $pages );

		$items = array_slice( $items, ( $page - 1 ) * $per_page, $per_page );
		$pager = self::pager_numbers( $page, $pages );

		$site_name = trim( wp_strip_all_tags( (string) get_bloginfo( 'name' ) ) );
		$site_name = '' !== $site_name ? $site_name : 'RSSOK';

		$page_title = sprintf(
			/* translators: %s: 站点名称 */
			__( '最新文章 · %s', 'rssok' ),
			$site_name
		);

		if ( $total_items > 0 && $page > 1 ) {
			$page_title .= ' · ' . sprintf(
				/* translators: %d: 页码 */
				__( '第 %d 页', 'rssok' ),
				$page
			);
		}

		$plugin_base = untrailingslashit( RSSOK_URL );
		$asset_base  = $plugin_base . '/assets';
		$entry_url   = self::entry_url();
		$latest_url  = self::latest_url();

		$site_icon = get_site_icon_url( 180 );
		$favicon   = $site_icon ? $site_icon : $asset_base . '/favicon.ico';
		$logo      = $site_icon ? $site_icon : $asset_base . '/logo.png';

		$meta              = $data['meta'];
		$categories        = $data['categories'];
		$has_config        = '' !== Settings::username();
		$rssok_show_credit = (bool) Settings::get( 'show_credit', false );

		// 分类色按出现顺序取配色板，保证彼此不撞色（用哈希容易出现两个分类同色）。
		$cat_colors = array();
		$color_i    = 0;
		$palette    = self::PALETTE;

		foreach ( array_keys( $cat_counts ) as $cat_key ) {
			$cat_colors[ $cat_key ] = $palette[ $color_i % count( $palette ) ];
			++$color_i;
		}

		include RSSOK_PATH . 'views/latest.php';
	}
}
