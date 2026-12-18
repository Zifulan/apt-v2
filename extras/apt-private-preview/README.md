# APT Private Preview

Shows an installed theme, for example apt-v2, only to people who open a private link. Everyone else keeps the live theme. No subdomain, no Live Preview, no second WordPress.

## Use

1. Upload the zip: Plugins, Add New, Upload Plugin, Activate.
2. Open **Tools, Private preview**. Choose the theme, tick "Switched on", Save.
3. Copy the private link. Open it once in a browser: that browser now sees the preview theme for 7 days.
4. Under "Menu in the preview theme", choose the menu. Each theme remembers its own menus.
5. To go back in one browser: the "Back to the live theme" button, or add `?apt_preview=off` to any address.
6. To stop everyone: untick "Switched on", or press "Make a new link".

## What it does and does not do

- It changes the answer to "which theme is active" for the browsers that hold the cookie. It does not switch the live theme or write to it.
- The cookie is `wp-postpass_apt_preview`. WP Super Cache never serves or stores a cached page for a browser with a cookie starting `wp-postpass_`, so the preview is never mixed into the public cache. Preview pages are also marked do-not-cache and noindex.
- Some hosting firewalls keep their own copy of the public home page. Inside the preview, links to the home page carry `?apt_pv=1`, and the link above lands on a page with a one-off number, so the home page is never the firewall's copy.
- Only the public site is switched. wp-admin, cron and the login page are not.
- Plugins that the preview theme needs must be active on the live site already, because plugins are shared.
- Test it on the live site before relying on it: open the link, then open the same page in a private window and check that the private window still shows the live theme.

## Uninstall

Deactivate and delete. The setting is removed. Cookies already issued stop working at once.
