# Pending: World Bank fill for China, Japan and Korea (10 Dec 2026)

Status: **on hold, waiting for the supervisor to confirm the method.**
When confirmed, the user will say "go" and the build below starts. Nothing here is built or deployed.

## Why
ASEANstats' API covers the 11 ASEAN members only. It has China, Japan and Korea only as partners
(trade, FDI source, visitor origin), not their own population, GDP and so on. The statistical
division confirmed it takes the +3 data from the World Bank, so the Country profile cells for
CN/JP/KR would be filled from the World Bank API (free, no key).

## Tested on 10 Dec 2026 (latest year 2025)
| Column | Indicator | CN | JP | KR |
|---|---|---|---|---|
| Population | SP.POP.TOTL (persons) | 1,406,585,000 | 123,366,734 | 51,684,564 |
| GDP | NY.GDP.MKTP.CD (US$) | 19.50 trn | 4.44 trn | 1.87 trn |
| GDP per capita | NY.GDP.PCAP.CD | 13,862 | 35,951 | 36,227 |
| Goods exports | TX.VAL.MRCH.CD.WT | 3.77 trn | 738 bn | 709 bn |
| Goods imports | TM.VAL.MRCH.CD.WT | 2.58 trn | 756 bn | 632 bn |
| FDI net inflows | BX.KLT.DINV.CD.WD | 80.0 bn | 45.8 bn | 15.8 bn |
| Visitor arrivals | ST.INT.ARVL | latest year 2020, not usable, stays typed by hand |

URL pattern: `https://api.worldbank.org/v2/country/CHN;JPN;KOR/indicator/<code>?format=json&date=2025`
(the response carries a `lastupdated` date; an error comes back as HTTP 200 with a message array).

Cross-checks: Indonesia 2025 World Bank vs ASEANstats: GDP within 1%, exports ~8% apart, imports equal.
Home-page figures vs World Bank summed over all 14 countries (2024): population 2,277.5m vs 2,280.1m (+0.1%),
GDP US$28.6 trn vs 28.8 trn (+0.7%). The 2025 sums are 2,281.9m and US$30.1 trn, so the home page (2024)
and the new pages (2025) will show different years unless the home page is moved to 2025 at the same time.

## Planned logic (extras/apt-data-sync/Code.gs)
1. Daily trigger; skip when the World Bank `lastupdated` date is unchanged (manual run ignores this).
2. One call per indicator for all three countries (6 calls), for the same year ASEANstats reports for the members.
   If that year has no value, use the previous year and record the year; anything older stays empty.
3. Convert to the sheet's units: population to thousand, GDP to US$ billion, trade and FDI to US$ million.
4. Write only into the China/Japan/Korea cells of the Country profile tab:
   - empty cell: fill it;
   - cell still holds what the script wrote last time (remembered per cell): refresh it;
   - anything else: the user typed it, never touch it.
   Auto-filled cells get a different shade from the yellow typed cells, plus a cell note (source, year, fetched date).
5. Visitors for CN/JP/KR stay manual.
6. If a value jumps by more than half against the previous one, skip it and log it. If the World Bank is
   down or errors, keep old values and log.
7. Plugin (extras/apt-figures): add a source line under the country table, e.g. "ASEAN members: ASEANstats.
   China, Japan, Korea: World Bank, except where typed." The totals row keeps its "N of 14" count
   (visitors would read "11 of 14" until typed).
8. Tests with recorded World Bank answers: fill empty, leave typed alone, refresh own value, missing year, failed call.

## Where everything else stands
- `main` (7ee4dd2) holds the theme fixes, link checker 1.1.0, manual PDF reading, News page cache,
  draft pipeline and the ASEANstats data sync. None of it is deployed yet.
- Branch `apt-figures` (pushed, NOT merged): the APT Figures plugin (`[apt_figures]`, `[apt_country_table]`),
  39 checks pass, plus the About page hook in `page-about-apt.php`. Waiting for the user's go to merge.
- ASEANstats API: token is saved as a credential on the session environment (host api.aseanstats.org).
  A new session may need `request_credential` again. Never print or store the token. Rate limit 100/min;
  the sync uses about 15 calls, paced 900 ms.
- Timor-Leste counts as the 11th ASEAN member (the site text says 11 members), so APT = 14 countries.
- FDI: use the API figure, not the 44.4 bn on the home page. The home-page figures are still 2024.

## Still waiting on the user
- Supervisor's confirmation of the World Bank method, then "go".
- Merge `apt-figures`; publish the four sheet tabs as CSV and paste the URLs in Settings, APT Figures;
  create the "ASEAN Plus Three in figures" page with `[apt_figures]` under About.
- File posts 780, 784, 786 under category 8 before deploying the theme (Key Documents change).
- Home page: move to 2025 and the API FDI figure when the new pages go live.
- Traffic check: GA4 Realtime and the daily chart (drop from ~1,100/day to ~50/day).
- Turn on two-factor authentication on the GitHub account.
