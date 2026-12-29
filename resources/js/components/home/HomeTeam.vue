<script setup lang="ts">
import { computed, ref } from 'vue';
import type { CSSProperties } from 'vue';
import CmsImage from '@/components/CmsImage.vue';
import HlsVideo from '@/components/HlsVideo.vue';
import { isVideoUrl } from '@/lib/scrollAnimation';

const props = defineProps<{
    description: string;
    buttonText: string;
    buttonHref: string;
    photos: string[];
    /** 0 = sectie komt onderin beeld, 1 = sectie verlaat de bovenkant. */
    passProgress: number;
    viewportWidth: number;
    viewportHeight: number;
    /** Kleur van "Team Lemon" (preview /?team=white: wit op geel). */
    titleWhite?: boolean;
}>();

type Rect = {
    x: number;
    y: number;
    width: number;
    height: number;
    rotate: number;
    /** Ligt de foto boven ("front") of achter de "Team Lemon"-tekst. */
    front: boolean;
};

type TeamLayout = {
    /** Breedte van het Figma-frame; alle maten schalen mee met de viewportbreedte. */
    frameWidth: number;
    /** Hoogte van de sectie in Figma-eenheden. */
    frameHeight: number;
    title: { centerX: number; top: number; fontSize: number };
    description: { top: number; width: number; fontSize: number };
    button: { top: number; width: number; height: number; fontSize: number };
    photos: Rect[];
};

// Figma desktop: frame "Team Lemon" (node 1:1773), 1640 breed.
const DESKTOP_LAYOUT: TeamLayout = {
    frameWidth: 1640,
    frameHeight: 1092,
    title: { centerX: 789.5, top: 222, fontSize: 339.39 },
    description: { top: 740, width: 560, fontSize: 22 },
    button: { top: 927, width: 155, height: 65, fontSize: 23 },
    photos: [
        { x: 200, y: 180, width: 196, height: 261, rotate: 2.66, front: false },
        { x: 1120, y: 70, width: 214, height: 289, rotate: 1.87, front: true },
        { x: 1513, y: 313, width: 154, height: 205, rotate: 0, front: true },
        { x: -13, y: 593, width: 227, height: 325, rotate: -2.14, front: true },
        {
            x: 1153,
            y: 689,
            width: 265,
            height: 357,
            rotate: -2.67,
            front: true,
        },
    ],
};

// Figma mobiel: frame 342:16673, 540 breed.
const MOBILE_LAYOUT: TeamLayout = {
    frameWidth: 540,
    frameHeight: 980,
    title: { centerX: 271.8, top: 342, fontSize: 131 },
    description: { top: 539, width: 440, fontSize: 16 },
    button: { top: 689, width: 155, height: 65, fontSize: 23 },
    photos: [
        { x: -18, y: 281, width: 128, height: 170, rotate: 2.66, front: false },
        { x: 214, y: 30, width: 178, height: 236, rotate: 1.87, front: false },
        { x: 444, y: 197, width: 121, height: 160, rotate: 0, front: true },
        {
            x: -12,
            y: 754,
            width: 146,
            height: 203,
            rotate: -2.14,
            front: false,
        },
        {
            x: 421,
            y: 690,
            width: 175,
            height: 235,
            rotate: -2.67,
            front: false,
        },
    ],
};

// Figma: regelafstand 196.3px bij 339.4px fontgrootte.
const TITLE_LINE_HEIGHT = 0.5784;

const PLACEHOLDER_CLASSES = [
    'bg-neutral-900',
    'bg-neutral-800',
    'bg-neutral-700',
    'bg-neutral-900',
    'bg-neutral-800',
] as const;

// Subtiele parallax: iedere foto drijft net iets anders omhoog.
const TEAM_PHOTO_DRIFT_VH = [0.05, 0.065, 0.08, 0.095, 0.11];

const layout = computed(() =>
    props.viewportWidth < 768 ? MOBILE_LAYOUT : DESKTOP_LAYOUT,
);

/** Figma-eenheid → px op de huidige viewportbreedte. */
function unit(value: number): string {
    return `${((value / layout.value.frameWidth) * props.viewportWidth).toFixed(2)}px`;
}

const containerStyle = computed<CSSProperties>(() => ({
    height: unit(layout.value.frameHeight),
}));

const titleStyle = computed<CSSProperties>(() => {
    const { title } = layout.value;

    return {
        left: unit(title.centerX),
        top: unit(title.top),
        fontSize: unit(title.fontSize),
        lineHeight: TITLE_LINE_HEIGHT,
        letterSpacing: '-0.04em',
        transform: `translate3d(-50%, ${(-props.passProgress * props.viewportHeight * 0.035).toFixed(1)}px, 0)`,
    };
});

