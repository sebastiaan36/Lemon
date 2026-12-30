<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import CmsImage from '@/components/CmsImage.vue';
import HlsVideo from '@/components/HlsVideo.vue';
import { useAnimationLoop } from '@/composables/useAnimationLoop';
import { wrap } from '@/lib/scrollAnimation';
import type { HomeCase } from '@/types';

const props = defineProps<{
    cases: HomeCase[];
    viewportWidth: number;
}>();

type CardSize = {
    width: number;
    height: number;
};

// Afwisselend liggend, staand en vierkant, allemaal op dezelfde middellijn (feedback 01-12).
const DESKTOP_CARD_SIZES: CardSize[] = [
    { width: 559, height: 362 },
    { width: 330, height: 440 },
    { width: 451, height: 304 },
    { width: 620, height: 400 },
    { width: 360, height: 360 },
    { width: 300, height: 400 },
];

// Figma mobiel: kleinere, staande kaarten zodat er ~1,5 kaart in beeld past.
const MOBILE_CARD_SIZES: CardSize[] = [
    { width: 200, height: 290 },
    { width: 176, height: 240 },
    { width: 230, height: 180 },
    { width: 190, height: 262 },
];

const isCompact = computed(() => props.viewportWidth < 768);
const BASE_CARD_SIZES = computed(() =>
    isCompact.value ? MOBILE_CARD_SIZES : DESKTOP_CARD_SIZES,
);

// Het blok is precies één scherm hoog (feedback 04-12); op lage schermen krimpen
// de kaarten mee zodat ze in de ruimte tussen titel en footer passen.
const carouselAreaRef = ref<HTMLElement | null>(null);
const carouselAreaHeight = ref(0);
let carouselAreaObserver: ResizeObserver | null = null;

const cardScale = computed(() => {
    const tallest = Math.max(
        ...BASE_CARD_SIZES.value.map((size) => size.height),
    );

    if (carouselAreaHeight.value <= 0) {
        return 1;
    }

    return Math.min(1, Math.max(0.55, carouselAreaHeight.value / tallest));
});

const CARD_SIZES = computed(() =>
    BASE_CARD_SIZES.value.map((size) => ({
        width: Math.round(size.width * cardScale.value),
        height: Math.round(size.height * cardScale.value),
    })),
);

// De titel staat precies midden tussen de bovenkant van het blok en de bovenkant
// van de hoogste kaart (feedback 04-12), maar nooit onder logo/menu.
const titleRef = ref<HTMLElement | null>(null);
const titleShift = ref(0);
const TITLE_MIN_TOP = 80;

function positionTitle(): void {
    const title = titleRef.value;
    const area = carouselAreaRef.value;

    if (!title || !area) {
        return;
    }

    const tallest = Math.max(...CARD_SIZES.value.map((size) => size.height));
    const cardsTop = area.offsetTop + (area.offsetHeight - tallest) / 2;
    const top = Math.max(TITLE_MIN_TOP, cardsTop / 2 - title.offsetHeight / 2);

    titleShift.value = top - title.offsetTop;
}

onMounted(() => {
    if (!carouselAreaRef.value || typeof ResizeObserver === 'undefined') {
        return;
    }

    carouselAreaObserver = new ResizeObserver(([entry]) => {
        carouselAreaHeight.value = entry.contentRect.height;
        positionTitle();
    });
    carouselAreaObserver.observe(carouselAreaRef.value);
});

watch(CARD_SIZES, positionTitle, { flush: 'post' });

onUnmounted(() => carouselAreaObserver?.disconnect());
const CARD_GAP = computed(() => (isCompact.value ? 16 : 32));
/** Automatisch tempo in px/s (desktop sneller, feedback 01-12). */
const CAROUSEL_SPEED = computed(() => (isCompact.value ? 60 : 90));
/** Pas na zoveel px slepen telt een klik niet meer als klik. */
const DRAG_CLICK_THRESHOLD = 6;
/** Blur van de niet-gehoverde kaarten, en de ruimte die de vervaging nodig heeft. */
const CARD_BLUR = 17;
const CARD_BLUR_ROOM = CARD_BLUR * 3;
/** Remming van de naloop na slepen of swipen (per frame bij 60fps). */
const MOMENTUM_FRICTION = 0.94;

