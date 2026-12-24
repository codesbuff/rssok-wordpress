# 更新日志

本文件记录所有值得注意的改动。版本号遵循 [语义化版本](https://semver.org/lang/zh-CN/)。

## [1.3.3] - 2026-12-24

### 新增

- 后台设置页新增可关闭的演示用户提示：尚未配置用户名时，可一键「使用演示用户 jiuxiangce」快速预览聚合页与最新文章页
- 演示提示只在插件设置页显示，不挂全站后台；需管理员主动点击才会保存演示用户名，不会自动请求或覆盖已有配置
- 关闭提示后按管理员账号记住状态，不再重复显示；卸载插件时一并清理该用户元数据
- readme 增加快速预览步骤、演示用户 FAQ 与演示数据说明

## [1.3.2] - 2026-12-24

### 变更（WordPress.org 上架合规）

- 新增「前台署名」开关，默认关闭：GitHub 图标按钮与页脚「由 RSSOK！提供技术支持」链接改为显式勾选后才显示，符合 WordPress.org 详细指南第 10 条（前台署名/外链须默认隐藏并征得用户同意）
- `readme.txt` 新增 External Services 章节，明确说明 RSSOK 外部服务、请求内容，并附上服务条款、隐私政策与免责声明链接
- 隐私说明补充：订阅源中的图标与文章图片由访客浏览器直接加载，对应外部主机可能看到 IP 与 User-Agent
- 移除 Feed 抓取中远端 `file_get_contents()` 回退，统一使用 WordPress HTTP API
- 后台菜单/提示文案统一为 RSSOK；卡片历史链接与摘要链接补 `noopener noreferrer nofollow`
- 旧版本更新日志（1.2.x 及更早）迁移到 `changelog.txt`，`readme.txt` 只保留当前与上一大版本记录
- 版本升至 1.3.2

## [1.3.1] - 2026-12-24

### 修复（WordPress.org Plugin Check 上架整改）

- 插件头 `Plugin Name` 改为 `RSSOK`（满足官方名称至少 5 个拉丁字符的要求），移除不受允许的 `Update URI: false` 头
- 删除隐藏仓库文件 `.gitattributes`、`.gitignore`、`languages/.gitkeep`，发布包不再包含隐藏文件
- 文件可写检测由 `is_writable()` 改为 WordPress 提供的 `wp_is_writable()`，兼容 Windows 与受限主机
- 前台样式表与脚本改走 `wp_enqueue_style()` / `wp_enqueue_script()` 登记，模板内仅用 `wp_print_styles()` / `wp_print_scripts()` 打印本插件句柄
- 删除已不推荐的 `load_plugin_textdomain()` 调用（WordPress 4.6+ 自动加载翻译）
- 后台用户名、AJAX 分类参数与 `REQUEST_URI` 补充 `sanitize_text_field( wp_unslash() )` 显式清洗
- 所有视图模板局部变量统一加 `rssok_` 前缀，避免污染全局作用域
- `readme.txt` 整份改为英文并更新 `Tested up to: 7.2`、`Stable tag: 1.3.1`
- 同步更新 `languages/rssok.pot` 至 1.3.1；前台功能与页面结构保持不变

## [1.3.0] - 2026-12-08

### 新增

- 新增前台「最新文章」页 `/rssok/latest`：把你收藏的各订阅源文章合并成一条时间流，按发布时间倒序，每页 10 篇
- 顶部可按分类筛选（显示各分类文章数与分类色），筛选后依旧保持时间倒序
- 分页沿用 RSSOK 全站文章的样式：`‹ 1 2 3 … N ›`，页码越界自动收敛到最后一页，第一页用干净地址
- 聚合页与最新文章页共用页头页脚，顶栏互相有入口；文章可直接打开跳转页、点订阅源名进源站
- 同一篇文章被多个收藏源同时收录时按 guid 去重，只显示一条
- 新增过滤器：`rssok_latest_per_page`（每页条数）、`rssok_latest_max_items`（单页最多聚合条数）
- 顶栏新增 GitHub 图标按钮（外链新窗口打开，带 `noopener noreferrer nofollow`），指向插件仓库
- 页脚版权行下方补「由 RSSOK！提供技术支持。」，RSSOK！可点进平台首页

### 修复

- 最新文章页与 Typecho 版对齐版式：大标题、篇数胶囊、分类筛选条、摘要截断、「摘要」按钮、页码与「第 x–y 篇 / 共 N 篇」统计行
- 同一个订阅源重复收录同一篇稿子（guid 不同、标题与摘要相同）时只保留最新一条，分类角标同步按去重后的数量统计
- 修复最新文章页空状态读取未定义变量 `$has_config` 的隐患

### 说明

- 只聚合「你自己收藏夹里的订阅源」的文章，不会去平台抓别的站点

## [1.2.3] - 2026-12-07

### 变更

- 卡片文章标题改为直达 Feed 里的 `<rssok:go-url>` 跳转页，点开即跳原文，不再先进 RSSOK 摘要页；条目没有 go 地址时自动回退 `summary-url`，再回退 `<link>`
- Feed 解析新增 `go` / `summary` 字段，链接只放行 http、https，异常协议（如 `javascript:`）直接丢弃
- 缓存数据结构加版本号（`Feed::CACHE_SCHEMA`），升级后旧缓存自动作废重抓，无需手动清缓存

## [1.2.2] - 2026-12-07

### 变更

- 设置页帮助链接改指向插件 GitHub 仓库：新增「GitHub」「查看详细教程」两个入口，教程、更新日志、问题反馈统一在仓库里，不再跳转外部文档站
- 新增 `rssok_github_url` 过滤器，二次分发时可替换仓库地址

## [1.2.1] - 2026-12-07

### 新增

- `languages/rssok.pot`：48 条界面文案的翻译模板，含文件行号引用
- `LICENSE`（GPL-2.0）、`CHANGELOG.md`、`.gitattributes`
- GitHub Actions 工作流：打 tag 自动打包并挂到 Release
- README 重写为完整使用教程，配图全部本地化

### 改进

- 移除全部 `@` 错误抑制符，新增 `Files` 安全封装类；文件写入、重命名、图片解码失败时返回明确结果，不再向错误日志写无意义警告
- 卸载改用 `WP_Filesystem`，宿主禁用直连文件系统时自动退回原生递归删除
- 「加载更多」按钮的「加载中 / 加载失败」文案改由模板注入，可翻译
- 「未分类」兜底文案纳入 i18n

### 兼容性

- 全部 PHP 文件通过 7.4 / 8.3 / 8.5 语法校验
- 无数据库结构变更，无破坏性改动，可直接覆盖升级

## [1.2.0] - 2026-12-07

### 重要

- **配置改存 `rssok_settings` option，缓存改存 `wp-content/uploads/rssok-cache/`**：插件目录可以整个替换，只读插件目录的站点也能正常工作
- 旧版本 `data/settings.php` 在首次加载时自动迁移并删除，旧 `cache/` 目录一并清理

### 修复

- 缓存无并发保护：源站故障时冷缓存会白屏等待约 20 秒，且所有并发请求一起回源。改为「一个请求刷新 + 其余读旧数据」的 stale-while-revalidate 策略，失败时旧缓存兜底
- 图标抓取缺少 URL 校验，可被构造成访问内网的探测请求（SSRF）；且解码前无尺寸上限，可被图片炸弹打爆内存。加入 `wp_http_validate_url()`、512 KB 体积上限、512×512 像素上限
- 前台 AJAX 无 nonce 校验，任何页面都能批量拉取卡片数据
- `?rssok` 会劫持站内任意 URL（例如 `/feed/?rssok=1` 会把 RSS 顶成 HTML）。改为只在首页与 `/rssok` 生效
- 缓存文件可被公网直接下载；改为带站点盐值的哈希文件名，目录内附 `index.php` 与 `.htaccess`
- 卸载不彻底，残留 options、临时数据、缓存与旧目录；改为多站点遍历清理
- 与 wp.org 同名插件冲突风险，头部加 `Update URI: false`

### 改进

- 图标主色改为并发预热（`Requests::request_multiple`），冷缓存首屏从 3.8 s 降到 0.97 s
- 页面输出 `Cache-Control: public, max-age=60`（`rssok_page_cache_ttl` 可调）
- 全量国际化，新增 `Domain Path`
- 去掉内联 `onerror` 与 150 ms 轮询定时器，改用事件委托 + `IntersectionObserver`
- 后台新增「缓存状态」：目录、文件数、占用体积、最近更新时间、有效期、不可写告警
- 平台域名收敛到一处，支持 `RSSOK_SITE` 常量与 `rssok_site_url` 过滤器覆盖

## [1.1.1] - 2026-12-07

### 修复

- PHP 8.5 弃用告警：移除 `imagedestroy()`，色相取模改用 `fmod()`

### 变更

- 平台域名迁移：`rssok.xxmd.com` → `rss.xxmd.com`

## [1.1.0] - 2026-12-06

- 从 Typecho 版完整迁移到 WordPress
- 前台统一 `?rssok` 入口，兼容未开启伪静态的站点
- 内容缓存 6 小时，设置页新增「清空缓存」

## [1.0.0] - 2026-11

- 首个可用版本
