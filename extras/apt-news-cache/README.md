# APT News Cache

A page cache for the News list only: `/news-2/`, its numbered pages
(`/news-2/page/40/`) and its filter links (`?pillar=ec&level=summit&yr=2019`).

Without it, every visit to a News page runs WordPress in full (1 to 2 seconds
on the live site, measured on 4 Dec 2026), and crawlers request thousands of
them. With it, a stored copy is sent in a few milliseconds, before the other
plugins, the theme and the database queries load.

## Install

Plugins, Add New, Upload Plugin, choose the zip, Activate. No settings. The
cache folder is created by itself: `wp-content/cache/apt-news/`.

## What is cached

- Only the News list, only for visitors who are not logged in (no login,
  password or comment cookie), only GET and HEAD requests.
- Only the filter parameters `pillar`, `level` and `yr` with valid values.
  `utm_*`, `fbclid`, `gclid` and `msclkid` are ignored. Any other parameter
  means the page is not cached.
- Only answers with status 200 that contain at least one news item and set no
  cookie. A page number past the end (an empty list) is never stored.
- At most 4000 pages (under 50 MB, stored gzipped).

## When it is cleared

- Automatically, whenever a post or page is saved, published, trashed or
  deleted, a category, menu or image changes, a plugin or the theme is
  activated or updated, or a relevant site setting changes.
- Automatically when the theme's files that make up the page change on disk
  (a deploy), and after 6 hours.
- By hand: **Clear News cache** in the admin bar (editors), or
  `wp eval 'apt_nc_purge();'`.

The first visit after a clear builds the page again. A visit in the same
second as a clear may build it once more; that is harmless.

## How to see it working

    curl -I https://aseanplusthree.asean.org/news-2/

The answer has `X-APT-Cache: MISS` the first time and `X-APT-Cache: HIT` after
that. Responses also carry `Cache-Control: public, max-age=300`, which lets
the website firewall keep its own copy for 5 minutes.

## Settings (in wp-config.php, all optional)

| Constant | Default | What it does |
|---|---|---|
| `APT_NEWS_CACHE` | `true` | `false` switches the cache off |
| `APT_NEWS_CACHE_TTL` | 21600 (6 h) | Longest a page is kept |
| `APT_NEWS_CACHE_MAX_FILES` | 4000 | Most pages stored |
| `APT_NEWS_CACHE_MAX_AGE` | 300 | `Cache-Control` max-age sent; `0` sends none |

## Good to know

- Other layers keep their own copies: WP Super Cache and the Sucuri firewall.
  After a change, a copy held by the firewall can be up to 5 minutes old
  (the max-age above); clear the firewall's cache if it must be immediate.
- Deactivating the plugin stops it at once. The stored files are harmless;
  delete `wp-content/cache/apt-news/` if you want the space.
- Pages are the same for everyone. If a News page ever shows something
  personal (a login-based block), it must not be cached: tell the developer.
