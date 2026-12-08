<?php
/**
 * 最新文章页模板：全部订阅源的文章按发布时间倒序，可按分类筛选、分页浏览。
 *
 * @package RSSOK
 *
 * @var array  $meta           Feed 元信息
 * @var array  $cat_counts     分类 => 文章数
 * @var array  $cat_colors    分类 => 颜色
 * @var string $active_cat     当前分类（空串表示全部）
 * @var array  $items          当前页文章（每项含 article / feed / category）
 * @var int    $total_items    当前筛选下的文章总数
 * @var int    $feed_total     订阅源数量
 * @var int    $page           当前页码
 * @var int    $pages          总页数
 * @var array  $pager          分页按钮序列（整数页码，null 表示省略号）
 * @var string $page_title     页面标题
 * @var string $site_name      站点名称
 * @var string $latest_url     最新文章页地址
 * @var bool   $has_config     是否已填写用户名
 */

defined( 'ABSPATH' ) || exit;

$nav_current = 'latest';

include RSSOK_PATH . 'views/partials/head.php';
?>
<main class="latest-main">
	<h1 class="sr-only"><?php echo esc_html__( '最新文章', 'rssok' ); ?></h1>

	<?php if ( empty( $items ) && empty( $cat_counts ) ) : ?>
		<div class="site-empty">
			<div class="site-empty-ico">RSS</div>
			<?php if ( ! empty( $meta['private'] ) ) : ?>
				<p><?php echo esc_html( '' !== $meta['title'] ? $meta['title'] : __( '收藏夹暂未公开', 'rssok' ) ); ?></p>
				<div class="sub"><?php echo esc_html( '' !== $meta['reason'] ? $meta['reason'] : __( '该用户暂未公开收藏，无权访问。', 'rssok' ) ); ?></div>
			<?php elseif ( ! $has_config ) : ?>
				<p><?php echo esc_html__( '尚未配置用户名，请在后台「设置 → RSS聚合阅读器」中填写 RSSOK 平台用户名。', 'rssok' ); ?></p>
			<?php else : ?>
				<p><?php echo esc_html__( '暂时没有读取到文章内容，请检查用户名是否正确，或稍后再试。', 'rssok' ); ?></p>
			<?php endif; ?>
		</div>
	<?php else : ?>
		<div class="latest-head">
			<h2 class="latest-title"><?php echo esc_html__( '最新文章', 'rssok' ); ?></h2>
			<p class="latest-sub">
				<?php
				printf(
					/* translators: 1: 文章总数, 2: 订阅源数量 */
					esc_html__( '共 %1$s 篇文章，来自 %2$s 个订阅源，按发布时间排序', 'rssok' ),
					esc_html( number_format_i18n( $total_items ) ),
					esc_html( number_format_i18n( $feed_total ) )
				);
				?>
			</p>
		</div>

		<nav class="latest-filters" aria-label="<?php echo esc_attr__( '按分类筛选', 'rssok' ); ?>">
			<a class="latest-chip<?php echo '' === $active_cat ? ' is-active' : ''; ?>"
				href="<?php echo esc_url( \RSSOK\Front::latest_url() ); ?>"
				<?php echo '' === $active_cat ? 'aria-current="page"' : ''; ?>>
				<?php echo esc_html__( '全部', 'rssok' ); ?>
			</a>
			<?php foreach ( $cat_counts as $cat_name => $cat_count ) : ?>
			<a class="latest-chip<?php echo $active_cat === $cat_name ? ' is-active' : ''; ?>"
				href="<?php echo esc_url( \RSSOK\Front::latest_url( array( 'cat' => $cat_name ) ) ); ?>"
				style="--cc:<?php echo esc_attr( $cat_colors[ $cat_name ] ); ?>"
				<?php echo $active_cat === $cat_name ? 'aria-current="page"' : ''; ?>>
				<i class="topic-dot" aria-hidden="true"></i><?php echo esc_html( $cat_name ); ?>
				<span class="latest-chip-n"><?php echo esc_html( number_format_i18n( $cat_count ) ); ?></span>
			</a>
			<?php endforeach; ?>
		</nav>

		<?php if ( empty( $items ) ) : ?>
			<div class="latest-empty"><?php echo esc_html__( '这个分类下暂时还没有文章。', 'rssok' ); ?></div>
		<?php else : ?>
		<div class="latest-list">
			<?php foreach ( $items as $item ) : ?>
				<?php
				$article  = $item['article'];
				$feed     = $item['feed'];
				$go       = ! empty( $article['go'] ) ? $article['go'] : ( ! empty( $article['summary'] ) ? $article['summary'] : $article['link'] );
				$cover    = ! empty( $article['cover'] ) ? $article['cover'] : '';
				$feed_url = ! empty( $feed['history'] ) ? $feed['history'] : '';
				$color    = isset( $cat_colors[ $item['category'] ] ) ? $cat_colors[ $item['category'] ] : \RSSOK\Front::palette_color( $item['category'] );
				?>
			<article class="all-item">
				<time class="all-date" datetime="<?php echo esc_attr( $article['timestamp'] ? wp_date( 'c', (int) $article['timestamp'] ) : '' ); ?>">
					<?php echo $article['timestamp'] ? esc_html( wp_date( 'Y-m-d', (int) $article['timestamp'] ) ) : ''; ?>
				</time>

				<a class="all-thumb" href="<?php echo esc_url( $go ); ?>" target="_blank" rel="noopener noreferrer nofollow" tabindex="-1" aria-hidden="true">
					<?php if ( '' !== $cover ) : ?>
					<img src="<?php echo esc_url( $cover ); ?>" alt="" width="128" height="80" loading="lazy" decoding="async">
					<?php else : ?>
					<span class="all-thumb-ph" style="--cc:<?php echo esc_attr( $color ); ?>"><?php echo esc_html( \RSSOK\Front::initial( '' !== $feed['name'] ? $feed['name'] : 'R' ) ); ?></span>
					<?php endif; ?>
				</a>

				<div class="all-body">
					<h3 class="all-title">
						<a href="<?php echo esc_url( $go ); ?>" target="_blank" rel="noopener noreferrer nofollow"><?php echo esc_html( $article['title'] ); ?></a>
					</h3>
					<div class="all-meta">
						<?php if ( '' !== $feed_url ) : ?>
						<a class="all-feed" href="<?php echo esc_url( $feed_url ); ?>" target="_blank" rel="noopener noreferrer nofollow">
							<?php if ( ! empty( $feed['icon'] ) ) : ?>
							<img src="<?php echo esc_url( $feed['icon'] ); ?>" alt="" width="16" height="16" loading="lazy" decoding="async">
							<?php endif; ?>
							<?php echo esc_html( $feed['name'] ); ?>
						</a>
						<?php else : ?>
						<span class="all-feed"><?php echo esc_html( $feed['name'] ); ?></span>
						<?php endif; ?>
						<span class="all-topic" style="--cc:<?php echo esc_attr( $color ); ?>">
							<i class="topic-dot" aria-hidden="true"></i><?php echo esc_html( $item['category'] ); ?>
						</span>
					</div>
				</div>
			</article>
			<?php endforeach; ?>
		</div>

		<?php if ( $pages > 1 ) : ?>
		<nav class="pager" role="navigation" aria-label="<?php echo esc_attr__( '分页导航', 'rssok' ); ?>">
			<?php if ( $page > 1 ) : ?>
			<a class="pg-step" href="<?php echo esc_url( \RSSOK\Front::latest_url( array( 'cat' => $active_cat, 'paged' => $page - 1 ) ) ); ?>" rel="prev" aria-label="<?php echo esc_attr__( '上一页', 'rssok' ); ?>">‹</a>
			<?php else : ?>
			<span class="pg-step is-off" aria-hidden="true">‹</span>
			<?php endif; ?>

			<?php foreach ( $pager as $p ) : ?>
				<?php if ( null === $p ) : ?>
			<span class="pg-gap" aria-hidden="true">…</span>
				<?php elseif ( (int) $p === (int) $page ) : ?>
			<span class="cur" aria-current="page"><?php echo (int) $p; ?></span>
				<?php else : ?>
			<a href="<?php echo esc_url( \RSSOK\Front::latest_url( array( 'cat' => $active_cat, 'paged' => $p ) ) ); ?>"><?php echo (int) $p; ?></a>
				<?php endif; ?>
			<?php endforeach; ?>

			<?php if ( $page < $pages ) : ?>
			<a class="pg-step" href="<?php echo esc_url( \RSSOK\Front::latest_url( array( 'cat' => $active_cat, 'paged' => $page + 1 ) ) ); ?>" rel="next" aria-label="<?php echo esc_attr__( '下一页', 'rssok' ); ?>">›</a>
			<?php else : ?>
			<span class="pg-step is-off" aria-hidden="true">›</span>
			<?php endif; ?>
		</nav>
		<?php endif; ?>
		<?php endif; ?>
	<?php endif; ?>
</main>

<?php include RSSOK_PATH . 'views/partials/foot.php'; ?>
