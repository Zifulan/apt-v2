# APT Figures

Shows ASEANstats figures on the website: the **14-country table** on the About ASEAN Plus Three page
and a new **"ASEAN Plus Three in figures"** page with trade, investment and visitor charts.
It reads the Google Sheet made by the APT data sync script and keeps a saved copy, so visitors never wait for Google.

## Set up (about 10 minutes, once)

1. **Publish the four tabs.** In the Google Sheet: File, Share, Publish to web. For each tab
   (Country profile, Trade in goods, FDI from partners, Visitors from partners) pick the tab,
   choose "Comma-separated values (.csv)", press Publish and copy the address.
   Publishing makes those tabs readable by anyone with the link. They hold public statistics only.
2. **Install the plugin.** WordPress admin, Plugins, Add New, Upload Plugin, choose the zip, Activate.
3. **Paste the addresses.** Settings, APT Figures. Paste the four addresses and press "Save and read the sheets now".
   A red line under a field says what is wrong.
4. **Make the figures page.** Pages, Add New. Title "ASEAN Plus Three in figures", address `about-apt/figures`
   (set its parent to About ASEAN Plus Three), content `[apt_figures]`. Publish.
5. **Deploy the theme update** (branch `apt-figures`). The About page then shows the country table under the flags.
   Before the theme update, the table can also be placed anywhere with the shortcode `[apt_country_table]`.

After that nothing needs doing. The site reads the sheets once a day. China, Japan and Korea:
type their values in the yellow cells of the Country profile tab (in the unit shown in the heading);
they appear on the site after the next daily read, or press "Read the sheets now".

## Good to know

- If Google is down or a tab is changed in a way the plugin cannot read, the site keeps showing the last good copy,
  and Settings, APT Figures says what is wrong.
- The total row adds up only countries that have a figure, and "Countries counted" says how many.
- Charts and the table are plain HTML and CSS: text stays readable on a phone, the country column stays in view while the table scrolls sideways.
- Only addresses on docs.google.com are accepted.

## Test

`php wp-cli.phar eval-file extras/apt-figures/test/test.php` on a throwaway WordPress site (needs a local web server on port 8098 serving the four CSV files). 39 checks.
