# Deploying to a free VM with Docker Compose

The whole site runs on one Linux server as three containers:

```
browser ──HTTPS──▶ caddy ──HTTP──▶ wordpress ──▶ db
                   :80/:443        Apache + PHP     MySQL 8.4
                   certificates    plugin, theme,   (named volume)
                                   Angular build
```

- **caddy** terminates HTTPS. It gets and renews a free Let's Encrypt certificate on its own.
- **wordpress** is built from [deploy/Dockerfile](deploy/Dockerfile): the official `wordpress:7.2-php8.6-apache` image plus our plugin, our theme and the Angular build, made in a separate Node stage. It isn't reachable from the internet directly.
- **db** is the official `mysql:8.4` image. It isn't reachable from the internet either.

All state lives in named volumes: the database, the media library and the certificates. Everything else is rebuilt from the repository on each deploy.

Files:

| File | What it does |
|---|---|
| [compose.yaml](compose.yaml) | the three services, their settings and volumes |
| [deploy/Dockerfile](deploy/Dockerfile) | builds the WordPress image (two stages: Node, then WordPress) |
| [deploy/Caddyfile](deploy/Caddyfile) | HTTPS, compression, long caching for hashed assets, blocks `xmlrpc.php` |
| [deploy/make-env.sh](deploy/make-env.sh) | writes `.env` with random passwords and salts |
| [deploy/update.sh](deploy/update.sh) | builds and (re)starts everything: the first deploy and every update |
| [deploy/import-db.sh](deploy/import-db.sh) | loads your local database and rewrites its URLs |
| [deploy/backup.sh](deploy/backup.sh) | dumps the database and media library to `backups/` |

> **Tested** locally with OrbStack (arm64), and live on a 1 GB Hetzner server (x86, Ubuntu 26.04, 3 GB of swap): the build, the private start, the database import, the Let's Encrypt certificate, logging in, a backup and a re-deploy.

## Try it locally first (optional)

With Docker or OrbStack on your Mac, the same steps run against `http://localhost`. In `mixlists_wordpress/`:

1. Generate a local `.env`:
   ```bash
   deploy/make-env.sh http://localhost
   ```
2. Follow steps 6–7 below on your Mac. The import rewrites `http://localhost:8080` to `http://localhost`.
3. Open http://localhost. It doesn't clash with `wp server` (port 8080) or Homebrew's MySQL (the Docker database isn't exposed).
4. When you're done:
   ```bash
   docker compose down
   ```
   Then delete `.env`. Add `-v` to `docker compose down` to also delete the containers' database, uploads and certificates.

---

## 1. Get a server

Any Linux VM with 1 GB of RAM or more works. Two free options (both need a card to verify the account):

- **Oracle Cloud "Always Free"** (recommended): an Ampere (ARM) VM. Pick **Ubuntu 24.04** and the `VM.Standard.A1.Flex` shape with 1–2 OCPUs and 6–12 GB of RAM. If you get "out of capacity", try another availability domain or try again later. ARM is fine: every image used here is published for ARM too.
- **Google Cloud e2-micro** (free in some US regions): 1 GB of RAM, so add swap (step 3) or the Angular build may run out of memory.

