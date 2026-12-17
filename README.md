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
| `DEMO_DATA` | `0` | Set to `1` to add three sample exhibits with media and quizzes |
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

Admin
- Sign-in, with failed attempts throttled per address, and a change-password page.
- Exhibits: title and description per language, location, order, draft or
  published.
- Media per exhibit: MP4/WebM video, JPG/PNG/WebP images, MP3/M4A/WAV/OGG
  audio. A file can be shown in all languages or one.
- Quiz per exhibit: questions with one or several correct answers, points
  per question, text per language.
- A QR code per exhibit and a printable sheet of all of them.
- Settings: museum name, tour address, languages, branding, whether
  visitors see an exhibit list, and when the quiz score is shown.
- AI: provider keys, which provider does which job, connection tests, and
  the visitor guide's limits and general information.
- AI narration: one click reads an exhibit's text aloud in the chosen voice
  and saves it as that exhibit's narration.

Visitor
- Language screen, then an optional "Tell us about yourself" (country, age
  group, gender), stored anonymously for the museum's statistics.
- Explore home with four tiles and a bottom bar: Explore, Map, Guide,
  Challenge.
- Nearby Exhibit: suggests the next exhibit in tour order not yet visited.
- Museum Map: a floor plan with a numbered pin per exhibit.
- In-page QR scanner using the device camera, plus typed-code entry. Needs HTTPS.
- Exhibit page with Overview / Images / More Info tabs and a "Listen to the
  Story" narration player.
- Ask the guide: a typed, suggested or spoken question about one exhibit or
  the whole museum, answered from the museum's approved text, shown on
  screen and read aloud.
- Museum Challenge: every exhibit's quiz questions in one run. Each exhibit
  also keeps its own quiz. Marked on the server, one answer per question.
- Visitors are anonymous: a random cookie that lasts 12 hours. A visitor
  who arrives by scanning a code with their phone camera is asked for a
  language first and then taken to that exhibit.

Branding (Admin > Settings): logo, main and accent colours, welcome and
explore images, and the welcome and explore lines per language. Admin >
Map uploads the floor plan and places the pins. Admin > Visitors shows
visitor numbers, profile answers, exhibit visits and recent guide questions.

## AI providers

| Job | What it does | Providers |
|---|---|---|
| Guide answers | Answers a visitor's question | OpenAI, Anthropic, any OpenAI-compatible endpoint |
| Voice | Narration and spoken answers | ElevenLabs, OpenAI |
| Speech input | Spoken question to text | ElevenLabs, OpenAI |

Set them up under **AI** in the admin: paste a key, save, choose the
provider for each job, then use **Load models**, **Load voices** and
**Test**. Model names are typed or picked from the provider's own list, so
new models need no code change.

The guide is given the exhibit's description, its "Guide knowledge" field
and the museum's general information, and is told to answer only from
those and to say so when the answer is not there. Each question and answer
is stored in `guide_messages`.

To add a provider, add it to `AI_PROVIDERS` in `src/ai.php` and add a case
to each of `ai_chat`, `ai_speak` and `ai_transcribe` that it supports.
`tests/mock-ai.php` is a stand-in for all three providers for testing
without keys.

## Demo data

```bash
curl -fsSL https://raw.githubusercontent.com/caritechsolutions/lostcause/main/install.sh | sudo DEMO_DATA=1 bash
```

adds three published sample exhibits with pictures, a short video, map
pins, suggested guide questions and quizzes in English and Spanish. Run on
a server that already has them, it adds whatever newer versions introduced
and leaves the rest alone. Remove them with
`sudo php /opt/lostcause/bin/seed-demo.php --remove`; exhibits made in the
admin are not touched.

## Roadmap

1. ~~Server, admin, exhibits, media, QR codes~~
2. ~~Visitor app: in-page QR scanning, tour flow, quizzes~~
3. Access codes and MikroTik hotspot: one code opens the Wi-Fi and the tour
4. ~~AI guide: voice or typed question in, grounded answer out as audio and text~~
5. Central cloud admin, content sync to museum servers, analytics

## Layout

```
install.sh              installer and updater
public/                 web root: index.php (front controller), assets
src/                    lib.php (helpers), admin.php, site.php (visitor tour),
                        quiz.php, i18n.php (visitor interface text),
                        ai.php (providers), guide.php, admin_ai.php,
                        admin_site.php (branding, map, visitors), icons.php,
                        countries.php
tests/mock-ai.php       stand-in AI providers for testing
views/                  page templates
database/migrations/    numbered .sql files, applied in order
database/demo/          media for the demo exhibits
bin/migrate.php         applies pending migrations
bin/create-admin.php    creates an admin or resets a password
bin/seed-demo.php       adds or removes the demo exhibits
bin/narrate.php         generates AI narration for all exhibits
deploy/                 nginx site template
config/                 config.example.php; config.php is created on install
storage/media/          uploaded files (not in git)
```

## Admin tasks from the shell

```bash
# Reset a password, or add another admin
sudo php /opt/lostcause/bin/create-admin.php someone@example.com

# Generate AI narration for every exhibit with the saved voice
sudo php /opt/lostcause/bin/narrate.php            # add --missing to skip ones already done

# Apply migrations by hand
sudo php /opt/lostcause/bin/migrate.php
```

## Third-party code

`public/assets/vendor/qrcode.js` is QR Code Generator for JavaScript by
Kazuhiko Arase, MIT licence. `public/assets/vendor/jsQR.js` is jsQR by
Cosmo Wolfe, Apache 2.0 licence.
