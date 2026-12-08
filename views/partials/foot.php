<?php
/**
 * 页面尾部：页脚 + 脚本（聚合页与最新文章页共用）。
 *
 * @package RSSOK
 *
 * @var string $site_name   站点名称
 * @var string $asset_base  静态资源地址
 * @var string $script_ver  脚本版本号
 */

defined( 'ABSPATH' ) || exit;
?>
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
		<p class="disclaimer">
			<?php echo esc_html__( '本站为第三方 RSS 内容聚合页面，内容由原作者创作，本站不承担任何相关法律责任。', 'rssok' ); ?><span class="disclaimer-sep">丨</span><?php
			printf(
				/* translators: %s: 技术支持方（RSSOK！，带超链接） */
				esc_html__( '由%s提供技术支持。', 'rssok' ),
				'<a class="powered-link" href="' . esc_url( \RSSOK\Plugin::site_url() . '/' ) . '" target="_blank" rel="noopener noreferrer nofollow">RSSOK！</a>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- 链接标签内部已做转义。
			);
			?>
		</p>
	</div>
</footer>

<script src="<?php echo esc_url( $asset_base . '/rssok.js?ver=' . $script_ver ); ?>"></script>
</body>
</html>
