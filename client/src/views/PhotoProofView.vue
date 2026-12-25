<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, nextTick } from "vue";
import OpsPage from "@/components/Inventory/OpsPage.vue";
import OpsKpiCard from "@/components/Inventory/OpsKpiCard.vue";
import { useInventoryOps, type SittingValue } from "@/composables/useInventoryOps";
import { usePhotoStorage } from "@/composables/useServerStorage";

type PhotoProof = {
    id: string;
    ingredient_id: number;
    type: "open" | "closed";
    timestamp: string;
    dataUrl: string;
    notes: string;
};

const photoStorage = usePhotoStorage();
const ops = useInventoryOps();
const stocked = ref<{ ingredient_id: number }[]>([]);
const photos = ref<PhotoProof[]>([]);

const ingredientId = ref<number | null>(null);
const photoType = ref<"open" | "closed">("open");
const photoNotes = ref("");

const cameraActive = ref(false);
const cameraError = ref<string | null>(null);
const videoRef = ref<HTMLVideoElement | null>(null);
const canvasRef = ref<HTMLCanvasElement | null>(null);
const capturedImage = ref<string | null>(null);
const fileInputRef = ref<HTMLInputElement | null>(null);
let stream: MediaStream | null = null;

const filterIngredient = ref<number | null>(null);
const filterType = ref<"all" | "open" | "closed">("all");

async function loadPhotos() {
    photos.value = await photoStorage.loadPhotos() ?? [];
}

async function savePhotos() {
    await photoStorage.savePhotos(photos.value);
}

onMounted(async () => {
    await loadPhotos();
    await ops.run(async () => {
        const val = (await ops.getValuation()).data;
        stocked.value = val.items.map((i) => ({ ingredient_id: i.ingredient_id }));
        await ops.loadNames();
    });
});

onUnmounted(() => {
    stopCamera();
});

async function startCamera() {
    cameraError.value = null;
    try {
        stream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: "environment", width: { ideal: 1280 }, height: { ideal: 720 } },
        });
        cameraActive.value = true;
        await nextTick();
        if (videoRef.value) {
            videoRef.value.srcObject = stream;
        }
    } catch {
        cameraError.value = "Camera access denied or unavailable. Use file upload instead.";
        cameraActive.value = false;
    }
}

function stopCamera() {
    if (stream) {
        stream.getTracks().forEach((t) => t.stop());
        stream = null;
    }
    cameraActive.value = false;
}

function capturePhoto() {
    if (!videoRef.value || !canvasRef.value) return;
    const video = videoRef.value;
    const canvas = canvasRef.value;
    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;
    const ctx = canvas.getContext("2d");
    if (!ctx) return;
    ctx.drawImage(video, 0, 0);
    capturedImage.value = canvas.toDataURL("image/jpeg", 0.7);
    stopCamera();
}

function handleFileUpload(event: Event) {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = () => {
        capturedImage.value = reader.result as string;
    };
    reader.readAsDataURL(file);
}

function clearCapture() {
    capturedImage.value = null;
    if (fileInputRef.value) fileInputRef.value.value = "";
}

function savePhoto() {
    if (!capturedImage.value || ingredientId.value === null) return;
    const photo: PhotoProof = {
        id: `${Date.now()}-${Math.random().toString(36).slice(2, 8)}`,
        ingredient_id: ingredientId.value,
        type: photoType.value,
        timestamp: new Date().toISOString(),
        dataUrl: capturedImage.value,
        notes: photoNotes.value,
    };
    photos.value.unshift(photo);
    savePhotos();
    capturedImage.value = null;
    photoNotes.value = "";
    if (fileInputRef.value) fileInputRef.value.value = "";
}

function deletePhoto(id: string) {
    photos.value = photos.value.filter((p) => p.id !== id);
    savePhotos();
}

const totalPhotos = computed(() => photos.value.length);
const openCount = computed(() => photos.value.filter((p) => p.type === "open").length);
const closedCount = computed(() => photos.value.filter((p) => p.type === "closed").length);
const todayCount = computed(() => {
    const today = new Date().toISOString().slice(0, 10);
    return photos.value.filter((p) => p.timestamp.slice(0, 10) === today).length;
});

