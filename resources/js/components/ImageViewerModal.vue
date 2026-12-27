<script setup lang="ts">
import {
    Minimize2,
    RotateCcw,
    ChevronLeft,
    ChevronRight,
} from 'lucide-vue-next';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

const modelValue = defineModel<boolean>({ default: false });

const props = withDefaults(
    defineProps<{
        src: string;
        alt?: string;
        title?: string;
        hasPrev?: boolean;
        hasNext?: boolean;
        pageIndicator?: string;
    }>(),
    {
        alt: 'Attached Image',
        title: '',
        hasPrev: false,
        hasNext: false,
        pageIndicator: '',
    },
);

const emit = defineEmits<{
    (e: 'close'): void;
    (e: 'prev'): void;
    (e: 'next'): void;
}>();

const backdropRef = ref<HTMLElement | null>(null);
const imageRef = ref<HTMLImageElement | null>(null);
const scale = ref(1);
const translateX = ref(0);
const translateY = ref(0);
const isInteracting = ref(false);
const swipeOffsetX = ref(0);

const MIN_SCALE = 1;
const MAX_SCALE = 5;
const DOUBLE_CLICK_SCALE = 2.5;
const SWIPE_THRESHOLD = 60;

let startX = 0;
let startY = 0;
let pointerDownScreenX = 0;
let pointerDownScreenY = 0;
let hasMoved = false;
let isSwiping = false;
let swipeLockedHorizontal: boolean | null = null;

// Pinch state
let initialScale = 1;
let startTouchDistance = 0;
let pinchStartCenterX = 0;
let pinchStartCenterY = 0;
let pinchStartTranslateX = 0;
let pinchStartTranslateY = 0;

// Double-tap tracking
let lastTapTime = 0;
let lastTapX = 0;
let lastTapY = 0;

// rAF scheduling
let rafId: number | null = null;
let pendingTransform: {
    scale: number;
    x: number;
    y: number;
    swipeX: number;
} | null = null;

const scheduleTransform = (
    nextScale: number,
    nextX: number,
    nextY: number,
    nextSwipeX = 0,
) => {
    pendingTransform = {
        scale: nextScale,
        x: nextX,
        y: nextY,
        swipeX: nextSwipeX,
    };

    if (rafId !== null) {
        return;
    }

    rafId = requestAnimationFrame(() => {
        if (pendingTransform) {
            scale.value = pendingTransform.scale;
            translateX.value = pendingTransform.x;
            translateY.value = pendingTransform.y;
            swipeOffsetX.value = pendingTransform.swipeX;
            pendingTransform = null;
        }

        rafId = null;
    });
};

const clamp = (val: number, min: number, max: number) =>
    Math.min(Math.max(val, min), max);

const clampTranslation = (x: number, y: number, currentScale: number) => {
    if (currentScale <= 1) {
        return { x: 0, y: 0 };
    }

    const img = imageRef.value;

    if (!img) {
        return { x, y };
    }

    const rect = img.getBoundingClientRect();
    // Unscaled rendered dimensions (since rect is already scaled)
    const baseW = rect.width / (scale.value || 1);
    const baseH = rect.height / (scale.value || 1);

    const maxX = Math.max(0, (baseW * currentScale - window.innerWidth) / 2);
    const maxY = Math.max(0, (baseH * currentScale - window.innerHeight) / 2);

    // Allow a small margin when image is smaller than viewport but still zoomed
    const padX = Math.max(maxX, (baseW * (currentScale - 1)) / 2);
    const padY = Math.max(maxY, (baseH * (currentScale - 1)) / 2);

    return {
        x: clamp(x, -padX, padX),
        y: clamp(y, -padY, padY),
    };
};

const resetZoom = () => {
    if (rafId !== null) {
        cancelAnimationFrame(rafId);
        rafId = null;
    }

    pendingTransform = null;
    isInteracting.value = false;
    isSwiping = false;
    swipeLockedHorizontal = null;
    scale.value = 1;
    translateX.value = 0;
    translateY.value = 0;
    swipeOffsetX.value = 0;
};

