#!/bin/sh
# Runs after the Laravel automations (50-) and before nginx starts. Pages stay in Cloudflare's
# cache until midnight, so every new image must empty it, or old HTML would point at Vite
# assets that no longer exist. Only the web container purges (not the scheduler), and a failed
# purge must never stop the site from starting.
if [ "$SERVERSIDEUP_DEFAULT_COMMAND" = "true" ]; then
    php /var/www/html/artisan app:purge-edge-cache || true
fi
