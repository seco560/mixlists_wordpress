#!/usr/bin/env bash
# Builds the image and (re)starts the stack. Run it for the first deploy and
# for every update after `git pull`. Safe to run repeatedly.
set -euo pipefail
cd "$(dirname "$0")/.."

# --pull: also fetch the newest base images (WordPress 7.2.x security
# releases, PHP patches), since core auto-updates are off (DISALLOW_FILE_MODS).
docker compose build --pull

# --renew-anon-volumes is the important part. The official WordPress image
# declares /var/www/html as a VOLUME and copies WordPress (with our plugin and
# theme) into it only when it's empty. Compose keeps anonymous volumes when it
# recreates a container, so without this flag the *old* code would survive
# every deploy. Named volumes (database, uploads, certificates) are kept.
docker compose up --detach --remove-orphans --renew-anon-volumes

docker image prune --force >/dev/null
docker compose ps
