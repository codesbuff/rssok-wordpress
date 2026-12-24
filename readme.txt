=== RSSOK ===
Contributors: feiyu
Tags: rss, feed, rssok, reader, aggregator
Requires at least: 7.1
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 1.3.2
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
* Optional attribution links (a GitHub icon button and a "Powered by RSSOK!" footer link) are disabled by default and require an explicit opt-in under Settings → RSSOK.

== External Services ==

This plugin connects to the RSSOK service to read the public favorites feed of the username configured by the site owner.

* Service: [RSSOK](https://rss.xxmd.com/)
* What is sent: the site server requests `https://rss.xxmd.com/favorites/{username}/feed.xml` using the configured username. No site URL, user data, or visitor data is included in these server-side requests.
* Terms of Use: https://rss.xxmd.com/terms
* Privacy Policy: https://rss.xxmd.com/privacy
* Disclaimer: https://rss.xxmd.com/disclaimer

Feed icons and article images referenced by that public feed may be loaded directly by the visitor's browser from the URLs provided in the feed. As with any external image, those hosts can see the visitor's IP address and browser user agent.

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

= How do I show the GitHub icon and the "Powered by RSSOK!" footer link =
Open Settings → RSSOK and enable "Show attribution links in the front end". Both are hidden by default.

= I want to use another RSSOK site =
Add `define( 'RSSOK_SITE', 'https://your-domain.example' );` to `wp-config.php`, or use the `rssok_site_url` filter. No code changes are needed.

= Where is the cache directory =
`wp-content/uploads/rssok-cache/`. The settings page shows the real path, file count, and size.

**Data and privacy**

* No visitor tracking and no cookies. The browser only stores a local preference for day/night mode.
* The server requests the public RSSOK feed for the configured username only. Nothing is sent to RSSOK beyond that feed URL.
* Images referenced by the feed (feed icons and article images) are loaded by the visitor's browser from the URLs in the feed; those external hosts may log standard request data such as IP address and user agent.
* Uninstalling removes settings, cache, and temporary data.

== Screenshots ==

1. Front-end aggregated reading page.
2. Settings page.

== Changelog ==

= 1.3.2 =
* Added an opt-in "Show attribution links in the front end" setting. The GitHub icon button and "Powered by RSSOK!" footer link are now hidden by default, matching WordPress.org Guideline 10.
* Added an External Services section with links to the RSSOK Terms of Use, Privacy Policy, and Disclaimer, and clarified how feed images are loaded.
* Removed the remote `file_get_contents()` fallback; feed requests now use the WordPress HTTP API only.
* Updated admin labels to RSSOK for consistency and added `nofollow` to the remaining external links on the front end.

= 1.3.1 =
* Plugin Check cleanup for WordPress.org submission: removed hidden repository files from the package, removed the unsupported Update URI header, removed deprecated load_plugin_textdomain(), switched to wp_is_writable(), and enqueued front-end CSS/JS through WordPress.
* Renamed the plugin to RSSOK, updated readme metadata to English and "Tested up to: 7.2".
* Prefixed template variables, sanitized admin/AJAX/server inputs, and kept all front-end behavior unchanged.

= 1.3.0 =
* Added the Latest Articles page at `/rssok/latest`: only articles from your own favorited feeds, newest first, 10 per page, with category filters and numbered pagination.
* Layout aligned with the Typecho edition: large title, count pill, category filter bar, excerpt truncation, summary button, and result range.
* Deduplicates articles across feeds by guid and within the same feed by title and description.
* Added the `rssok_latest_per_page` and `rssok_latest_max_items` filters.
* Older releases are documented in `changelog.txt`.

== Upgrade Notice ==

= 1.3.2 =
Adds an opt-in setting for front-end attribution links; both are hidden by default after upgrading. Recommended for WordPress.org submission.

= 1.3.1 =
WordPress.org Plugin Check compliance and metadata updates. Front-end behavior is unchanged; no settings changes are required.

= 1.3.0 =
Adds the Latest Articles page at /rssok/latest with category filters and pagination. Works automatically after upgrading.