const zoomAtPoint = (targetScale: number, clientX: number, clientY: number) => {
    const nextScale = clamp(targetScale, MIN_SCALE, MAX_SCALE);

    if (nextScale <= 1.01) {
        resetZoom();

        return;
    }

    const cx = window.innerWidth / 2;
    const cy = window.innerHeight / 2;
    const ratio = nextScale / scale.value;

    const rawX = clientX - cx - (clientX - cx - translateX.value) * ratio;
    const rawY = clientY - cy - (clientY - cy - translateY.value) * ratio;
    const clamped = clampTranslation(rawX, rawY, nextScale);

    scheduleTransform(nextScale, clamped.x, clamped.y, 0);
};

const toggleZoomAtPoint = (clientX: number, clientY: number) => {
    isInteracting.value = false;

    if (scale.value > 1.05) {
        resetZoom();
    } else {
        zoomAtPoint(DOUBLE_CLICK_SCALE, clientX, clientY);
    }
};

const close = () => {
    modelValue.value = false;
    resetZoom();
    emit('close');
};

const handlePrev = () => {
    resetZoom();
    emit('prev');
};

const handleNext = () => {
    resetZoom();
    emit('next');
};

const getTouchDistance = (e: TouchEvent) =>
    Math.hypot(
        e.touches[0].clientX - e.touches[1].clientX,
        e.touches[0].clientY - e.touches[1].clientY,
    );

const getTouchCenter = (e: TouchEvent) => ({
    x: (e.touches[0].clientX + e.touches[1].clientX) / 2,
    y: (e.touches[0].clientY + e.touches[1].clientY) / 2,
});

const handlePointerDown = (e: MouseEvent | TouchEvent) => {
    if ('touches' in e && e.touches.length === 2) {
        isInteracting.value = true;
        isSwiping = false;
        swipeLockedHorizontal = null;
        initialScale = scale.value;
        startTouchDistance = getTouchDistance(e);
        const center = getTouchCenter(e);
        pinchStartCenterX = center.x;
        pinchStartCenterY = center.y;
        pinchStartTranslateX = translateX.value;
        pinchStartTranslateY = translateY.value;

        return;
    }

    const clientX = 'touches' in e ? e.touches[0].clientX : e.clientX;
    const clientY = 'touches' in e ? e.touches[0].clientY : e.clientY;

    // Double-tap detection on touch
    if ('touches' in e && e.touches.length === 1) {
        const now = Date.now();

        if (
            now - lastTapTime < 280 &&
            Math.hypot(clientX - lastTapX, clientY - lastTapY) < 30
        ) {
            e.preventDefault();
            lastTapTime = 0;
            toggleZoomAtPoint(clientX, clientY);

            return;
        }

        lastTapTime = now;
        lastTapX = clientX;
        lastTapY = clientY;
    }

    isInteracting.value = true;
    hasMoved = false;
    isSwiping = scale.value <= 1.01 && (props.hasPrev || props.hasNext);
    swipeLockedHorizontal = null;

    pointerDownScreenX = clientX;
    pointerDownScreenY = clientY;

    startX = clientX - translateX.value;
    startY = clientY - translateY.value;
};

const handlePointerMove = (e: MouseEvent | TouchEvent) => {
    if ('touches' in e && e.touches.length === 2) {
        e.preventDefault();

        if (startTouchDistance <= 0) {
            return;
        }

        const currentDistance = getTouchDistance(e);
        const center = getTouchCenter(e);
        const nextScale = clamp(
            initialScale * (currentDistance / startTouchDistance),
            MIN_SCALE,
            MAX_SCALE,
        );

        const cx = window.innerWidth / 2;
        const cy = window.innerHeight / 2;
        const ratio = nextScale / (initialScale || 1);

        const rawX =
            center.x -
            cx -
            (pinchStartCenterX - cx - pinchStartTranslateX) * ratio;
        const rawY =
            center.y -
            cy -
            (pinchStartCenterY - cy - pinchStartTranslateY) * ratio;
        const clamped = clampTranslation(rawX, rawY, nextScale);

        scheduleTransform(nextScale, clamped.x, clamped.y, 0);

        return;
    }

    if (!isInteracting.value) {
        return;
    }

    const clientX = 'touches' in e ? e.touches[0].clientX : e.clientX;
    const clientY = 'touches' in e ? e.touches[0].clientY : e.clientY;
    const dx = clientX - pointerDownScreenX;
    const dy = clientY - pointerDownScreenY;

    if (Math.hypot(dx, dy) > 5) {
        hasMoved = true;
    }

    if (scale.value <= 1.01) {
        if (!isSwiping) {
            return;
        }

        if (swipeLockedHorizontal === null && Math.hypot(dx, dy) > 8) {
            swipeLockedHorizontal = Math.abs(dx) > Math.abs(dy);
        }

        if (swipeLockedHorizontal) {
            e.preventDefault();
            // Slight resistance when swiping past first/last image
            const resist =
                (dx > 0 && !props.hasPrev) || (dx < 0 && !props.hasNext)
                    ? 0.25
                    : 1;
            scheduleTransform(1, 0, 0, dx * resist);
        }

        return;
    }

    e.preventDefault();
    const clamped = clampTranslation(
        clientX - startX,
        clientY - startY,
        scale.value,
    );
    scheduleTransform(scale.value, clamped.x, clamped.y, 0);
};

