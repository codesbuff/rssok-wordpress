<?php
/**
 * 前台聚合阅读页面模板。
 *
 * @package RSSOK
 *
 * @var array  $meta        Feed 元信息
 * @var array  $categories  分类聚合数据
 * @var string $site_url    站点地址（末尾无斜杠）
 * @var string $site_name   站点名称
 * @var string $plugin_base 插件目录地址（末尾无斜杠）
 * @var string $asset_base  静态资源地址
 * @var string $entry_url   前台入口地址
 * @var string $favicon     站点图标（优先用户上传，插件图标兜底）
 * @var string $logo        站点 Logo（优先用户上传，插件图标兜底）
 * @var string $page_title  页面标题
 * @var bool   $has_config  是否已填写用户名
 * @var array  $palette     卡片配色板
 * @var int    $per_page    每个分类初始展示的卡片数
 * @var string $style_ver   样式表版本号
 * @var string $script_ver  脚本版本号
 */

defined( 'ABSPATH' ) || exit;

$nav_current = 'home';

include RSSOK_PATH . 'views/partials/head.php';
?>

<?php if ( ! empty( $categories ) ) : ?>
<nav class="catnav" aria-label="<?php echo esc_attr__( '分类快速导航', 'rssok' ); ?>">
	<div class="catnav-inner">
		<div class="catnav-track">
			<?php $nav_i = 0; ?>
			<?php foreach ( $categories as $cat_name => $cat ) : ?>
			<?php
			$nav_i++;
			?>
			<a class="catnav-chip" href="#cat-<?php echo (int) $nav_i; ?>" data-target="cat-<?php echo (int) $nav_i; ?>"><?php echo esc_html( $cat_name ); ?></a>
			<?php endforeach; ?>
		</div>
	</div>
</nav>
<?php endif; ?>

<main>
	<h1 class="sr-only"><?php echo esc_html( $site_name ); ?></h1>

	<?php if ( empty( $categories ) ) : ?>
		<div class="site-empty">
			<div class="site-empty-ico">RSS</div>
			<?php if ( ! empty( $meta['private'] ) ) : ?>
				<p><?php echo esc_html( '' !== $meta['title'] ? $meta['title'] : __( '收藏夹暂未公开', 'rssok' ) ); ?></p>
				<div class="sub"><?php echo esc_html( '' !== $meta['reason'] ? $meta['reason'] : __( '该用户暂未公开收藏，无权访问。', 'rssok' ) ); ?></div>
			<?php elseif ( ! $has_config ) : ?>
				<p><?php echo esc_html__( '尚未配置用户名，请在后台「设置 → RSS聚合阅读器」中填写 RSSOK 平台用户名。', 'rssok' ); ?></p>
				<div class="sub">
					<?php
					printf(
						/* translators: %s: 平台域名 */
						esc_html__( '当前对接 %s 平台，填写字母或数字即可。', 'rssok' ),
						esc_html( \RSSOK\Plugin::site_url() )
					);
					?>
				</div>
			<?php else : ?>
				<p><?php echo esc_html__( '暂时没有读取到文章内容，请检查用户名是否正确，或稍后再试。', 'rssok' ); ?></p>
				<div class="sub"><?php echo esc_html__( '用户名不存在、收藏页未公开，或网络暂时不可用。', 'rssok' ); ?></div>
			<?php endif; ?>
		</div>
	<?php else : ?>
		<?php $sec_i = 0; ?>
		<?php foreach ( $categories as $cat_name => $cat ) : ?>
			<?php
			$sec_i++;
			$feeds = $cat['feeds'];
			$total = count( $feeds );
			?>
		<section class="category" id="cat-<?php echo (int) $sec_i; ?>" data-cat="<?php echo esc_attr( $cat_name ); ?>">
			<h2 class="category-title">
				<?php echo esc_html( $cat_name ); ?>
				<span class="count">
					<?php
					printf(
						/* translators: %s: 网站数量 */
						esc_html__( '%s 个网站', 'rssok' ),
						esc_html( (string) $total )
					);
					?>
				</span>
			</h2>

			<div class="feed-grid">
				<?php foreach ( array_slice( $feeds, 0, $per_page ) as $feed ) : ?>
					<?php include RSSOK_PATH . 'views/card.php'; ?>
				<?php endforeach; ?>
			</div>

			<?php if ( $total > $per_page ) : ?>
			<div class="load-more-wrap">
				<button class="load-more-btn" type="button" data-action="category-more"
					data-ajax="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>"
					data-nonce="<?php echo esc_attr( wp_create_nonce( 'rssok_cards' ) ); ?>"
					data-cat="<?php echo esc_attr( (string) $cat_name ); ?>"
					data-offset="<?php echo (int) $per_page; ?>"
					data-limit="<?php echo (int) $per_page; ?>"
					data-total="<?php echo (int) $total; ?>"
					data-label-loading="<?php echo esc_attr__( '加载中…', 'rssok' ); ?>"
					data-label-error="<?php echo esc_attr__( '加载失败，点击重试', 'rssok' ); ?>">
					<span class="lm-text"><?php echo esc_html__( '加载更多网站', 'rssok' ); ?></span>
					<span class="lm-spinner" style="display:none"></span>
				</button>
			</div>
			<?php endif; ?>
		</section>
		<?php endforeach; ?>
	<?php endif; ?>
</main>

<?php include RSSOK_PATH . 'views/partials/foot.php'; ?>
