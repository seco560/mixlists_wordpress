# The Mixlists Project — WordPress + Angular

A port of the Flutter app (`../mixlists_flutter`) to a **WordPress backend** (custom plugin + theme, MySQL) and an **Angular frontend**. It covers browsing mixlists, artists, albums, songs, genres and labels, the mixlist/playlist filter, search, and "mark mixlists", plus an About page edited in wp-admin. It also adds something the Flutter app never had: **an editorial layer**, where each mixlist's write-up is a WordPress post edited in the block editor.

See [NOTES.md](NOTES.md) for the reasoning behind the design, and for interview talking points.
To put it on a server, see [DEPLOY.md](DEPLOY.md).

## Layout

```
mixlists_wordpress/
├── wordpress/                         WordPress install (core is gitignored; `wp core download`)
│   └── wp-content/
│       ├── plugins/mixlists-core/     catalogue tables, `mixlist` post type, REST API, WP-CLI importer
│       └── themes/mixlists/           shell theme that serves the Angular build (+ no-JS fallback)
├── frontend/                          Angular 22 app (standalone, zoneless, signals, httpResource)
├── deploy/, compose.yaml             Docker Compose deployment (see DEPLOY.md)
└── content/about.html                 initial About page draft (block markup), for seeding a new install
```

## Prerequisites

PHP 8.1+ with `pdo_sqlite` and `mysqli`, Composer, MySQL 8.4, WP-CLI, and Node 22+.

```bash
brew install mysql@8.4 wp-cli && brew services start mysql@8.4
```

## First-time setup

All commands are run from `mixlists_wordpress/`.

1. Create the database and a dedicated user (local dev values):

   ```bash
   mysql -uroot -e "CREATE DATABASE mixlists CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci; CREATE USER 'mixlists'@'localhost' IDENTIFIED BY 'mixlists_dev'; GRANT ALL ON mixlists.* TO 'mixlists'@'localhost';"
   ```

2. Download WordPress core, write `wp-config.php` and install:

   ```bash
   cd wordpress
   wp core download --skip-content
   wp config create --dbname=mixlists --dbuser=mixlists --dbpass=mixlists_dev --dbhost=127.0.0.1
   wp core install --url=http://localhost:8080 --title="The Mixlists Project" --admin_user=admin --admin_email=admin@mixlists.test --prompt=admin_password
   wp rewrite structure '/%postname%'
   ```

3. Install the plugin's dev tools, then activate the plugin and theme:

   ```bash
   composer install --working-dir=wp-content/plugins/mixlists-core
   wp plugin activate mixlists-core
   wp theme activate mixlists
   ```

4. Seed MySQL from the Flutter app's SQLite library, plus the write-ups:

   ```bash
   wp mixlists import --source=../../mixlists_flutter/assets/database/mixlists.db --writings=../../var/Writings --yes
   ```

5. Create the About page from the seed draft (afterwards, edit it in wp-admin → Pages):

   ```bash
   wp post create ../content/about.html --post_type=page --post_title=About --post_name=about --post_status=publish
   ```

6. Build the frontend into the theme:

   ```bash
   cd ../frontend && npm install && npm run build:wp
   ```

## Day-to-day

| What | Command | URL |
|---|---|---|
| WordPress (API, admin, theme-served app) | `wp server --host=localhost --port=8080 --path=wordpress` | http://localhost:8080 |
| Angular dev server (proxies `/wp-json` → :8080) | `cd frontend && npm start` | http://localhost:4200 |
| Rebuild the app into the theme | `cd frontend && npm run build:wp` | |
| PHP lint / unit tests | `cd wordpress/wp-content/plugins/mixlists-core && composer lint && composer test` | |
| Angular unit tests | `cd frontend && npx ng test --watch=false` | |

Only the WordPress server is needed to use the site: it serves the app from the theme, as compiled by the last `npm run build:wp`. So Angular changes appear on :8080 only after a rebuild. The Angular dev server is optional, for live reload while editing the frontend.

Both servers are also defined in `../.claude/launch.json`.

The `mixlists/flags` write ("Mark mixlists") only appears in the app when it is served by the theme (http://localhost:8080) to a logged-in editor. The theme hands the app a REST nonce for cookie auth, which `ng serve` can't do.

## REST API (`/wp-json/mixlists/v1`)

Every read takes `?filter=mixlists|all|playlists` (default `mixlists`).

| Method | Route | Notes |
|---|---|---|
| GET | `/mixlists` | Chronological, numbered under the filter, with a 2×2 cover mosaic and track count |
| GET | `/mixlists/{slug}` | Rendered story, tracks with audio features and "also on", previous/next. The slug is the title's first six words. A password-protected mixlist's story and description are withheld (`story_locked`) until the visitor has entered the password |
| POST | `/mixlists/flags` | `{"flags": {"<id>": true}}`. Requires `edit_others_posts` (plus a nonce for cookie auth) |
| GET | `/artists[?genre=]`, `/artists/{id}` | Every artist carries a `slug` like `2-joyce-manor`; the app's URLs use it |
| GET | `/albums[?label=]`, `/albums/{id}` | Albums carry `slug` and `artist_slug` |
| GET | `/songs?page=&per_page=&orderby=name\|artist\|mixlist_count` | Paginated, with `X-WP-Total` / `X-WP-TotalPages` headers |
| GET | `/songs/{id}` | Every song reference carries a `slug` like `1-give-it-away` |
| GET | `/genres`, `/labels` | Index with counts. Each carries a `slug` (`pop-punk`); `?genre=` and `?label=` take it (or, for old links, the name), and an unknown one is a 404 |
| GET | `/search?q=` | Grouped results. Every word must match some field (`gone kanye` finds the song); `"quoted phrases"` stay together; a 4-digit word also matches album years |

Every resource route has a JSON Schema: send `OPTIONS` to it (or read `/wp-json/mixlists/v1`) to see it. Core's `?_fields=id,name` trims any response.

Pages come from core's own endpoint, `/wp-json/wp/v2/pages?slug=about`. The app shows any published Page at `/<slug>`, so a new page needs no code change.
