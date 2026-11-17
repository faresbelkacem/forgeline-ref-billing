#!/bin/sh
set -e
mkdir -p var/data
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console app:seed
exec "$@"