const filteredPhotos = computed(() => {
    return photos.value.filter((p) => {
        if (filterIngredient.value !== null && p.ingredient_id !== filterIngredient.value) return false;
        if (filterType.value !== "all" && p.type !== filterType.value) return false;
        return true;
    });
});

function formatDate(ts: string) {
    const d = new Date(ts);
    return d.toLocaleDateString(undefined, { month: "short", day: "numeric", hour: "2-digit", minute: "2-digit" });
}
</script>

<template>
    <OpsPage title="Photo Proof of Inventory">
        <p v-if="ops.error.value" class="ops-error">{{ ops.error.value }}</p>

        <div class="proof-kpi-row">
            <OpsKpiCard materialIcon="photo_library" label="Total Photos" :value="totalPhotos" accent="primary">
                <div class="proof-sub">
                    <div class="proof-sub__item">
                        <span class="proof-sub__label">All Time</span>
                        <span class="proof-sub__value">{{ totalPhotos }} captured</span>
                    </div>
                </div>
            </OpsKpiCard>
            <OpsKpiCard materialIcon="liquor" label="Open Bottles" :value="openCount" accent="low">
                <div class="proof-sub">
                    <div class="proof-sub__item">
                        <span class="proof-sub__label">Status</span>
                        <span class="proof-sub__value">{{ openCount }} documented</span>
                    </div>
                </div>
            </OpsKpiCard>
            <OpsKpiCard materialIcon="inventory_2" label="Closed Bottles" :value="closedCount" accent="ok">
                <div class="proof-sub">
                    <div class="proof-sub__item">
                        <span class="proof-sub__label">Sealed</span>
                        <span class="proof-sub__value">{{ closedCount }} verified</span>
                    </div>
                </div>
            </OpsKpiCard>
            <OpsKpiCard materialIcon="today" label="Today's Captures" :value="todayCount" accent="secondary">
                <div class="proof-sub">
                    <div class="proof-sub__item">
                        <span class="proof-sub__label">Session</span>
                        <span class="proof-sub__value">{{ todayCount === 0 ? 'No captures yet' : `${todayCount} today` }}</span>
                    </div>
                </div>
            </OpsKpiCard>
        </div>

        <div class="proof-layout">
            <div class="ops-card proof-capture">
                <div class="proof-capture__header">
                    <span class="material-icon proof-capture__icon">add_a_photo</span>
                    <h2 class="proof-capture__heading">Capture Proof</h2>
                </div>

                <div class="proof-capture__field">
                    <label class="ops-section-label">Ingredient</label>
                    <select v-model="ingredientId" class="ops-input" required>
                        <option :value="null" disabled>Select an ingredient</option>
                        <option v-for="item in stocked" :key="item.ingredient_id" :value="item.ingredient_id">
                            {{ ops.nameOf(item.ingredient_id) }}
                        </option>
                    </select>
                </div>

                <div class="proof-capture__field">
                    <label class="ops-section-label">Bottle Status</label>
                    <div class="proof-chips">
                        <button
                            type="button"
                            class="proof-chip"
                            :class="{ 'proof-chip--active': photoType === 'open' }"
                            @click="photoType = 'open'"
                        >
                            <span class="material-icon proof-chip__icon">local_bar</span>
                            Open Bottle
                        </button>
                        <button
                            type="button"
                            class="proof-chip"
                            :class="{ 'proof-chip--active': photoType === 'closed' }"
                            @click="photoType = 'closed'"
                        >
                            <span class="material-icon proof-chip__icon">inventory_2</span>
                            Closed Bottle
                        </button>
                    </div>
                </div>

                <div class="proof-capture__field">
                    <label class="ops-section-label">Photo</label>
                    <div class="proof-camera-area">
                        <div v-if="cameraActive" class="proof-camera-preview">
                            <video ref="videoRef" autoplay playsinline muted class="proof-video" />
                            <button type="button" class="proof-shutter" @click="capturePhoto">
                                <span class="material-icon">camera</span>
                            </button>
                            <button type="button" class="proof-camera-close" @click="stopCamera">
                                <span class="material-icon">close</span>
                            </button>
                        </div>

                        <div v-else-if="capturedImage" class="proof-preview">
                            <img :src="capturedImage" alt="Captured photo" class="proof-preview__img" />
                            <button type="button" class="proof-preview__clear" @click="clearCapture">
                                <span class="material-icon">close</span>
                                Retake
                            </button>
                        </div>

                        <div v-else class="proof-camera-actions">
                            <button type="button" class="ops-btn ops-btn--secondary" @click="startCamera">
                                <span class="material-icon">camera_alt</span>
                                Open Camera
                            </button>
                            <span class="proof-camera-or">or</span>
                            <label class="ops-btn ops-btn--secondary proof-upload-label">
                                <span class="material-icon">upload_file</span>
                                Upload Photo
                                <input
                                    ref="fileInputRef"
                                    type="file"
                                    accept="image/*"
                                    capture="environment"
                                    class="proof-file-input"
                                    @change="handleFileUpload"
                                />
                            </label>
                        </div>
                        <p v-if="cameraError" class="proof-camera-error">{{ cameraError }}</p>
                    </div>
                </div>

                <div class="proof-capture__field">
                    <label class="ops-section-label">Notes (optional)</label>
                    <textarea v-model="photoNotes" class="ops-input proof-textarea" rows="2" placeholder="Add any observations..." />
                </div>

                <button
                    type="button"
                    class="ops-btn ops-btn--primary proof-save-btn"
                    :disabled="!capturedImage || ingredientId === null"
                    @click="savePhoto"
                >
                    <span class="material-icon">save</span>
                    Save Photo Proof
                </button>

                <canvas ref="canvasRef" class="proof-canvas-hidden" />
            </div>

            <div class="proof-gallery-section">
                <div class="proof-gallery__header">
                    <h2 class="proof-gallery__title">
                        <span class="material-icon">photo_library</span>
                        Photo Gallery
                    </h2>
                    <span class="proof-gallery__meta">{{ filteredPhotos.length }} photos</span>
                </div>

                <div class="proof-filters">
                    <select v-model="filterIngredient" class="ops-input proof-filter-select">
                        <option :value="null">All Ingredients</option>
                        <option v-for="item in stocked" :key="item.ingredient_id" :value="item.ingredient_id">
                            {{ ops.nameOf(item.ingredient_id) }}
                        </option>
                    </select>
                    <div class="proof-chips proof-chips--filter">
                        <button
                            type="button"
                            class="proof-chip"
                            :class="{ 'proof-chip--active': filterType === 'all' }"
                            @click="filterType = 'all'"
                        >All</button>
                        <button
                            type="button"
                            class="proof-chip"
                            :class="{ 'proof-chip--active': filterType === 'open' }"
                            @click="filterType = 'open'"
                        >Open</button>
                        <button
                            type="button"
                            class="proof-chip"
                            :class="{ 'proof-chip--active': filterType === 'closed' }"
                            @click="filterType = 'closed'"
                        >Closed</button>
                    </div>
                </div>

                <div v-if="filteredPhotos.length === 0" class="proof-empty">
                    <span class="material-icon proof-empty__icon">photo_camera</span>
                    <p class="proof-empty__text">No photos captured yet</p>
                </div>

                <div v-else class="proof-grid">
                    <div v-for="photo in filteredPhotos" :key="photo.id" class="proof-card">
                        <div class="proof-card__img-wrap">
                            <img :src="photo.dataUrl" :alt="ops.nameOf(photo.ingredient_id)" class="proof-card__img" />
                            <span class="proof-card__badge" :class="`proof-card__badge--${photo.type}`">
                                {{ photo.type }}
                            </span>
                        </div>
                        <div class="proof-card__body">
                            <span class="proof-card__name">{{ ops.nameOf(photo.ingredient_id) }}</span>
                            <span class="proof-card__time">{{ formatDate(photo.timestamp) }}</span>
                            <p v-if="photo.notes" class="proof-card__notes">{{ photo.notes }}</p>
                        </div>
                        <button type="button" class="proof-card__delete" @click="deletePhoto(photo.id)">
                            <span class="material-icon">delete</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </OpsPage>
