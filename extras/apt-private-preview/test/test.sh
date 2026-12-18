#!/bin/bash
# Run on a throwaway WordPress site served at $BASE, with the live theme active and a second theme installed.
# Usage: BASE=http://127.0.0.1:8099 WP="php wp-cli.phar --allow-root --path=/path/to/site" LIVE=akseki-apt-improvement PREV=apt-v2 ./test.sh
set -u
pass=0; fail=0
ok(){ if [ "$2" = "1" ]; then pass=$((pass+1)); else fail=$((fail+1)); echo "FAIL: $1"; fi; }
jar=$(mktemp); jar2=$(mktemp); trap 'rm -f $jar $jar2' EXIT
theme_of(){ curl -s -L -b "$1" -c "$1" "$BASE$2" | grep -oE "themes/[a-zA-Z0-9_-]+/" | head -1; }
$WP plugin activate apt-private-preview >/dev/null 2>&1
$WP option delete apt_pp_settings >/dev/null 2>&1
$WP theme activate "$LIVE" >/dev/null 2>&1
TOK=0123456789abcdef0123456789abcdef

# 1. Off by default: the link does nothing.
$WP option update apt_pp_settings "{\"on\":false,\"token\":\"$TOK\",\"theme\":\"$PREV\"}" --format=json >/dev/null 2>&1
curl -s -o /dev/null -D h1 -c $jar "$BASE/?apt_preview=$TOK"
ok "preview off: no cookie is set" $( grep -qi "set-cookie: wp-postpass_apt_preview" h1 && echo 0 || echo 1 )
ok "preview off: public sees the live theme" $( [ "$(theme_of $jar /)" = "themes/$LIVE/" ] && echo 1 || echo 0 )

# 2. On: the right link sets the cookie and redirects without the secret.
$WP option update apt_pp_settings "{\"on\":true,\"token\":\"$TOK\",\"theme\":\"$PREV\"}" --format=json >/dev/null 2>&1
curl -s -o /dev/null -D h2 -c $jar "$BASE/?apt_preview=$TOK"
ok "right link: redirects" $( head -1 h2 | grep -qE " 30[12] " && echo 1 || echo 0 )
ok "right link: redirect carries a cache-busting parameter" $( grep -i '^location:' h2 | grep -q "apt_pv=" && echo 1 || echo 0 )
ok "right link: redirect target has no secret" $( grep -i '^location:' h2 | grep -q "apt_preview" && echo 0 || echo 1 )
ok "right link: cookie is HttpOnly and SameSite" $( grep -i "set-cookie: wp-postpass_apt_preview" h2 | grep -qi httponly && grep -i "set-cookie: wp-postpass_apt_preview" h2 | grep -qi "samesite=lax" && echo 1 || echo 0 )
ok "right link: the browser now sees the preview theme" $( [ "$(theme_of $jar /)" = "themes/$PREV/" ] && echo 1 || echo 0 )
curl -s -o /dev/null -D h3 -b $jar "$BASE/"
ok "preview page: links to the home page carry the cache-busting parameter" $( curl -s -b $jar "$BASE/news-2/" | grep -qE "href=.[^\"' ]*\?apt_pv=1" && echo 1 || echo 0 )
ok "preview page: noindex header" $( grep -qi "x-robots-tag: noindex" h3 && echo 1 || echo 0 )
ok "preview page: no-store/no-cache header" $( grep -qiE "cache-control: .*(no-store|no-cache)" h3 && echo 1 || echo 0 )

# 3. Another browser (no cookie) and a wrong link still see the live theme.
ok "no cookie: live theme" $( [ "$(theme_of $jar2 /)" = "themes/$LIVE/" ] && echo 1 || echo 0 )
curl -s -o /dev/null -D h4 -c $jar2 "$BASE/?apt_preview=wrong"
ok "wrong secret: no cookie" $( grep -qi "set-cookie: wp-postpass_apt_preview" h4 && echo 0 || echo 1 )
ok "wrong secret: live theme" $( [ "$(theme_of $jar2 /)" = "themes/$LIVE/" ] && echo 1 || echo 0 )

