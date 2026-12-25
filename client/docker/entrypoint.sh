#!/bin/sh

envsubst < /var/www/config.js > /var/www/html/config.js

# Generate a cache buster based on the config file's content hash
CONFIG_HASH=$(md5sum /var/www/html/config.js | cut -d' ' -f1)

# Update the HTML to include the cache buster query parameter
if grep -q 'src="/config.js"' /var/www/html/index.html; then
    sed -i "s|src=\"/config.js\"|src=\"/config.js?v=${CONFIG_HASH}\"|" /var/www/html/index.html
else
    echo "entrypoint: config.js script tag not found in index.html, skipping cache busting" >&2
fi

# Use PORT env var (Render sets this to 10000) or default to 8080
LISTEN_PORT=${PORT:-8080}
sed "s|listen 8080|listen ${LISTEN_PORT}|g; s|listen \[::\]:8080|listen [::]:${LISTEN_PORT}|g" /etc/nginx/conf.d/default.conf > /tmp/default.conf
cp /tmp/default.conf /etc/nginx/conf.d/default.conf

exec nginx -g "daemon off;"