</template>

<style scoped>
.proof-kpi-row {
    display: grid;
    gap: var(--ops-gutter);
    grid-template-columns: repeat(4, 1fr);
    margin-bottom: calc(var(--ops-gutter) * 2);
}

@media (max-width: 1023px) {
    .proof-kpi-row { grid-template-columns: repeat(2, 1fr); }
}

@media (max-width: 480px) {
    .proof-kpi-row { grid-template-columns: 1fr; }
}

.proof-sub {
    display: flex;
    gap: 1rem;
    padding-top: 0.625rem;
    margin-top: 0.625rem;
    border-top: 1px solid var(--ops-border);
}

.proof-sub__item {
    display: flex;
    flex-direction: column;
    gap: 0.125rem;
}

.proof-sub__label {
    font-family: var(--ops-font-data);
    font-size: 0.625rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: var(--ops-text-muted);
}

.proof-sub__value {
    font-family: var(--ops-font-data);
    font-size: 0.8125rem;
    font-weight: 600;
    color: var(--ops-text);
}

.proof-layout {
    display: grid;
    gap: calc(var(--ops-gutter) * 2);
    grid-template-columns: 380px 1fr;
}

@media (max-width: 1023px) {
    .proof-layout { grid-template-columns: 1fr; }
}

.proof-capture {
    padding: 1.5rem;
    display: flex;
    flex-direction: column;
    gap: 1.25rem;
    align-self: start;
    position: sticky;
    top: 1rem;
}

