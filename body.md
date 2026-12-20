### Release notes V 6.4.4: SECURITY RELEASE, update now

This release fixes several serious vulnerabilities, including ones that let an attacker who is not logged in run code on the web server. Servers running older versions have been compromised: web shells were dropped into `public/` and crypto miners were started as the web server user.

**Everyone running CSS-BANS should update right away and then follow [SECURITY.md](https://github.com/counterstrikesharp-panel/css-bans/blob/main/SECURITY.md)** to check for compromise and rotate secrets. Updating alone does not remove a backdoor that is already there.

#### Fixed
- **Remote code execution (critical):** module server ids from the URL were decrypted in a way that could run attacker code. Every release zip also shipped with the same `APP_KEY`. Ids are now plain numbers, and every new install generates its own `APP_KEY`.
- **Installer could be re-run on a live panel (critical):** `/setup` is now closed once the panel is installed. The installer only writes its own settings, with values quoted, so it can no longer add extra lines to `.env`.
- **SQL injection in the public Ranks and Playtime lists (critical).**
- **Settings page could write any key or extra lines into `.env`:** only the settings shown on the page can be changed now.
- **RCON command injection** through player names and reasons in the kick, ban and mute buttons. Ban now also checks the ban permission instead of the unban permission.
- **Stored XSS** through player names, admin names, ban and mute reasons, server hostnames, map names, VIP names, group names and admin log entries. The bans, mutes, admins, VIP, groups, ranks, admin log, server list and chart data are now escaped.
- **Privilege escalation:** admins without root can no longer grant `@css/root`, edit or delete a root admin, or delete admins without the delete permission.
- **Skins:** players can only change their own skins. The knife endpoint now requires login.
- **Steam login:** logins made for another website are refused, and the session is renewed on login.
- **Stats cron URL:** the token is now always required.
- **Player IPs** are no longer returned by the public recent bans and mutes endpoints.
- **Apache:** `public/.htaccess` only lets `index.php` run, so a PHP file dropped into `public/` cannot be executed. The root `.htaccess` no longer serves files from outside `public/`, or hidden files.

#### After updating
- Saved RCON passwords and Ranks module DB passwords are encrypted with `APP_KEY`. If you rotate the key (recommended, see SECURITY.md), enter them again on the RCON page and in Settings > Modules.
- Nginx users: make sure only `index.php` can run as PHP (example in SECURITY.md).
