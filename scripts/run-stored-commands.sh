#!/bin/sh
# End-to-end check of the stored commands (forgeline.commands.json) in a clean container.
# Copies the sources without vendor/ or var/, runs setup, test, lint, then serves the app
# and fetches /health. Needs only Docker. Image names use the forgeline-e0s10 prefix.
set -eu
here=$(cd "$(dirname "$0")/.." && pwd)
docker build -q -t forgeline-e0s10-billing-base --target base "$here" >/dev/null
docker run --rm --name forgeline-e0s10-billing-stored-commands \
    -v "$here":/src:ro forgeline-e0s10-billing-base sh -ec '
mkdir /work
cd /src && tar cf - --exclude=./vendor --exclude=./var --exclude=./.git . | tar xf - -C /work
cd /work
composer install --no-interaction
vendor/bin/phpunit
vendor/bin/php-cs-fixer check
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console app:seed
php -S 0.0.0.0:8000 -t public >/tmp/server.log 2>&1 &
pid=$!
sleep 2
php -r "echo file_get_contents(\"http://127.0.0.1:8000/health\"), PHP_EOL;"
php -r "exit(str_contains(file_get_contents(\"http://127.0.0.1:8000/customers/acme/invoices\"), \"INV-1002\") ? 0 : 1);"
kill $pid
echo STORED COMMANDS OK
'
