# APT data sync

Pulls ASEANstats numbers into one Google Sheet, set up as ASEAN Plus Three
(11 ASEAN members + China, Japan, Korea). Reads only; it never changes anything at ASEANstats.

## What you get

| Tab | Content | Filled by |
|---|---|---|
| Country profile | 17 headline indicators for the 11 members, plus an APT total | script (members), **you** (China, Japan, Korea: yellow cells) |
| Trade in goods | ASEAN and each member's exports, imports, total and balance with China, Japan, Korea, last 6 years | script |
| FDI from partners | Investment into ASEAN and each member from China, Japan, Korea | script |
| Visitors from partners | Visitors to each member from China, Japan, Korea | script |
| Read me, Log | notes, and a line for every sync | script |

**Why the yellow cells:** ASEANstats has no national figures for China, Japan or Korea
(a population query for China returns nothing). They appear in the API only as ASEAN's
partners. So their own population, GDP and so on are typed by hand, and the script never
overwrites them. The APT total adds up whatever rows are filled, and the "Countries counted"
row under it shows how many that is. It reads 14 only when everything is filled.

## Setup (about 5 minutes)

1. Go to script.google.com, **New project**, name it "APT data sync".
2. Replace the code with `Code.gs`. In **Project Settings** tick "Show appsscript.json" and paste `appsscript.json` too.
3. **Project Settings, Script properties**, add:
   - `ASEANSTATS_TOKEN`: your API token
   - `NOTIFY_EMAIL`: where to send a message if a sync fails (optional)
4. Pick `setup` and press **Run**. Allow the permissions. It creates the spreadsheet, does the first sync
   (about a minute) and starts the daily check. The link to the spreadsheet is in the execution log.

After that nothing needs doing. Every night it asks ASEANstats whether any dataset changed, and syncs
only if one did. To sync right now, run `syncAll`.

## Limits worth knowing

- The API allows **100 requests a minute**. A full sync uses about 45 and is paced at under 70 a minute.
  Do not run several syncs at once.
- Data dates: the headline indicators are for 2025; GDP was last updated Dec 2025, visitors May 2026.
- Timor-Leste is counted as the 11th member, as on the APT home page. Some of its series are shorter (for example visitor data run to Q2 2025).
- Growth rates, density and per-capita figures cannot be added up, so they have no total.
- Services trade by partner is not in the API (only totals per member), so there is no China/Japan/Korea services tab.
- Flag "P" in the FDI tab means preliminary.

## Troubleshooting

| Message | Cause |
|---|---|
| The token was refused (401/403) | Wrong or expired `ASEANSTATS_TOKEN` |
| answered 429 | Too many requests in a minute; the script waits and retries by itself |
| rejected the request (422) | ASEANstats changed a code or parameter; send me the message |

## Test

`node test/run-tests.js` runs the script against imitations of Google's services and the real API.
The first run records the API answers in `test/fixtures.json` (paced at one call a second); later runs replay them.
