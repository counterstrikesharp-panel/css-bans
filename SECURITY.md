# Security

## Reporting a vulnerability

Please report vulnerabilities privately on [Discord](https://discord.gg/fwg5DKZYqV) (DM a developer) or through GitHub's private vulnerability reporting on this repository. Don't open a public issue.

## 6.4.4 security release: what operators should do

Versions before 6.4.4 have vulnerabilities that let an attacker run code on the web server without logging in. Panels have been compromised this way: web shells were placed in `public/`, persistence was set up with cron, and Monero miners ran as the web server user (`www-data`). Upgrading closes the holes, but it does **not** remove a backdoor that is already installed.

### 1. Check whether your server was compromised

Run these as root on the web server (adjust the path and the web user):

```bash
cd /var/www/css-bans          # your install folder

# PHP files in public/ other than index.php (there should be none)
find public -type f \( -iname '*.php*' -o -iname '*.phtml' -o -iname '*.phar' \) ! -path public/index.php

# Recently changed PHP files anywhere in the install
find . -path ./vendor -prune -o -type f -name '*.php' -mtime -60 -print

# Cron jobs for the web user and system-wide
crontab -u www-data -l
ls -la /etc/cron.* /var/spool/cron/crontabs/ 2>/dev/null

# Processes and CPU use of the web user (look for miners such as xmrig)
ps -u www-data -o pid,pcpu,etime,cmd --sort=-pcpu | head

# Unexpected lines in .env (compare against your own settings)
cat .env
```

Also check the database for admins you did not add:

```sql
SELECT a.player_steamid, a.player_name, f.flag
FROM sa_admins a JOIN sa_admins_flags f ON f.admin_id = a.id
WHERE f.flag = '@css/root';
```

**If you find anything:** treat the whole machine as compromised. Deleting the web shell is not enough. Back up your database, build a fresh server or container, install 6.4.4 there, and restore only the database.

### 2. Update to 6.4.4

Download the release zip, or `git pull`. Keep your `.env` and `storage/`.

### 3. Rotate secrets

Release zips before 6.4.4 all shipped with the same `APP_KEY`, so treat yours as public.

```bash
php artisan key:generate --force
php artisan config:clear && php artisan cache:clear
```

After rotating the key:
- Enter the RCON password again on the **RCON** page.
- Enter the database passwords again in **Settings > Modules** (Ranks module).
- Everyone is logged out once.

Also change:
- the MySQL password the panel uses, and give that MySQL user only the rights it needs (no `FILE` privilege, no access to other databases)
- the RCON password of your game servers (`RCON_PASSWORD` in `.env` and in the servers)
- the Steam Web API key (`STEAM_CLIENT_SECRET`)
- the Discord webhook URL, if you use one

### 4. Web server hardening

**Apache:** 6.4.4 ships a `public/.htaccess` that only lets `index.php` run. Make sure `AllowOverride All` is set so it is honoured. Point the document root at `public/` if you can.

**Nginx:** the document root must be `public/`, and only `index.php` may be passed to PHP:

```nginx
root /var/www/css-bans/public;

location / {
    try_files $uri $uri/ /index.php?$query_string;
}

location = /index.php {
    include fastcgi_params;
    fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
    fastcgi_pass unix:/run/php/php8.3-fpm.sock;
}

# Any other .php file is refused, never executed
location ~ \.php$ {
    return 404;
}

location ~ /\.(?!well-known) {
    deny all;
}
```

Keep `APP_DEBUG=false` in production.
