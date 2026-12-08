=== RSS聚合阅读器 ===
Contributors: feiyu
Tags: rss, feed, rssok, reader, aggregator
Requires at least: 7.1
Tested up to: 7.1
Requires PHP: 8.0
Stable tag: 1.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

填写一个 RSSOK 用户名，即可得到一个漂亮、专业、免维护的 RSS 订阅聚合阅读页；不依赖主题样式，自适应不同终端。

== Description ==

插件读取 RSSOK 平台的公开收藏夹 Feed，把里面的订阅源按分类聚合成卡片式阅读页面，独立于当前主题渲染，自带日间 / 夜间模式与分类快速导航。

**主要特性**

* 只需填写用户名，不采集、不注册、不写文章；
* 按分类聚合卡片，每个分类独立「加载更多网站」；
* 订阅源图标自动取主色作为卡片主题色，取不到时回落内置配色板；
* 配置存 options 表，缓存存 uploads 目录，插件升级不会丢配置；
* 缓存默认 6 小时，过期后只由一个请求回源刷新，其余访客直接读旧数据，源站故障不会拖垮页面；
* 伪静态开启时入口为 `/rssok`，关闭时入口为 `/?rssok`，任何环境都能打开；
* 前台不依赖主题，也不会被主题样式影响。

**数据与隐私**

* 不采集访客数据，不写 Cookie（仅浏览器本地保存一个日/夜模式偏好）；
* 只在服务器端请求 RSSOK 平台的公开 Feed 与你配置的用户名，不发往任何第三方；
* 卸载时会删除配置、缓存与临时数据。

== Installation ==

1. 把 `rssok` 目录上传到 `/wp-content/plugins/`，或在后台「插件 → 安装插件」上传 zip；
2. 启用「RSS聚合阅读器」；
3. 进入「设置 → RSS聚合阅读器」，填写 RSSOK 平台用户名（字母或数字，注意是用户名不是昵称）；
4. 打开设置页显示的前台地址查看效果。

== FAQ ==

= 页面提示「尚未配置用户名」 =
还没在设置页填写用户名。

= 页面提示「该用户暂未公开收藏」 =
到 RSSOK 平台把收藏夹设为公开。

= 改了用户名但页面没变 =
保存设置会自动清空缓存；也可以点设置页的「清空缓存」立即刷新。

= 想换一个 RSSOK 站点 =
在 `wp-config.php` 里加 `define( 'RSSOK_SITE', 'https://你的域名' );`，或用 `rssok_site_url` 过滤器改写，不需要改插件代码。

= 缓存目录在哪 =
`wp-content/uploads/rssok-cache/`，设置页会显示实际路径、文件数与占用体积。

== Screenshots ==

1. 前台聚合阅读页
2. 后台设置页

== Changelog ==

= 1.3.0 =
* 新增「最新文章」页 `/rssok/latest`：只聚合你自己收藏源的文章，按发布时间倒序，每页 10 篇，支持分类筛选与 `‹ 1 2 3 … N ›` 分页；
* 版式与 Typecho 版一致：大标题、篇数胶囊、分类筛选条、摘要截断、「摘要」按钮、页码与「第 x–y 篇 / 共 N 篇」统计；
* 同一篇文章被多个源收录时按 guid 去重；同一个源重复收录同一篇稿子（guid 不同、标题与摘要相同）也只留一条，分类角标同步去重后计数；
* 顶栏新增 GitHub 图标按钮（`noopener noreferrer nofollow`），页脚补「由 RSSOK！提供技术支持。」并链接平台首页；
* 新增 `rssok_latest_per_page`、`rssok_latest_max_items` 两个过滤器。

= 1.2.3 =
* 卡片标题改为直达 `<rssok:go-url>` 跳转页，点开即跳原文，不再先进摘要页；
* Feed 解析新增 `go` / `summary` 字段，链接只放行 http、https；
* 缓存结构加版本号，升级后旧缓存自动作废重抓，无需手动清缓存。

= 1.2.2 =
* 设置页帮助链接改指向插件 GitHub 仓库：新增「GitHub」「查看详细教程」两个入口，教程、更新日志、问题反馈都在仓库里，不再跳转外部文档站；
* 新增 `rssok_github_url` 过滤器，二次分发时可替换仓库地址。

= 1.2.1 =
* 移除全部 `@` 错误抑制符，新增 `Files` 安全封装：文件写入/重命名/解码失败时返回明确结果，不再污染错误日志；
* 卸载改用 `WP_Filesystem`，宿主禁用直连文件系统时自动退回原生调用；
* 「加载更多」按钮的加载中/失败文案由模板注入，可翻译；「未分类」兜底文案纳入 i18n；
* 新增 `languages/rssok.pot`（48 条文案，含文件行号引用）；
* 新增 `LICENSE`、`CHANGELOG.md`、`.gitattributes`、GitHub Actions 自动打包工作流；
* README 重写为完整使用教程，配图全部本地化，不依赖任何第三方文档站；
* 全文件通过 PHP 7.4 / 8.3 / 8.5 语法校验。

= 1.2.0 =
* 配置改用 options 表存储，缓存改到 uploads 目录：插件升级、只读插件目录的站点都不再受影响；
* 老版本 data/settings.php 会在首次加载时自动迁移；
* 缓存加并发锁与旧数据兜底（stale-while-revalidate），源站故障时页面不再白屏等待 20 秒；
* 缓存文件名加入站点盐值哈希，外人无法凭 Feed 地址推算缓存路径；缓存目录附带 index.php 与 .htaccess 兜底；
* 图标抓取加入 URL 安全校验（禁止内网/非法协议）、体积与像素尺寸上限，修复 SSRF 与图片解码内存炸弹；
* Feed 抓取与兜底抓取都加了响应体积上限，XML 解析加 LIBXML_NONET；
* 前台「加载更多」AJAX 增加 nonce 校验；
* 修复 `?rssok` 会劫持站内其他页面（如 `/feed/?rssok=1`）的问题；
* 页面输出 60 秒客户端缓存（可用 rssok_page_cache_ttl 调整），不再每次访问都回源 PHP；
* 全量国际化：所有界面文案走 text domain，新增 Domain Path；
* 去掉内联 onerror、去掉 150ms 轮询定时器，改用事件与 IntersectionObserver；
* 卸载脚本补全：多站点遍历、清理 options、临时数据、缓存与旧目录；
* 平台域名收敛到 Plugin::SITE 一处，支持常量与过滤器覆盖。

= 1.1.1 =
* 平台域名迁移：rssok.xxmd.com → rss.xxmd.com；
* 修复 PHP 8.5 弃用告警：移除 imagedestroy()、色相取模改用 fmod()。

= 1.1.0 =
* 从 Typecho 版完整迁移到 WordPress；
* 前台统一使用 `?rssok` 参数入口，兼容未开启伪静态的站点；
* 内容缓存 6 小时，设置页新增「清空缓存」。

== Upgrade Notice =

= 1.3.0 =
新增「最新文章」页（/rssok/latest），支持分类筛选与分页；升级后自动生效，无需改设置。

= 1.2.3 =
卡片标题改为直达 go 跳转页；升级后旧缓存自动重抓，无需手动清缓存。

= 1.2.2 =
设置页帮助链接指向 GitHub 仓库，教程与反馈都在仓库里；建议升级。

= 1.2.1 =
代码清理与打包规范版本，功能不变；建议所有站点升级到最新版。

= 1.2.0 =
配置与缓存移出插件目录，升级后不会丢用户名；建议所有站点升级。
