#!/bin/sh
# On the server: install or update to one version. GitHub Actions runs this; run it
# by hand with an earlier version to go back to it.
set -eu
cd "$(dirname "$0")/.."
version="${1:?Usage: deploy/deploy.sh VERSION}"
grep -q '^IMAGE_TAG=' .env || { echo "IMAGE_TAG is missing in .env." >&2; exit 1; }
export IMAGE_TAG="$version"
mkdir -p data/storage data/backups

for image in $(docker compose config --images web ssr | sort -u); do
    docker image inspect "$image" > /dev/null 2>&1 || docker pull --quiet "$image"
done

docker compose up -d --wait pgsql
docker compose run --rm backup now
docker compose run --rm web php artisan migrate --force
test -f data/storage/oauth-private.key || docker compose run --rm web php artisan passport:keys
sed -i "s|^IMAGE_TAG=.*|IMAGE_TAG=$version|" .env
docker compose up -d --wait --remove-orphans
# Only unused images of this project.
docker image prune --all --force --filter label=app=pps-portal --filter until=336h > /dev/null
docker compose ps
