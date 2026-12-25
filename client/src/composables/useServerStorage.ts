const STORAGE_SERVER_URL = (window as any).srConfig?.STORAGE_URL || "http://localhost:8083";
const BAR_ID = "1";

const MIGRATION_FLAG = "storage-migrated-v1";

const LOCAL_KEYS = [
  "bottle-memberships",
  "bar-sections",
  "inventory-photos",
  "pos-reports",
  "bartrack_pos_data",
  "notification-settings",
  "notification-logs",
  "ledger-price-overrides",
] as const;

type StoreKey = (typeof LOCAL_KEYS)[number];

function headers(): Record<string, string> {
  return {
    "Content-Type": "application/json",
    "Bar-Assistant-Bar-Id": BAR_ID,
  };
}

async function isServerAvailable(): Promise<boolean> {
  try {
    const res = await fetch(`${STORAGE_SERVER_URL}/health`, {
      signal: AbortSignal.timeout(2000),
    });
    return res.ok;
  } catch {
    return false;
  }
}

export async function migrateLocalStorageToServer(): Promise<string[]> {
  if (localStorage.getItem(MIGRATION_FLAG)) return [];

  const available = await isServerAvailable();
  if (!available) return [];

  const payload: Record<string, unknown> = {};
  for (const key of LOCAL_KEYS) {
    const raw = localStorage.getItem(key);
    if (raw) {
      try {
        payload[key] = JSON.parse(raw);
      } catch {
        // skip unparseable
      }
    }
  }

  if (Object.keys(payload).length === 0) {
    localStorage.setItem(MIGRATION_FLAG, new Date().toISOString());
    return [];
  }

  const res = await fetch(`${STORAGE_SERVER_URL}/migrate`, {
    method: "POST",
    headers: headers(),
    body: JSON.stringify(payload),
  });

  if (!res.ok) return [];

  const result = (await res.json()) as { migrated: string[] };
  localStorage.setItem(MIGRATION_FLAG, new Date().toISOString());
  return result.migrated;
}

export function useServerStorage<T>(storeKey: StoreKey) {
  async function load(): Promise<T | null> {
    try {
      const res = await fetch(`${STORAGE_SERVER_URL}/store/${storeKey}`, {
        headers: headers(),
        signal: AbortSignal.timeout(3000),
      });
      if (!res.ok) throw new Error(`HTTP ${res.status}`);
      return (await res.json()) as T;
    } catch {
      const raw = localStorage.getItem(storeKey);
      if (!raw) return null;
      try {
        return JSON.parse(raw) as T;
      } catch {
        return null;
      }
    }
  }

  async function save(data: T): Promise<void> {
    localStorage.setItem(storeKey, JSON.stringify(data));
    try {
      await fetch(`${STORAGE_SERVER_URL}/store/${storeKey}`, {
        method: "PUT",
        headers: headers(),
        body: JSON.stringify(data),
        signal: AbortSignal.timeout(3000),
      });
    } catch {
      // localStorage already saved as fallback
    }
  }

  return { load, save };
}

export function usePhotoStorage() {
  interface Photo {
    id: string;
    ingredient_id: number;
    type: "open" | "closed";
    timestamp: string;
    dataUrl: string;
    notes: string;
  }

  async function loadPhotos(): Promise<Photo[]> {
    try {
      const res = await fetch(`${STORAGE_SERVER_URL}/photos`, {
        headers: headers(),
        signal: AbortSignal.timeout(5000),
      });
      if (!res.ok) throw new Error(`HTTP ${res.status}`);
      const rows = (await res.json()) as any[];
      return rows.map((r) => ({
        id: r.id,
        ingredient_id: r.ingredient_id,
        type: r.type,
        timestamp: r.timestamp,
        dataUrl: r.data_url,
        notes: r.notes,
      }));
    } catch {
      const raw = localStorage.getItem("inventory-photos");
      if (!raw) return [];
      try {
        return JSON.parse(raw) as Photo[];
      } catch {
        return [];
      }
    }
  }

  async function savePhotos(photos: Photo[]): Promise<void> {
    localStorage.setItem("inventory-photos", JSON.stringify(photos));
    try {
      await fetch(`${STORAGE_SERVER_URL}/photos`, {
        method: "PUT",
        headers: headers(),
        body: JSON.stringify(photos),
        signal: AbortSignal.timeout(10000),
      });
    } catch {
      // localStorage already saved as fallback
    }
  }

  async function addPhoto(photo: Photo): Promise<void> {
    try {
      await fetch(`${STORAGE_SERVER_URL}/photos`, {
        method: "POST",
        headers: headers(),
        body: JSON.stringify(photo),
        signal: AbortSignal.timeout(5000),
      });
    } catch {
      // fall through — caller also updates local array
    }
  }

  async function deletePhoto(id: string): Promise<void> {
    try {
      await fetch(`${STORAGE_SERVER_URL}/photos/${id}`, {
        method: "DELETE",
        headers: headers(),
        signal: AbortSignal.timeout(3000),
      });
    } catch {
      // fall through
    }
  }

  return { loadPhotos, savePhotos, addPhoto, deletePhoto };
}
