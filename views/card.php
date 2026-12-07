<?php
/**
 * 单个订阅源卡片（前台初始渲染与 AJAX 加载共用）。
 *
 * @package RSSOK
 *
 * @var array $feed 订阅源数据
 */

defined( 'ABSPATH' ) || exit;

$feed_color   = \RSSOK\Front::card_color( $feed['id'], $feed['icon'] );
$feed_latest  = (int) ( isset( $feed['latest'] ) ? $feed['latest'] : 0 );
$feed_initial = \RSSOK\Front::initial( '' !== $feed['name'] ? $feed['name'] : 'R' );
?>
<article class="feed-card" style="--cc:<?php echo esc_attr( $feed_color ); ?>">
	<header class="feed-head">
		<div class="feed-head-left">
			<span class="feed-icon-wrap">
				<span class="feed-icon-fallback"><?php echo esc_html( $feed_initial ); ?></span>
				<?php if ( '' !== $feed['icon'] ) : ?>
				<img class="feed-icon" width="40" height="40"
					src="<?php echo esc_url( $feed['icon'] ); ?>" alt=""
					loading="lazy" decoding="async">
				<?php endif; ?>
			</span>
			<div class="feed-titles">
				<div class="feed-name-row">
					<span class="feed-name" title="<?php echo esc_attr( $feed['name'] ); ?>"><?php echo esc_html( $feed['name'] ); ?></span>
				</div>
				<span class="feed-time">
					<?php if ( $feed_latest ) : ?>
					<span class="ft-pub">
						<?php
						printf(
							/* translators: %s: 发布日期 */
							esc_html__( '%s 发布', 'rssok' ),
							esc_html( wp_date( (string) get_option( 'date_format' ), $feed_latest ) )
						);
						?>
					</span>
					<?php endif; ?>
				</span>
			</div>
		</div>
		<?php if ( '' !== $feed['history'] ) : ?>
		<div class="feed-head-right">
			<a class="more-link" href="<?php echo esc_url( $feed['history'] ); ?>" target="_blank" rel="noopener noreferrer" title="<?php echo esc_attr__( '查看历史文章', 'rssok' ); ?>">
				<svg class="fi" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
					<rect x="3" y="4.5" width="18" height="17" rx="2"/>
					<path d="M8 2v5"/><path d="M16 2v5"/><path d="M3 10h18"/>
				</svg>
			</a>
		</div>
		<?php endif; ?>
	</header>

	<ul class="article-list">
		<?php foreach ( $feed['articles'] as $ai => $article ) : ?>
		<?php
		// 标题直达 go 跳转页（点开即跳原文），没有 go 地址才回退摘要页。
		$article_url = ! empty( $article['go'] ) ? $article['go'] : ( ! empty( $article['summary'] ) ? $article['summary'] : $article['link'] );
		?>
		<li class="article-item">
			<span class="a-index"><?php echo (int) ( $ai + 1 ); ?></span>
			<a href="<?php echo esc_url( $article_url ); ?>" target="_blank" rel="noopener noreferrer nofollow"
				title="<?php echo esc_attr( $article['title'] ); ?>">
				<span class="a-title"><?php echo esc_html( $article['title'] ); ?></span>
			</a>
			<span class="a-time"><?php echo $article['timestamp'] ? esc_html( wp_date( 'm-d', (int) $article['timestamp'] ) ) : ''; ?></span>
		</li>
		<?php endforeach; ?>
	</ul>
</article>
