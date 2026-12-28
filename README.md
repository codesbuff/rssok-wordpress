# RSS 聚合阅读器（RSSOK for WordPress）

[![Version](https://img.shields.io/badge/version-1.3.4-blue.svg)](CHANGELOG.md)
[![WordPress](https://img.shields.io/badge/WordPress-7.1%2B-21759b.svg)](https://wordpress.org/)
[![PHP](https://img.shields.io/badge/PHP-8.0%2B-777bb4.svg)](https://www.php.net/)
[![License](https://img.shields.io/badge/license-GPL--2.0--or--later-green.svg)](LICENSE)

一个 WordPress 插件：**填一个 [RSSOK](https://rss.xxmd.com) 用户名，就得到一个漂亮、免维护的 RSS 聚合阅读页。**

不用写代码、不用配主题、不用维护服务器端的抓取任务。你的收藏夹更新了，页面自动跟着更新。

![亮色模式](docs/images/demo-light.png)

![暗色模式](docs/images/demo-dark.png)

下面这张是本插件装在 WordPress 站点上的实际渲染效果（1440px 宽，自动适配手机）：

![插件前台效果](docs/images/plugin-front.png)

---

## 目录

- [它解决什么问题](#它解决什么问题)
- [功能特性](#功能特性)
- [环境要求](#环境要求)
- [安装](#安装)
- [配置教程（三步）](#配置教程三步)
- [访问你的聚合页](#访问你的聚合页)
- [最新文章页](#最新文章页)
- [缓存与性能](#缓存与性能)
- [自定义](#自定义)
- [常见问题](#常见问题)
- [目录结构](#目录结构)
- [参与开发](#参与开发)
- [更新日志](#更新日志)
- [许可协议](#许可协议)

---

## 它解决什么问题

自己做一个 RSS 阅读站，通常要装一堆插件、配 Cron 抓取、处理图片和缓存，还要忍受主题冲突和样式错乱。

这个插件的思路是把重复劳动交给 RSSOK 平台：平台负责抓取、去重、排序，插件只负责**渲染**。所以插件很轻——它不抓网页正文、不建自定义数据表、不跑定时任务，只请求 RSSOK 公开收藏 Feed（以及 Feed 里的图标地址）并缓存结果。

适合这些场景：

- 个人博客加一个「我在读什么」页面
- 团队内部做一个行业信息聚合看板
- 把收藏的 20 个网站做成一个按时间排序的信息流

## 功能特性

- **零维护**：只填用户名，更新全在平台侧完成，插件不用动
- **按源聚合**：每个网站一个卡片，卡片内按时间倒序列出最新 10 篇
- **标题直达原文**：卡片标题走 Feed 里的 `<rssok:go-url>` 跳转页，点开即跳原文，不经过摘要页
- **最新文章页**：全部收藏源合成一条时间流，分类筛选 + 分页，每页 10 篇
- **顶栏入口**：首页 / RSSOK / 最新文章三个导航，右侧是日夜切换；手机端收进可键盘操作的折叠菜单；GitHub 仓库图标默认关闭，可在设置页显式开启（符合 WordPress.org 指南第 10 条）
- **分类分组**：你在平台怎么分类，页面就怎么分组，分类内按最近更新时间排序
- **图标取色**：从 Feed 里的公开图标地址下载图标并提取主色，作为卡片强调色（带并发预热与失败回落）
- **暗色模式**：默认跟随系统并实时同步，也可手动切换，按钮名称随当前状态变化；切换时不会产生整页过渡拖影；无 JS 时主题也能跟随系统
- **加载更多**：点击按钮用 AJAX 分批加载，不刷新页面；结果与失败状态有读屏播报，按钮隐藏时焦点移到新加载的卡片
- **自带缓存**：6 小时文件缓存 + 刷新锁 + 旧数据兜底，源站抖动不会白屏
- **不侵入主题**：整页独立渲染，复用站点页头页脚逻辑，不依赖主题 CSS
- **可分发**：配置存 options、缓存在 uploads，插件目录只读也能正常工作；支持多站点
- **可翻译**：界面文案全部走 text domain，自带 `languages/rssok.pot`
- **无障碍适配**：跳到主内容链接、键盘可操作（展开菜单自动聚焦首项、Esc 关闭并回焦）、`prefers-reduced-motion` 回退、主要交互控件约 44px 触控热区（极窄屏分页自适应收窄，正文链接满足 24px 最小高度）、320px 窄屏不溢出，浅色与暗色主题的文字对比度均达到 4.5:1

## 环境要求

| 项目 | 要求 |
|---|---|
| WordPress | 7.1 或更高（已在 7.2 上验证） |
| PHP | 8.0 或更高（已在 8.3 / 8.5 上校验） |
| 扩展 | SimpleXML（解析 Feed，缺失时无法启用插件）；GD 可选，启用后才提取图标主色，否则使用内置配色 |
| 目录权限 | `wp-content/uploads` 可写（缓存写在这里） |

## 安装

**方式一：后台上传（推荐）**

1. 到本仓库的 **Releases** 页面下载 `rssok-x.y.z.zip`
2. 后台 → 插件 → 安装插件 → 上传插件 → 选择 zip → 立即安装
3. 启用插件

**方式二：FTP / 面板上传**

把 `rssok` 整个目录传到 `wp-content/plugins/`，然后在后台插件列表里启用。

**方式三：WP-CLI**

```bash
wp plugin install rssok-1.3.4.zip --activate
```

启用后从「设置 → RSSOK」进入设置页（插件列表里也有「设置」快捷链接）。

## 配置教程（三步）

### 第一步：拿到你的 RSSOK 用户名

用户名不是昵称。登录 [RSSOK 平台](https://rss.xxmd.com) 后，在 [个人中心](https://rss.xxmd.com/user?tab=profile) 查看或设置用户名。

注意：**用户名 180 天内只能改一次**，想好再改。只允许英文字母和数字。

### 第二步：把收藏夹设为公开

打开「我的收藏」页面，点标题旁的「已公开」按钮切换到公开状态。只有公开的收藏夹，插件才读得到。

![公开收藏夹](docs/images/favorites.png)

顺手把感兴趣的站点收藏进去，页面就会有内容了。

### 第三步：在 WordPress 里填用户名

后台 → 设置 → RSSOK，填入用户名，保存（可选勾选「在前台显示 RSSOK 技术支持链接与 GitHub 图标按钮」，默认不勾选）。

首次安装还没有用户名时，设置页会显示可关闭的演示提示，点击「使用演示用户 jiuxiangce」即可保存演示账号并快速预览；也可以手动填入 `jiuxiangce`。提示只在插件设置页出现，关闭后按管理员账号记住。

![插件设置页](docs/images/admin-settings.png)

设置页下面还会显示缓存状态：缓存目录、文件数、占用空间、最近更新时间、有效期；目录不可写时，页面顶部提示与行内红字只在 RSSOK 设置页出现，顶部提示可在当前页面关闭。

## 访问你的聚合页

- 伪静态正常：`https://你的域名/rssok`
- 没开伪静态：`https://你的域名/?rssok=1`（同样可用，也会自动识别 `/index.php/rssok`）

想让它出现在导航菜单里：外观 → 菜单 → 自定义链接，URL 填 `/rssok`，链接文字随意。

页面是独立渲染的，不套主题模板，所以换主题不会影响它的样子；它会读取站点名称、时区和日期格式。

## 最新文章页

除按源聚合的卡片页，插件还提供一个「全站时间流」页面：把你收藏的**所有订阅源**的文章合成一条列表，按发布时间倒序，每页 10 篇。

- 伪静态正常：`https://你的域名/rssok/latest`
- 没开伪静态：`https://你的域名/?rssok=latest`
- 分类筛选：`/rssok/latest?cat=技术`（点页面顶部的分类按钮即可）
- 翻页：`/rssok/latest?paged=2`，页码形如 `‹ 1 2 3 … N ›`

![最新文章页](docs/images/latest.png)

手机端是同一套版式：日期移到标题下方，分类筛选条可横向滑动。

![最新文章页移动端](docs/images/latest-mobile.png)

几点说明：

- 数据就是你自己收藏夹里的那些源，不会去平台抓你没收的站点。
- 同一篇文章被多个源同时收录时按 `guid` 去重；同一个源里重复收录的同一篇稿子（guid 不同但标题、摘要一致）也只留一条。
- 标题点开直接走 RSSOK 的 `go` 跳转页（和卡片页一致），右侧「摘要」小按钮进站内摘要页，点订阅源名字进源站首页。
- 每页条数可用 `rssok_latest_per_page` 过滤器改；单页聚合上限是 `rssok_latest_max_items`（默认 3000，收藏源特别多时才需要调）。

```php
// 每页 20 篇文章
add_filter( 'rssok_latest_per_page', function () { return 20; } );
```

## 缓存与性能

插件把聚合结果缓存成 JSON 文件，位置在：

```
wp-content/uploads/rssok-cache/
├── index.php                 # 目录访问兜底
├── .htaccess                 # Apache 下禁止直接访问
├── feed-<hash>.json          # 聚合数据
└── icon-color-<hash>.json    # 图标主色
```

`<hash>` 由站点盐值参与计算，外人无法凭 Feed 地址推算缓存路径。

| 机制 | 说明 |
|---|---|
| 有效期 | 6 小时（`rssok_cache_ttl` 可改） |
| 过期刷新 | 只有一个请求去回源，其余请求立刻拿旧数据，不排队等 |
| 回源失败 | 继续用旧缓存，页面不会突然空掉 |
| 写入方式 | 临时文件 + rename，避免并发读到半截 JSON |
| 自动清理 | 1% 概率顺带清理：数据 30 天、图标色 120 天、临时文件 1 小时 |
| 图标主色有效期 | 取到颜色缓存 30 天；未取到颜色缓存 7 天后重试 |
| 手动清理 | 设置页「清空缓存」按钮 |

参考实测（PHP 8.5 / 20 个源 / 约 330 篇文章）：冷缓存首屏约 1 s，热缓存约 0.4 s，其中 WordPress 自身引导约 0.2 s；Feed 抓取约 0.5 s、解析约 3 ms。

## 自定义

### 换 RSSOK 平台域名

插件默认指向 `https://rss.xxmd.com`，两种方式可以覆盖，不用改代码：

```php
// 方式一：在 wp-config.php 里定义常量
define( 'RSSOK_SITE', 'https://rss.example.com' );

// 方式二：在主题 functions.php 或插件里挂过滤器
add_filter( 'rssok_site_url', function () {
    return 'https://rss.example.com';
} );
```

### 过滤器一览

| 过滤器 | 默认值 | 作用 |
|---|---|---|
| `rssok_site_url` | `https://rss.xxmd.com` | 平台地址 |
| `rssok_cache_ttl` | `21600` | 聚合数据缓存秒数，设 0 表示每次都回源 |
| `rssok_page_cache_ttl` | `60` | 页面 `Cache-Control` 秒数，设 0 关闭 |
| `rssok_per_page` | `6` | 「加载更多」每次加载的网站数 |
| `rssok_color_budget` | `8` | 单次请求最多解析几个图标主色 |
| `rssok_latest_per_page` | `10` | 「最新文章」每页篇数 |
| `rssok_latest_max_items` | `3000` | 「最新文章」单页聚合上限 |
| `rssok_github_url` | `https://github.com/codesbuff/rssok-wordpress` | 插件仓库地址，二次分发时可替换 |

## 常见问题

**页面显示「收藏夹未公开」**
去 RSSOK 平台的「我的收藏」把状态切成公开，再回后台点一次「清空缓存」。

**页面显示「尚未配置用户名」**
设置页还没填用户名，或者填的字符不合法（只允许字母和数字）。首次预览可以直接使用设置页的演示用户 `jiuxiangce`，之后再替换为自己的用户名。

**后台出现「缓存目录不可写」提示**
`wp-content/uploads` 没有写权限。给 PHP 运行用户写权限，或把 uploads 目录权限调到 755/775。顶部警告只在 RSSOK 设置页显示且可在当前页面关闭，缓存状态处的红字会一直保留到目录可写。

**升级插件会不会丢配置？**
不会。1.2.0 起配置存 options 表，缓存存 uploads，插件目录可以整个替换。从 1.1.x 升级时，旧的 `data/settings.php` 会自动迁移并删除。

**能用在多站点吗？**
能。每个子站有独立配置和独立缓存；网络停用/删除插件时会遍历所有子站清理数据。

**图标不显示或者只有灰色圆点？**
图标是从 Feed 里带的地址下载的。目标站返回 403、图片过小、或是低饱和度图标时，插件会回落到主题配色，这是预期行为。

**会不会收集或上传我的数据？**
不会。插件不加载统计代码，也不保存访客 Cookie；只按你在设置页填写的用户名抓取 RSSOK 公开收藏 Feed，并为提取图标主色请求 Feed 中携带的公开图标 URL，不会附带站点或访客数据。文章图片由访客浏览器直接加载，目标站可能记录常规访问日志（如 IP、User-Agent）。

**会不会拖慢整站？**
只在你访问 `/rssok` 时运行，其它页面零开销。缓存齐全时一次渲染大约几十毫秒。

## 目录结构

```
rssok/
├── rssok.php                       # 插件入口、常量、加载
├── includes/
│   ├── class-rssok-plugin.php      # 生命周期、升级、路由规则
│   ├── class-rssok-settings.php    # 配置读写、校验、旧版迁移
│   ├── class-rssok-feed.php        # 抓取、解析、缓存、GC
│   ├── class-rssok-front.php       # 前台渲染、图标取色、AJAX
│   ├── class-rssok-admin.php       # 后台设置页
│   └── class-rssok-files.php       # 文件操作安全封装
├── views/
│   ├── home.php                    # 聚合页模板
│   ├── latest.php                  # 最新文章页模板
│   ├── card.php                    # 单个网站卡片
│   └── partials/
│       ├── head.php                # 页头、顶栏、主题初始化
│       └── foot.php                # 页脚与脚本输出
├── assets/
│   ├── style.css
│   ├── rssok.js
│   ├── logo.png
│   └── favicon.ico
├── languages/
│   └── rssok.pot
├── docs/images/                    # README 用的截图
├── .github/workflows/release.yml   # 打 tag 自动打包并挂到 GitHub Release
├── uninstall.php
├── README.md                       # 中文使用说明（仓库）
├── readme.txt                      # WordPress 插件目录格式（英文）
├── CHANGELOG.md                    # 当前版本更新日志
├── changelog.txt                   # 1.3.1 之前的历史更新日志
└── LICENSE
```

## 参与开发

```bash
git clone https://github.com/codesbuff/rssok-wordpress.git rssok
```

- 代码风格：WordPress Coding Standards，命名空间 `RSSOK`，函数前缀 `rssok_`
- 提交前检查：PHP 8.3/8.5 逐文件 `php -l`、`node --check assets/rssok.js`、WordPress Plugin Check（需覆盖运行时入口）
- 发版流程：同步更新 `rssok.php` 头部版本号与 `RSSOK_VERSION`、`readme.txt` 的 Stable tag/Changelog/Upgrade Notice、`README.md` 的版本徽章与安装示例、`CHANGELOG.md`，重新生成 `languages/rssok.pot` 后执行检查；随后打 `vX.Y.Z` tag 并推送，GitHub Actions 会生成 `rssok-<version>.zip` 挂到 Release。zip 里不含 `.git`、`docs`、`.github`、`README.md`、`CHANGELOG.md` 等开发文件

## 更新日志

见 [CHANGELOG.md](CHANGELOG.md)。

## 许可协议

GPL-2.0-or-later，见 [LICENSE](LICENSE)。