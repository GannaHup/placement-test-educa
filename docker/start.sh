#!/bin/sh
set -eu
install -d -o www-data -g www-data -m 2770 storage/cache/blade storage/logs
php bin/database.php migrate
case "${APP_ENV:-production}" in
  development) php bin/database.php seed ;;
esac
exec docker-php-entrypoint "$@"
