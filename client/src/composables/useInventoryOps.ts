import { ref } from "vue";
import AppState from "@/AppState";
import BarAssistantClient from "@/api/BarAssistantClient";

export type Price = { amount: number; amount_minor: number; currency: string; formatted: string };
export type Stock = { quantity: number; units: string; bottle_count: number | null };
export type Par = { reorder_point: number; target_level: number; units: string };
export type InventoryItem = { ingredient_id: number; stock_level: Stock | null; par_level: Par | null; is_low: boolean };
export type SittingItem = { ingredient_id: number; stock_level: Stock; unit_price: Price; line_value: Price; priced: boolean };
export type SittingValue = { total_value: Price; total_bottles: number; items: SittingItem[] };
export type CogsItem = { ingredient_id: number; category: string; usage_quantity: number; units: string; unit_cost: Price; total_cost: Price; priced: boolean };
export type Cogs = { session_id: number; total_cogs: Price; items: CogsItem[] };
export type PourCost = {
    blended_pour_cost_percent: number;
    categories: { category: string; pour_cost_percent: number; revenue: Price | null; cost: Price }[];
};
export type SessionItem = { ingredient_id: number; opening: Stock; closing: Stock | null };
export type Session = { id: number; name: string; status: string; started_at: string; closed_at: string | null; items: SessionItem[] };
export type VarianceItem = {
    ingredient_id: number;
    opening: Stock;
    closing: Stock;
    usage: number;
    expected_usage: number | null;
    variance_percent: number | null;
};
export type Variance = { session_id: number; items: VarianceItem[] };
export type Waste = {
    id: number;
    ingredient_id: number;
    quantity: number;
    units: string;
    reason: string;
    category: string;
    notes: string | null;
    created_at: string;
};

export type InventoryIngredient = {
    id: number;
    slug: string;
    name: string;
};

export type IngredientCategory = "Spirits" | "Liqueurs" | "Wine & Beer" | "Mixers & Non-Alcoholic";

export function classifyByStrength(strength: number | null | undefined): IngredientCategory {
    const s = strength ?? 0;
    if (s > 35) return "Spirits";
    if (s > 15) return "Liqueurs";
    if (s > 0) return "Wine & Beer";
    return "Mixers & Non-Alcoholic";
}

export type OpsError = { message: string };

export async function opsRequest<T>(method: string, path: string, body?: unknown): Promise<T> {
    const state = new AppState();
    const response = await fetch(`${BarAssistantClient.getBaseUrl()}${path}`, {
        method,
        headers: {
            Accept: "application/json",
            "Content-Type": "application/json",
            Authorization: `Bearer ${state.token ?? ""}`,
            "Bar-Assistant-Bar-Id": String(state.bar?.id ?? ""),
        },
        body: body === undefined ? undefined : JSON.stringify(body),
    });
    const json = await response.json().catch(() => ({}));
    if (!response.ok) {
        throw { message: json.message ?? response.statusText } as OpsError;
    }

    return json as T;
}

function barPath(suffix: string): string {
    return `/bars/${new AppState().bar.id}${suffix}`;
}

export function useInventoryOps() {
    const loading = ref(false);
    const error = ref<string | null>(null);
    const names = ref<Record<number, string>>({});
    const strengths = ref<Record<number, number>>({});

    async function run<T>(action: () => Promise<T>): Promise<T | null> {
        loading.value = true;
        error.value = null;
        try {
            return await action();
        } catch (e) {
            error.value = (e as OpsError).message ?? "Request failed";
            return null;
        } finally {
            loading.value = false;
        }
    }

    async function loadNames(): Promise<void> {
        for (let page = 1; page <= 20; page++) {
            const result = await BarAssistantClient.getIngredients({ per_page: 100, page });
            for (const ingredient of result?.data ?? []) {
                names.value[ingredient.id] = ingredient.name;
                strengths.value[ingredient.id] = ingredient.strength ?? 0;
            }
            if ((result?.meta?.current_page ?? 1) >= (result?.meta?.last_page ?? 1)) {
                break;
            }
        }
    }

    const nameOf = (id: number) => names.value[id] ?? `#${id}`;
    const categoryOf = (id: number): IngredientCategory => classifyByStrength(strengths.value[id]);

    return {
        loading,
        error,
        names,
        strengths,
        nameOf,
        categoryOf,
        loadNames,
        run,
        getInventory: () => opsRequest<{ data: InventoryItem[] }>("GET", barPath("/inventory/low-stock")),
        getInventoryIngredients: () => opsRequest<{ data: InventoryIngredient[] }>("GET", barPath("/inventory/ingredients")),
        batchStoreIngredients: (ids: number[], quantities?: Record<number, Stock>) => {
            const body: Record<string, unknown> = { ingredients: ids };
            if (quantities) body.quantities = quantities;
            return opsRequest<void>("POST", barPath("/inventory/ingredients/batch-store"), body);
        },
        batchDeleteIngredients: (ids: number[]) =>
            opsRequest<void>("POST", barPath("/inventory/ingredients/batch-delete"), { ingredients: ids }),
        getRecommendedIngredients: () => opsRequest<{ data: unknown[] }>("GET", barPath("/inventory/ingredients/recommend")),
        getIngredientExtra: (idOrSlug: number | string) =>
            opsRequest<{ data: unknown }>("GET", barPath(`/inventory/ingredients/${idOrSlug}/extra`)),
        getInventoryCocktails: () => opsRequest<{ data: unknown[] }>("GET", barPath("/inventory/cocktails")),
        getValuation: () => opsRequest<{ data: SittingValue }>("GET", barPath("/inventory/valuation")),
        getCogs: (sessionId: number) => opsRequest<{ data: Cogs }>("GET", barPath(`/inventory/cogs/${sessionId}`)),
        getPourCost: () => opsRequest<{ data: PourCost }>("GET", barPath("/inventory/pour-cost-analytics")),
        listSessions: () => opsRequest<{ data: Session[] }>("GET", barPath("/counting-sessions")),
        startSession: (name: string) => opsRequest<{ data: Session }>("POST", barPath("/counting-sessions"), { name }),
        getSession: (id: number) => opsRequest<{ data: Session }>("GET", barPath(`/counting-sessions/${id}`)),
        recordCount: (id: number, ingredientId: number, stock: Stock) => opsRequest<{ data: Session }>("PUT", barPath(`/counting-sessions/${id}/items/${ingredientId}`), stock),
        closeSession: (id: number) => opsRequest<{ data: Variance }>("POST", barPath(`/counting-sessions/${id}/close`)),
        deleteSession: (id: number) => opsRequest<void>("DELETE", barPath(`/counting-sessions/${id}`)),
        listWaste: () => opsRequest<{ data: Waste[] }>("GET", barPath("/waste-logs")),
        logWaste: (body: Record<string, unknown>) => opsRequest<{ data: Waste }>("POST", barPath("/waste-logs"), body),
        deleteWaste: (id: number) => opsRequest<void>("DELETE", barPath(`/waste-logs/${id}`)),
    };
}

export type ParStatus = "ok" | "low" | "critical";

export function parStatus(item: InventoryItem | undefined): ParStatus {
    if (!item || !item.par_level || !item.stock_level) {
        return "ok";
    }
    if (item.stock_level.quantity <= item.par_level.reorder_point / 2) {
        return "critical";
    }

    return item.is_low ? "low" : "ok";
}