When creating the VM, add your SSH public key (`~/.ssh/id_ed25519.pub`; create one with `ssh-keygen -t ed25519` if you don't have one). Note the VM's **public IP**.

**Open ports 80 and 443** to the internet:

- **Oracle:** Networking → your VCN → Security Lists → Default → add ingress rules for TCP 80 and 443 (and UDP 443 for HTTP/3) from `0.0.0.0/0`.
- **Google Cloud:** tick "Allow HTTP traffic" and "Allow HTTPS traffic" when creating the VM.

## 2. Get a hostname (free, about 2 minutes)

Let's Encrypt only issues certificates for hostnames, not IP addresses.

1. Sign in at [duckdns.org](https://www.duckdns.org) (with GitHub or Google).
2. Add a subdomain, e.g. `mixlists` → `mixlists.duckdns.org`.
3. Set its IP to the VM's public IP.

If the VM's IP ever changes (some providers change it on stop/start unless you reserve one), update it on DuckDNS.

## 3. Prepare the server

```bash
ssh ubuntu@<server IP>
```

Install Docker from Ubuntu's own packages, and let your user run it:

```bash
sudo apt update && sudo apt install -y docker.io docker-buildx docker-compose-v2
```

```bash
sudo usermod -aG docker $USER
```

Log out and back in (`exit`, then `ssh` again) so the group change applies. Check:

```bash
docker compose version
```

Only on a 1 GB VM, add 2 GB of swap:

```bash
sudo fallocate -l 2G /swapfile && sudo chmod 600 /swapfile && sudo mkswap /swapfile && sudo swapon /swapfile && echo '/swapfile none swap sw 0 0' | sudo tee -a /etc/fstab
```

## 4. Copy the code to the server

From your Mac, in `mixlists_wordpress/`. Git lists the files it would track (committed or not, honouring every `.gitignore`), and `rsync` copies exactly those. So no `node_modules`, no WordPress core, and no `.env`, credentials or dumps; it's about 130 files, under 1 MB:

```bash
git ls-files --cached --others --exclude-standard -z | rsync -az --from0 --files-from=- ./ ubuntu@<server IP>:mixlists/
```

(rsync's own `--filter=':- .gitignore'` looks like a shortcut, but it doesn't understand gitignore's `!` re-include lines, which this repository's `.gitignore` relies on, so it would skip the plugin and theme.)

(Once the repository is on GitHub, `git clone` on the server and `git pull` for updates work just as well.)

## 5. Configure

On the server:

```bash
cd ~/mixlists && deploy/make-env.sh mixlists.duckdns.org
```

This writes `.env` with random database passwords and WordPress salts, readable only by you. It never leaves the server. To look at the settings: `cat .env`. [.env.example](.env.example) explains each one.

## 6. Build and start the backend (still private)

```bash
docker compose build && docker compose up -d db wordpress
```

The first build takes a few minutes: it downloads the images, installs npm packages and builds Angular.

Caddy isn't started yet, on purpose. The database is still empty, and an empty WordPress shows its installer to whoever visits first, so a stranger could create the admin account. Without Caddy, nothing is reachable from the internet. `docker compose ps` should show `db` as `healthy`.

## 7. Copy your local database, then go live

On your Mac, in `mixlists_wordpress/`, export the database and send it over:

```bash
wp db export mixlists.sql --path=wordpress
```

```bash
scp mixlists.sql ubuntu@<server IP>:mixlists/
```

On the server, import it. This loads the dump, rewrites `http://localhost:8080` to your URL and clears cached responses:

```bash
cd ~/mixlists && deploy/import-db.sh mixlists.sql
```

**Then replace the admin password.** The dump contains your local admin account with its local password:

```bash
docker compose exec -u www-data wordpress wp user update admin --prompt=user_pass
```

Delete the dump from both machines (`rm mixlists.sql`), since it contains password hashes.

Now start everything, Caddy included. This is the same command as every later update:

```bash
deploy/update.sh
```

Also worth doing: change the admin email from `admin@mixlists.test` to a real one in wp-admin → Profile. This server can't send email, so the plugin turns "Lost your password?" off (see NOTES.md §4); use the `wp user update` command above instead. Better still, don't keep the login name `admin`, the first one every bot tries: create a new administrator with `wp user create <name> <email> --role=administrator --prompt=user_pass`, then `wp user delete admin --reassign=<new user's ID>`.

## 8. Check it

Open `https://mixlists.duckdns.org`. The first visit can take a few seconds while Caddy gets the certificate. Then check:

- The home page and `/mixlists/minor-mix-1` load, and the padlock shows a valid certificate.
- `/wp-admin` lets you log in with the new password, and "Mark mixlists" works in the app.
- `https://mixlists.duckdns.org/xmlrpc.php` returns 403.

## Updating (re-deploying)

For code changes: the plugin, the theme, the Angular app or the server setup. You only need your Mac and the SSH key that's on the server; the build happens on the server. The whole thing takes about 30 seconds, and the site is down for about 15 of them while the containers are recreated.

Run the commands below on your Mac, in `mixlists_wordpress/`. Replace `ubuntu@<server IP>` with your own server's user and address (the user is `root` on some providers).

1. **Check what you're about to deploy.** Step 4 copies your working folder, so uncommitted changes go out too.
   ```bash
   git status
   ```
2. **Run the tests.**
   ```bash
   (cd frontend && npx ng test --watch=false)
   ```
3. **Back up the live database.** Optional, but worth it if you changed any PHP.
   ```bash
   ssh ubuntu@<server IP> 'cd ~/mixlists && deploy/backup.sh'
   ```
4. **Copy the code.** Only changed files are sent.
   ```bash
   git ls-files --cached --others --exclude-standard -z | rsync -az --from0 --files-from=- ./ ubuntu@<server IP>:mixlists/
   ```
5. **Build and restart.**
   ```bash
   ssh ubuntu@<server IP> 'cd ~/mixlists && deploy/update.sh'
   ```
6. **Check the site** with a hard refresh (Cmd+Shift+R). If something is wrong, read the logs:
   ```bash
   ssh ubuntu@<server IP> 'cd ~/mixlists && docker compose logs --tail 50'
   ```

Good to know:

- **Content isn't part of a deploy.** Edit pages, write-ups and the tagline in the live site's wp-admin. Don't run `import-db.sh` again: it replaces the live database, including the admin password.
- **Deleted files.** Commit the deletion before step 4, or `rsync` complains about the missing file. It also doesn't delete anything on the server, so remove the file there by hand.
- **Undoing a deploy.** With your work committed, run `git checkout <older commit>`, repeat steps 4 and 5, then `git switch main`. This brings back the code, not the database; for that, use a backup.
- **Security updates.** `update.sh` also pulls newer base images, so running step 5 now and then, even with no code changes, is how WordPress, PHP and MySQL get their patches.

## Backups

```bash
deploy/backup.sh
```

This writes `backups/<timestamp>-db.sql.gz` and `backups/<timestamp>-uploads.tar.gz` on the server. A backup that lives only on the server isn't really a backup, so copy them to your Mac:

```bash
scp -r ubuntu@<server IP>:mixlists/backups ./server-backups
```

## Useful commands

| What | Command (on the server, in `~/mixlists`) |
|---|---|
| Logs (all services, follow) | `docker compose logs -f` |
| Logs of one service | `docker compose logs -f wordpress` |
| Status | `docker compose ps` |
| WP-CLI | `docker compose exec -u www-data wordpress wp <command>` |
| MySQL shell | `docker compose exec db sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" mysql -u"$MYSQL_USER" "$MYSQL_DATABASE"'` |
| Restart everything | `docker compose restart` |
| Stop everything (data is kept) | `docker compose down` |

Never run `docker compose down -v`: `-v` deletes the volumes, which means the database, the media library and the certificates.

## Troubleshooting

- **The browser can't connect at all.**
  1. Check the cloud firewall (step 1) and DuckDNS's IP.
  2. On Oracle's Ubuntu images, the VM's own `iptables` rules can also block traffic. If ports 80/443 are open in the Security List and it still doesn't connect, open them on the VM:

     ```bash
     sudo iptables -I INPUT 6 -p tcp -m multiport --dports 80,443 -m state --state NEW -j ACCEPT && sudo netfilter-persistent save
     ```
- **Certificate errors.** Read `docker compose logs caddy`. Let's Encrypt has to reach the server on port 80 at that hostname. Fix DNS or firewall first. Repeated failed attempts can hit Let's Encrypt's rate limit, so wait an hour before trying again.
- **"Error establishing a database connection".** The database may still be starting: `docker compose ps` should show `db` as `healthy`. If you edited the passwords in `.env` after the first start, MySQL still has the old ones, because they're only applied when the database volume is first created.
- **The build is killed, or `npm ci` fails with "out of memory".** Add swap (step 3).
- **A deploy didn't change anything.** Make sure you ran `deploy/update.sh`, not just `docker compose up`. See the next section.

---

## Why it's built this way

- **An immutable image.** The image contains WordPress core, our plugin, our theme and the compiled Angular app, all at known versions. Deploying means building a new image and replacing the container, never editing files on the server. That's why `DISALLOW_FILE_MODS` is on: a plugin installed through wp-admin would live only in the container and vanish on the next deploy. It's the containerised-WordPress convention (also used by setups like Roots' Bedrock), and it makes a deploy repeatable and reversible.
- **State is only in volumes:** the database, `wp-content/uploads` and Caddy's certificates. Everything else can be rebuilt from git. Scaling to several servers would mean moving those out: a managed database, uploads on object storage (S3 plus an offload plugin), and Redis for the object cache. That's what a Kubernetes setup for WordPress adds.
- **The official image's volume gotcha.** `wordpress` declares `VOLUME /var/www/html` and copies core into it only when it's empty. Compose keeps anonymous volumes across container recreation, so a plain `docker compose up` after a rebuild keeps running the *old* code. `update.sh` passes `--renew-anon-volumes` so every deploy starts from the new image. (Verified: after changing a theme file and rebuilding, `docker compose up` still served the old file; `update.sh` served the new one, and the database was untouched.)
- **Configuration and secrets come from the environment.** The image generates `wp-config.php` from `WORDPRESS_*` variables. The salts are fixed in `.env`, since `wp-config.php` is regenerated on every deploy, and random salts would log everyone out each time. Nothing secret is in git or in the image (see [.dockerignore](.dockerignore)).
- **A multi-stage build.** Node and `node_modules` exist only in the first stage. The final image contains just the compiled JavaScript, so it carries no build tools.
- **A reverse proxy in front.** Caddy handles TLS, HTTP/3, compression and cache headers, so Apache only runs PHP. WordPress learns the request was HTTPS from `X-Forwarded-Proto`, which the image's `wp-config.php` honours. Hashed Angular files get `Cache-Control: immutable` for a year: a new build means new file names, so caching forever is safe. It also adds the security headers (HSTS, `nosniff`, referrer and permissions policies), blocks `/xmlrpc.php`, and hides core's `readme.html`/`license.txt`.
- **The database isn't exposed:** no published port. Only the `wordpress` container can reach it, on Compose's private network. `depends_on: condition: service_healthy` waits for MySQL to accept connections before WordPress starts.
- **URLs in the database.** WordPress stores absolute URLs in options and post content, some inside PHP-serialized arrays. `wp search-replace` rewrites them and fixes the serialized string lengths, which SQL `REPLACE()` would corrupt.
- **The rewrite rules take care of themselves.** On the first request, the plugin flushes its rules (`mixlists_rewrite_version`, see [NOTES.md](NOTES.md) §2), so there's no manual "save permalinks" step.