.proof-capture__header {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding-bottom: 0.75rem;
    border-bottom: 2px solid transparent;
    border-image: linear-gradient(90deg, var(--ops-primary), rgba(94, 23, 61, 0.2), transparent) 1;
}

.proof-capture__icon {
    font-size: 1.25rem;
    color: var(--ops-primary);
}

.proof-capture__heading {
    font-family: var(--ops-font-heading);
    font-size: 1.125rem;
    font-weight: 700;
    margin: 0;
    color: var(--ops-text);
}

.proof-capture__field {
    display: flex;
    flex-direction: column;
    gap: 0.375rem;
}

.proof-chips {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.proof-chips--filter {
    flex-shrink: 0;
}

.proof-chip {
    display: inline-flex;
    align-items: center;
    gap: 0.375rem;
    padding: 0.375rem 0.875rem;
    border-radius: var(--ops-radius-full);
    border: 1px solid var(--ops-border);
    background: var(--ops-surface-container-lowest);
    color: var(--ops-text-muted);
    font-family: var(--ops-font-body);
    font-size: 0.8125rem;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.2s ease;
}

.proof-chip:hover {
    border-color: var(--ops-primary);
    color: var(--ops-primary);
}

.proof-chip--active {
    background: var(--ops-primary);
    border-color: var(--ops-primary);
    color: #fff;
}

.proof-chip__icon {
    font-size: 0.875rem;
}

.proof-camera-area {
    border: 2px dashed var(--ops-border);
    border-radius: var(--ops-radius-xl);
    padding: 1.25rem;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 0.75rem;
    background: var(--ops-surface-container-lowest);
    min-height: 180px;
    justify-content: center;
}

.proof-camera-preview {
    position: relative;
    width: 100%;
    border-radius: var(--ops-radius-lg);
    overflow: hidden;
}

.proof-video {
    width: 100%;
    display: block;
    border-radius: var(--ops-radius-lg);
}

.proof-shutter {
    position: absolute;
    bottom: 1rem;
    left: 50%;
    transform: translateX(-50%);
    width: 3.5rem;
    height: 3.5rem;
    border-radius: var(--ops-radius-full);
    border: 3px solid #fff;
    background: rgba(122, 46, 84, 0.85);
    color: #fff;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: transform 0.15s ease;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
}

.proof-shutter:hover {
    transform: translateX(-50%) scale(1.1);
}

.proof-shutter .material-icon {
    font-size: 1.5rem;
}

.proof-camera-close {
    position: absolute;
    top: 0.5rem;
    right: 0.5rem;
    width: 2rem;
    height: 2rem;
    border-radius: var(--ops-radius-full);
    border: none;
    background: rgba(0, 0, 0, 0.5);
    color: #fff;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
}

.proof-camera-actions {
    display: flex;
    align-items: center;
    gap: 1rem;
    flex-wrap: wrap;
    justify-content: center;
}

.proof-camera-or {
    font-family: var(--ops-font-body);
    font-size: 0.8125rem;
    color: var(--ops-text-muted);
}

.proof-upload-label {
    cursor: pointer;
}

.proof-file-input {
    display: none;
}

.proof-camera-error {
    font-size: 0.8125rem;
    color: var(--ops-critical);
    text-align: center;
    margin: 0;
}

.proof-preview {
    position: relative;
    width: 100%;
}

.proof-preview__img {
    width: 100%;
    border-radius: var(--ops-radius-lg);
    display: block;
}

.proof-preview__clear {
    position: absolute;
    top: 0.5rem;
    right: 0.5rem;
    display: flex;
    align-items: center;
    gap: 0.25rem;
    padding: 0.25rem 0.625rem;
    border-radius: var(--ops-radius-full);
    border: none;
    background: rgba(0, 0, 0, 0.6);
    color: #fff;
    font-size: 0.75rem;
    cursor: pointer;
}

.proof-textarea {
    resize: vertical;
    min-height: 2.5rem;
}

.proof-save-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    width: 100%;
}

