=== RSSOK ===
Contributors: feiyu
Tags: rss, feed, rssok, reader, aggregator
Requires at least: 7.1
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 1.3.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Turn a public RSSOK favorites list into a clean, responsive, theme-independent reading page with a latest-articles view.

== Description ==

RSSOK reads the public favorites feed of an RSSOK user and renders its subscriptions as card-based pages. The front end is rendered independently of the active theme, includes day/night modes, category navigation, and a latest-articles page sorted by publish time.

**Features**

* Enter a username only; no scraping, registration, or post creation.
* Cards grouped by category, with per-category "Load more" paging.
* Feed icons are sampled for an accent color, with a built-in palette as fallback.
* Settings are stored in the options table and cache files live in the uploads directory, so plugin updates never lose configuration.
* Cache defaults to 6 hours; when expired only one request refreshes it while other visitors receive stale data, keeping the page fast if the upstream is unavailable.
* With pretty permalinks the entry is `/rssok`; without them it falls back to `/?rssok`.
* Front-end output does not depend on or get affected by the current theme.

**Data and privacy**

* No visitor tracking and no cookies (only a local browser preference for day/night mode).
* The server only requests the public RSSOK feed for the configured username; nothing is sent to third parties.
* Uninstalling removes settings, cache, and temporary data.

== Installation ==

1. Upload the `rssok` folder to `/wp-content/plugins/`, or upload the zip under Plugins → Add New.
2. Activate "RSSOK".
3. Go to Settings → RSSOK and enter your RSSOK username (letters or numbers, not a display name).
4. Open the front-end URL shown on the settings page.

== FAQ ==

= The page says no username is configured =
Enter a username on the plugin settings page first.

= The page says the favorites are not public =
Make the favorites list public on the RSSOK platform.

= I changed the username but the page looks the same =
Saving settings clears the cache automatically; you can also click "Clear cache" on the settings page.

= I want to use another RSSOK site =
Add `define( 'RSSOK_SITE', 'https://your-domain.example' );` to `wp-config.php`, or use the `rssok_site_url` filter. No code changes are needed.

= Where is the cache directory =
`wp-content/uploads/rssok-cache/`. The settings page shows the real path, file count, and size.

== Screenshots ==

1. Front-end aggregated reading page.
2. Settings page.

== Changelog ==

= 1.3.1 =
* Plugin Check cleanup for WordPress.org submission: removed hidden repository files from the package, removed the unsupported Update URI header, removed deprecated load_plugin_textdomain(), switched to wp_is_writable(), and enqueued front-end CSS/JS through WordPress.
* Renamed the plugin to RSSOK, updated readme metadata to English and "Tested up to: 7.2".
* Prefixed template variables, sanitized admin/AJAX/server inputs, and kept all front-end behavior unchanged.

= 1.3.0 =
* Added the Latest Articles page at `/rssok/latest`: only articles from your own favorited feeds, newest first, 10 per page, with category filters and numbered pagination.
* Layout aligned with the Typecho edition: large title, count pill, category filter bar, excerpt truncation, summary button, and result range.
* Deduplicates articles across feeds by guid and within the same feed by title and description.
* Added a GitHub icon button in the top bar and a "Powered by RSSOK!" link in the footer.
* Added the `rssok_latest_per_page` and `rssok_latest_max_items` filters.

= 1.2.3 =
* Card titles now link directly to the `<rssok:go-url>` redirect page instead of the summary page.
* Feed parsing adds `go` and `summary` fields, allowing only http and https links.
* Added a cache structure version so stale caches refresh automatically after upgrades.

= 1.2.2 =
* Settings page help links now point to the plugin GitHub repository (GitHub and tutorial entries).
* Added the `rssok_github_url` filter for redistributors.

= 1.2.1 =
* Removed all `@` error suppression and added a safe Files wrapper that returns explicit results on failure.
* Uninstall now uses `WP_Filesystem` with a native fallback.
* Load-more button labels are injected from templates and translatable; the Uncategorized fallback is translatable too.
* Added `languages/rssok.pot`, `LICENSE`, `CHANGELOG.md`, `.gitattributes`, and a GitHub Actions release workflow.
* Rewrote README as a full usage guide with local images.
* All files pass PHP 7.4 / 8.3 / 8.5 syntax checks.

= 1.2.0 =
* Moved settings to the options table and cache to the uploads directory, supporting read-only plugin directories.
* Legacy `data/settings.php` is migrated automatically on first load.
* Added cache locking and stale-while-revalidate fallback so upstream failures no longer block the page.
* Cache file names include a site-salt hash; cache directory ships index.php and .htaccess fallbacks.
* Icon fetching validates URLs (blocking private networks and bad schemes), enforces size and pixel limits, and mitigates SSRF and image memory bombs.
* Feed and fallback requests enforce response size limits; XML parsing uses LIBXML_NONET.
* Added a nonce check to the front-end load-more AJAX request.
* Fixed `?rssok` hijacking other site pages such as `/feed/?rssok=1`.
* Added a 60-second client cache header for front-end pages, configurable via `rssok_page_cache_ttl`.
* Full internationalization with text domain and Domain Path.
* Removed inline onerror and a 150ms polling timer; switched to events and IntersectionObserver.
* Uninstall now handles multisite, options, temporary data, cache, and legacy folders.
* Centralized the platform domain in `Plugin::SITE` with constant and filter overrides.

= 1.1.1 =
* Migrated the platform domain from rssok.xxmd.com to rss.xxmd.com.
* Fixed PHP 8.5 deprecation warnings by removing imagedestroy() and using fmod() for hue wrapping.

= 1.1.0 =
* Initial WordPress port of the Typecho edition.
* Front-end entry uses `?rssok` for sites without pretty permalinks.
* Content cache lasts 6 hours; settings page adds "Clear cache".

== Upgrade Notice ==

= 1.3.1 =
WordPress.org Plugin Check compliance and metadata updates. Front-end behavior is unchanged; no settings changes are required.

= 1.3.0 =
Adds the Latest Articles page at /rssok/latest with category filters and pagination. Works automatically after upgrading.

= 1.2.3 =
Card titles open the redirect page directly; stale cache refreshes automatically after upgrading.

= 1.2.2 =
Settings help links point to the GitHub repository. Recommended update.

= 1.2.1 =
Code cleanup and packaging release with no functional changes. Recommended for all sites.

= 1.2.0 =
Settings and cache move out of the plugin directory; usernames are preserved after upgrading. Recommended for all sites.