const rootRef = ref<HTMLElement | null>(null);
const trackRef = ref<HTMLElement | null>(null);

const hoveredCaseIndex = ref<number | null>(null);
const caseVideoRefs = new Map<number, HTMLVideoElement>();

/** Breedte per case (index in `cases`) waarbij de hover-titel past; alleen desktop. */
const fittedWidths = ref<number[]>([]);

const casesDisplayItems = computed(() => [...props.cases, ...props.cases]);

const casesTrackOffset = computed(() => {
    const totalWidth = props.cases.reduce(
        (sum, _, i) => sum + caseCardSize(i).width,
        0,
    );

    return totalWidth + props.cases.length * CARD_GAP.value;
});

// Offset leeft buiten Vue's reactiviteit: de transform wordt per frame direct
// op het track-element gezet, zodat de pagina niet 60×/s opnieuw rendert.
let carouselOffset = 0;
let carouselDragStartX = 0;
let carouselDragStartOffset = 0;
let carouselVelocity = 0;
let carouselLastDragX = 0;
let carouselLastDragTime = 0;
let carouselDragDistance = 0;
/** Huidig automatisch tempo; loopt vloeiend naar 0 of CAROUSEL_SPEED. */
let autoSpeed = 0;
/** Hoe snel het tempo zich aanpast (per seconde); hoger is abrupter. */
const AUTO_SPEED_EASING = 6;
const carouselDragging = ref(false);

function applyTrackTransform(): void {
    if (trackRef.value) {
        trackRef.value.style.transform = `translate3d(-${carouselOffset.toFixed(2)}px, 0, 0)`;
    }
}

/** Na een trage frame niet inhalen: dat oogt als een schok. */
const MAX_FRAME_SECONDS = 1 / 30;

function tick(elapsed: number): void {
    const dt = Math.min(elapsed, MAX_FRAME_SECONDS);
    const total = casesTrackOffset.value;

    if (total <= 0) {
        return;
    }

    if (carouselDragging.value) {
        return;
    }

    // Na slepen of swipen eerst uitrollen, daarna weer het vaste tempo.
    if (Math.abs(carouselVelocity) > 20) {
        carouselVelocity *= Math.pow(MOMENTUM_FRICTION, dt * 60);
        carouselOffset = wrap(carouselOffset + carouselVelocity * dt, total);
        applyTrackTransform();

        return;
    }

    carouselVelocity = 0;

    const targetSpeed =
        hoveredCaseIndex.value === null && !carouselWheeling
            ? CAROUSEL_SPEED.value
            : 0;

    autoSpeed +=
        (targetSpeed - autoSpeed) * (1 - Math.exp(-AUTO_SPEED_EASING * dt));

    if (targetSpeed === 0 && autoSpeed < 1) {
        autoSpeed = 0;

        return;
    }

    carouselOffset = wrap(carouselOffset + autoSpeed * dt, total);
    applyTrackTransform();
}

useAnimationLoop(rootRef, tick);

onMounted(applyTrackTransform);
watch(trackRef, applyTrackTransform);

function onCarouselPointerDown(e: PointerEvent): void {
    if (e.pointerType === 'mouse' && e.button !== 0) {
        return;
    }

    carouselDragging.value = true;
    carouselDragDistance = 0;
    carouselDragStartX = e.clientX;
    carouselDragStartOffset = carouselOffset;
    carouselVelocity = 0;
    carouselLastDragX = e.clientX;
    carouselLastDragTime = performance.now();
}

