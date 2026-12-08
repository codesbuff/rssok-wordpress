<?php
/**
 * 最新文章页模板：用户收藏的订阅源里的全部文章，按发布时间倒序，可按分类筛选、分页浏览。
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
 * @var int    $per_page       每页文章数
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

$range_start = $total_items > 0 ? ( ( $page - 1 ) * $per_page ) + 1 : 0;
$range_end   = min( $total_items, $page * $per_page );

include RSSOK_PATH . 'views/partials/head.php';
?>
<main class="articles-main">
	<div class="articles-page">
		<header class="articles-head">
			<h1 class="articles-title"><strong><?php echo esc_html__( '最新', 'rssok' ); ?></strong><?php echo esc_html__( '文章', 'rssok' ); ?></h1>
			<?php if ( $total_items > 0 ) : ?>
			<div class="articles-sub">
				<span class="articles-count"><span class="site-number"><?php echo esc_html( number_format_i18n( $total_items ) ); ?></span> <?php echo esc_html__( '篇', 'rssok' ); ?></span>
				<?php if ( $feed_total > 0 ) : ?>
				<span class="articles-source-count">
					<?php
					printf(
						/* translators: %s: 订阅源数量 */
						esc_html__( '来自 %s 个收藏订阅源', 'rssok' ),
						esc_html( number_format_i18n( $feed_total ) )
					);
					?>
				</span>
				<?php endif; ?>
			</div>
			<?php endif; ?>
		</header>

		<?php if ( empty( $items ) && empty( $cat_counts ) ) : ?>
			<div class="articles-empty">
				<div class="site-empty-ico">RSS</div>
				<?php if ( ! empty( $meta['private'] ) ) : ?>
					<p><?php echo esc_html( '' !== $meta['title'] ? $meta['title'] : __( '收藏夹暂未公开', 'rssok' ) ); ?></p>
					<div class="sub"><?php echo esc_html( '' !== $meta['reason'] ? $meta['reason'] : __( '该用户暂未公开收藏，无权访问。', 'rssok' ) ); ?></div>
				<?php elseif ( ! $has_config ) : ?>
					<p><?php echo esc_html__( '尚未配置用户名，请在后台「设置 → RSS聚合阅读器」中填写 RSSOK 平台用户名。', 'rssok' ); ?></p>
					<div class="sub"><?php echo esc_html__( '填写后即可按发布时间浏览全部文章', 'rssok' ); ?></div>
				<?php else : ?>
					<p><?php echo esc_html__( '暂时没有读取到文章内容，请检查用户名是否正确，或稍后再试。', 'rssok' ); ?></p>
					<div class="sub"><?php echo esc_html__( '用户名不存在、收藏页未公开，或网络暂时不可用', 'rssok' ); ?></div>
				<?php endif; ?>
			</div>
		<?php else : ?>
			<nav class="articles-filters" aria-label="<?php echo esc_attr__( '按分类筛选', 'rssok' ); ?>">
				<a class="<?php echo '' === $active_cat ? 'is-active' : ''; ?>"
					href="<?php echo esc_url( \RSSOK\Front::latest_url() ); ?>"
					<?php echo '' === $active_cat ? 'aria-current="page"' : ''; ?>><?php echo esc_html__( '全部', 'rssok' ); ?></a>
				<?php foreach ( $cat_counts as $cat_name => $cat_count ) : ?>
				<a class="<?php echo $active_cat === (string) $cat_name ? 'is-active' : ''; ?>"
					href="<?php echo esc_url( \RSSOK\Front::latest_url( array( 'cat' => $cat_name ) ) ); ?>"
					style="--cc:<?php echo esc_attr( $cat_colors[ $cat_name ] ); ?>"
					<?php echo $active_cat === (string) $cat_name ? 'aria-current="page"' : ''; ?>>
					<i class="topic-dot" aria-hidden="true"></i><?php echo esc_html( $cat_name ); ?>
					<small><?php echo esc_html( number_format_i18n( $cat_count ) ); ?></small>
				</a>
				<?php endforeach; ?>
			</nav>

			<?php if ( empty( $items ) ) : ?>
			<div class="articles-empty">
				<div class="site-empty-ico">RSS</div>
				<p><?php echo esc_html__( '这个分类下暂时没有文章。', 'rssok' ); ?></p>
				<div class="sub"><a href="<?php echo esc_url( \RSSOK\Front::latest_url() ); ?>"><?php echo esc_html__( '查看全部文章', 'rssok' ); ?></a></div>
			</div>
			<?php else : ?>
			<div class="articles-list">
				<?php foreach ( $items as $item ) : ?>
					<?php
					$article  = $item['article'];
					$feed     = $item['feed'];
					$go       = ! empty( $article['go'] ) ? $article['go'] : ( ! empty( $article['summary'] ) ? $article['summary'] : $article['link'] );
					$summary  = ! empty( $article['summary'] ) ? $article['summary'] : '';
					$cover    = ! empty( $article['cover'] ) ? $article['cover'] : '';

					if ( '' === $cover && ! empty( $feed['screenshot'] ) ) {
						$cover = $feed['screenshot'];
					}

					if ( '' === $cover && ! empty( $feed['icon'] ) ) {
						$cover = $feed['icon'];
					}

					$feed_url = ! empty( $feed['history'] ) ? $feed['history'] : '';
					$color    = isset( $cat_colors[ $item['category'] ] ) ? $cat_colors[ $item['category'] ] : \RSSOK\Front::palette_color( $item['category'] );
					$date     = $article['timestamp'] ? wp_date( 'Y-m-d', (int) $article['timestamp'] ) : '';
					$desc     = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $article['description'] ) ) );
					$show_sum = '' !== $summary && $summary !== $go;
					?>
				<article class="article-row">
					<time datetime="<?php echo esc_attr( $article['timestamp'] ? wp_date( 'c', (int) $article['timestamp'] ) : $date ); ?>"><?php echo esc_html( $date ); ?></time>

					<a class="article-shot" href="<?php echo esc_url( $go ); ?>" target="_blank" rel="noopener noreferrer nofollow" tabindex="-1" aria-hidden="true">
						<span class="article-shot-ph" style="--cc:<?php echo esc_attr( $color ); ?>"><?php echo esc_html( \RSSOK\Front::initial( '' !== $feed['name'] ? $feed['name'] : 'R' ) ); ?></span>
						<?php if ( '' !== $cover ) : ?>
						<img src="<?php echo esc_url( $cover ); ?>" alt="" width="128" height="80" loading="lazy" decoding="async" onerror="this.classList.add('is-error');">
						<?php endif; ?>
					</a>

					<div class="article-body">
						<div class="article-head">
							<a class="article-title" href="<?php echo esc_url( $go ); ?>" target="_blank" rel="noopener noreferrer nofollow" title="<?php echo esc_attr( $article['title'] ); ?>"><?php echo esc_html( $article['title'] ); ?><svg class="article-ext" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M14 4h6v6"/><path d="M20 4 10.5 13.5"/><path d="M18 14.5V19a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4.5"/></svg></a>
							<?php if ( $show_sum ) : ?>
							<div class="article-ops">
								<a class="article-summary-link" href="<?php echo esc_url( $summary ); ?>" target="_blank" rel="noopener noreferrer" title="<?php echo esc_attr__( '在站内查看摘要', 'rssok' ); ?>"><?php echo esc_html__( '摘要', 'rssok' ); ?></a>
							</div>
							<?php endif; ?>
						</div>

						<?php if ( '' !== $desc ) : ?>
						<p class="article-desc"><?php echo esc_html( wp_html_excerpt( $desc, 300, '…' ) ); ?></p>
						<?php endif; ?>

						<div class="article-meta">
							<time class="article-date-inline" datetime="<?php echo esc_attr( $article['timestamp'] ? wp_date( 'c', (int) $article['timestamp'] ) : $date ); ?>"><?php echo esc_html( $date ); ?></time>
							<div class="article-source">
								<?php if ( '' !== $feed_url && '' !== $feed['name'] ) : ?>
								<a href="<?php echo esc_url( $feed_url ); ?>" target="_blank" rel="noopener noreferrer nofollow"><?php echo esc_html( $feed['name'] ); ?></a>
								<?php elseif ( '' !== $feed['name'] ) : ?>
								<span><?php echo esc_html( $feed['name'] ); ?></span>
								<?php endif; ?>
							</div>
							<?php if ( '' !== $item['category'] ) : ?>
							<span class="topic-label" style="--cc:<?php echo esc_attr( $color ); ?>"><?php echo esc_html( $item['category'] ); ?></span>
							<?php endif; ?>
						</div>
					</div>
				</article>
				<?php endforeach; ?>
			</div>

			<?php if ( $pages > 1 ) : ?>
			<nav class="pagination-wrap" role="navigation" aria-label="<?php echo esc_attr__( '分页导航', 'rssok' ); ?>">
				<?php if ( $page > 1 ) : ?>
				<a class="pg-step" href="<?php echo esc_url( \RSSOK\Front::latest_url( array( 'cat' => $active_cat, 'paged' => $page - 1 ) ) ); ?>" rel="prev" title="<?php echo esc_attr__( '上一页', 'rssok' ); ?>" aria-label="<?php echo esc_attr__( '上一页', 'rssok' ); ?>">‹</a>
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
				<a class="pg-step" href="<?php echo esc_url( \RSSOK\Front::latest_url( array( 'cat' => $active_cat, 'paged' => $page + 1 ) ) ); ?>" rel="next" title="<?php echo esc_attr__( '下一页', 'rssok' ); ?>" aria-label="<?php echo esc_attr__( '下一页', 'rssok' ); ?>">›</a>
				<?php else : ?>
				<span class="pg-step is-off" aria-hidden="true">›</span>
				<?php endif; ?>
			</nav>

			<p class="articles-result">
				<?php
				printf(
					/* translators: 1: 起始序号, 2: 结束序号, 3: 文章总数 */
					esc_html__( '第 %1$s–%2$s 篇 / 共 %3$s 篇', 'rssok' ),
					esc_html( number_format_i18n( $range_start ) ),
					esc_html( number_format_i18n( $range_end ) ),
					esc_html( number_format_i18n( $total_items ) )
				);
				?>
			</p>
			<?php endif; ?>
			<?php endif; ?>
		<?php endif; ?>
	</div>
</main>

<?php include RSSOK_PATH . 'views/partials/foot.php'; ?>
