import { Database } from "bun:sqlite";
import { join } from "path";

const DB_PATH = process.env.DB_PATH || join(import.meta.dir, "storage.db");
const PORT = parseInt(process.env.PORT || "8083", 10);

const db = new Database(DB_PATH, { create: true });
db.exec("PRAGMA journal_mode = WAL");
db.exec("PRAGMA foreign_keys = ON");

db.exec(`
  CREATE TABLE IF NOT EXISTS kv_store (
    bar_id INTEGER NOT NULL,
    store_key TEXT NOT NULL,
    data TEXT NOT NULL DEFAULT '{}',
    updated_at TEXT NOT NULL DEFAULT (datetime('now')),
    PRIMARY KEY (bar_id, store_key)
  )
`);

db.exec(`
  CREATE TABLE IF NOT EXISTS photos (
    id TEXT PRIMARY KEY,
    bar_id INTEGER NOT NULL,
    ingredient_id INTEGER NOT NULL,
    type TEXT NOT NULL CHECK(type IN ('open', 'closed')),
    timestamp TEXT NOT NULL,
    data_url TEXT NOT NULL,
    notes TEXT NOT NULL DEFAULT '',
    created_at TEXT NOT NULL DEFAULT (datetime('now'))
  )
`);

db.exec(`
  CREATE INDEX IF NOT EXISTS idx_photos_bar ON photos(bar_id)
`);

const getStmt = db.prepare(
  "SELECT data FROM kv_store WHERE bar_id = ? AND store_key = ?"
);
const putStmt = db.prepare(`
  INSERT INTO kv_store (bar_id, store_key, data, updated_at)
  VALUES (?, ?, ?, datetime('now'))
  ON CONFLICT(bar_id, store_key) DO UPDATE SET data = excluded.data, updated_at = datetime('now')
`);

const getPhotosStmt = db.prepare(
  "SELECT id, ingredient_id, type, timestamp, data_url, notes FROM photos WHERE bar_id = ?"
);
const putPhotoStmt = db.prepare(`
  INSERT OR REPLACE INTO photos (id, bar_id, ingredient_id, type, timestamp, data_url, notes)
  VALUES (?, ?, ?, ?, ?, ?, ?)
`);
const deletePhotoStmt = db.prepare("DELETE FROM photos WHERE id = ? AND bar_id = ?");
const deleteAllPhotosStmt = db.prepare("DELETE FROM photos WHERE bar_id = ?");

function corsHeaders(): Record<string, string> {
  return {
    "Access-Control-Allow-Origin": "*",
    "Access-Control-Allow-Methods": "GET, PUT, POST, DELETE, OPTIONS",
    "Access-Control-Allow-Headers": "Content-Type, Bar-Assistant-Bar-Id",
    "Content-Type": "application/json",
  };
}

function barId(req: Request): number {
  const h = req.headers.get("Bar-Assistant-Bar-Id");
  return h ? parseInt(h, 10) : 1;
}

function jsonOk(data: unknown, status = 200): Response {
  return new Response(JSON.stringify(data), { status, headers: corsHeaders() });
}

function jsonErr(msg: string, status = 400): Response {
  return new Response(JSON.stringify({ error: msg }), { status, headers: corsHeaders() });
}

const VALID_STORES = [
  "bottle-memberships",
  "bar-sections",
  "pos-reports",
  "bartrack_pos_data",
  "notification-settings",
  "notification-logs",
  "ledger-price-overrides",
] as const;

