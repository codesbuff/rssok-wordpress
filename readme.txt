=== RSSOK ===
Contributors: feiyu
Tags: rss, feed, rssok, reader, aggregator
Requires at least: 7.1
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 1.3.4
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
* New installations can preview the plugin in one click with the built-in demo user `jiuxiangce`, or by entering that username manually.
* Mobile navigation menu with keyboard focus management, system-aware dark mode with live OS sync and manual override, state-aware theme toggle labels, reduced-motion support, skip link, larger touch targets, and screen-reader announcements for load-more results.
* Invalid usernames are reported inline next to the field while preserving the submitted value and checkbox state.

== External Services ==

This plugin connects to the RSSOK service to read the public favorites feed of the username configured by the site owner.

* Service: [RSSOK](https://rss.xxmd.com/)
* What is sent: the site server requests `https://rss.xxmd.com/favorites/{username}/feed.xml` using the configured username. No site URL, user data, or visitor data is included in these server-side requests.
* Feed icons: when sampling icon accent colors, the site server may also request the public icon URLs included in that feed. These requests only fetch the image bytes and do not send any site or visitor data; results are cached in the uploads directory.
* Demo data: the public username `jiuxiangce` is provided as an optional testing account using the same feed URL pattern. It is only used if the site owner chooses the demo button or enters that username.
* Terms of Use: https://rss.xxmd.com/terms
* Privacy Policy: https://rss.xxmd.com/privacy
* Disclaimer: https://rss.xxmd.com/disclaimer

Feed icons and article images referenced by that public feed may also be loaded directly by the visitor's browser from the URLs provided in the feed. As with any external image, those hosts can see the visitor's IP address and browser user agent.

== Installation ==

1. Upload the `rssok` folder to `/wp-content/plugins/`, or upload the zip under Plugins → Add New.
2. Activate "RSSOK".
3. Go to Settings → RSSOK and enter your RSSOK username (letters or numbers, not a display name). For a quick preview without an account, click "Use demo user jiuxiangce" or enter `jiuxiangce` manually.
4. Open the front-end URL shown on the settings page.

== FAQ ==

= How can I quickly preview the plugin? =
Go to Settings → RSSOK and click "Use demo user jiuxiangce", or enter `jiuxiangce` in the username field and save. Then open `/rssok` or `/rssok/latest`. The demo data comes from a public RSSOK favorites feed and can be replaced with your own username at any time. The demo prompt is shown only on the plugin settings page and can be dismissed.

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
* The server requests the public RSSOK feed for the configured username. To extract icon accent colors, it may also fetch the public icon URLs included in that feed; no other data is sent to RSSOK or those image hosts.
* Images referenced by the feed (feed icons and article images) are loaded by the visitor's browser from the URLs in the feed; those external hosts may log standard request data such as IP address and user agent.
* Uninstalling removes settings, cache, and temporary data.

== Screenshots ==

1. Front-end aggregated reading page (light and dark modes).
2. Settings page with caching status.

== Changelog ==

= 1.3.4 =
* Added a working mobile navigation menu with keyboard support: focus moves to the first menu item when opened, Escape closes and returns focus, and outside clicks close it.
* Dark mode now follows the system preference without JavaScript, stays in sync when the system preference changes, and still supports a manual override with state-aware accessible labels. Page-wide transition flicker is suppressed while switching.
* Accessibility: added a skip link and `<main>` landmarks, reduced-motion fallbacks for CSS and smooth scrolling, larger touch targets, and improved contrast for muted text, active navigation, category filters, current pagination, and decorative initials in both color schemes.
* Long site names truncate with an ellipsis at 320px without pushing toolbar buttons off screen.
* Load-more keeps keyboard focus while loading, exposes aria-busy, announces results and errors through a persistent status region, and moves focus to the first newly loaded card when the button is hidden.
* Invalid usernames are reported inline, keep the entered value and checkbox state, and focus the field with aria-invalid and aria-describedby.
* Environment warnings are shown only on the RSSOK settings screen and can be dismissed locally.
* Removed the last inline onerror handler from the latest-articles cover image; image errors now use delegated handling plus an initial scan for images that failed before the script loaded, keeping strict CSP compatibility.
* Updated the translation template with translator comments and placeholder-aware load-more count labels.

= 1.3.3 =
* Added a dismissible demo-user prompt on the RSSOK settings page. When no username is configured, administrators can click "Use demo user jiuxiangce" to save the public demo account and preview the front end immediately.
* The prompt appears only on the plugin settings page, requires an explicit click, and stores dismissal per administrator.
* Updated readme with quick-preview instructions and demo data details.

= 1.3.2 =
* Added an opt-in "Show attribution links in the front end" setting. The GitHub icon button and "Powered by RSSOK!" footer link are now hidden by default, matching WordPress.org Guideline 10.
* Added an External Services section with links to the RSSOK Terms of Use, Privacy Policy, and Disclaimer, and clarified how feed images are loaded.
* Removed the remote `file_get_contents()` fallback; feed requests now use the WordPress HTTP API only.
* Updated admin labels to RSSOK for consistency and added `nofollow` to the remaining external links on the front end.

= 1.3.1 =
* Plugin Check cleanup for WordPress.org submission: removed hidden repository files from the package, removed the unsupported Update URI header, removed deprecated load_plugin_textdomain(), switched to wp_is_writable(), and enqueued front-end CSS/JS through WordPress.
* Renamed the plugin to RSSOK, updated readme metadata to English and "Tested up to: 7.2".
* Prefixed template variables, sanitized admin/AJAX/server inputs, and kept all front-end behavior unchanged.

== Upgrade Notice ==

= 1.3.4 =
Accessibility, contrast, mobile navigation, theme syncing, and validation improvements. No settings changes are required.

= 1.3.3 =
Adds a one-click demo preview for reviewers and new installs. No settings are changed automatically.

= 1.3.2 =
Adds an opt-in setting for front-end attribution links; both are hidden by default after upgrading. Recommended for WordPress.org submission.

= 1.3.1 =
WordPress.org Plugin Check compliance and metadata updates. Front-end behavior is unchanged; no settings changes are required.