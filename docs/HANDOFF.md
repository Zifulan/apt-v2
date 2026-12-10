# Handoff: where this repository came from and where things stand

Written on 4 December 2026 when the repository was rebuilt. Read this first if
you are continuing the work, in a new chat or by hand.

## Why this file exists

The original GitHub repository (`Zifulan/apt-v2`) is no longer reachable, and
the chat session that built the theme is gone. This repository was rebuilt from
what survived. Nothing from the live site is missing, but the step-by-step
history for part of the work is.

## What is in the history

| Commits | What | Reliability |
|---|---|---|
| 1 to 66 (up to `abc3a6d`, 19 Nov 2026) | The original commits, as they were | Full history |
| `8c56fd3` | Snapshot of the live theme, 3 Dec 2026 | One commit for the work of 20 Nov to 3 Dec |
| `def94c6` | `extras/apt-toolkit` brought to the deployed 1.4.0 | Matches the plugin on the live site |
| later | This file and any fixes | See `git log` |

**Hashes in `docs/interim-report-update.md`.** Commits quoted from 19 Nov on
(for example `0e4561b`, `6484ab0`, `8675397`, `e909723`, `d7660f4`, `fbc5b93`)
belong to the lost history and do not exist here. The descriptions are still
accurate; the hashes will not resolve.

## Checked against the live site (4 Dec 2026)

Six files served by https://aseanplusthree.asean.org/ were downloaded and
compared with this repository: `assets/css/apt-design.css`,
`assets/js/apt-carousel.js`, `assets/js/apt-nav.js`, `akseki.js`, `style.css`
and the toolkit's `assets/apt-toolkit.css`. All six are byte-for-byte
identical. So the snapshot is what was running on 3 Dec 2026 (08:46 UTC, the
newest file's time).

Things seen on the live site:
- The theme folder on the server is called **`apt-v2-main`**, not `apt-v2`
  (it came from a GitHub zip). WordPress saves menu locations per theme
  folder, so **do not rename it** or the menus must be set again.
- The `apt-toolkit` plugin is active (stylesheet seen at
  `/wp-content/plugins/apt-toolkit/`).
- `robots.txt` is Yoast's default: all crawlers allowed, sitemap listed.

## Layout

- **Theme:** this folder (see `README.md`, written on 19 Nov, for the file map
  and install steps; it predates the toolkit plugin).
- `extras/apt-toolkit/`: plugin 1.4.0, the members area, Agreed Language,
  Source watch, Redirects, Agenda import, Limited Access files, Indexing,
  Error log and Overview links. Installed as a **plugin**, not part of the
  theme; the theme has a fallback only if the plugin is absent.
- `extras/apt-mail/` (1.0.1), `extras/apt-pdf-search/` (1.3.1) and
  `extras/apt-link-checker/` (1.0.1): separate plugins.
- `extras/apt-local-search/`: an offline HTML page for staff, not part of the
  site.
- `extras/apt-uptime/`: a Google Apps Script (not a WordPress plugin) that
  checks the site every 5 minutes and keeps an outage log in a Google Sheet.
- `docs/`: `content-setup.md` (changes made in WordPress, not the theme),
  `how-to-update-overview.md` (editors), `interim-report-update.md` (work log
  with audits: contrast, WCAG 2.2 AA, performance, SEO) and `audits/`
  (Lighthouse reports).

To install a plugin, zip the folder so the zip contains the plugin's own
folder (for example `apt-toolkit/`), then Plugins, Add New, Upload Plugin.

## Tested on 4 Dec 2026

On a throwaway WordPress 7.1.5 site (SQLite, sample content):
- all 244 PHP files and 3 JS files pass a syntax check;
- theme and plugins activate without errors;
- 27 front-end addresses and 17 admin screens load; no console errors on the
  homepage at desktop or phone width; menu and search dialogs open and close;
- PDF search indexes a PDF and finds words inside it.

Not tested: MySQL, the Sucuri firewall, Yoast, caching, real content, Google
Analytics, email delivery, member login and Word downloads.

## Known loose ends

- `page-mechanisms.php` was a leftover (removed on `main`, not yet deployed). It declares `apt_mechpage_item()`, which
  `inc/mechanisms.php` also declares, so a page with the slug `mechanisms`
  outside `/about-apt/mechanisms/` fails with a PHP fatal error. On the live
  site that address is redirected before the template loads, so it is harmless
  today. Removing it fixes this.
- `template-parts/sidebar-breadcrumb.php` gives a PHP warning if the
  categories `summit-level-statements` or `cpr-level` do not exist. The live
  site has them. Fixed on `main`, not yet deployed.
- The link checker's background job used to run unpaced for minutes. Version 1.1.0
  (branch `link-checker-pacing`) adds a time limit, a request limit, a pause
  after each request, a run lock and a busy-server skip. Not deployed.
- PDF reading is manual on branch `pdf-manual-only` (apt-pdf-search 1.4.0, apt-toolkit
  1.4.1): saving a post does not parse PDFs and the Agreed Language background
  job is off, unless `define( 'APT_PDF_AUTO_PARSE', true );` is in `wp-config.php`.
  After adding or replacing a statement's PDF, press Index PDFs (Tools, PDF
  search) and Update the index (Members page). Not deployed.
- The News list had no page cache (live check 4 Dec: Sucuri MISS, 1 to 2 s per page,
  `cache-control: max-age=3`). `extras/apt-news-cache/` (branch `news-page-cache`) adds one:
  a plugin, uploaded from the WordPress admin. Not deployed.
- Draft pipeline (branch `draft-pipeline`): `extras/apt-draft-gateway/` (plugin) and
  `extras/apt-draft-pipeline/` (Google Apps Script, setup guide in its README). A PDF in a
  Drive folder becomes a draft post after a person approves the suggested details. Tested
  against imitations of Google; the real Google and Gemini parts need a first live trial.
- APT Figures (branch `apt-figures`): `extras/apt-figures/` (plugin) shows the ASEANstats figures: a 14-country table
  on the About page and an "in figures" page with charts. It reads the Google Sheet made by `extras/apt-data-sync/`
  (published as CSV) and keeps a saved copy. Needs the theme update in `page-about-apt.php`. Not deployed. Setup in its README.
- `extras/apt-toolkit/load.php` lists a `site-watch` module whose file is not
  in `modules/`, and does not list `briefing-pack`, whose file is there.
  Decide which is intended.
- `README.md` is from 19 Nov and does not mention the toolkit plugin or
  `apt-uptime`.
- `img/newslogo`, `img/newsthumb`, `img/front-carousel` and `img/spinner.gif`
  were removed on purpose in the 20 Nov cleanup (see the interim report notes).

## Still open (from `docs/interim-report-update.md`, as of 3 Dec)

- Correct the News menu URL in WordPress (`/news` to `/news-2/`).
- Unpublish the public login page, change the shared Limited Access password
  and protect the Limited Access files themselves.
- Confirm para 17 of the ASEAN Flag Guidelines (flags shown with Dialogue
  Partners).
- Test every theme update on a staging copy first.
- Re-upload the "SSOM-AMAF" news image as JPG or WebP.
- Check the host's page cache.
- Add the mobile share of visitors from Google Analytics.

## Keeping this safe

This repository is plain git and does not depend on any host. Keep a copy off
the machine (cloud drive, external disk), and push to more than one host if you
use one. A `git bundle` file is a complete single-file backup:
`git bundle create apt-v2.bundle --all`, restored with
`git clone apt-v2.bundle apt-v2`.
