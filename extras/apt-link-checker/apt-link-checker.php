<?php
/**
 * Plugin Name:       APT Link Checker
 * Description:       Finds broken links, missing files and broken PDFs in published content and lists them for editors (Tools > Link checker). Re-checks weekly.
 * Version:           1.1.0
 * Requires at least: 5.5
 * Requires PHP:      7.4
 * Author:            ASEAN Plus Three website
 * License:           GPL-2.0-or-later
 * Text Domain:       apt-link-checker
 *
 * What it checks, in each published post and page:
 * - Files in this site's uploads folder: exist, not empty, and PDFs really are
 *   PDFs (checked on disk, no web requests).
 * - Other links to this site: resolve to published content or answer 200.
 * - Links to other websites: answer without an error (HEAD, then GET).
 * - Malformed addresses (e.g. HTML pasted into a link, spaces).
 * Results are visible to administrators only; nothing is changed in content.
 */

defined( 'ABSPATH' ) || exit;

define( 'APT_LC_RESULTS', 'apt_link_checker_results' ); // url => result
define( 'APT_LC_PROGRESS', 'apt_link_checker_progress' );
define( 'APT_LC_BATCH', 6 );          // posts per inner step
define( 'APT_LC_SECONDS', 20 );       // work per admin request; then pause and continue
define( 'APT_LC_PAUSE', 3000 );       // ms between requests (stay under the website firewall's rate limit)
define( 'APT_LC_TIMEOUT', 8 );        // seconds per external request
define( 'APT_LC_RECHECK', WEEK_IN_SECONDS );

// Limits for the background job and for every web request (added in 1.1.0).
// The job runs inside a PHP worker on a shared server, so it stays short.
define( 'APT_LC_REQUEST_PAUSE', 1000 ); // ms to wait after each request to another website
define( 'APT_LC_CRON_SECONDS', 20 );    // most seconds of checking in one background run
define( 'APT_LC_CRON_REQUESTS', 25 );   // most requests to other websites in one background run
define( 'APT_LC_LOCK_SECONDS', 600 );   // a background run still counted as running after this long
define( 'APT_LC_MAX_LOAD', 4.0 );       // skip the background run when the server's load average is above this

require_once __DIR__ . '/includes/scan.php';
require_once __DIR__ . '/includes/admin.php';
