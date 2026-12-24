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
 * @var bool   $has_config     是否已填写用户名
 */

defined( 'ABSPATH' ) || exit;

$rssok_nav_current = 'latest';

$rssok_range_start = $total_items > 0 ? ( ( $page - 1 ) * $per_page ) + 1 : 0;
$rssok_range_end   = min( $total_items, $page * $per_page );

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
					<p><?php echo esc_html__( '尚未配置用户名，请在后台「设置 → RSSOK」中填写 RSSOK 平台用户名。', 'rssok' ); ?></p>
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
				<?php foreach ( $cat_counts as $rssok_cat_name => $rssok_cat_count ) : ?>
				<a class="<?php echo $active_cat === (string) $rssok_cat_name ? 'is-active' : ''; ?>"
					href="<?php echo esc_url( \RSSOK\Front::latest_url( array( 'cat' => $rssok_cat_name ) ) ); ?>"
					style="--cc:<?php echo esc_attr( $cat_colors[ $rssok_cat_name ] ); ?>"
					<?php echo $active_cat === (string) $rssok_cat_name ? 'aria-current="page"' : ''; ?>>
					<i class="topic-dot" aria-hidden="true"></i><?php echo esc_html( $rssok_cat_name ); ?>
					<small><?php echo esc_html( number_format_i18n( $rssok_cat_count ) ); ?></small>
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
				<?php foreach ( $items as $rssok_item ) : ?>
					<?php
					$rssok_article  = $rssok_item['article'];
					$rssok_feed     = $rssok_item['feed'];
					$rssok_go       = ! empty( $rssok_article['go'] ) ? $rssok_article['go'] : ( ! empty( $rssok_article['summary'] ) ? $rssok_article['summary'] : $rssok_article['link'] );
					$rssok_summary  = ! empty( $rssok_article['summary'] ) ? $rssok_article['summary'] : '';
					$rssok_cover    = ! empty( $rssok_article['cover'] ) ? $rssok_article['cover'] : '';

					if ( '' === $rssok_cover && ! empty( $rssok_feed['screenshot'] ) ) {
						$rssok_cover = $rssok_feed['screenshot'];
					}

					if ( '' === $rssok_cover && ! empty( $rssok_feed['icon'] ) ) {
						$rssok_cover = $rssok_feed['icon'];
					}

					$rssok_feed_url = ! empty( $rssok_feed['history'] ) ? $rssok_feed['history'] : '';
					$rssok_color    = isset( $cat_colors[ $rssok_item['category'] ] ) ? $cat_colors[ $rssok_item['category'] ] : \RSSOK\Front::palette_color( $rssok_item['category'] );
					$rssok_date     = $rssok_article['timestamp'] ? wp_date( 'Y-m-d', (int) $rssok_article['timestamp'] ) : '';
					$rssok_desc     = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $rssok_article['description'] ) ) );
					$rssok_show_sum = '' !== $rssok_summary && $rssok_summary !== $rssok_go;
					?>
				<article class="article-row">
					<time datetime="<?php echo esc_attr( $rssok_article['timestamp'] ? wp_date( 'c', (int) $rssok_article['timestamp'] ) : $rssok_date ); ?>"><?php echo esc_html( $rssok_date ); ?></time>

					<a class="article-shot" href="<?php echo esc_url( $rssok_go ); ?>" target="_blank" rel="noopener noreferrer nofollow" tabindex="-1" aria-hidden="true">
						<span class="article-shot-ph" style="--cc:<?php echo esc_attr( $rssok_color ); ?>"><?php echo esc_html( \RSSOK\Front::initial( '' !== $rssok_feed['name'] ? $rssok_feed['name'] : 'R' ) ); ?></span>
						<?php if ( '' !== $rssok_cover ) : ?>
						<img src="<?php echo esc_url( $rssok_cover ); ?>" alt="" width="128" height="80" loading="lazy" decoding="async" onerror="this.classList.add('is-error');">
						<?php endif; ?>
					</a>

					<div class="article-body">
						<div class="article-head">
							<a class="article-title" href="<?php echo esc_url( $rssok_go ); ?>" target="_blank" rel="noopener noreferrer nofollow" title="<?php echo esc_attr( $rssok_article['title'] ); ?>"><?php echo esc_html( $rssok_article['title'] ); ?><svg class="article-ext" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M14 4h6v6"/><path d="M20 4 10.5 13.5"/><path d="M18 14.5V19a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4.5"/></svg></a>
							<?php if ( $rssok_show_sum ) : ?>
							<div class="article-ops">
								<a class="article-summary-link" href="<?php echo esc_url( $rssok_summary ); ?>" target="_blank" rel="noopener noreferrer nofollow" title="<?php echo esc_attr__( '在站内查看摘要', 'rssok' ); ?>"><?php echo esc_html__( '摘要', 'rssok' ); ?></a>
							</div>
							<?php endif; ?>
						</div>

						<?php if ( '' !== $rssok_desc ) : ?>
						<p class="article-desc"><?php echo esc_html( wp_html_excerpt( $rssok_desc, 300, '…' ) ); ?></p>
						<?php endif; ?>

						<div class="article-meta">
							<time class="article-date-inline" datetime="<?php echo esc_attr( $rssok_article['timestamp'] ? wp_date( 'c', (int) $rssok_article['timestamp'] ) : $rssok_date ); ?>"><?php echo esc_html( $rssok_date ); ?></time>
							<div class="article-source">
								<?php if ( '' !== $rssok_feed_url && '' !== $rssok_feed['name'] ) : ?>
								<a href="<?php echo esc_url( $rssok_feed_url ); ?>" target="_blank" rel="noopener noreferrer nofollow"><?php echo esc_html( $rssok_feed['name'] ); ?></a>
								<?php elseif ( '' !== $rssok_feed['name'] ) : ?>
								<span><?php echo esc_html( $rssok_feed['name'] ); ?></span>
								<?php endif; ?>
							</div>
							<?php if ( '' !== $rssok_item['category'] ) : ?>
							<span class="topic-label" style="--cc:<?php echo esc_attr( $rssok_color ); ?>"><?php echo esc_html( $rssok_item['category'] ); ?></span>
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

				<?php foreach ( $pager as $rssok_p ) : ?>
					<?php if ( null === $rssok_p ) : ?>
				<span class="pg-gap" aria-hidden="true">…</span>
					<?php elseif ( (int) $rssok_p === (int) $page ) : ?>
				<span class="cur" aria-current="page"><?php echo (int) $rssok_p; ?></span>
					<?php else : ?>
				<a href="<?php echo esc_url( \RSSOK\Front::latest_url( array( 'cat' => $active_cat, 'paged' => $rssok_p ) ) ); ?>"><?php echo (int) $rssok_p; ?></a>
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
					esc_html( number_format_i18n( $rssok_range_start ) ),
					esc_html( number_format_i18n( $rssok_range_end ) ),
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