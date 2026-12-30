<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { onClickOutside, onKeyStroke } from '@vueuse/core';
import { computed, onMounted, ref } from 'vue';
import CmsImage from '@/components/CmsImage.vue';
import HlsVideo from '@/components/HlsVideo.vue';
import LogoMark from '@/components/LogoMark.vue';
import type { LogoColor } from '@/components/LogoMark.vue';
import PagePills from '@/components/PagePills.vue';
import SiteFooter from '@/components/SiteFooter.vue';
import SiteHeader from '@/components/SiteHeader.vue';
import { useAnimationLoop } from '@/composables/useAnimationLoop';
import { wrap } from '@/lib/scrollAnimation';
import { telHref } from '@/lib/siteNavigation';

type TeamMember = {
    name: string;
    role: string;
    phone: string | null;
    email: string | null;
    photo: string | null;
};

type Job = {
    title: string;
    slug: string;
};

const props = defineProps<{
    seoTitle?: string | null;
    metaDescription?: string | null;
    heroTitle?: string | null;
    heroBgImage?: string | null;
    heroAddress?: string | null;
    heroPhone?: string | null;
    heroEmail?: string | null;
    introText?: string | null;
    teamMembers?: TeamMember[];
    clientLogosLabel?: string | null;
    clientLogos?: string[];
    clientLogosColor?: LogoColor;
    joinIntroText?: string | null;
    joinTitleLine1?: string | null;
    joinTitleLine2?: string | null;
    joinJobs?: Job[];
    joinButtonText?: string | null;
}>();

// Iedere medewerker toont telefoon- en mailicoon (Figma); ontbreken eigen
// gegevens, dan vallen ze terug op het algemene nummer en adres.
const FALLBACK_PHONE = '+31 (0) 20 606 3580';
const FALLBACK_EMAIL = 'info@lemonscentedtea.com';

/**
 * Internationaal nummer altijd met +: "31655123673" en "0031655123673" worden
 * "+31655123673". Nummers met + of één voorloopnul blijven zoals ingevuld.
 */
function withCountryPlus(phone: string): string {
    const trimmed = phone.trim().replace(/^00/, '+');

    return /^[1-9]/.test(trimmed) ? `+${trimmed}` : trimmed;
}

function memberPhone(member: TeamMember): string {
    return withCountryPlus(member.phone || props.heroPhone || FALLBACK_PHONE);
}

/**
 * Desktop (feedback 28-12): het telefoonicoon toont het nummer in een kleine
 * popup met kopieerknop in plaats van meteen te bellen. Op touch-apparaten
 * (mobiel) belt het icoon gewoon direct.
 */
const openPhoneFor = ref<string | null>(null);
const copiedPhoneFor = ref<string | null>(null);
const phonePopoverEl = ref<HTMLElement | null>(null);

function showsPhonePopover(): boolean {
    return window.matchMedia('(hover: hover) and (pointer: fine)').matches;
}

function onPhoneClick(event: MouseEvent, member: TeamMember): void {
    if (!showsPhonePopover()) {
        return;
    }

    event.preventDefault();
    copiedPhoneFor.value = null;
    openPhoneFor.value =
        openPhoneFor.value === member.name ? null : member.name;
}

async function copyPhone(member: TeamMember): Promise<void> {
    try {
        await navigator.clipboard.writeText(memberPhone(member));
        copiedPhoneFor.value = member.name;
    } catch {
        copiedPhoneFor.value = null;
    }
}

/** Functie-ref: binnen v-for zou een gewone ref een lijst worden. */
function setPhonePopoverEl(element: unknown): void {
    phonePopoverEl.value = element instanceof HTMLElement ? element : null;
}

function closePhonePopover(): void {
    openPhoneFor.value = null;
}

onClickOutside(phonePopoverEl, closePhonePopover, {
    ignore: ['[data-phone-toggle]'],
});
onKeyStroke('Escape', closePhonePopover);

