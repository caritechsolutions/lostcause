# Lost Cause

A museum tour that runs in the browser. Visitors scan a QR code beside an
exhibit and get its video, photos, narration and text in their language, on
their own phone or a museum tablet. One codebase serves many museums through
content, not custom builds.

Plain PHP, HTML, CSS and JavaScript on nginx, PHP-FPM and MariaDB. No
framework and no build step.

## Install

On a fresh Ubuntu 22.04 or 24.04 server, as root:

```bash
curl -fsSL https://raw.githubusercontent.com/caritechsolutions/lostcause/main/install.sh | sudo bash
```

To set the first admin and museum name at install time:

```bash
curl -fsSL https://raw.githubusercontent.com/caritechsolutions/lostcause/main/install.sh \
  | sudo ADMIN_EMAIL=you@example.com MUSEUM_NAME="My Museum" bash
```

The installer prints the admin sign-in details at the end and saves them in
`/root/lostcause-admin.txt`. Sign in at `http://<server>/admin`.

| Setting | Default | Meaning |
|---|---|---|
| `ADMIN_EMAIL` | `admin@example.com` | First admin's sign-in email |
| `MUSEUM_NAME` | `My Museum` | Name of the museum |
| `SERVER_NAME` | `_` (any) | Hostname nginx answers to |
| `MAX_UPLOAD_MB` | `512` | Largest media upload |
| `TRUSTED_PROXY` | none | Address of a reverse proxy in front of the server (comma-separated IPs or CIDRs) |
| `BRANCH` | `main` | Git branch to install |
| `APP_DIR` | `/opt/lostcause` | Install location |

`SERVER_NAME`, `MAX_UPLOAD_MB` and `TRUSTED_PROXY` are remembered, so an
update keeps them unless you pass a new value.

## Behind Nginx Proxy Manager

Point the proxy host at this server on port 80 over `http`, let NPM hold the
certificate, and install with NPM's address as the trusted proxy:

```bash
curl -fsSL https://raw.githubusercontent.com/caritechsolutions/lostcause/main/install.sh \
  | sudo TRUSTED_PROXY=10.0.0.5 SERVER_NAME=tour.example.com ADMIN_EMAIL=you@example.com bash
```

Without `TRUSTED_PROXY` every request appears to come from NPM, so the
sign-in lockout would count all users as one. Large video uploads also pass
through NPM: if they fail, raise `client_max_body_size` in the proxy host's
Advanced settings.

## Update

Run the install command again. It pulls the latest code, applies new
database migrations and restarts the services. The database,
`config/config.php` and uploaded media are kept.

## What works today

- Admin sign-in, with failed attempts throttled per address, and a change-password page.
- Exhibits: title and description per language, location, order, draft or
  published.
- Media per exhibit: MP4/WebM video, JPG/PNG/WebP images, MP3/M4A/WAV/OGG
  audio. A file can be shown in all languages or one.
- A QR code per exhibit and a printable sheet of all of them.
- Museum settings: name, tour address, languages.
- Visitor page at `/e/<code>` with a language switcher.

## Roadmap

1. ~~Server, admin, exhibits, media, QR codes~~
2. Visitor app: in-page QR scanning, tour flow, quizzes
3. Access codes and MikroTik hotspot: one code opens the Wi-Fi and the tour
4. AI guide: voice or typed question in, grounded answer out as audio and text
5. Central cloud admin, content sync to museum servers, analytics
6. HTTPS with Let's Encrypt on the museum's tour domain

## Layout

```
install.sh              installer and updater
public/                 web root: index.php (front controller), assets
src/                    lib.php (helpers), admin.php, site.php
views/                  page templates
database/migrations/    numbered .sql files, applied in order
bin/migrate.php         applies pending migrations
bin/create-admin.php    creates an admin or resets a password
deploy/                 nginx site template
config/                 config.example.php; config.php is created on install
storage/media/          uploaded files (not in git)
```

## Admin tasks from the shell

```bash
# Reset a password, or add another admin
sudo php /opt/lostcause/bin/create-admin.php someone@example.com

# Apply migrations by hand
sudo php /opt/lostcause/bin/migrate.php
```

## Third-party code

`public/assets/vendor/qrcode.js` is QR Code Generator for JavaScript by
Kazuhiko Arase, MIT licence.
