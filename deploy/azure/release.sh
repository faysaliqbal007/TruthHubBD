#!/usr/bin/env bash
# Runs on the VM for each deployment: unpacks ~/release.tar.gz over the application.
set -euo pipefail
APP=/var/www/truthhub
cd "$APP"
test -f .env
tar -tzf ~/release.tar.gz > ~/release-files.txt
if grep -E '(^|/)(\.env([^/]*|$)|\.git|node_modules)(/|$)|(^/|(^|/)\.\.(/|$))' ~/release-files.txt; then
  echo 'Unsafe release archive'; exit 1
fi
# Folder modes and times belong to the server: some folders are owned by the web user.
tar -xzf ~/release.tar.gz -C "$APP" --no-same-permissions --no-overwrite-dir --touch
# The cache lives in the database, so on a new server it can only be cleared after migrating.
php artisan clear-compiled
php artisan config:clear
php artisan migrate --force
php artisan optimize:clear
[ -L public/storage ] || php artisan storage:link
php artisan optimize
php artisan queue:restart
rm -f ~/release.tar.gz ~/release-files.txt
echo 'Release installed.'
