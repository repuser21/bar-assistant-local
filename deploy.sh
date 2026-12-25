#!/bin/bash
set -euo pipefail

echo "=== Bar Assistant Production Deploy ==="
echo ""

# Check .env.production exists and has real values
if [ ! -f .env.production ]; then
  echo "ERROR: .env.production not found. Copy it and fill in your server IP:"
  echo "  cp .env.production.example .env.production"
  exit 1
fi

if grep -q "your-server-ip-or-domain" .env.production; then
  echo "ERROR: Update .env.production — replace 'your-server-ip-or-domain' with your server's IP or domain."
  exit 1
fi

if grep -q "CHANGE-ME" .env.production; then
  echo "WARNING: Generate a real MEILI_MASTER_KEY. Example:"
  echo "  openssl rand -base64 32"
  echo ""
fi

echo "1/3  Building images..."
docker compose -f docker-compose.production.yml --env-file .env.production build

echo ""
echo "2/3  Starting services..."
docker compose -f docker-compose.production.yml --env-file .env.production up -d

echo ""
echo "3/3  Waiting for health checks..."
sleep 5

API_URL=$(grep '^API_URL=' .env.production | cut -d= -f2-)
STORAGE_URL=$(grep '^STORAGE_URL=' .env.production | cut -d= -f2-)

echo -n "  Bar Assistant API: "
curl -sf "${API_URL}/api/server/version" > /dev/null 2>&1 && echo "OK" || echo "WAITING (may take 30s on first start)"

echo -n "  Storage server:    "
curl -sf "${STORAGE_URL}/health" > /dev/null 2>&1 && echo "OK" || echo "WAITING"

echo ""
echo "=== Deploy complete ==="
echo "  Client:   http://$(grep '^SERVER=' .env.production | cut -d= -f2-)"
echo "  API:      ${API_URL}"
echo "  Storage:  ${STORAGE_URL}"
echo ""
echo "Open the client URL in your browser to get started."
