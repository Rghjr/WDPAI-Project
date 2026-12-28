#!/bin/sh
set -e

cd /app

LOCK_FILE="composer.lock"
MARKER_FILE="vendor/.composer-lock-sha256"

CURRENT_HASH=""
if [ -f "$LOCK_FILE" ]; then
    CURRENT_HASH="$(sha256sum "$LOCK_FILE" | awk '{print $1}')"
fi

STORED_HASH=""
if [ -f "$MARKER_FILE" ]; then
    STORED_HASH="$(cat "$MARKER_FILE")"
fi

if [ ! -f "vendor/autoload.php" ] || [ "$CURRENT_HASH" != "$STORED_HASH" ]; then
    composer install --no-interaction --prefer-dist --optimize-autoloader
    if [ -n "$CURRENT_HASH" ]; then
        printf '%s\n' "$CURRENT_HASH" > "$MARKER_FILE"
    fi
fi

exec "$@"
