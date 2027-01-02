#!/bin/sh
# On your own computer: copy the backups, the uploaded files and the settings from the server.
# Files deleted on the server stay in the copy.
set -eu
server="${1:?Usage: deploy/pull-copy.sh user@server FOLDER}"
folder="${2:?Usage: deploy/pull-copy.sh user@server FOLDER}"
umask 077
mkdir -p "$folder"
rsync -a --info=stats1 "$server:pps-portal/data/backups" "$server:pps-portal/data/storage" "$server:pps-portal/.env" "$folder/"
