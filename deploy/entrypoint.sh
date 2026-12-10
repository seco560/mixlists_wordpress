#!/usr/bin/env bash
# Runs before the official WordPress entrypoint.
#
# The uploads volume is mounted at wp-content/uploads, and Docker creates a
# new volume owned by root, so WordPress (running as www-data) couldn't save
# media. Hand the directory to www-data, then continue as normal.
set -euo pipefail

uploads=/var/www/html/wp-content/uploads
if [ "$(id -u)" = '0' ] && [ -d "$uploads" ]; then
	chown www-data:www-data "$uploads"
fi

exec docker-entrypoint.sh "$@"