function memberEmail(member: TeamMember): string {
    return member.email || props.heroEmail || FALLBACK_EMAIL;
}

const currentTeamIndex = ref(0);
const teamScrollEl = ref<HTMLElement | null>(null);

const heroInfoItems = computed(() =>
    [props.heroAddress, props.heroPhone, props.heroEmail].filter(Boolean),
);

function scrollBelowHero() {
    document
        .getElementById('below-hero')
        ?.scrollIntoView({ behavior: 'smooth' });
}

function scrollTeamTo(index: number) {
    if (!teamScrollEl.value) {
        return;
    }

    const cards =
        teamScrollEl.value.querySelectorAll<HTMLElement>('[data-team-card]');
    const card = cards[index];

    if (!card) {
        return;
    }

    const containerLeft = teamScrollEl.value.getBoundingClientRect().left;
    const cardLeft = card.getBoundingClientRect().left;
    teamScrollEl.value.scrollLeft += cardLeft - containerLeft;
    currentTeamIndex.value = index;
}

/** Index van de kaart die het dichtst bij de linkerrand van de carrousel staat. */
function nearestTeamIndex(): number {
    const el = teamScrollEl.value;

    if (!el) {
        return 0;
    }

    const containerLeft = el.getBoundingClientRect().left;
    let nearest = 0;
    let smallest = Infinity;

    el.querySelectorAll<HTMLElement>('[data-team-card]').forEach((card, i) => {
        const distance = Math.abs(
            card.getBoundingClientRect().left - containerLeft,
        );

        if (distance < smallest) {
            smallest = distance;
            nearest = i;
        }
    });

    return nearest;
}

// Slepen met de muis (desktop); touch en trackpad scrollen al native.
const isDraggingTeam = ref(false);
let teamDrag: { startX: number; startScroll: number; id: number } | null = null;
let suppressTeamClick = false;

function onTeamPointerDown(event: PointerEvent) {
    if (
        event.pointerType !== 'mouse' ||
        event.button !== 0 ||
        !teamScrollEl.value
    ) {
        return;
    }

    teamDrag = {
        startX: event.clientX,
        startScroll: teamScrollEl.value.scrollLeft,
        id: event.pointerId,
    };
    suppressTeamClick = false;
}

function onTeamPointerMove(event: PointerEvent) {
    const el = teamScrollEl.value;

    if (!teamDrag || event.pointerId !== teamDrag.id || !el) {
        return;
    }

    const dx = event.clientX - teamDrag.startX;

    if (!isDraggingTeam.value && Math.abs(dx) > 5) {
        isDraggingTeam.value = true;
        el.setPointerCapture(event.pointerId);
    }

    if (isDraggingTeam.value) {
        el.scrollLeft = teamDrag.startScroll - dx;
    }
}

function onTeamPointerUp(event: PointerEvent) {
    if (!teamDrag || event.pointerId !== teamDrag.id) {
        return;
    }

    const el = teamScrollEl.value;
    const dx = event.clientX - teamDrag.startX;
    const wasDragging = isDraggingTeam.value;

    teamDrag = null;
    isDraggingTeam.value = false;

    if (!wasDragging || !el) {
        return;
    }

    suppressTeamClick = true;

    // Na loslaten één kaart verder in de sleeprichting, of terug naar de dichtstbijzijnde.
    const nearest = nearestTeamIndex();
    const max = (props.teamMembers?.length ?? 1) - 1;
    let target = nearest;

    if (Math.abs(dx) > 60 && nearest === currentTeamIndex.value) {
        target = currentTeamIndex.value + (dx < 0 ? 1 : -1);
    }

    // Wacht een frame zodat scroll-smooth weer actief is voor het uitlijnen.
    requestAnimationFrame(() =>
        scrollTeamTo(Math.min(Math.max(target, 0), max)),
    );
}

function onTeamClickCapture(event: MouseEvent) {
    if (suppressTeamClick) {
        event.preventDefault();
        event.stopPropagation();
        suppressTeamClick = false;
    }
}

