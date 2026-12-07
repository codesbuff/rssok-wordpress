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
?>
<!doctype html>
<html <?php language_attributes(); ?> data-mode="light">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<title><?php echo esc_html( $page_title ); ?></title>
	<?php if ( ! empty( $meta['description'] ) ) : ?>
	<meta name="description" content="<?php echo esc_attr( $meta['description'] ); ?>">
	<?php endif; ?>
	<meta name="theme-color" content="#f14d42">
	<link rel="icon" href="<?php echo esc_url( $favicon ); ?>">
	<?php if ( $has_config ) : ?>
	<link rel="preconnect" href="<?php echo esc_url( \RSSOK\Plugin::site_url() ); ?>" crossorigin>
	<?php endif; ?>
	<link rel="stylesheet" href="<?php echo esc_url( $asset_base . '/style.css?ver=' . $style_ver ); ?>">
	<script>
		(function () {
			try {
				var saved = localStorage.getItem('site-mode');
				if (saved === 'light' || saved === 'dark') {
					document.documentElement.dataset.mode = saved;
				}
			} catch (err) {}
		})();
	</script>
</head>
<body class="site">
<header class="topbar">
	<div class="topbar-inner">
		<a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>">
			<span class="brand-ico-wrap">
				<span class="brand-ico-fallback"><?php echo esc_html( \RSSOK\Front::initial( $site_name ) ); ?></span>
				<img class="brand-ico" src="<?php echo esc_url( $logo ); ?>" alt="<?php echo esc_attr( $site_name ); ?>"
					width="40" height="40" decoding="async">
			</span>
			<div>
				<div class="brand-name"><?php echo esc_html( $site_name ); ?></div>
				<div class="brand-ver">
					<span class="update-time"><?php echo esc_html__( 'RSS 内容聚合阅读', 'rssok' ); ?></span>
				</div>
			</div>
		</a>

		<nav class="topbar-nav" aria-label="<?php echo esc_attr__( '主导航', 'rssok' ); ?>">
			<a class="topbar-nav-link" href="<?php echo esc_url( home_url( '/' ) ); ?>">
				<i aria-hidden="true"></i><?php echo esc_html__( '首页', 'rssok' ); ?>
			</a>
			<a class="topbar-nav-link is-current" href="<?php echo esc_url( $entry_url ); ?>" aria-current="page">
				<i aria-hidden="true"></i>RSSOK
			</a>
		</nav>

		<div class="topbar-tools">
			<button type="button" class="theme-toggle" id="modeToggle"
					title="<?php echo esc_attr__( '切换日间 / 夜间模式', 'rssok' ); ?>" aria-label="<?php echo esc_attr__( '切换主题', 'rssok' ); ?>">
				<svg class="fi i-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
					<circle cx="12" cy="12" r="4"/>
					<path d="M12 2v2"/><path d="M12 20v2"/>
					<path d="m4.9 4.9 1.4 1.4"/><path d="m17.7 17.7 1.4 1.4"/>
					<path d="M2 12h2"/><path d="M20 12h2"/>
					<path d="m4.9 19.1 1.4-1.4"/><path d="m17.7 6.3 1.4-1.4"/>
				</svg>
				<svg class="fi i-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
					<path d="M21 12.8A9 9 0 1 1 11.2 3 7 7 0 0 0 21 12.8Z"/>
				</svg>
			</button>
		</div>
	</div>
</header>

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

<footer class="footer">
	<div class="container">
		<p class="copyright-row">
			<span>
				<?php
				printf(
					/* translators: 1: 年份, 2: 站点名称 */
					esc_html__( 'Copyright © %1$s %2$s 版权所有', 'rssok' ),
					esc_html( wp_date( 'Y' ) ),
					esc_html( $site_name )
				);
				?>
			</span>
		</p>
		<p class="disclaimer"><?php echo esc_html__( '本站为第三方 RSS 内容聚合页面，内容由原作者创作，本站不承担任何相关法律责任。', 'rssok' ); ?></p>
	</div>
</footer>

<script src="<?php echo esc_url( $asset_base . '/rssok.js?ver=' . $script_ver ); ?>"></script>
</body>
</html>