const handlePointerUp = () => {
    const finalSwipe = swipeOffsetX.value;
    const wasSwiping = isSwiping && swipeLockedHorizontal === true;

    isInteracting.value = false;
    isSwiping = false;
    swipeLockedHorizontal = null;
    startTouchDistance = 0;

    if (scale.value < 1.02) {
        if (wasSwiping && Math.abs(finalSwipe) >= SWIPE_THRESHOLD) {
            if (finalSwipe < 0 && props.hasNext) {
                handleNext();

                return;
            }

            if (finalSwipe > 0 && props.hasPrev) {
                handlePrev();

                return;
            }
        }

        swipeOffsetX.value = 0;
        scale.value = 1;
        translateX.value = 0;
        translateY.value = 0;
    }
};

const handleDoubleClick = (e: MouseEvent) => {
    e.stopPropagation();
    toggleZoomAtPoint(e.clientX, e.clientY);
};

const handleBackdropClick = (e: MouseEvent) => {
    if (hasMoved) {
        return;
    }

    if (e.target === backdropRef.value) {
        close();
    }
};

const handleWheel = (e: WheelEvent) => {
    e.preventDefault();
    isInteracting.value = true;

    // Proportional zoom that works well for both mouse wheels and trackpads
    const factor = Math.exp(-e.deltaY * 0.0022);
    const nextScale = clamp(scale.value * factor, MIN_SCALE, MAX_SCALE);

    zoomAtPoint(nextScale, e.clientX, e.clientY);

    window.clearTimeout(wheelIdleTimer);
    wheelIdleTimer = window.setTimeout(() => {
        isInteracting.value = false;
    }, 120);
};

let wheelIdleTimer: number | undefined;

const handleKeyDown = (e: KeyboardEvent) => {
    if (!modelValue.value) {
        return;
    }

    if (e.key === 'Escape') {
        close();
    } else if (e.key === 'r' || e.key === '0') {
        resetZoom();
    } else if (e.key === 'ArrowLeft' && props.hasPrev) {
        handlePrev();
    } else if (e.key === 'ArrowRight' && props.hasNext) {
        handleNext();
    }
};

watch(modelValue, (val) => {
    if (!val) {
        resetZoom();
    }

    if (typeof document !== 'undefined') {
        document.body.style.overflow = val ? 'hidden' : '';
    }
});

watch(
    () => props.src,
    () => {
        resetZoom();
    },
);

