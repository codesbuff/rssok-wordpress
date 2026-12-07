# 更新日志

本文件记录所有值得注意的改动。版本号遵循 [语义化版本](https://semver.org/lang/zh-CN/)。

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
