#!/bin/sh
set -eu

key_file=/var/www/html/storage/app/app.key

if [ ! -s "$key_file" ]; then
    temporary_key=$(mktemp "$key_file.XXXXXX")
    php -r 'echo "base64:", base64_encode(random_bytes(32)), PHP_EOL;' > "$temporary_key"
    mv "$temporary_key" "$key_file"
fi

APP_KEY=$(cat "$key_file")
export APP_KEY

if [ ! -e "$DB_DATABASE" ]; then
    install -o www-data -g www-data -m 0640 /dev/null "$DB_DATABASE"
fi

runuser -u www-data -- php artisan migrate --seed --force --no-interaction
runuser -u www-data -- php artisan view:clear --no-interaction

exec "$@"
