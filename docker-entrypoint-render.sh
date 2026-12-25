#!/bin/sh
# Adjust nginx listen port to match Render's PORT env var (default 8080 for local)
LISTEN_PORT=${PORT:-8080}
if [ "$LISTEN_PORT" != "8080" ]; then
    find /etc/nginx -name '*.conf' -exec sed -i "s/listen 8080/listen ${LISTEN_PORT}/g" {} +
    find /etc/nginx -name '*.conf' -exec sed -i "s/listen \[::\]:8080/listen [::]:${LISTEN_PORT}/g" {} +
fi

# Run the original entrypoint/command
exec "$@"
