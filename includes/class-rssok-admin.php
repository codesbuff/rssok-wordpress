<?php
/**
 * 后台设置页：填写 RSSOK 平台用户名、查看缓存状态。
 *
 * @package RSSOK
 */

namespace RSSOK;

defined( 'ABSPATH' ) || exit;

final class Admin {

	/** 设置页 slug */
	const PAGE = 'rssok';

	/** 首次体验使用的演示用户名 */
	const DEMO_USERNAME = 'jiuxiangce';

	/** 记录当前管理员是否已关闭演示提示的用户元键 */
	const DISMISS_META = 'rssok_demo_notice_dismissed';

	/**
	 * 注册钩子。
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
		add_action( 'admin_post_rssok_save', array( __CLASS__, 'handle_save' ) );
		add_action( 'admin_post_rssok_dismiss_demo', array( __CLASS__, 'handle_dismiss_demo' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( RSSOK_FILE ), array( __CLASS__, 'plugin_action_links' ) );
		add_action( 'admin_notices', array( __CLASS__, 'maybe_notice' ) );
	}

	/**
	 * 插件列表「设置」链接。
	 *
	 * @param array $links 操作链接。
	 * @return array
	 */
	public static function plugin_action_links( $links ) {
		$settings = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'options-general.php?page=' . self::PAGE ) ),
			esc_html__( '设置', 'rssok' )
		);

		array_unshift( $links, $settings );

		return $links;
	}

	/**
	 * 添加设置菜单。
	 */
	public static function add_menu() {
		add_options_page(
			esc_html__( 'RSSOK', 'rssok' ),
			esc_html__( 'RSSOK', 'rssok' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * 环境不满足时提示（仅在 RSSOK 设置页显示，避免打扰其他后台页面）。
	 */
	public static function maybe_notice() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen || 'settings_page_' . self::PAGE !== $screen->id ) {
			return;
		}

		if ( ! extension_loaded( 'simplexml' ) ) {
			echo '<div class="notice notice-error is-dismissible"><p>'
				. esc_html__( 'RSSOK 需要 PHP 的 simplexml 扩展，请先启用该扩展。', 'rssok' )
				. '</p></div>';

			return;
		}

		if ( ! Feed::cache_writable() ) {
			echo '<div class="notice notice-warning is-dismissible"><p>'
				. esc_html__( 'RSSOK 无法写入缓存目录，页面仍可显示，但每次访问都会重新抓取源站。请检查 uploads 目录权限。', 'rssok' )
				. '</p></div>';
		}
	}

	/**
	 * 跳回设置页并带提示。
	 *
	 * @param string $message 提示标识；留空则不显示提示。
	 */
	private static function redirect( $message = '' ) {
		$args = array( 'page' => self::PAGE );

		if ( '' !== $message ) {
			$args['rssok_msg'] = $message;
		}

		wp_safe_redirect( add_query_arg( $args, admin_url( 'options-general.php' ) ) );
		exit;
	}

	/**
	 * 表单错误的临时存储键（按管理员区分，60 秒后自动过期）。
	 *
	 * @return string
	 */
	private static function form_error_key() {
		return 'rssok_form_error_' . get_current_user_id();
	}

	/**
	 * 暂存一次校验失败的输入，供跳回设置页后回填并就地提示。
	 *
	 * @param string $username    用户输入的用户名。
	 * @param bool   $show_credit 用户勾选的前台署名状态。
	 * @param string $message     错误信息。
	 * @return void
	 */
	private static function store_form_error( $username, $show_credit, $message ) {
		set_transient(
			self::form_error_key(),
			array(
				'username'    => (string) $username,
				'show_credit' => (bool) $show_credit,
				'message'     => (string) $message,
			),
			60
		);
	}

	/**
	 * 取出并删除一次性的表单错误。
	 *
	 * @return array
	 */
	private static function pull_form_error() {
		$key  = self::form_error_key();
		$data = get_transient( $key );

		if ( false !== $data ) {
			delete_transient( $key );
		}

		return is_array( $data ) ? $data : array();
	}

	/**
	 * 保存设置。
	 */
	public static function handle_save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( '权限不足。', 'rssok' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( 'rssok_save' );

		$form_action = isset( $_POST['rssok_action'] ) ? sanitize_key( wp_unslash( $_POST['rssok_action'] ) ) : 'save'; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( 'clear' === $form_action ) {
			Feed::clear_cache();
			self::redirect( 'cleared' );
		}

		if ( 'demo' === $form_action ) {
			$show_credit = ! empty( Settings::get( 'show_credit', false ) );
			$saved       = Settings::save(
				array(
					'username'    => self::DEMO_USERNAME,
					'show_credit' => $show_credit,
				)
			);

			if ( is_wp_error( $saved ) ) {
				self::store_form_error( self::DEMO_USERNAME, $show_credit, $saved->get_error_message() );
				self::redirect( 'invalid' );
			}

			Feed::clear_cache();
			self::redirect( 'demo' );
		}

		$username    = isset( $_POST['rssok_username'] ) ? sanitize_text_field( wp_unslash( $_POST['rssok_username'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$show_credit = isset( $_POST['rssok_show_credit'] ) && '1' === sanitize_key( wp_unslash( $_POST['rssok_show_credit'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$saved       = Settings::save(
			array(
				'username'    => $username,
				'show_credit' => $show_credit,
			)
		);

		if ( is_wp_error( $saved ) ) {
			self::store_form_error( $username, $show_credit, $saved->get_error_message() );
			self::redirect( 'invalid' );
		}

		Feed::clear_cache();

		self::redirect( 'saved' );
	}

	/**
	 * 关闭演示用户提示（仅对当前管理员生效，可持久记住）。
	 */
	public static function handle_dismiss_demo() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( '权限不足。', 'rssok' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( 'rssok_dismiss_demo' );

		update_user_meta( get_current_user_id(), self::DISMISS_META, '1' );

		self::redirect();
	}

	/**
	 * 输出设置页。
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$username    = Settings::username();
		$show_credit = (bool) Settings::get( 'show_credit', false );
		$entry_url   = Front::entry_url();
		$site_url   = Plugin::site_url();
		$github_url = Plugin::github_url();
		$latest_url = Front::latest_url();
		$stats      = Feed::stats();
		$message    = isset( $_GET['rssok_msg'] ) ? sanitize_key( wp_unslash( $_GET['rssok_msg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$form_error         = self::pull_form_error();
		$username_error     = isset( $form_error['message'] ) ? (string) $form_error['message'] : '';
		$username_value     = isset( $form_error['username'] ) ? (string) $form_error['username'] : $username;
		$show_credit_value  = array_key_exists( 'show_credit', $form_error ) ? (bool) $form_error['show_credit'] : $show_credit;

		$show_demo_notice = '' === $username && ! get_user_meta( get_current_user_id(), self::DISMISS_META, true );

		$msg_map = array(
			'saved'   => array( 'success', __( '设置已保存。', 'rssok' ) ),
			'cleared' => array( 'success', __( '缓存已清空，下次访问会重新抓取内容。', 'rssok' ) ),
			'demo'    => array(
				'success',
				sprintf(
					/* translators: %s: demo RSSOK username */
					__( '已填入演示用户 %s 并保存。打开前台页面即可查看聚合效果，后续可在下方替换为自己的用户名。', 'rssok' ),
					self::DEMO_USERNAME
				),
			),
			'invalid' => array( 'error', __( '用户名只能包含英文字母或数字，不能包含斜杠、空格、中文等字符。', 'rssok' ) ),
		);

		$demo_dismiss_url = wp_nonce_url(
			add_query_arg( 'action', 'rssok_dismiss_demo', admin_url( 'admin-post.php' ) ),
			'rssok_dismiss_demo'
		);

		$cache_time = $stats['newest'] ? wp_date( 'Y-m-d H:i', $stats['newest'] ) : __( '暂无缓存', 'rssok' );
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'RSSOK', 'rssok' ); ?></h1>

			<?php if ( isset( $msg_map[ $message ] ) && ! ( 'invalid' === $message && '' !== $username_error ) ) : ?>
				<?php list( $type, $text ) = $msg_map[ $message ]; ?>
				<div class="notice notice-<?php echo esc_attr( $type ); ?> is-dismissible"><p><?php echo esc_html( $text ); ?></p></div>
			<?php endif; ?>

			<?php if ( $show_demo_notice ) : ?>
				<div class="notice notice-info rssok-demo-notice" style="margin:14px 0 0;padding:12px 38px 12px 14px;">
					<a class="notice-dismiss" href="<?php echo esc_url( $demo_dismiss_url ); ?>">
						<span class="screen-reader-text"><?php echo esc_html__( '不再提示', 'rssok' ); ?></span>
					</a>
					<p style="margin:0 0 10px;">
						<strong><?php echo esc_html__( '想快速预览效果？', 'rssok' ); ?></strong>
						<?php
						printf(
							/* translators: %s: demo RSSOK username */
							esc_html__( '可以先使用演示用户 %s 查看聚合阅读页和最新文章页，之后再替换为自己的用户名。', 'rssok' ),
							esc_html( self::DEMO_USERNAME )
						);
						?>
					</p>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:0;">
						<input type="hidden" name="action" value="rssok_save">
						<?php wp_nonce_field( 'rssok_save' ); ?>
						<button type="submit" name="rssok_action" value="demo" class="button button-secondary">
							<?php
							printf(
								/* translators: %s: demo RSSOK username */
								esc_html__( '使用演示用户 %s', 'rssok' ),
								esc_html( self::DEMO_USERNAME )
							);
							?>
						</button>
					</form>
				</div>
			<?php endif; ?>

			<div style="margin:14px 0 18px;padding:14px 16px;border:1px solid #dcdcde;border-radius:8px;background:#f6f7f7;line-height:1.9;font-size:14px;color:#50575e;">
				<p style="margin:0 0 8px;">
					<?php
					printf(
						/* translators: %s: 平台域名 */
						esc_html__( '只需填写您在 RSSOK 平台的“用户名”（注意是用户名不是昵称），可在%s查看用户名。', 'rssok' ),
						'<a href="' . esc_url( $site_url . '/user' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( '个人中心', 'rssok' ) . '</a>'
					);
					?>
				</p>
				<p style="margin:0;font-size:13px;">
					<a href="<?php echo esc_url( $github_url ); ?>" target="_blank" rel="noopener noreferrer">GitHub</a>
					丨<a href="<?php echo esc_url( $github_url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html__( '查看详细教程', 'rssok' ); ?></a>
					丨<a href="<?php echo esc_url( $site_url . '/favorites' ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html__( '公开收藏夹', 'rssok' ); ?></a>
					丨<a href="<?php echo esc_url( $site_url . '/user?tab=profile' ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html__( '设置用户名', 'rssok' ); ?></a>
					丨<a href="<?php echo esc_url( $entry_url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html__( '查看前台', 'rssok' ); ?></a>
					丨<a href="<?php echo esc_url( $latest_url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html__( '最新文章', 'rssok' ); ?></a>
				</p>
			</div>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="rssok_save">
				<?php wp_nonce_field( 'rssok_save' ); ?>

				<table class="form-table" role="presentation">
					<tbody>
						<tr>
							<th scope="row">
								<label for="rssok_username"><?php echo esc_html__( 'RSSOK 平台用户名', 'rssok' ); ?></label>
							</th>
							<td>
								<input type="text" id="rssok_username" name="rssok_username"
									class="regular-text code" value="<?php echo esc_attr( $username_value ); ?>"
									placeholder="<?php echo esc_attr__( '例如：feiyu', 'rssok' ); ?>" autocomplete="off"
									<?php if ( '' !== $username_error ) : ?>
									aria-invalid="true" aria-describedby="rssok_username_error rssok_username_desc" autofocus
									<?php endif; ?>>
								<?php if ( '' !== $username_error ) : ?>
								<p class="description rssok-field-error" id="rssok_username_error" role="alert" style="color:#b32d2e;font-weight:600;margin:4px 0 6px;">
									<?php echo esc_html( $username_error ); ?>
								</p>
								<?php endif; ?>
								<p class="description" id="rssok_username_desc">
									<?php echo esc_html__( '仅允许英文字母或数字。填写后访问下面地址即可看到聚合阅读页面。', 'rssok' ); ?>
									<a href="<?php echo esc_url( $entry_url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $entry_url ); ?></a>
								</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( '前台署名', 'rssok' ); ?></th>
							<td>
								<input type="hidden" name="rssok_show_credit" value="0">
								<label for="rssok_show_credit">
									<input type="checkbox" id="rssok_show_credit" name="rssok_show_credit" value="1" <?php checked( $show_credit_value ); ?>>
									<?php echo esc_html__( '在前台显示 RSSOK 技术支持链接与 GitHub 图标按钮', 'rssok' ); ?>
								</label>
								<p class="description"><?php echo esc_html__( '默认关闭。开启后页脚会显示「由 RSSOK！提供技术支持」链接，顶栏会显示 GitHub 仓库图标按钮。', 'rssok' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( '缓存状态', 'rssok' ); ?></th>
							<td>
								<p class="description" style="margin-top:0;">
									<?php
									printf(
										/* translators: 1: 文件数, 2: 体积, 3: 最近更新时间, 4: 有效期 */
										esc_html__( '共 %1$s 个缓存文件，占用 %2$s，最近更新 %3$s，有效期 %4$s 小时。', 'rssok' ),
										esc_html( (string) $stats['files'] ),
										esc_html( size_format( (int) $stats['bytes'], 1 ) ),
										esc_html( $cache_time ),
										esc_html( (string) round( $stats['ttl'] / HOUR_IN_SECONDS, 1 ) )
									);
									?>
									<br>
									<code><?php echo esc_html( $stats['dir'] ); ?></code>
									<?php if ( ! $stats['writable'] ) : ?>
										<br><strong style="color:#b32d2e;"><?php echo esc_html__( '目录不可写，缓存不会生效。', 'rssok' ); ?></strong>
									<?php endif; ?>
								</p>
							</td>
						</tr>
					</tbody>
				</table>

				<p class="submit">
					<button type="submit" name="rssok_action" value="save" class="button button-primary"><?php echo esc_html__( '保存设置', 'rssok' ); ?></button>
					<button type="submit" name="rssok_action" value="clear" class="button"><?php echo esc_html__( '清空缓存', 'rssok' ); ?></button>
				</p>
			</form>
		</div>
		<?php
	}
}
