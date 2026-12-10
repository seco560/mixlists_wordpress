# One immutable image: WordPress core + our plugin + our theme + the Angular
# build. Build context is the repository root (see compose.yaml).
#
# Versions match local development: WordPress 7.2, PHP 8.6, Node 24, npm 12.

# --- Stage 1: build the Angular app ------------------------------------------
# A glibc (Debian) image rather than Alpine: some build tools ship native
# binaries that are only prebuilt for glibc.
FROM node:24-bookworm-slim AS frontend
RUN npm install --global npm@12.2.0
WORKDIR /src/frontend
# Dependencies first, so this layer is cached until the lockfile changes.
COPY frontend/package.json frontend/package-lock.json ./
RUN npm ci
COPY frontend/ ./
# The "wordpress" configuration writes to ../wordpress/wp-content/themes/mixlists/app,
# i.e. /src/wordpress/... here.
RUN npm run build:wp

# --- Stage 2: the runtime image ----------------------------------------------
FROM wordpress:7.2-php8.6-apache

# WP-CLI, taken from the official image (which verifies its GPG signature).
# It's for maintenance commands such as search-replace; for database dumps
# and imports, use the mysql client in the db container.
COPY --from=wordpress:cli-2-php8.6 /usr/local/bin/wp /usr/local/bin/wp

# Our code goes into /usr/src/wordpress, the image's pristine copy. The
# official entrypoint copies that into /var/www/html when the container
# starts with an empty /var/www/html (see update.sh for why that matters).
COPY --chown=www-data:www-data wordpress/wp-content/plugins/mixlists-core /usr/src/wordpress/wp-content/plugins/mixlists-core
COPY --chown=www-data:www-data wordpress/wp-content/themes/mixlists /usr/src/wordpress/wp-content/themes/mixlists
COPY --from=frontend --chown=www-data:www-data /src/wordpress/wp-content/themes/mixlists/app /usr/src/wordpress/wp-content/themes/mixlists/app

COPY deploy/entrypoint.sh /usr/local/bin/mixlists-entrypoint.sh
ENTRYPOINT ["mixlists-entrypoint.sh"]
CMD ["apache2-foreground"]
