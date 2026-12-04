# APT Link Checker (WordPress plugin)

Finds broken links, missing files and broken PDFs in published posts and
pages, and lists them for administrators under **Tools → Link checker**, with
links to edit each affected post. It never changes content.

## Install

1. Zip this folder (`apt-link-checker/`).
2. **Plugins → Add New → Upload Plugin**, choose the zip, activate.
3. **Tools → Link checker → Check all links**. It works through the site in
   small batches and continues by itself; keep the tab open until "Done".

After that it re-checks in the background (a few posts every hour, each
address at most once a week), so the list stays current.

## What it checks

| Link | How | Reported as broken when |
|---|---|---|
| Files in this site's uploads (PDFs, images) | On disk, no web request | missing, empty, or a ".pdf" that isn't a PDF |
| Other pages on this site | Looked up in WordPress (posts, pages, categories, archives); never a web request to the site itself | not published (draft, private, trashed); unknown addresses go to "Check by hand" |
| Other websites | Web request (HEAD, then GET) | 404 and similar |
| Any address | Pattern check | HTML or spaces inside the address |

"Check by hand" lists addresses that didn't answer, answered 401/403/429
(often a bot block, e.g. Flickr) or a server error: they may work in a
browser.

Links are read from `href`, `src` and shortcode `url="…"` attributes, including
block settings. Anchors, `mailto:`, `tel:` and `javascript:` links are skipped.

On the live site (November 2026 crawl) that is about 970 addresses across
834 posts and pages: 499 uploaded files, 422 links to the site's own pages,
51 links to other websites. Known problems it will report: the 4th APT EMM
Joint Statement link (HTML inside the address) and the Overview of APT
Cooperation of 6 July 2022 (a web page saved as .pdf).

## Website firewall

Bulk runs are paced for the GoDaddy/Sucuri website firewall: each admin
request works for up to 20 seconds, then the page pauses 3 seconds before
continuing. If the firewall still blocks you ("temporarily blocked by our
IDS"), wait for the block to lift or allowlist your IP in the firewall
settings before running it again.

## Uninstall

Deleting the plugin removes its stored results and background schedule.

## Limits (1.1.0)

The background job runs inside a PHP worker on a shared server, so it is
kept short. The settings are constants at the top of `apt-link-checker.php`:

| Constant | Default | What it does |
|---|---|---|
| `APT_LC_REQUEST_PAUSE` | 1000 ms | Wait after every request to another website, so requests never come in a burst |
| `APT_LC_CRON_SECONDS` | 20 | Most seconds of checking in one background run |
| `APT_LC_CRON_REQUESTS` | 25 | Most requests to other websites in one background run |
| `APT_LC_LOCK_SECONDS` | 600 | A run still counts as running for this long, so runs never overlap |
| `APT_LC_MAX_LOAD` | 4.0 | The run is skipped when the server's load average is above this |

A run that stops at its limit carries on from the same post next hour; links
already checked are not repeated. Tested with 72 slow links: the old code
made all 72 requests in one 144-second run; 1.1.0 makes about 7 to 20
requests per run and every run ends within about 22 seconds.
