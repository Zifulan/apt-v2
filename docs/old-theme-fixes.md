# Old theme (akseki-apt-improvement) fixes, 11 Dec 2026

The old theme is kept for the supervisor's request to show the older UI until the end of 2026.
`old-theme-fixes.patch` is the text diff against the folder the site ran until 20 Nov
(images left out). The theme itself is not stored in this repository.

- Header logo: the ASEAN emblem is now the updated 11-stalk artwork from apt-v2 (`img/asean/`),
  returned by `load_logo_svg()` as an `<img id="logo">` so `style.css` and `akseki.js` still resize it.
- Removed the unused `img/mbold.png` and `img/mboldd.png` (48 MB).
- PHP 8 warnings fixed at the source: `front-topnew4.php` line 30 (nested lists in `array_intersect`),
  `akseki_get_level_from_id()` (empty category list), `get_category()` returning a WP_Error in the news
  templates (new helper `akseki_category_or_blank()`), `detail.php` and `sidebar-breadcrumb.php`
  (category not found). Empty "Level:" / "Pillar:" rows are no longer printed for posts with no level.
- WordPress 6.7 notice fixed: `register_nav_menus()` now runs on `after_setup_theme`.
- `akseki.js` no longer throws when the menu or logo element is missing.
- Not fixed, hidden by the `apt-quiet-old-theme` plugin if they appear: anything this test did not reach.

Added 11 Dec 2026 (v1.1 of the patch plugin):
- `sidebar-mechanisms.php`: a topic slug with no category no longer reads a property of false (line 35), and `$ott_echo` is initialised (line 207).
- Years of Cooperation: counted from 1 December 1997 with an exact date difference, so it turns 29 on 1 December 2026
  (the old formula counted from 15 December with a 365.2425-day year and showed 28 until 2 Dec 2027 minus a day). The
  Summit Level Activities card in `front-about_bento.php` still prints the same `$years` value, as before (the 29th APT Summit was held in November 2026).

Added 11 Dec 2026 (v1.2 of the patch plugin):
- `img/mb3.webp`, the home-page hero background, replaced with the photo of the 29th ASEAN Plus Three Summit
  (the previous one was the 28th Summit, Kuala Lumpur). Same file name and size class, so no template change.

Added 11 Dec 2026 (v1.3 of the patch plugin):
- The hero background address gets `?v=<file time>` (`front-topnew4.php`), so a replaced `mb3.webp` shows at once instead of
  after the 24 h browser/CDN cache. The plugin manifest now lists earlier patched versions of a file, so a file patched by an
  older version of the plugin is updated, not skipped.

Added 17 Dec 2026 (v1.4 of the patch plugin), from a crawl of 86 live URLs (all 200, one expected 404):
- `template-parts/page-themes.php`: a topic slug that matches no category is skipped (it matched no level before either), and
  the "upcoming" lookup no longer reads `[0]` of an empty list. These printed "Undefined array key 0" on all 22 Themes pages
  and "term_id on bool" on Food, Agriculture and Forestry.
- `archive.php`: `$sidelist` is set to an empty string in the pillar branch, which is what PHP used for it before, so the
  markup is unchanged. It printed "Undefined variable $sidelist" on pillar category pages.
