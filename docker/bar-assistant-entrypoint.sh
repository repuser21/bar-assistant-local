#!/bin/bash
set -e

db_file="${APP_BASE_DIR}/storage/bar-assistant/database.ba3.sqlite"

# Force fresh database so our custom migrations always run cleanly.
# Render free tier loses data on every deploy anyway.
if [ -f "$db_file" ]; then
    echo "[CUSTOM] Removing stale database to run fresh migrations..."
    rm -f "$db_file"
fi

# Delegate to the base image's init command
exec /init "$@"