function onCarouselPointerMove(e: PointerEvent): void {
    if (!carouselDragging.value) {
        return;
    }

    const total = casesTrackOffset.value;
    carouselDragDistance = Math.max(
        carouselDragDistance,
        Math.abs(carouselDragStartX - e.clientX),
    );

    // Pas vangen zodra er echt gesleept wordt: bij een gewone klik moet de
    // klik bij de link van de case aankomen, niet bij de carrousel.
    const carousel = e.currentTarget as HTMLElement;

    if (
        carouselDragDistance > DRAG_CLICK_THRESHOLD &&
        !carousel.hasPointerCapture(e.pointerId)
    ) {
        carousel.setPointerCapture(e.pointerId);
    }

    if (total > 0) {
        carouselOffset = wrap(
            carouselDragStartOffset + (carouselDragStartX - e.clientX),
            total,
        );
        applyTrackTransform();
    }

    const now = performance.now();
    const dt = (now - carouselLastDragTime) / 1000;

    if (dt > 0) {
        carouselVelocity = (carouselLastDragX - e.clientX) / dt;
        carouselLastDragX = e.clientX;
        carouselLastDragTime = now;
    }
}

function onCarouselPointerUp(): void {
    carouselDragging.value = false;

    // Te lang stilgehouden voor het loslaten: geen naloop.
    if (performance.now() - carouselLastDragTime > 120) {
        carouselVelocity = 0;
    }
}

/** Na slepen geen navigatie naar de case. */
function onCaseClick(e: MouseEvent): void {
    if (carouselDragDistance > DRAG_CLICK_THRESHOLD) {
        e.preventDefault();
    }
}

/** Horizontaal swipen met trackpad of shift+scroll. */
function onCarouselWheel(e: WheelEvent): void {
    const delta = Math.abs(e.deltaX) > Math.abs(e.deltaY) ? e.deltaX : 0;

    // Bij snel verticaal scrollen geeft een trackpad ook losse zijwaartse tikjes.
    if (delta === 0 || pageScrolling) {
        return;
    }

    e.preventDefault();

    const total = casesTrackOffset.value;

    if (total > 0) {
        carouselOffset = wrap(carouselOffset + delta, total);
        applyTrackTransform();
    }

    // Een trackpad rolt zelf al uit; extra naloop zou schokken.
    carouselVelocity = 0;
    autoSpeed = 0;
    carouselWheeling = true;
    suspendHover();
    clearTimeout(wheelIdleTimer);
    wheelIdleTimer = setTimeout(() => {
        carouselWheeling = false;
    }, SCROLL_IDLE_MS);
}

function caseIndex(displayIndex: number): number {
    return displayIndex % Math.max(props.cases.length, 1);
}

function baseCardSize(index: number): CardSize {
    return CARD_SIZES.value[index % CARD_SIZES.value.length];
}

/** Kaartmaat, zo nodig verbreed zodat de hover-titel past (zie fitHoverTitles). */
function caseCardSize(displayIndex: number): CardSize {
    const index = caseIndex(displayIndex);
    const base = baseCardSize(index);

    return { ...base, width: fittedWidths.value[index] ?? base.width };
}

function isCaseHovered(displayIndex: number): boolean {
    return hoveredCaseIndex.value === caseIndex(displayIndex);
}

function setCaseVideoRef(instance: unknown, displayIndex: number): void {
    const video =
        instance !== null &&
        typeof instance === 'object' &&
        'videoEl' in instance &&
        instance.videoEl instanceof HTMLVideoElement
            ? instance.videoEl
            : null;

    if (video) {
        caseVideoRefs.set(displayIndex, video);
    } else {
        caseVideoRefs.delete(displayIndex);
    }
}

/** Splitst een casenaam na de eerste dubbele punt: "Sunny Cars: Sunny & Car" → ["Sunny Cars:", "Sunny & Car"]. */
function nameLines(name: string): string[] {
    const colon = name.indexOf(':');

    if (colon === -1 || colon === name.length - 1) {
        return [name];
    }

    return [name.slice(0, colon + 1), name.slice(colon + 1).trim()];
}

