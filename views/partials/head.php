<?php
/**
 * 页面头部：文档头 + 顶栏（聚合页与最新文章页共用）。
 *
 * @package RSSOK
 *
 * @var string $page_title        页面标题
 * @var array  $meta              Feed 元信息
 * @var string $favicon           站点图标
 * @var string $logo              站点 Logo
 * @var bool   $has_config        是否已填写用户名
 * @var string $site_name         站点名称
 * @var string $entry_url         聚合页地址
 * @var string $latest_url        最新文章页地址
 * @var string $rssok_nav_current 当前页标识：home | latest
 * @var bool   $rssok_show_credit 是否显示前台署名与 GitHub 按钮（默认关闭）
 */

defined( 'ABSPATH' ) || exit;

$rssok_nav_current = isset( $rssok_nav_current ) ? (string) $rssok_nav_current : 'home';
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<meta name="color-scheme" content="light dark">
	<title><?php echo esc_html( $page_title ); ?></title>
	<?php if ( ! empty( $meta['description'] ) ) : ?>
	<meta name="description" content="<?php echo esc_attr( $meta['description'] ); ?>">
	<?php endif; ?>
	<meta name="theme-color" content="#c22c24">
	<link rel="icon" href="<?php echo esc_url( $favicon ); ?>">
	<?php if ( $has_config ) : ?>
	<link rel="preconnect" href="<?php echo esc_url( \RSSOK\Plugin::site_url() ); ?>" crossorigin>
	<?php endif; ?>
	<?php wp_print_styles( array( 'rssok-front' ) ); ?>
	<script>
		(function () {
			const root = document.documentElement;
			let saved = '';
			try {
				saved = localStorage.getItem('site-mode') || '';
			} catch (err) {}
			const mode = saved === 'light' || saved === 'dark'
				? saved
				: (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
			root.dataset.mode = mode;
		})();
	</script>
</head>
<body class="site">
<a class="skip-link" href="#main"><?php echo esc_html__( '跳到主要内容', 'rssok' ); ?></a>
<header class="topbar">
	<div class="topbar-inner">
		<a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>">
			<span class="brand-ico-wrap" aria-hidden="true">
				<span class="brand-ico-fallback"><?php echo esc_html( \RSSOK\Front::initial( $site_name ) ); ?></span>
				<img class="brand-ico" src="<?php echo esc_url( $logo ); ?>" alt=""
					width="40" height="40" decoding="async">
			</span>
			<div>
				<div class="brand-name"><?php echo esc_html( $site_name ); ?></div>
				<div class="brand-ver">
					<span class="update-time"><?php echo esc_html__( 'RSS 内容聚合阅读', 'rssok' ); ?></span>
				</div>
			</div>
		</a>

		<nav class="topbar-nav" id="site-nav" aria-label="<?php echo esc_attr__( '主导航', 'rssok' ); ?>">
			<a class="topbar-nav-link" href="<?php echo esc_url( home_url( '/' ) ); ?>">
				<i aria-hidden="true"></i><?php echo esc_html__( '首页', 'rssok' ); ?>
			</a>
			<a class="topbar-nav-link<?php echo 'home' === $rssok_nav_current ? ' is-current' : ''; ?>"
				href="<?php echo esc_url( $entry_url ); ?>"<?php echo 'home' === $rssok_nav_current ? ' aria-current="page"' : ''; ?>>
				<i aria-hidden="true"></i>RSSOK
			</a>
			<a class="topbar-nav-link<?php echo 'latest' === $rssok_nav_current ? ' is-current' : ''; ?>"
				href="<?php echo esc_url( $latest_url ); ?>"<?php echo 'latest' === $rssok_nav_current ? ' aria-current="page"' : ''; ?>>
				<i aria-hidden="true"></i><?php echo esc_html__( '最新文章', 'rssok' ); ?>
			</a>
		</nav>

		<div class="topbar-tools">
			<?php if ( ! empty( $rssok_show_credit ) ) : ?>
			<a class="topbar-icon" href="<?php echo esc_url( \RSSOK\Plugin::github_url() ); ?>" target="_blank"
				rel="noopener noreferrer nofollow"
				title="<?php echo esc_attr__( 'GitHub 仓库', 'rssok' ); ?>"
				aria-label="<?php echo esc_attr__( '在 GitHub 上查看本插件', 'rssok' ); ?>">
				<svg class="fi" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false">
					<path d="M12 .5a12 12 0 0 0-3.79 23.4c.6.11.82-.26.82-.58v-2.03c-3.34.73-4.04-1.61-4.04-1.61-.55-1.39-1.34-1.76-1.34-1.76-1.09-.75.08-.73.08-.73 1.21.08 1.84 1.24 1.84 1.24 1.07 1.84 2.81 1.31 3.5 1 .11-.78.42-1.31.76-1.61-2.67-.3-5.47-1.34-5.47-5.94 0-1.31.47-2.38 1.24-3.22-.13-.3-.54-1.52.11-3.18 0 0 1-.32 3.3 1.23a11.5 11.5 0 0 1 6 0c2.28-1.55 3.29-1.23 3.29-1.23.65 1.66.24 2.88.12 3.18.77.84 1.23 1.91 1.23 3.22 0 4.61-2.8 5.63-5.48 5.93.43.37.81 1.1.81 2.22v3.29c0 .32.21.7.82.58A12 12 0 0 0 12 .5Z"/>
				</svg>
			</a>
			<?php endif; ?>
			<button type="button" class="topbar-icon nav-toggle" id="navToggle"
					aria-expanded="false" aria-controls="site-nav"
					title="<?php echo esc_attr__( '打开导航菜单', 'rssok' ); ?>"
					aria-label="<?php echo esc_attr__( '打开导航菜单', 'rssok' ); ?>"
					data-label-open="<?php echo esc_attr__( '打开导航菜单', 'rssok' ); ?>"
					data-label-close="<?php echo esc_attr__( '关闭导航菜单', 'rssok' ); ?>">
				<svg class="fi" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
					<path d="M4 7h16"/><path d="M4 12h16"/><path d="M4 17h16"/>
				</svg>
			</button>
			<button type="button" class="theme-toggle" id="modeToggle"
					title="<?php echo esc_attr__( '切换到夜间模式', 'rssok' ); ?>"
					aria-label="<?php echo esc_attr__( '切换到夜间模式', 'rssok' ); ?>"
					data-label-to-dark="<?php echo esc_attr__( '切换到夜间模式', 'rssok' ); ?>"
					data-label-to-light="<?php echo esc_attr__( '切换到日间模式', 'rssok' ); ?>">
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