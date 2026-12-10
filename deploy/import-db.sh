#!/usr/bin/env bash
# Loads a database dump from local development into the server's database,
# then rewrites the local URLs to the server's.
#
#   deploy/import-db.sh mixlists.sql [old URL, default http://localhost:8080]
#
# This REPLACES the server's database. Run deploy/backup.sh first if it holds
# anything you want to keep.
set -euo pipefail
cd "$(dirname "$0")/.."

dump=${1:?Usage: deploy/import-db.sh <dump.sql> [old URL]}
from=${2:-http://localhost:8080}

wp() { docker compose exec -T -u www-data wordpress wp "$@"; }

echo "Importing ${dump}…"
# MYSQL_PWD instead of -p keeps the password out of the process list.
docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" exec mysql -u"$MYSQL_USER" "$MYSQL_DATABASE"' <"$dump"

# WordPress stores absolute URLs in the database (options, links in post
# content), some inside PHP-serialized arrays, which is why search-replace is
# used instead of SQL REPLACE(): it re-serializes them with the right lengths.
# GUIDs are skipped: they are permanent IDs for feed readers, not links.
to=$(wp eval 'echo home_url();')
echo "Rewriting ${from} → ${to}…"
wp search-replace "$from" "$to" --all-tables-with-prefix --skip-columns=guid --report-changed-only

# Cached API responses were built with the old URLs.
wp transient delete --all
wp cache flush

cat <<EOF

Done. The dump came with your local admin account and its local password.
Set a new, strong one now:

  docker compose exec -u www-data wordpress wp user update admin --prompt=user_pass
EOF
