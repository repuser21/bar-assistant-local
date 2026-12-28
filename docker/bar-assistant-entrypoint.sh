#!/bin/bash
set -e

db_file="/var/www/cocktails/storage/bar-assistant/database.ba3.sqlite"

echo "[CUSTOM] Entrypoint running (v2 - forced redeploy)..."
echo "[CUSTOM] DB path: $db_file"

# Force fresh database so our custom migrations always run cleanly.
# Render free tier loses data on every deploy anyway.
if [ -f "$db_file" ]; then
    echo "[CUSTOM] Removing stale database to run fresh migrations..."
    rm -f "$db_file"
else
    echo "[CUSTOM] No existing database found."
fi

# Verify our custom migration file exists
if [ -f "/var/www/cocktails/database/migrations/2026_12_28_000001_fix_taste_descriptors_table.php" ]; then
    echo "[CUSTOM] Fix migration file found."
else
    echo "[CUSTOM] WARNING: Fix migration file NOT found!"
    ls -la /var/www/cocktails/database/migrations/ 2>/dev/null || echo "[CUSTOM] Cannot list migrations dir"
fi

# Delegate to the base image's init command
exec /init "$@"