.proof-canvas-hidden {
    display: none;
}

.proof-gallery-section {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.proof-gallery__header {
    display: flex;
    align-items: baseline;
    justify-content: space-between;
    padding-bottom: 0.5rem;
    border-bottom: 2px solid transparent;
    border-image: linear-gradient(90deg, var(--ops-secondary), rgba(197, 160, 39, 0.3), transparent) 1;
}

.proof-gallery__title {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-family: var(--ops-font-heading);
    font-size: 1.25rem;
    font-weight: 700;
    margin: 0;
}

.proof-gallery__title .material-icon {
    font-size: 1.25rem;
    color: var(--ops-primary);
}

.proof-gallery__meta {
    font-family: var(--ops-font-data);
    font-size: 0.8125rem;
    font-weight: 500;
    color: var(--ops-text-muted);
}

.proof-filters {
    display: flex;
    align-items: center;
    gap: 1rem;
    flex-wrap: wrap;
}

.proof-filter-select {
    max-width: 240px;
}

.proof-empty {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 0.5rem;
    padding: 3rem 1rem;
    color: var(--ops-text-muted);
}

.proof-empty__icon {
    font-size: 3rem;
    opacity: 0.3;
}

.proof-empty__text {
    font-family: var(--ops-font-body);
    font-size: 0.9375rem;
    margin: 0;
}

.proof-grid {
    display: grid;
    gap: var(--ops-gutter);
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
}

@media (max-width: 480px) {
    .proof-grid { grid-template-columns: 1fr; }
}

.proof-card {
    background: var(--ops-card);
    border: 1px solid var(--ops-border);
    border-radius: var(--ops-radius-xl);
    overflow: hidden;
    box-shadow: var(--ops-shadow-pearl);
    transition: box-shadow 0.2s ease, transform 0.15s ease;
    position: relative;
}

.proof-card:hover {
    box-shadow: var(--ops-shadow-elevated);
    transform: translateY(-1px);
}

.proof-card__img-wrap {
    position: relative;
    width: 100%;
    aspect-ratio: 4 / 3;
    overflow: hidden;
    background: var(--ops-surface-container-lowest);
}

.proof-card__img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

.proof-card__badge {
    position: absolute;
    top: 0.5rem;
    left: 0.5rem;
    padding: 0.125rem 0.5rem;
    border-radius: var(--ops-radius-full);
    font-family: var(--ops-font-data);
    font-size: 0.6875rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.proof-card__badge--open {
    background: rgba(166, 38, 57, 0.85);
    color: #fff;
}

.proof-card__badge--closed {
    background: rgba(35, 122, 87, 0.85);
    color: #fff;
}

.proof-card__body {
    padding: 0.75rem;
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}

.proof-card__name {
    font-family: var(--ops-font-body);
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--ops-text);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.proof-card__time {
    font-family: var(--ops-font-data);
    font-size: 0.75rem;
    color: var(--ops-text-muted);
}

.proof-card__notes {
    font-family: var(--ops-font-body);
    font-size: 0.75rem;
    color: var(--ops-text-muted);
    margin: 0.25rem 0 0;
    line-height: 1.3;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.proof-card__delete {
    position: absolute;
    top: 0.5rem;
    right: 0.5rem;
    width: 1.75rem;
    height: 1.75rem;
    border-radius: var(--ops-radius-full);
    border: none;
    background: rgba(0, 0, 0, 0.5);
    color: #fff;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transition: opacity 0.2s ease;
}

.proof-card:hover .proof-card__delete {
    opacity: 1;
}

.proof-card__delete .material-icon {
    font-size: 1rem;
}
</style>