# 4. A forged cookie does nothing.
ok "forged cookie: live theme" $( curl -s -H "Cookie: wp-postpass_apt_preview=1" "$BASE/" | grep -oE "themes/[a-zA-Z0-9_-]+/" | head -1 | grep -q "$LIVE" && echo 1 || echo 0 )

# 5. The admin area and the login page are never switched.
ok "wp-login.php loads" $( curl -s -o /dev/null -w "%{http_code}" -b $jar "$BASE/wp-login.php" | grep -q 200 && echo 1 || echo 0 )
$WP eval 'echo get_option("stylesheet");' >/dev/null 2>&1
ok "the saved live theme is untouched" $( [ "$($WP option get stylesheet 2>/dev/null)" = "$LIVE" ] && echo 1 || echo 0 )

# 6. A new link ends every old preview.
$WP option update apt_pp_settings "{\"on\":true,\"token\":\"ffffffffffffffffffffffffffffffff\",\"theme\":\"$PREV\"}" --format=json >/dev/null 2>&1
ok "new token: the old cookie stops working" $( [ "$(theme_of $jar /)" = "themes/$LIVE/" ] && echo 1 || echo 0 )

# 7. Back to live with ?apt_preview=off.
$WP option update apt_pp_settings "{\"on\":true,\"token\":\"$TOK\",\"theme\":\"$PREV\"}" --format=json >/dev/null 2>&1
curl -s -o /dev/null -c $jar "$BASE/?apt_preview=$TOK"
curl -s -o /dev/null -D h5 -b $jar -c $jar "$BASE/?apt_preview=off"
ok "off link: cookie cleared" $( grep -i "set-cookie: wp-postpass_apt_preview" h5 | grep -qiE "deleted|expires=thu, 01 jan 1970|max-age=0|expires=.*19(69|70)" && echo 1 || echo 0 )
ok "off link: live theme again" $( [ "$(theme_of $jar /)" = "themes/$LIVE/" ] && echo 1 || echo 0 )

# 8. Switching the preview off in settings stops it for everyone at once.
curl -s -o /dev/null -c $jar "$BASE/?apt_preview=$TOK"
$WP option update apt_pp_settings "{\"on\":false,\"token\":\"$TOK\",\"theme\":\"$PREV\"}" --format=json >/dev/null 2>&1
ok "switched off: the cookie no longer shows the preview" $( [ "$(theme_of $jar /)" = "themes/$LIVE/" ] && echo 1 || echo 0 )

# 9. A preview theme that no longer exists falls back to the live theme.
$WP option update apt_pp_settings "{\"on\":true,\"token\":\"$TOK\",\"theme\":\"no-such-theme\"}" --format=json >/dev/null 2>&1
curl -s -o /dev/null -c $jar "$BASE/?apt_preview=$TOK"
ok "missing theme: live theme, no error page" $( [ "$(theme_of $jar /)" = "themes/$LIVE/" ] && echo 1 || echo 0 )

# 10. Admin screen: renders for an administrator, is refused for others, and the actions need a valid nonce.
$WP user create pptest pptest@example.org --role=subscriber --user_pass=pp-test-pass-1 >/dev/null 2>&1
$WP option update apt_pp_settings "{\"on\":true,\"token\":\"$TOK\",\"theme\":\"$PREV\"}" --format=json >/dev/null 2>&1
code=$(curl -s -o /dev/null -w "%{http_code}" -X POST -d "action=apt_pp_newlink" "$BASE/wp-admin/admin-post.php")
ok "admin-post without login is refused" $( [ "$code" != "200" ] && echo 1 || echo 0 )