function teamPrev() {
    if (currentTeamIndex.value > 0) {
        scrollTeamTo(currentTeamIndex.value - 1);
    }
}

function teamNext() {
    const max = (props.teamMembers?.length ?? 0) - 1;

    if (currentTeamIndex.value < max) {
        scrollTeamTo(currentTeamIndex.value + 1);
    }
}

function pad2(n: number) {
    return String(n + 1).padStart(2, '0');
}

function isVideo(url: string | null | undefined) {
    return !!url && /\.(mp4|webm|ogg|mov|m3u8)(\?.*)?$/i.test(url);
}

// Logo-marquee: net als op Home zet de code elk frame zelf de positie. Een
// CSS-animatie op deze (brede) strook viel in de browser stil tijdens scrollen.
const LOGO_WIDTH = 160;
const LOGO_GAP = 80;
/** Eén volledige ronde langs alle logo's duurt zoveel seconden. */
const LOGO_ROUND_SECONDS = 20;
/** De strook blijft gevuld tot deze schermbreedte. */
const LOGO_MAX_VIEWPORT = 3840;

const logoMarqueeRef = ref<HTMLElement | null>(null);
const logoTrackRef = ref<HTMLElement | null>(null);
const logoPeriod = computed(
    () => (props.clientLogos?.length ?? 0) * (LOGO_WIDTH + LOGO_GAP),
);
const marqueeLogos = computed(() => {
    const logos = props.clientLogos ?? [];

    if (logos.length === 0) {
        return [];
    }

    const copies = Math.ceil(LOGO_MAX_VIEWPORT / logoPeriod.value) + 1;

    return Array.from({ length: copies }, () => logos).flat();
});
let logoOffset = 0;

function applyLogoTransform(): void {
    if (logoTrackRef.value) {
        logoTrackRef.value.style.transform = `translate3d(-${logoOffset.toFixed(2)}px, 0, 0)`;
    }
}

useAnimationLoop(logoMarqueeRef, (dt) => {
    const period = logoPeriod.value;

    if (period > 0) {
        logoOffset = wrap(
            logoOffset + (period / LOGO_ROUND_SECONDS) * dt,
            period,
        );
        applyLogoTransform();
    }
});

onMounted(applyLogoTransform);
</script>