/** Ruimte rond de hover-titel; krimpt op desktop mee met de kaarten. */
const hoverTitlePadding = computed(() =>
    isCompact.value
        ? { x: 32, y: 80 }
        : {
              x: Math.round(32 * cardScale.value),
              y: Math.round(48 * cardScale.value),
          },
);
const HOVER_TITLE_MIN_SIZE = 18;
const HOVER_TITLE_MAX_MOBILE = 32;
/** Desktop: elke hover-titel zo groot als die van HCOB (66px op een kaart van 360px). */
const HOVER_TITLE_SIZE = 66;
/** Een kaart wordt hooguit zoveel keer breder om zijn titel te laten passen. */
const MAX_CARD_STRETCH = 1.4;

/** Pijl rechtsonder; krimpt op desktop mee met de kaarten. */
const arrowSize = computed(() =>
    isCompact.value ? 52 : Math.round(52 * cardScale.value),
);

const hoverTitleRefs = new Map<number, HTMLElement>();

function setHoverTitleRef(element: unknown, displayIndex: number): void {
    if (element instanceof HTMLElement) {
        hoverTitleRefs.set(displayIndex, element);
    } else {
        hoverTitleRefs.delete(displayIndex);
    }
}

function titleFits(
    element: HTMLElement,
    fontSize: number,
    size: CardSize,
): boolean {
    const maxWidth = size.width - hoverTitlePadding.value.x * 2;

    element.style.maxWidth = `${maxWidth}px`;
    element.style.fontSize = `${fontSize}px`;

    return (
        element.scrollWidth <= maxWidth &&
        element.offsetHeight <= size.height - hoverTitlePadding.value.y * 2
    );
}

/** Grootste lettergrootte (tot `max`) waarbij de titel binnen de kaart past. */
function fitTitleToCard(
    element: HTMLElement,
    size: CardSize,
    max: number,
): void {
    let fontSize = max;

    while (
        fontSize > HOVER_TITLE_MIN_SIZE &&
        !titleFits(element, fontSize, size)
    ) {
        fontSize--;
    }
}

/** Smalste kaartbreedte waarop de titel past, of null als dat te breed wordt. */
function widthForTitle(
    element: HTMLElement,
    fontSize: number,
    base: CardSize,
): number | null {
    const maxWidth = base.width * MAX_CARD_STRETCH;

    for (let width = base.width; width <= maxWidth; width += 4) {
        if (titleFits(element, fontSize, { ...base, width })) {
            return width;
        }
    }

    return null;
}

/**
 * Desktop: alle titels even groot; past een titel niet, dan wordt de kaart
 * iets breder. Zou een kaart te breed worden, dan krimpen alle titels samen.
 * Mobiel: de letter past zich per kaart aan.
 */
function fitHoverTitles(): void {
    if (isCompact.value) {
        hoverTitleRefs.forEach((element, displayIndex) =>
            fitTitleToCard(
                element,
                baseCardSize(caseIndex(displayIndex)),
                HOVER_TITLE_MAX_MOBILE,
            ),
        );
        fittedWidths.value = [];

        return;
    }

    const titles = [...hoverTitleRefs].filter(
        ([displayIndex]) => displayIndex < props.cases.length,
    );
    let fontSize = Math.round(HOVER_TITLE_SIZE * cardScale.value);
    let widths: (number | null)[] = [];

    for (; fontSize >= HOVER_TITLE_MIN_SIZE; fontSize--) {
        widths = [];

        for (const [index, element] of titles) {
            widths[index] = widthForTitle(
                element,
                fontSize,
                baseCardSize(index),
            );
        }

        if (!widths.includes(null)) {
            break;
        }
    }

    const fitted = props.cases.map(
        (_, index) => widths[index] ?? baseCardSize(index).width,
    );

    hoverTitleRefs.forEach((element, displayIndex) => {
        const index = caseIndex(displayIndex);

        titleFits(element, Math.max(fontSize, HOVER_TITLE_MIN_SIZE), {
            ...baseCardSize(index),
            width: fitted[index],
        });
    });

    fittedWidths.value = fitted;
}

onMounted(() => {
    fitHoverTitles();
    // Pas meten met Avenir zelf: het reservelettertype is breder.
    document.fonts
        ?.load(`oblique 900 ${HOVER_TITLE_SIZE}px Avenir`)
        .then(fitHoverTitles, () => undefined);
});

