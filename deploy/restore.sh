#!/bin/sh
# On the server: replace the whole database with a copy from data/backups.
set -eu
cd "$(dirname "$0")/.."
file="data/backups/$(basename "${1:?Usage: deploy/restore.sh NAME.dump}")"
test -f "$file" || { echo "$file does not exist." >&2; exit 1; }

printf 'This replaces ALL data in the database with %s. Type "restore" to continue: ' "$file"
read -r answer
test "$answer" = restore || exit 1

docker compose up -d --wait pgsql
docker compose run --rm backup now
docker compose stop web queue scheduler
docker compose run --rm --entrypoint sh backup -ec '
    dropdb --force "$PGDATABASE"
    createdb "$PGDATABASE"
    pg_restore --no-owner --exit-on-error --dbname="$PGDATABASE" "/backups/$1"
' restore "$(basename "$file")"
docker compose run --rm web php artisan migrate --force
docker compose up -d --wait