const server = Bun.serve({
  port: PORT,
  async fetch(req) {
    if (req.method === "OPTIONS") {
      return new Response(null, { status: 204, headers: corsHeaders() });
    }

    const url = new URL(req.url);
    const path = url.pathname;

    // Health check
    if (path === "/health" && req.method === "GET") {
      return jsonOk({ status: "ok", stores: VALID_STORES });
    }

    // KV store: GET /store/:key
    const storeMatch = path.match(/^\/store\/([a-z_-]+)$/);
    if (storeMatch) {
      const key = storeMatch[1];
      if (!VALID_STORES.includes(key as any)) {
        return jsonErr(`Unknown store: ${key}`, 404);
      }

      const bid = barId(req);

      if (req.method === "GET") {
        const row = getStmt.get(bid, key) as { data: string } | null;
        return jsonOk(row ? JSON.parse(row.data) : null);
      }

      if (req.method === "PUT") {
        const body = await req.json();
        putStmt.run(bid, key, JSON.stringify(body));
        return jsonOk({ ok: true });
      }

      return jsonErr("Method not allowed", 405);
    }

    // Photos: GET /photos
    if (path === "/photos" && req.method === "GET") {
      const bid = barId(req);
      const rows = getPhotosStmt.all(bid) as any[];
      return jsonOk(rows);
    }

    // Photos: PUT /photos (bulk replace)
    if (path === "/photos" && req.method === "PUT") {
      const bid = barId(req);
      const photos = (await req.json()) as any[];

      const tx = db.transaction(() => {
        deleteAllPhotosStmt.run(bid);
        for (const p of photos) {
          putPhotoStmt.run(p.id, bid, p.ingredient_id, p.type, p.timestamp, p.data_url || p.dataUrl, p.notes || "");
        }
      });
      tx();
      return jsonOk({ ok: true, count: photos.length });
    }

    // Photos: POST /photos (add one)
    if (path === "/photos" && req.method === "POST") {
      const bid = barId(req);
      const p = await req.json();
      putPhotoStmt.run(p.id, bid, p.ingredient_id, p.type, p.timestamp, p.data_url || p.dataUrl, p.notes || "");
      return jsonOk({ ok: true });
    }

    // Photos: DELETE /photos/:id
    const photoDeleteMatch = path.match(/^\/photos\/(.+)$/);
    if (photoDeleteMatch && req.method === "DELETE") {
      const bid = barId(req);
      deletePhotoStmt.run(photoDeleteMatch[1], bid);
      return jsonOk({ ok: true });
    }

    // WhatsApp send via CallMeBot: POST /whatsapp/send
    if (path === "/whatsapp/send" && req.method === "POST") {
      const body = (await req.json()) as { phone: string; apikey: string; message: string };
      if (!body.phone || !body.apikey || !body.message) {
        return jsonErr("Missing phone, apikey, or message");
      }
      const encoded = encodeURIComponent(body.message);
      const phone = body.phone.replace(/[^0-9+]/g, "");
      const apiUrl = `https://api.callmebot.com/whatsapp.php?phone=${phone}&text=${encoded}&apikey=${body.apikey}`;
      try {
        const resp = await fetch(apiUrl);
        const text = await resp.text();
        if (resp.ok && !text.toLowerCase().includes("error")) {
          return jsonOk({ ok: true, status: "sent", response: text.slice(0, 200) });
        }
        return jsonOk({ ok: false, status: "failed", response: text.slice(0, 200) });
      } catch (e: any) {
        return jsonOk({ ok: false, status: "failed", response: e.message });
      }
    }

    // Bulk migration endpoint: POST /migrate
    if (path === "/migrate" && req.method === "POST") {
      const bid = barId(req);
      const body = (await req.json()) as Record<string, unknown>;
      const migrated: string[] = [];

      const tx = db.transaction(() => {
        for (const [key, value] of Object.entries(body)) {
          if (key === "inventory-photos" && Array.isArray(value)) {
            deleteAllPhotosStmt.run(bid);
            for (const p of value as any[]) {
              putPhotoStmt.run(p.id, bid, p.ingredient_id, p.type, p.timestamp, p.dataUrl || p.data_url || "", p.notes || "");
            }
            migrated.push(key);
          } else if (VALID_STORES.includes(key as any)) {
            putStmt.run(bid, key, JSON.stringify(value));
            migrated.push(key);
          }
        }
      });
      tx();

      return jsonOk({ ok: true, migrated });
    }

    return jsonErr("Not found", 404);
  },
});

console.log(`Storage server running on http://localhost:${PORT}`);
