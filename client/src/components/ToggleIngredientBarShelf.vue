<script setup lang="ts">
import { ref } from "vue";
import { useI18n } from "vue-i18n";
import { useSaltRimToast } from "./../composables/toast";
import BarAssistantClient from "@/api/BarAssistantClient";
import AppState from "@/AppState";
import SaltRimDialog from "@/components/Dialog/SaltRimDialog.vue";
import type { components } from "@/api/api";

type IngredientBasic = components["schemas"]["IngredientBasic"];

const appState = new AppState();
const isLoading = ref(false);
const showQuantityDialog = ref(false);
const quantity = ref<number | null>(null);
const units = ref("ml");
const model = defineModel<boolean>({ required: true });
const { t } = useI18n();
const toast = useSaltRimToast();
const props = defineProps<{
    ingredient: IngredientBasic;
}>();

function toggle() {
    if (model.value) {
        remove();
    } else {
        showQuantityDialog.value = true;
    }
}

function remove() {
    isLoading.value = true;
    const postData = {
        ingredients: [props.ingredient.id],
    };

    BarAssistantClient.removeFromBarShelf(appState.bar.id, postData)
        .then(() => {
            toast.default(t("ingredient.bar-shelf-remove-success", { name: props.ingredient.name }));
            model.value = false;
            isLoading.value = false;
        })
        .catch((e) => {
            toast.error(e.message);
            isLoading.value = false;
        });
}

function addToShelf() {
    isLoading.value = true;
    showQuantityDialog.value = false;

    const postData: Record<string, unknown> = {
        ingredients: [props.ingredient.id],
    };

    if (quantity.value && quantity.value > 0) {
        postData.quantities = [
            {
                ingredient_id: props.ingredient.id,
                quantity: quantity.value,
                units: units.value,
            },
        ];
    }

    BarAssistantClient.addToBarShelf(appState.bar.id, postData)
        .then(() => {
            toast.default(t("ingredient.bar-shelf-add-success", { name: props.ingredient.name }));
            model.value = true;
            isLoading.value = false;
            quantity.value = null;
            units.value = "ml";
        })
        .catch((e) => {
            toast.error(e.message);
            isLoading.value = false;
        });
}

function skipQuantity() {
    quantity.value = null;
    addToShelf();
}
</script>
<template>
    <SaltRimDialog v-model="showQuantityDialog">
        <template #trigger>
            <slot :is-loading="isLoading" :in-list="model" :toggle="toggle">
                <template v-if="!isLoading">
                    <a v-if="!model" href="#" @click.prevent="toggle">{{ t("ingredient.add-to-bar-shelf") }}</a>
                    <a v-else href="#" @click.prevent="toggle">{{ t("ingredient.remove-from-bar-shelf") }}</a>
                </template>
                <span v-else>{{ t("loading") }}...</span>
            </slot>
        </template>
        <template #dialog>
            <div class="quantity-form">
                <h3>{{ t("ingredient.add-to-bar-shelf") }}</h3>
                <p class="quantity-form__subtitle">{{ props.ingredient.name }}</p>
                <div class="quantity-form__fields">
                    <div class="form-group">
                        <label for="qty-input">{{ t("quantity") }}</label>
                        <input id="qty-input" v-model.number="quantity" type="number" min="0" step="any" class="form-input" :placeholder="t('quantity')">
                    </div>
                    <div class="form-group">
                        <label for="units-select">{{ t("units") }}</label>
                        <select id="units-select" v-model="units" class="form-input">
                            <option value="ml">ml</option>
                            <option value="oz">oz</option>
                            <option value="cl">cl</option>
                        </select>
                    </div>
                </div>
                <div class="quantity-form__actions">
                    <button type="button" class="button button--dark" @click="addToShelf">{{ t("save") }}</button>
                    <button type="button" class="button button--outline" @click="skipQuantity">{{ t("ingredient.add-to-bar-shelf") }} {{ t("ingredient.without-quantity") }}</button>
                </div>
            </div>
        </template>
    </SaltRimDialog>
</template>
<style scoped>
.quantity-form {
    padding: 1rem;
}

.quantity-form__subtitle {
    color: var(--clr-gray-500);
    margin-bottom: 1rem;
}

.quantity-form__fields {
    display: flex;
    gap: 1rem;
    margin-bottom: 1.5rem;
}

.quantity-form__fields .form-group {
    flex: 1;
}

.quantity-form__fields label {
    display: block;
    margin-bottom: 0.25rem;
    font-weight: 600;
    font-size: 0.85rem;
}

.quantity-form__actions {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
}
</style>