<template>
    <Head>
        <title>{{ seoTitle || 'Contact — Lemon Scented Tea' }}</title>
        <meta
            v-if="metaDescription"
            name="description"
            :content="metaDescription"
        />
    </Head>

    <div class="bg-[#ffc700]">
        <SiteHeader />

        <!-- ============ HERO ============ -->
        <!-- Mobiel precies de zichtbare viewporthoogte (svh, mét adresbalk); desktop min. 100vh -->
        <section
            data-pill-section="hero"
            class="relative h-svh overflow-hidden md:h-auto md:min-h-screen"
        >
            <!-- background image/video -->
            <div class="absolute inset-0">
                <HlsVideo
                    v-if="isVideo(heroBgImage)"
                    :src="heroBgImage!"
                    autoplay
                    muted
                    loop
                    playsinline
                    class="h-full w-full object-cover"
                />
                <CmsImage
                    priority
                    v-else-if="heroBgImage"
                    :src="heroBgImage"
                    alt=""
                    class="h-full w-full object-cover"
                />
                <div class="absolute inset-0 bg-black/40" />
            </div>

            <!-- Title (centered) -->
            <div
                class="relative flex h-full flex-col items-center justify-center px-5 md:h-auto md:min-h-screen md:px-[59px]"
            >
                <h1
                    class="text-center font-avenir text-[clamp(56px,17vw,90px)] leading-[0.87] tracking-[-0.035em] text-[#ffc700] lg:text-[130px]"
                    style="font-weight: 900; font-style: oblique"
                >
                    {{ heroTitle || 'Get in touch' }}
                </h1>
            </div>

            <!-- Contact info row (bottom) -->
            <div
                v-if="heroInfoItems.length"
                class="absolute right-0 bottom-[110px] left-0 flex flex-col flex-wrap items-center justify-center gap-x-8 gap-y-1 px-5 text-center md:bottom-[120px] md:flex-row md:gap-y-2 md:px-[59px]"
            >
                <span
                    v-if="heroAddress"
                    class="font-avenir text-[18px] tracking-[-0.5px] text-white lg:text-[22px]"
                    >{{ heroAddress }}</span
                >
                <a
                    v-if="heroPhone"
                    :href="telHref(heroPhone)"
                    class="font-avenir text-[18px] tracking-[-0.5px] text-white lg:text-[22px]"
                    style="text-decoration: none"
                    >{{ heroPhone }}</a
                >
                <a
                    v-if="heroEmail"
                    :href="`mailto:${heroEmail}`"
                    class="font-avenir text-[18px] tracking-[-0.5px] text-white lg:text-[22px]"
                    style="text-decoration: none"
                    >{{ heroEmail }}</a
                >
            </div>

            <!-- Scroll indicator -->
            <button
                type="button"
                aria-label="Scroll down"
                class="absolute bottom-10 left-1/2 z-10 flex h-[44px] w-[44px] -translate-x-1/2 items-center justify-center rounded-full border border-[#ffc700] transition-colors hover:bg-[#ffc700]/20"
                @click="scrollBelowHero"
            >
                <svg
                    class="h-4 w-4 text-[#ffc700]"
                    viewBox="0 0 16 16"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.5"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                >
                    <path d="M8 3v10M3 9l5 5 5-5" />
                </svg>
            </button>
        </section>

        <div id="below-hero" />

        <!-- ============ INTRO TEXT ============ -->
        <section
            data-pill-section="intro"
            v-if="introText"
            class="px-5 py-[64px] md:px-[59px] md:py-[80px] lg:py-[120px]"
        >
            <p
                class="mx-auto max-w-[780px] text-center font-avenir text-[22px] leading-[1.45] tracking-[-0.02em] text-black md:text-[28px] md:leading-[1.5] lg:text-[36px] lg:leading-[1.35]"
            >
                {{ introText }}
            </p>
        </section>

        <!-- ============ MEET OUR LEMON LEADERSHIP TEAM ============ -->
        <section
            data-pill-section="team"
            v-if="teamMembers && teamMembers.length"
            class="flex flex-col items-start gap-8 py-[64px] md:flex-row md:gap-0 lg:flex-col lg:gap-12 lg:py-[120px]"
        >
            <!-- Title column -->
            <div
                class="w-full shrink-0 px-5 pt-2 md:w-[300px] md:px-0 md:pl-[59px] lg:w-full"
            >
                <h2
                    class="font-avenir text-[36px] leading-tight tracking-[-0.03em] text-black md:text-[40px] lg:text-[50px]"
                    style="font-weight: 900; font-style: oblique"
                >
                    Meet our Lemon<br class="lg:hidden" />
                    Leadership team
                </h2>
            </div>

            <!-- Carousel column -->
            <div class="w-full min-w-0 flex-1 lg:flex-none">
                <div
                    ref="teamScrollEl"
                    class="flex snap-x snap-mandatory scroll-px-5 gap-4 overflow-x-auto px-5 pb-4 md:snap-none md:gap-5 md:px-0 md:pr-[59px] lg:scroll-px-[59px] lg:pl-[59px]"
                    :class="
                        isDraggingTeam
                            ? 'cursor-grabbing scroll-auto select-none'
                            : 'cursor-grab scroll-smooth'
                    "
                    style="scrollbar-width: none; -ms-overflow-style: none"
                    @pointerdown="onTeamPointerDown"
                    @pointermove="onTeamPointerMove"
                    @pointerup="onTeamPointerUp"
                    @pointercancel="onTeamPointerUp"
                    @click.capture="onTeamClickCapture"
                    @dragstart.prevent
                >
                    <div
                        v-for="(member, i) in teamMembers"
                        :key="i"
                        data-team-card
                        class="relative aspect-[2/3] w-[min(340px,72vw)] shrink-0 snap-start overflow-hidden rounded-[20px] bg-neutral-800 lg:w-[calc((100%-60px)/4)]"
                    >
                        <CmsImage
                            sizes="(min-width: 1024px) 24vw, (min-width: 472px) 340px, 72vw"
                            v-if="member.photo"
                            :src="member.photo"
                            :alt="member.name"
                            class="h-full w-full object-cover"
                        />
                        <div
                            class="absolute inset-0 bg-gradient-to-t from-black/70 via-transparent to-transparent"
                        />
                        <!-- Name + role bottom-left -->
                        <div
                            class="absolute bottom-0 left-0 p-4 md:p-6 lg:p-3 xl:p-6"
                        >
                            <p
                                class="font-avenir text-[24px] leading-none tracking-[-0.03em] text-[#ffc700] md:text-[28px]"
                                style="font-weight: 900; font-style: oblique"
                            >
                                {{ member.name }}
                            </p>
                            <p
                                class="mt-1 font-avenir text-[14px] font-semibold tracking-[-0.4px] text-white lg:text-[12px] xl:text-[14px]"
                            >
                                {{ member.role }}
                            </p>
                        </div>
                        <!-- Contact icons bottom-right -->
                        <div
                            class="absolute right-0 bottom-0 flex gap-1 p-4 md:gap-2 md:p-6 lg:gap-1 lg:p-3 xl:gap-2 xl:p-6"
                        >
                            <div
                                v-if="openPhoneFor === member.name"
                                :ref="setPhonePopoverEl"
                                role="dialog"
                                :aria-label="`Phone number ${member.name}`"
                                class="absolute right-4 bottom-[calc(100%-4px)] z-20 flex items-center gap-3 rounded-[30px] bg-black/85 py-2 pr-2 pl-5 font-avenir text-[16px] tracking-[-0.03em] whitespace-nowrap text-white backdrop-blur-[6px] md:right-6 lg:right-3 lg:gap-2 lg:pl-3 lg:text-[14px] xl:right-6 xl:gap-3 xl:pl-5 xl:text-[16px]"
                            >
                                <a
                                    :href="telHref(memberPhone(member))"
                                    class="transition-colors hover:text-[#ffc700]"
                                >
                                    {{ memberPhone(member) }}
                                </a>
                                <button
                                    type="button"
                                    class="h-[34px] rounded-[20px] bg-[#ffc700] px-4 text-[14px] text-black transition-opacity hover:opacity-85"
                                    @click="copyPhone(member)"
                                >
                                    {{
                                        copiedPhoneFor === member.name
                                            ? 'Copied'
                                            : 'Copy'
                                    }}
                                </button>
                            </div>
                            <a
                                :href="telHref(memberPhone(member))"
                                :aria-label="`Call ${member.name}`"
                                :aria-expanded="openPhoneFor === member.name"
                                data-phone-toggle
                                class="size-10 md:size-[50px] lg:size-9 xl:size-[50px]"
                                @click="onPhoneClick($event, member)"
                            >
                                <svg
                                    xmlns="http://www.w3.org/2000/svg"
                                    width="50"
                                    height="50"
                                    class="h-full w-full"
                                    viewBox="0 0 60 60"
                                    fill="none"
                                >
                                    <circle
                                        opacity="0.23"
                                        cx="29.6826"
                                        cy="29.6826"
                                        r="29.2188"
                                        stroke="white"
                                        stroke-width="0.927582"
                                    />
                                    <path
                                        d="M29.6822 35.2468H29.6915M25.0445 20.4062H34.3199C35.3444 20.4062 36.175 21.2368 36.175 22.2613V37.1019C36.175 38.1264 35.3444 38.957 34.3199 38.957H25.0445C24.02 38.957 23.1895 38.1264 23.1895 37.1019V22.2613C23.1895 21.2368 24.02 20.4062 25.0445 20.4062Z"
                                        stroke="#FFC700"
                                        stroke-width="1.85516"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                </svg>
                            </a>
                            <a
                                :href="`mailto:${memberEmail(member)}`"
                                :aria-label="`Email ${member.name}`"
                                class="size-10 md:size-[50px] lg:size-9 xl:size-[50px]"
                            >
                                <svg
                                    xmlns="http://www.w3.org/2000/svg"
                                    width="50"
                                    height="50"
                                    class="h-full w-full"
                                    viewBox="0 0 60 60"
                                    fill="none"
                                >
                                    <circle
                                        opacity="0.23"
                                        cx="29.6826"
                                        cy="29.6826"
                                        r="29.2188"
                                        stroke="white"
                                        stroke-width="0.927582"
                                    />
                                    <path
                                        d="M38.9584 25.0443L30.6185 30.3563C30.3355 30.5207 30.0141 30.6073 29.6868 30.6073C29.3595 30.6073 29.0381 30.5207 28.7551 30.3563L20.4073 25.0443M22.2623 22.2617H37.1034C38.1274 22.2617 38.9584 23.0923 38.9584 24.1168V35.2472C38.9584 36.2718 38.1274 37.1023 37.1034 37.1023H22.2623C21.2378 37.1023 20.4073 36.2718 20.4073 35.2472V24.1168C20.4073 23.0923 21.2378 22.2617 22.2623 22.2617Z"
                                        stroke="#FFC700"
                                        stroke-width="1.85516"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                </svg>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Navigation -->
                <div
                    class="mt-6 flex items-center justify-between px-5 md:px-0 md:pr-[59px] lg:pl-[59px]"
                    :class="teamMembers.length <= 4 ? 'lg:hidden' : ''"
                >
                    <p
                        class="flex items-center gap-2 font-avenir text-[12px] tracking-[-0.2px] text-black"
                    >
                        <span>{{ pad2(currentTeamIndex) }}</span>
                        <span
                            class="h-px w-[22px] bg-black"
                            aria-hidden="true"
                        />
                        <span>{{
                            String(teamMembers?.length ?? 1).padStart(2, '0')
                        }}</span>
                    </p>
                    <div class="flex gap-3">
                        <button
                            class="flex size-[48px] items-center justify-center rounded-full border border-black text-black transition-colors hover:bg-black hover:text-[#ffc700] disabled:hover:bg-transparent disabled:hover:text-black"
                            :disabled="currentTeamIndex === 0"
                            :class="currentTeamIndex === 0 ? 'opacity-40' : ''"
                            aria-label="Previous team members"
                            @click="teamPrev"
                        >
                            <svg
                                class="h-[14px] w-[20px]"
                                viewBox="0 0 20 14"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.3"
                                aria-hidden="true"
                            >
                                <path d="M19 7H1.5M7.5 1L1.5 7l6 6" />
                            </svg>
                        </button>
                        <button
                            class="flex size-[48px] items-center justify-center rounded-full border border-black text-black transition-colors hover:bg-black hover:text-[#ffc700] disabled:hover:bg-transparent disabled:hover:text-black"
                            :disabled="
                                currentTeamIndex >=
                                (teamMembers?.length ?? 1) - 1
                            "
                            :class="
                                currentTeamIndex >=
                                (teamMembers?.length ?? 1) - 1
                                    ? 'opacity-40'
                                    : ''
                            "
                            aria-label="Next team members"
                            @click="teamNext"
                        >
                            <svg
                                class="h-[14px] w-[20px]"
                                viewBox="0 0 20 14"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.3"
                                aria-hidden="true"
                            >
                                <path d="M1 7h17.5M12.5 1l6 6-6 6" />
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <!-- ============ CLIENT LOGOS ============ -->
        <section
            data-pill-section="clients"
            v-if="clientLogos && clientLogos.length"
            class="border-t border-black/10 py-[60px]"
        >
            <p
                class="mb-8 flex items-center gap-3 px-5 font-avenir text-[22px] tracking-[-0.02em] text-black md:px-[59px] md:text-[30px]"
            >
                <svg
                    xmlns="http://www.w3.org/2000/svg"
                    width="21"
                    height="21"
                    viewBox="0 0 23 23"
                    fill="none"
                    class="shrink-0"
                >
                    <path
                        d="M8.18557 21.7141L21.7143 21.7141L21.7143 7.5796"
                        stroke="black"
                        stroke-width="2.01919"
                    />
                    <path
                        d="M21.3099 21.3098L0.713889 0.713818"
                        stroke="black"
                        stroke-width="2.01919"
                    />
                </svg>
                {{ clientLogosLabel || 'These brands called us before' }}
            </p>
            <!-- Marquee -->
            <div ref="logoMarqueeRef" class="overflow-hidden py-2">
                <div
                    ref="logoTrackRef"
                    class="flex w-max items-center will-change-transform"
                    :style="{ gap: `${LOGO_GAP}px` }"
                >
                    <LogoMark
                        v-for="(logo, i) in marqueeLogos"
                        :key="i"
                        :src="logo"
                        :color="clientLogosColor ?? 'original'"
                        sizes="160px"
                        class="h-[40px]"
                        :style="{ width: `${LOGO_WIDTH}px` }"
                        :class="
                            (clientLogosColor ?? 'original') === 'original'
                                ? 'opacity-70'
                                : ''
                        "
                    />
                </div>
            </div>
        </section>

        <!-- ============ JOIN SECTION ============ -->
        <section
            data-pill-section="join"
            class="bg-black px-5 py-[90px] md:px-[59px] md:py-[100px] lg:py-[140px]"
        >
            <p
                v-if="joinIntroText"
                class="mb-8 text-center font-avenir text-[18px] tracking-[-0.54px] text-[#ffc700]"
            >
                {{ joinIntroText }}
            </p>

            <h2
                class="mb-10 text-center font-avenir text-[clamp(56px,17vw,80px)] leading-none tracking-[-0.035em] md:mb-12 lg:text-[130px]"
                style="font-weight: 900; font-style: oblique"
            >
                <!-- Expliciete spatie: Vue haalt witruimte aan het eind van de span weg -->
                <span class="text-white">{{ joinTitleLine1 || 'Join' }}</span
                >{{ ' '
                }}<span class="text-[#ffc700]">{{
                    joinTitleLine2 || 'lemon'
                }}</span>
            </h2>

            <!-- Jobs list -->
            <div
                v-if="joinJobs && joinJobs.length"
                class="mb-10 flex flex-col items-center gap-1 md:mb-12"
            >
                <!-- Figma: compacte lijst, eerste vacature uitgelicht in wit -->
                <a
                    v-for="(job, i) in joinJobs"
                    :key="i"
                    :href="`/jobs#${job.slug}`"
                    class="text-center font-avenir text-[19px] leading-[1.3] tracking-[-0.02em] transition-colors hover:text-white md:text-[22px] lg:text-[26px]"
                    :class="i === 0 ? 'text-white' : 'text-white/40'"
                    style="
                        font-weight: 900;
                        font-style: oblique;
                        text-decoration: none;
                    "
                >
                    {{ job.title }}
                </a>
            </div>

            <!-- Button -->
            <div v-if="joinButtonText" class="flex justify-center">
                <a
                    href="/jobs"
                    class="flex h-[65px] items-center justify-center rounded-[35px] border border-white px-10 font-avenir text-[20px] tracking-[-0.6px] text-white transition-colors hover:bg-white hover:text-black"
                >
                    {{ joinButtonText }}
                </a>
            </div>
        </section>

        <PagePills page="contact" />

        <SiteFooter id="contact" />
    </div>
</template>

<style scoped>
section div::-webkit-scrollbar {
    display: none;
}
</style>