onMounted(() => {
    window.addEventListener('keydown', handleKeyDown);
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', handleKeyDown);
    window.clearTimeout(wheelIdleTimer);

    if (rafId !== null) {
        cancelAnimationFrame(rafId);
    }

    if (typeof document !== 'undefined') {
        document.body.style.overflow = '';
    }
});
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition duration-150 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-100 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="modelValue"
                ref="backdropRef"
                class="fixed inset-0 z-[120] flex cursor-zoom-out touch-none items-center justify-center bg-slate-950/95 select-none"
                @click="handleBackdropClick"
                @wheel="handleWheel"
                @mousedown="handlePointerDown"
                @mousemove="handlePointerMove"
                @mouseup="handlePointerUp"
                @mouseleave="handlePointerUp"
                @touchstart="handlePointerDown"
                @touchmove="handlePointerMove"
                @touchend="handlePointerUp"
                @touchcancel="handlePointerUp"
            >
                <!-- Controls Bar -->
                <div
                    class="fixed top-4 right-4 z-[130] flex items-center gap-2"
                >
                    <!-- Helper Badge -->
                    <div
                        class="hidden items-center gap-1.5 rounded-full border border-white/15 bg-black/55 px-3 py-1.5 text-[11px] font-medium text-slate-200 backdrop-blur-md sm:flex"
                    >
                        <span>Pinch / Scroll to Zoom</span>
                        <span class="text-slate-400">•</span>
                        <span>Drag to Pan</span>
                    </div>

                    <!-- Reset Zoom Button -->
                    <button
                        v-if="scale > 1.01"
                        @click.stop="resetZoom"
                        type="button"
                        class="cursor-pointer rounded-full border border-white/15 bg-black/55 p-3 text-white shadow-lg backdrop-blur-md transition-colors hover:bg-black/75 active:scale-95"
                        title="Reset Zoom"
                        aria-label="Reset Zoom"
                    >
                        <RotateCcw class="h-5 w-5" />
                    </button>

                    <!-- Exit Fullscreen Button -->
                    <button
                        @click.stop="close"
                        type="button"
                        class="cursor-pointer rounded-full border border-white/15 bg-black/55 p-3 text-white shadow-lg backdrop-blur-md transition-colors hover:bg-black/75 active:scale-95"
                        title="Exit Fullscreen"
                        aria-label="Exit Fullscreen"
                    >
                        <Minimize2 class="h-5 w-5" />
                    </button>
                </div>

                <!-- Previous Image Button (Left) -->
                <button
                    v-if="hasPrev"
                    type="button"
                    @click.stop="handlePrev"
                    class="fixed top-1/2 left-3 z-[130] -translate-y-1/2 cursor-pointer rounded-full border border-white/15 bg-black/55 p-3 text-white shadow-2xl backdrop-blur-md transition-colors hover:bg-black/75 active:scale-95 sm:left-6 sm:p-4"
                    title="আগের পৃষ্ঠা (←)"
                    aria-label="Previous image"
                >
                    <ChevronLeft class="h-6 w-6 stroke-[2.5]" />
                </button>

                <!-- Next Image Button (Right) -->
                <button
                    v-if="hasNext"
                    type="button"
                    @click.stop="handleNext"
                    class="fixed top-1/2 right-3 z-[130] -translate-y-1/2 cursor-pointer rounded-full border border-white/15 bg-black/55 p-3 text-white shadow-2xl backdrop-blur-md transition-colors hover:bg-black/75 active:scale-95 sm:right-6 sm:p-4"
                    title="পরের পৃষ্ঠা (→)"
                    aria-label="Next image"
                >
                    <ChevronRight class="h-6 w-6 stroke-[2.5]" />
                </button>

                <!-- Page Indicator Pill (Bottom Center) -->
                <div
                    v-if="pageIndicator"
                    class="pointer-events-none fixed bottom-6 left-1/2 z-[130] -translate-x-1/2 rounded-full border border-white/15 bg-black/60 px-4 py-1.5 text-xs font-bold text-white/95 shadow-lg backdrop-blur-md"
                >
                    {{ pageIndicator }}
                </div>

                <!-- Centered Image with GPU-composited transform -->
                <img
                    ref="imageRef"
                    :src="src"
                    :alt="alt || title"
                    draggable="false"
                    class="pointer-events-auto max-h-[90vh] max-w-[90vw] cursor-zoom-in rounded object-contain shadow-2xl will-change-transform"
                    :class="[
                        isInteracting
                            ? 'transition-none'
                            : 'transition-transform duration-200 ease-out',
                        scale > 1.01
                            ? 'cursor-grab active:cursor-grabbing'
                            : '',
                    ]"
                    :style="{
                        transform: `translate3d(${translateX + swipeOffsetX}px, ${translateY}px, 0) scale(${scale})`,
                    }"
                    @click.stop
                    @dblclick="handleDoubleClick"
                />
            </div>
        </Transition>
    </Teleport>
</template>
