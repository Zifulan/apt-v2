# APT uptime monitor (Google Apps Script)

Watches the site from Google's servers, so it keeps working when our server
is down. Free, in your own Google account, no third-party service and no
marketing email. Not part of the website: nothing is uploaded to the server.

- Checks every 5 minutes. One email when a site goes **down** (after 2 failed
  checks in a row, about 10 minutes, so a single slow answer doesn't alarm)
  and one when it's **back**, with how long it lasted.
- Watches another .asean site too: the down email says whether the other one
  is down as well, i.e. the server rather than our site.
- Writes each outage to a Google Sheet, **APT uptime log**, in your Drive:
  site, down since, back at, minutes, reason, other sites down at the time.
  That's the record to send IT.
- Emails when a page shows **gambling-spam text** (slot gacor, togel, judi
  online…), a common sign of a hacked site, and again when it's gone.
- When the Sucuri firewall blocks or challenges the check (HTTP 403, 429 or
  its challenge page), that check is not counted as "down".

## Set up (about 10 minutes)

1. Go to <https://script.google.com> with the Google account that should get
   the emails, then **New project**.
2. Delete what is in the editor, paste the whole of `Code.gs`, and click
   **Save** (name it "APT uptime").
3. Check `CONFIG` at the top: the sites, and `email` if the alerts should go
   to another address (several: separated by commas).
4. In the toolbar, choose **setup** in the function list and press **Run**.
5. Google asks for permission: **Review permissions** → your account →
   **Advanced** → **Go to APT uptime (unsafe)** → **Allow**. ("Unsafe" only
   means Google hasn't reviewed a script you wrote yourself.) It needs to
   fetch web pages, send email as you, create the log sheet and run on a
   timer.
6. A test email "APT uptime monitor is on" arrives with each site's current
   state. Done: it runs by itself from now on.

## Changing or stopping it

- Change `CONFIG`, save, then run **setup** again.
- Stop: run **stopMonitor**. The log sheet stays.
- History of every check: in the script, **Executions** (left bar).

## Limits

Google's free quotas (20,000 page fetches and 100 emails a day) are far
above what this uses (about 600 fetches a day for two sites). If the
firewall ever blocks Google's checks for good, every check reads "the
firewall answered" and outages can't be seen. The test email after setup
shows whether the checks get through.