watch(
    [CARD_SIZES, casesDisplayItems, () => props.viewportWidth],
    fitHoverTitles,
    { flush: 'post' },
);

/**
 * Tijdens het scrollen schuiven de kaarten onder een stilstaande muis door. Zou
 * dat als hover tellen, dan springt het blok bij elke scrollstap tussen stilstaan
 * met vervaging en doorlopen. Hover telt daarom pas weer als de muis zelf beweegt.
 */
const SCROLL_IDLE_MS = 150;
let pageScrolling = false;
let carouselWheeling = false;
let pointerMoved = false;
let lastPointerX = -1;
let lastPointerY = -1;
let scrollIdleTimer: ReturnType<typeof setTimeout> | undefined;
let wheelIdleTimer: ReturnType<typeof setTimeout> | undefined;

function suspendHover(): void {
    pointerMoved = false;

    if (hoveredCaseIndex.value !== null) {
        onCaseMouseLeave(hoveredCaseIndex.value);
    }
}

function onPageScroll(): void {
    pageScrolling = true;
    suspendHover();
    clearTimeout(scrollIdleTimer);
    scrollIdleTimer = setTimeout(() => {
        pageScrolling = false;
    }, SCROLL_IDLE_MS);
}

/** Browsers sturen na scrollen ook een pointermove zonder echte beweging. */
function onWindowPointerMove(e: PointerEvent): void {
    const moved = e.clientX !== lastPointerX || e.clientY !== lastPointerY;

    lastPointerX = e.clientX;
    lastPointerY = e.clientY;

    if (
        !moved ||
        e.pointerType !== 'mouse' ||
        pageScrolling ||
        carouselWheeling
    ) {
        return;
    }

    pointerMoved = true;

    if (hoveredCaseIndex.value !== null || carouselDragging.value) {
        return;
    }

    const card =
        e.target instanceof Element
            ? e.target.closest<HTMLElement>('a[data-display-index]')
            : null;

    if (card && trackRef.value?.contains(card)) {
        onCaseMouseEnter(Number(card.dataset.displayIndex));
    }
}

/** Een tik op een touchscreen geeft geen beweging, maar is wel bewust. */
function onWindowPointerDown(e: PointerEvent): void {
    if (e.pointerType !== 'mouse') {
        pointerMoved = true;
    }
}

onMounted(() => {
    window.addEventListener('scroll', onPageScroll, { passive: true });
    window.addEventListener('pointermove', onWindowPointerMove, {
        passive: true,
        capture: true,
    });
    window.addEventListener('pointerdown', onWindowPointerDown, {
        passive: true,
        capture: true,
    });
});
onUnmounted(() => {
    window.removeEventListener('scroll', onPageScroll);
    window.removeEventListener('pointermove', onWindowPointerMove, true);
    window.removeEventListener('pointerdown', onWindowPointerDown, true);
    clearTimeout(scrollIdleTimer);
    clearTimeout(wheelIdleTimer);
});

function onCaseMouseEnter(displayIndex: number): void {
    if (pageScrolling || carouselWheeling || !pointerMoved) {
        return;
    }

    const i = caseIndex(displayIndex);
    hoveredCaseIndex.value = i;
    caseVideoRefs.forEach((video, idx) => {
        if (caseIndex(idx) === i) {
            void video.play().catch(() => undefined);
        }
    });
}

function onCaseMouseLeave(displayIndex: number): void {
    const i = caseIndex(displayIndex);

    if (hoveredCaseIndex.value === i) {
        hoveredCaseIndex.value = null;
    }

    caseVideoRefs.forEach((video, idx) => {
        if (caseIndex(idx) === i) {
            video.pause();
            video.currentTime = 0;
        }
    });
}
</script>