/**
 * Tekst en knop staan samen in één kolom, zodat de knop meeschuift als de tekst
 * langer wordt. Tekstgrootte vast (22px desktop, 16px mobiel), gelijk aan Services.
 */
const isDesktop = computed(() => props.viewportWidth >= 768);

const copyStyle = computed<CSSProperties>(() => ({
    top: unit(layout.value.description.top),
    gap: isDesktop.value ? '40px' : '28px',
}));

const descriptionStyle = computed<CSSProperties>(() => {
    const { description } = layout.value;

    return {
        width: isDesktop.value
            ? `min(${description.width}px, calc(100vw - 96px))`
            : `min(${description.width}px, calc(100vw - 48px))`,
        fontSize: `${description.fontSize}px`,
        lineHeight: isDesktop.value ? '32px' : '24px',
        letterSpacing: '-0.01em',
    };
});

const buttonStyle = computed<CSSProperties>(() => {
    const { button } = layout.value;

    // Op desktop een vaste maat (Figma: 155×65, 23px); op mobiel schaalt hij mee.
    const fixedSize = isDesktop.value;

    return {
        width: fixedSize ? `${button.width}px` : unit(button.width),
        height: fixedSize ? `${button.height}px` : unit(button.height),
        fontSize: fixedSize ? `${button.fontSize}px` : unit(button.fontSize),
        letterSpacing: '-0.03em',
    };
});

/** Minimale horizontale veegafstand (px) voordat de foto's doorschuiven. */
const SWIPE_THRESHOLD = 40;

/** Hoeveel plekken de foto's zijn doorgeschoven (kan negatief zijn). */
const shift = ref(0);
const dragOffset = ref(0);
const isDragging = ref(false);

let pointerStart: { x: number; y: number; id: number } | null = null;
let suppressClick = false;

const canSwipe = computed(() => props.photos.length > 1);

function mod(value: number, divisor: number): number {
    return ((value % divisor) + divisor) % divisor;
}

/**
 * Elke foto krijgt een plek in de compositie; bij doorschuiven verhuist hij naar de
 * volgende plek. Foto's buiten de 5 plekken wachten onzichtbaar bij de dichtstbijzijnde
 * buitenste plek, zodat ze daar in- en uitfaden.
 */
const photoItems = computed(() => {
    const total = props.photos.length;
    const slotCount = layout.value.photos.length;

    return props.photos.map((src, index) => {
        const slot = mod(index + shift.value, total);

        return {
            src,
            index,
            slot:
                slot < slotCount
                    ? slot
                    : slot - slotCount < total - slot
                      ? slotCount - 1
                      : 0,
            visible: slot < slotCount,
        };
    });
});

/** Lege plekken (minder foto's dan plekken) houden hun placeholder. */
const placeholderSlots = computed(() =>
    layout.value.photos
        .map((_, slot) => slot)
        .filter((slot) => slot >= props.photos.length),
);

function step(direction: 1 | -1): void {
    if (canSwipe.value) {
        shift.value += direction;
    }
}

function onPointerDown(event: PointerEvent): void {
    if (
        !canSwipe.value ||
        (event.pointerType === 'mouse' && event.button !== 0)
    ) {
        return;
    }

    pointerStart = { x: event.clientX, y: event.clientY, id: event.pointerId };
    suppressClick = false;
}

function onPointerMove(event: PointerEvent): void {
    if (!pointerStart || event.pointerId !== pointerStart.id) {
        return;
    }

    const dx = event.clientX - pointerStart.x;
    const dy = event.clientY - pointerStart.y;

    if (!isDragging.value) {
        // Verticaal vegen blijft gewoon scrollen.
        if (Math.abs(dy) > Math.abs(dx) && Math.abs(dy) > 8) {
            pointerStart = null;

            return;
        }

        if (Math.abs(dx) > 8) {
            isDragging.value = true;
            (event.currentTarget as HTMLElement).setPointerCapture?.(
                event.pointerId,
            );
        }
    }

    if (isDragging.value) {
        dragOffset.value = dx;
    }
}

function onPointerEnd(event: PointerEvent): void {
    if (!pointerStart || event.pointerId !== pointerStart.id) {
        return;
    }

    const dx = isDragging.value ? dragOffset.value : 0;

    if (Math.abs(dx) >= SWIPE_THRESHOLD) {
        // Naar links vegen = volgende foto's.
        step(dx < 0 ? 1 : -1);
        suppressClick = true;
    }

    pointerStart = null;
    isDragging.value = false;
    dragOffset.value = 0;
}

function onClickCapture(event: MouseEvent): void {
    if (suppressClick) {
        event.preventDefault();
        event.stopPropagation();
        suppressClick = false;
    }
}

