# APT Agenda 2027

Adds the 13 ASEAN Plus Three meetings found in the ASEAN Notional Calendar 2027 (as of 3 December 2026) to the Agenda.

Install it like any plugin (Plugins, Add New, Upload Plugin), then open Tools, Agenda 2027. The table shows what will be added.
The button creates each meeting as a Pending Review post, which is the status the Agenda reads, so the entries show under
Upcoming Agenda straight away. To take one off, set it to Draft. Running the button again never adds a copy, and a
trashed entry is not recreated.

How each entry is built (it follows the site's own rules):
- Category: the existing category of the meeting body (TF+3, AFMGM+3, SOMY+3, APT SOM, APT FMM, SOM-ED+3, SLOM+3, AFCDM+3, Summit Level Statements). A category that does not exist is reported and skipped, never created.
- Date: exact where the calendar gives one. Dates marked TBC (the August and September meetings, and the AFCDM+3) use the site's SC_year tag, so they show under the year as tbd. The APT Foreign Ministers' Meeting and APT Summit are not TBC, but the calendar gives only the dates of the larger meeting around them, so they use SC_month and show month and year.
- Name on the Agenda: ordinal plus category name for numbered meetings ("1st TF+3"), "APT SOM June" for the APT SOM, and an SM_ short-name tag where the calendar gives no number (SOMY+3, APT FMM, APT Summit, AFCDM+3).
- Place: Singapore, Japan and Indonesia set the flag. Where the calendar says only ROK, the place is left empty because the theme needs a city for Korea.
- Meeting numbers are not invented: where the calendar gives none, the title has none.

Tests: `wp eval-file test/test.php` on a throwaway WordPress with the plugin active (77 checks).