<template>
    <!-- Feedback 04-12: blok vult het scherm (100vh), ruime padding boven en onder,
         titel gecentreerd zonder pijl, carrousel in de resterende ruimte. -->
    <div
        ref="rootRef"
        class="relative flex h-full flex-col overflow-hidden bg-[#0c0c0c] pt-[clamp(88px,14vh,180px)] pb-[clamp(48px,10vh,150px)]"
    >
        <h2
            ref="titleRef"
            :style="{ transform: `translateY(${titleShift}px)` }"
            class="text-center font-avenir text-[48px] leading-[1] tracking-[-0.03em] text-white md:text-[80px] md:leading-[71px]"
            style="font-weight: 700; font-style: oblique"
        >
            Cases
        </h2>

        <!-- Auto-scroll + draggable carousel -->
        <div
            ref="carouselAreaRef"
            class="relative mt-[clamp(24px,5vh,80px)] min-h-0 flex-1 overflow-hidden"
            :style="{
                display: 'flex',
                alignItems: 'center',
                touchAction: 'pan-y',
            }"
            @pointerdown="onCarouselPointerDown"
            @pointermove="onCarouselPointerMove"
            @pointerup="onCarouselPointerUp"
            @pointercancel="onCarouselPointerUp"
            @wheel="onCarouselWheel"
        >
            <div
                ref="trackRef"
                class="flex shrink-0 items-center"
                :style="{
                    cursor: carouselDragging ? 'grabbing' : 'grab',
                    willChange: 'transform',
                    userSelect: 'none',
                    gap: CARD_GAP + 'px',
                    paddingLeft: isCompact ? '20px' : '59px',
                }"
            >
                <!-- Blur op een buitenlaag die niet knipt: zo loopt de vervaging zacht uit
                     buiten de afgeronde kaart. De transparante padding geeft Safari ruimte
                     om de vervaging niet op de laaggrens af te kappen. -->
                <div
                    v-for="(caseItem, i) in casesDisplayItems"
                    :key="i"
                    class="pointer-events-none shrink-0"
                    :style="{
                        padding: CARD_BLUR_ROOM + 'px',
                        margin: -CARD_BLUR_ROOM + 'px',
                        filter:
                            hoveredCaseIndex !== null && !isCaseHovered(i)
                                ? `blur(${CARD_BLUR}px)`
                                : 'none',
                        transition: 'filter 0.35s ease',
                    }"
                >
                    <a
                        :href="`/cases/${caseItem.slug}`"
                        :data-display-index="i"
                        draggable="false"
                        class="pointer-events-auto relative isolate block cursor-pointer overflow-hidden rounded-[20px] bg-[#0c0c0c] select-none"
                        :style="{
                            width: caseCardSize(i).width + 'px',
                            height: caseCardSize(i).height + 'px',
                            // Eén clip voor alle lagen: zonder mask knipt de browser de video en de
                            // scrim los af, waardoor de lichtere foto als dunne rand doorschemert.
                            WebkitMaskImage: 'radial-gradient(white, black)',
                            maskImage: 'radial-gradient(white, black)',
                        }"
                        @mouseenter="!carouselDragging && onCaseMouseEnter(i)"
                        @mouseleave="onCaseMouseLeave(i)"
                        @click="onCaseClick"
                        @dragstart.prevent
                    >
                        <!-- Laag 1: foto achtergrond -->
                        <CmsImage
                            sizes="(min-width: 1024px) 50vw, 100vw"
                            v-if="caseItem.photo"
                            :src="caseItem.photo"
                            :alt="caseItem.name"
                            class="absolute inset-0 h-full w-full object-cover"
                            draggable="false"
                        />
                        <div v-else class="absolute inset-0 bg-neutral-800" />

                        <!-- Laag 2: video (speelt af op hover) -->
                        <HlsVideo
                            v-if="caseItem.video"
                            :ref="(instance) => setCaseVideoRef(instance, i)"
                            :src="caseItem.video"
                            loop
                            muted
                            playsinline
                            class="absolute inset-0 h-full w-full object-cover transition-opacity duration-300"
                            :class="
                                isCaseHovered(i) ? 'opacity-100' : 'opacity-0'
                            "
                        />

                        <!-- Laag 3: overlay — titel + pijl (altijd boven video) -->
                        <div class="absolute inset-0 z-10">
                            <!-- Donkere scrim op hover -->
                            <div
                                class="absolute inset-0 bg-black transition-opacity duration-300"
                                :class="
                                    isCaseHovered(i)
                                        ? 'opacity-40'
                                        : 'opacity-0'
                                "
                            />

                            <!-- Standaard naam: linksboven, klein -->
                            <div
                                class="absolute top-4 right-4 left-4 transition-opacity duration-300 md:top-5 md:right-5 md:left-5"
                                :style="{ opacity: isCaseHovered(i) ? 0 : 1 }"
                            >
                                <span
                                    class="block font-avenir text-[19px] leading-[1] tracking-[-0.03em] text-[#ffc700] md:text-[26px]"
                                    style="
                                        font-weight: 900;
                                        font-style: oblique;
                                    "
                                >
                                    <template
                                        v-for="(line, lineIndex) in nameLines(
                                            caseItem.name,
                                        )"
                                        :key="lineIndex"
                                    >
                                        <br v-if="lineIndex > 0" />{{ line }}
                                    </template>
                                </span>
                            </div>

                            <!-- Hover naam: verticaal gecentreerd, groot -->
                            <div
                                class="absolute inset-0 flex items-center justify-center transition-opacity duration-300"
                                :style="{ opacity: isCaseHovered(i) ? 1 : 0 }"
                            >
                                <span
                                    :ref="(el) => setHoverTitleRef(el, i)"
                                    class="block w-max shrink-0 text-center font-avenir text-[32px] leading-[1] tracking-[-0.03em] break-normal text-[#ffc700] md:text-[80px]"
                                    style="
                                        font-weight: 900;
                                        font-style: oblique;
                                    "
                                >
                                    {{ caseItem.name }}
                                </span>
                            </div>

                            <!-- Pijl rechtsonder op hover -->
                            <div
                                class="absolute right-5 bottom-5 transition-opacity duration-300"
                                :style="{ opacity: isCaseHovered(i) ? 1 : 0 }"
                            >
                                <svg
                                    xmlns="http://www.w3.org/2000/svg"
                                    width="58"
                                    height="56"
                                    viewBox="0 0 58 56"
                                    fill="none"
                                    :style="{
                                        width: arrowSize + 'px',
                                        height: arrowSize + 'px',
                                    }"
                                    aria-hidden="true"
                                >
                                    <path
                                        d="M21.3457 53.3944L54.8379 52.672L54.0832 17.6802"
                                        stroke="#FFC700"
                                        stroke-width="5"
                                    />
                                    <path
                                        d="M53.8163 51.6939L1.72841 1.80544"
                                        stroke="#FFC700"
                                        stroke-width="5"
                                    />
                                </svg>
                            </div>
                        </div>
                    </a>
                </div>
            </div>
        </div>

        <!-- Cases footer -->
        <div class="mt-[clamp(24px,4vh,56px)] shrink-0">
            <div class="mx-5 border-t border-white/20 md:mx-[59px]" />
            <div
                class="flex flex-col items-end justify-start px-5 pt-6 md:px-[59px] md:pt-8"
            >
                <p
                    class="font-avenir"
                    style="
                        font-weight: 400;
                        font-size: 20px;
                        line-height: 24px;
                        letter-spacing: -0.2px;
                        color: white;
                        text-align: right;
                    "
                >
                    Discover more credible creativity
                </p>
                <a
                    href="/cases"
                    class="mt-6 flex shrink-0 items-center justify-end gap-3 font-avenir text-white"
                    style="
                        font-size: 13px;
                        line-height: 16px;
                        letter-spacing: -0.13px;
                    "
                >
                    Show all cases
                    <svg
                        width="16"
                        height="16"
                        viewBox="0 0 16 16"
                        fill="none"
                        aria-hidden="true"
                    >
                        <path
                            d="M3 8H13M13 8L8 3M13 8L8 13"
                            stroke="#FFC700"
                            stroke-width="1.6"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                    </svg>
                </a>
            </div>
        </div>
    </div>
</template>