# 11. The screen, as an administrator and as a subscriber.
adm=$(mktemp); sub=$(mktemp)
login(){ curl -s -o /dev/null -c "$1" "$BASE/wp-login.php"; curl -s -o /dev/null -b "$1" -c "$1" --data-urlencode "log=$2" --data-urlencode "pwd=$3" -d "wp-submit=Log+In&testcookie=1" -H "Cookie: wordpress_test_cookie=WP%20Cookie%20check" "$BASE/wp-login.php"; }
login $adm "$ADMIN_USER" "$ADMIN_PASS"; login $sub pptest pp-test-pass-1
ok "administrator sees the screen" $( curl -s -b $adm "$BASE/wp-admin/tools.php?page=apt-private-preview" | grep -q "Private preview" && echo 1 || echo 0 )
ok "subscriber is refused" $( curl -s -o /dev/null -w "%{http_code}" -b $sub "$BASE/wp-admin/tools.php?page=apt-private-preview" | grep -qE "^(403|302)$" && echo 1 || echo 0 )
page=$(curl -s -b $adm "$BASE/wp-admin/tools.php?page=apt-private-preview")
nonce=$(echo "$page" | grep -oE 'name="_wpnonce" value="[a-z0-9]+"' | head -1 | grep -oE '[a-z0-9]{10}"' | tr -d '"')
code=$(curl -s -o /dev/null -w "%{http_code}" -b $adm -X POST -d "action=apt_pp_newlink&_wpnonce=badnonce" "$BASE/wp-admin/admin-post.php")
ok "bad nonce is refused" $( [ "$code" = "403" ] && echo 1 || echo 0 )
curl -s -o /dev/null -b $adm -X POST -d "action=apt_pp_save&_wpnonce=$nonce&theme=$PREV&on=1" "$BASE/wp-admin/admin-post.php"
ok "save: theme and on/off are stored" $( [ "$($WP eval 'echo json_encode(array(get_option("apt_pp_settings")["theme"], get_option("apt_pp_settings")["on"]));' 2>/dev/null)" = "[\"$PREV\",true]" ] && echo 1 || echo 0 )
curl -s -o /dev/null -b $adm -X POST -d "action=apt_pp_save&_wpnonce=$nonce&theme=../../etc&on=1" "$BASE/wp-admin/admin-post.php"
ok "save: an unknown theme name is not stored" $( [ "$($WP eval 'echo get_option("apt_pp_settings")["theme"];' 2>/dev/null)" = "$PREV" ] && echo 1 || echo 0 )
curl -s -o /dev/null -b $adm -c $adm -X POST -d "action=apt_pp_browser&_wpnonce=$nonce" "$BASE/wp-admin/admin-post.php"
ok "browser button: the administrator now sees the preview" $( [ "$(theme_of $adm /)" = "themes/$PREV/" ] && echo 1 || echo 0 )
curl -s -o /dev/null -b $adm -c $adm -X POST -d "action=apt_pp_browser&_wpnonce=$nonce&off=1" "$BASE/wp-admin/admin-post.php"
ok "browser button off: back to the live theme" $( [ "$(theme_of $adm /)" = "themes/$LIVE/" ] && echo 1 || echo 0 )
$WP menu create "Preview test" >/dev/null 2>&1; mid=$($WP menu list --fields=term_id --format=csv 2>/dev/null | tail -1)
before=$($WP eval 'echo json_encode(get_option("theme_mods_'$LIVE'"));' 2>/dev/null)
curl -s -o /dev/null -b $adm -X POST -d "action=apt_pp_menu&_wpnonce=$nonce&menu=$mid" "$BASE/wp-admin/admin-post.php"
ok "menu: saved for the preview theme only" $( [ "$($WP eval 'echo (int) (get_option("theme_mods_'$PREV'")["nav_menu_locations"]["primary"] ?? 0);' 2>/dev/null)" = "$mid" ] && echo 1 || echo 0 )
ok "menu: the live theme's own settings are unchanged by the save" $( [ "$($WP eval 'echo json_encode(get_option("theme_mods_'$LIVE'"));' 2>/dev/null)" = "$before" ] && echo 1 || echo 0 )
rm -f $adm $sub
echo "$pass passed, $fail failed"
[ "$fail" = 0 ]
