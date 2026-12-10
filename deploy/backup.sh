#!/usr/bin/env bash
# Writes the database and the media library to backups/<timestamp>-*.
# Copy that folder off the server (scp, rsync) to make it a real backup.
set -euo pipefail
cd "$(dirname "$0")/.."

stamp=$(date +%Y%m%d-%H%M%S)
# The dump holds password hashes and the site's data: readable by you only.
umask 077
mkdir -p backups

# --single-transaction: a consistent snapshot of InnoDB tables without
# locking the site. --no-tablespaces: not needed, and needs extra privileges.
docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" exec mysqldump --single-transaction --no-tablespaces -u"$MYSQL_USER" "$MYSQL_DATABASE"' |
	gzip >"backups/$stamp-db.sql.gz"

docker compose exec -T wordpress tar -C /var/www/html/wp-content -czf - uploads >"backups/$stamp-uploads.tar.gz"

ls -lh backups/"$stamp"-*
