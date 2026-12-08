#!/bin/sh
set -e

# Render mounts secret files at /etc/secrets/<filename>. CodeIgniter reads
# its configuration from .env in the project root, so copy the secret file
# into place before Apache starts. The .env file is never baked into the
# image (it is excluded by .dockerignore).
if [ -f /etc/secrets/.env ]; then
    cp /etc/secrets/.env /var/www/html/.env
    chown root:www-data /var/www/html/.env
    chmod 640 /var/www/html/.env
fi

# Apply pending database migrations on every boot. Render's free plan has no
# shell or pre-deploy command, so this is the only reliable place to run them;
# `spark migrate` is a no-op once every migration is recorded. Set
# RUN_MIGRATIONS=false only while temporarily holding a migration back.
# A failed migration must not stop Apache: the site stays up so the failure
# can be read in the deploy logs instead of becoming a crash loop.
if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    if ! php spark migrate; then
        echo "WARNING: database migrations failed; starting with the existing schema." >&2
    fi
fi

# Hand off to the official PHP image entrypoint (keeps its php/apache
# command handling intact).
exec docker-php-entrypoint "$@"
