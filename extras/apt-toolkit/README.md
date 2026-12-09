# APT Toolkit

The ASEAN Plus Three website's tools, in one plugin, so they keep working if
the theme changes.

| Module (`modules/`) | Where in the admin | What |
|---|---|---|
| `limited-access-files.php` | Media → Limited Access files | Files in `uploads/private/` only reach signed-in members; the documents page layout and filter |
| `members.php` | Users → Members | Individual accounts, requests and approval, the access log (CSV), settings, the `[apt_members]` page |
| `agreed-language.php` | Users → Members → Agreed Language | The finder in the Members page, its paragraph index, citations per paragraph, the drafting basket and Word download |
| `briefing-pack.php` | Members page → Briefing pack | One Word file per meeting series: next and last meeting, statements of the last 3/5/10 years with venues and PDFs, the latest statement paragraph by paragraph, related Limited Access documents. Members only; recorded in the access log |
| `source-watch.php` | Posts → Source watch | New ASEAN Plus Three items from feeds (e.g. Google Alerts), drafts with "Secretary-General" flagged |
| `redirects.php` | Tools → Redirects | 301/302/410 redirects and the 404 log |
| `agenda-import.php` | Posts → Import agenda; Locations | The notional calendar (Excel) into pending agenda entries; a Country field for locations |
| `indexing.php` | – | Keeps thin pages (tags, authors, feeds, shortlinks…) out of Google and the sitemaps |

Styles for the front-end pages are in `assets/apt-toolkit.css`. They use the
apt-v2 theme's colours when it is active, and plain defaults otherwise.

## PDF reader

`lib/` holds the PDF reader the Agreed Language index uses:
smalot/pdfparser 2.13.1 (LGPL-3.0) and symfony/polyfill-mbstring (MIT, only
loaded where PHP's mbstring is missing). The APT PDF Search plugin is not
needed for the finder; when it is active, either copy of the reader may be
used, and its list of a post's PDFs is used.

## Installing and moving from the theme

1. Zip this folder so the zip contains `apt-toolkit/`, then Plugins → Add New
   → Upload Plugin, and Activate.
2. Deploy the theme as usual.

Either order is safe:

- **Plugin active, older theme** (still carrying `inc/members.php` etc.): the
  plugin loads after the theme and skips every module the theme already has.
- **Plugin active, current theme:** the theme sees the plugin and leaves the
  tools to it.
- **No plugin, current theme:** the theme runs the same code from its own
  copy in `extras/apt-toolkit/`. If that folder isn't on the server either,
  the admin shows a red notice to install the plugin.

Nothing needs to be set up again: settings, members, the access log, the
paragraph index (`wp_apt_paragraphs`), the access log table
(`wp_apt_access_log`) and the redirects stay in the database.

## Switching it off

Deactivating stops its scheduled jobs (Source watch checks, the members'
daily job, the index builder). Data is kept, so reactivating carries on
where it left off. There is no uninstall clean-up on purpose: deleting the
plugin does not delete members or the access log. If the current theme is
active, its own copy takes over again.

## Reading PDFs is manual (from 1.4.1)

The Agreed Language index reads PDFs, which is heavy on memory and time and
runs inside the web server's workers, so it no longer runs by itself. Saving a
statement only adds it to the queue. Work the queue off by hand with
**Update the index** on the Members page (Agreed Language), a few seconds per
step. The 10-minute background job is switched off unless `wp-config.php`
contains:

    define( 'APT_PDF_AUTO_PARSE', true );