function photoStyle(index: number, visible = true): CSSProperties {
    const photo = layout.value.photos[index];
    // Op mobiel liggen foto's dicht op de tekst: minder drift zodat ze er niet overheen schuiven.
    const driftScale = props.viewportWidth < 768 ? 0.3 : 1;
    const drift =
        (TEAM_PHOTO_DRIFT_VH[index] ?? 0.08) *
        props.viewportHeight *
        props.passProgress *
        driftScale;

    // Tijdens het slepen volgen de foto's de vinger een beetje.
    const follow = dragOffset.value * 0.25;

    return {
        left: unit(photo.x),
        top: unit(photo.y),
        width: unit(photo.width),
        height: unit(photo.height),
        zIndex: photo.front ? 20 : 0,
        opacity: visible ? 1 : 0,
        // Translate (scroll-parallax + slepen) zonder transitie; plek en rotatie animeren.
        transform: `translate3d(${follow.toFixed(1)}px, ${(-drift).toFixed(1)}px, 0)`,
        rotate: `${photo.rotate}deg`,
        transition: isDragging.value
            ? 'none'
            : 'left 0.7s cubic-bezier(0.22, 1, 0.36, 1), top 0.7s cubic-bezier(0.22, 1, 0.36, 1), width 0.7s cubic-bezier(0.22, 1, 0.36, 1), height 0.7s cubic-bezier(0.22, 1, 0.36, 1), rotate 0.7s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.4s ease',
        willChange: 'transform',
        backfaceVisibility: 'hidden',
    };
}
</script>

<template>
    <div
        class="relative w-full overflow-x-clip"
        :class="
            canSwipe
                ? isDragging
                    ? 'cursor-grabbing select-none'
                    : 'cursor-grab'
                : ''
        "
        :style="[containerStyle, canSwipe ? { touchAction: 'pan-y' } : {}]"
        :tabindex="canSwipe ? 0 : undefined"
        :aria-label="
            canSwipe
                ? 'Teamfoto\'s — veeg of gebruik de pijltjestoetsen om door te schuiven'
                : undefined
        "
        @pointerdown="onPointerDown"
        @pointermove="onPointerMove"
        @pointerup="onPointerEnd"
        @pointercancel="onPointerEnd"
        @click.capture="onClickCapture"
        @dragstart.prevent
        @keydown.left.prevent="step(-1)"
        @keydown.right.prevent="step(1)"
    >
        <!-- "Team Lemon" — grote achtergrondtekst (Figma node 1:1777) -->
        <p
            class="pointer-events-none absolute z-10 text-center font-avenir whitespace-nowrap select-none"
            :class="titleWhite ? 'text-white' : 'text-black'"
            style="font-weight: 900; font-style: oblique"
            :style="titleStyle"
            aria-hidden="true"
        >
            Team<br />Lemon
        </p>
        <h2 class="sr-only">Team Lemon</h2>

        <!-- Zwevende foto's: swipen schuift iedere foto door naar de volgende plek -->
        <div
            v-for="item in photoItems"
            :key="item.index"
            class="absolute overflow-hidden rounded-[14px]"
            :style="photoStyle(item.slot, item.visible)"
            :aria-hidden="!item.visible"
        >
            <HlsVideo
                v-if="isVideoUrl(item.src)"
                :src="item.src"
                class="pointer-events-none h-full w-full object-cover"
                autoplay
                loop
                muted
                playsinline
            />
            <CmsImage
                sizes="(min-width: 768px) 30vw, 60vw"
                v-else
                :src="item.src"
                :alt="`Team Lemon — foto ${item.index + 1}`"
                class="pointer-events-none h-full w-full object-cover"
                draggable="false"
            />
        </div>
        <div
            v-for="slot in placeholderSlots"
            :key="`placeholder-${slot}`"
            class="absolute overflow-hidden rounded-[14px]"
            :style="photoStyle(slot)"
        >
            <div class="h-full w-full" :class="PLACEHOLDER_CLASSES[slot]" />
        </div>

        <!-- Beschrijving + knop -->
        <div
            class="absolute left-1/2 z-10 flex -translate-x-1/2 flex-col items-center"
            :style="copyStyle"
        >
            <p
                class="text-center font-avenir text-black"
                :style="descriptionStyle"
            >
                {{ description }}
            </p>
            <a
                :href="buttonHref || '#about'"
                class="flex min-h-[44px] min-w-[112px] items-center justify-center rounded-[34px] border border-black font-avenir text-black transition-colors hover:bg-black hover:text-[#ffc700]"
                :style="buttonStyle"
            >
                {{ buttonText || 'About us' }}
            </a>
        </div>
    </div>
</template>
