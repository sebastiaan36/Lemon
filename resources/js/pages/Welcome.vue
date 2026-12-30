<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import HomeCasesCarousel from '@/components/home/HomeCasesCarousel.vue';
import HomeHero from '@/components/home/HomeHero.vue';
import HomeHeroBackdrop from '@/components/home/HomeHeroBackdrop.vue';
import HomeServicesLayers from '@/components/home/HomeServicesLayers.vue';
import HomeTeam from '@/components/home/HomeTeam.vue';
import HomeTestimonial from '@/components/home/HomeTestimonial.vue';
import type { LogoColor } from '@/components/LogoMark.vue';
import PagePills from '@/components/PagePills.vue';
import SiteFooter from '@/components/SiteFooter.vue';
import SiteHeader from '@/components/SiteHeader.vue';
import { useScrollLayout } from '@/composables/useScrollLayout';
import {
    FIGMA_DESKTOP_HEIGHT,
    FIGMA_DESKTOP_WIDTH,
    rangeProgress,
    scaleY,
} from '@/lib/scrollAnimation';
import type { HomeCase, HomeService } from '@/types';

const props = withDefaults(
    defineProps<{
        seoTitle?: string | null;
        metaDescription?: string | null;
        heroTitle?: string;
        heroBodyText?: string;
        heroBgImage?: string | null;
        heroFloatingImages?: (string | null)[];
        servicesIntroText?: string;
        introStatement?: string;
        services?: HomeService[];
        cases?: HomeCase[];
        testimonialQuote?: string;
        testimonialAuthor?: string;
        testimonialAuthorAvatar?: string | null;
        testimonialLogo?: string | null;
        clientLogos?: string[];
        clientLogosColor?: LogoColor;
        teamDescription?: string;
        teamButtonText?: string;
        teamButtonHref?: string;
        teamPhotos?: string[];
    }>(),
    {
        seoTitle: null,
        metaDescription: null,
        heroTitle: 'Credible Creativity',
        heroBodyText:
            "People love brands that live up to what they say and do.\nNow more than ever.\nWe help your brand uncover its true essence and turn it into a credible, compelling story.\nOne that creates consistently engaging experiences, wows minds, and wins hearts.\nFrom A to Z.\nFrom customers to employees.\nThat is how you deliver on your brand promise.\nIt's what we love to do.\nThat's what we call ...",
        heroBgImage: null,
        heroFloatingImages: () => [null, null, null, null],
        introStatement: 'Credible Creativity',
        servicesIntroText:
            'Credible Creativity delivers on your brand promise through three connected services that engage everyone from customer to employee.',
        services: () => [
            {
                name: 'Brand',
                description:
                    'Tell your credible brand story, stand out in your market, and connect with your customers.',
                tags: [
                    'Positioning',
                    'Narrative',
                    'Campaigns',
                    'Visual identity',
                    'Social',
                ],
                mediaUrl: null,
                mediaType: 'image',
            },
            {
                name: 'Experience',
                description:
                    'Create memorable, connected brand experiences that drive engagement and loyalty from A to Z, customer to employee.',
                tags: ['Customer Journey', 'Digital', 'Events', 'Environments'],
                mediaUrl: null,
                mediaType: 'image',
            },
            {
                name: 'Employee',
                description:
                    "Align your internal culture with your external promise. Create energy and trust inside your company and shape how it's seen from the outside.",
                tags: ['Internal Comms', 'Culture', 'Engagement', 'Training'],
                mediaUrl: null,
                mediaType: 'image',
            },
        ],
        cases: () => [],
        testimonialQuote:
            '"Our people live the brand, passengers feel it instantly, journeys become memorable and your airline becomes unmistakable."',
        testimonialAuthor: 'Michelle',
        testimonialAuthorAvatar:
            '/figma-assets/8a2fda0a-bf49-4b4c-b9a8-e66c433eed09.png',
        testimonialLogo: '/figma-assets/delta-logo.png',
        clientLogos: () => [
            '/figma-assets/72b82c06-224e-447c-a6e3-63cf81af6fbf.png',
            '/figma-assets/e6fdd583-cf9b-4016-89eb-8a00b937a435.png',
            '/figma-assets/51c72f3c-4a09-491a-a4cd-629926c6994e.png',
            '/figma-assets/25863eb3-6397-486a-a0c1-d8fe79dfe8dd.png',
            '/figma-assets/d11446f1-3384-40e5-82f1-ef19ebdc26e4.png',
        ],
        teamDescription:
            'Our reception desk is a tea bar – and occasionally just a bar. We host workshops sessions and always have bar stools reserved for our clients and the talented, inspiring people from our Lemon agency community.',
        teamButtonText: 'About us',
        teamButtonHref: '#about',
        teamPhotos: () => [],
    },
);

// Fallback-logo's zolang het CMS geen klantlogo's heeft. Het quoteblok heeft
// bewust geen fallback: leeg in het CMS = geen quoteblok op de site.
const FALLBACK_CLIENT_LOGOS = [
    '/figma-assets/72b82c06-224e-447c-a6e3-63cf81af6fbf.png',
    '/figma-assets/e6fdd583-cf9b-4016-89eb-8a00b937a435.png',
    '/figma-assets/51c72f3c-4a09-491a-a4cd-629926c6994e.png',
    '/figma-assets/25863eb3-6397-486a-a0c1-d8fe79dfe8dd.png',
    '/figma-assets/d11446f1-3384-40e5-82f1-ef19ebdc26e4.png',
];

// ─── Section refs ─────────────────────────────────────────────────────────────
const heroRef = ref<HTMLElement | null>(null);
const aboutRef = ref<HTMLElement | null>(null);
const aboutTextRef = ref<HTMLElement | null>(null);
const servicesRef = ref<HTMLElement | null>(null);
const casesRef = ref<HTMLElement | null>(null);
const testimonialRef = ref<HTMLElement | null>(null);
const teamRef = ref<HTMLElement | null>(null);

// ─── Scroll & layout (offsets gecachet, scroll via rAF) ───────────────────────
const { scrollY, viewportWidth, viewportHeight, boxes, sectionProgress } =
    useScrollLayout(
        {
            hero: heroRef,
            about: aboutRef,
            aboutText: aboutTextRef,
            services: servicesRef,
            cases: casesRef,
            testimonial: testimonialRef,
            team: teamRef,
        },
        { width: FIGMA_DESKTOP_WIDTH, height: FIGMA_DESKTOP_HEIGHT },
    );

// ─── Progress values (0–1) ────────────────────────────────────────────────────
// De hero is langer gemaakt voor het manifest (feedback 01-12). De
// openingsanimatie (eerste 20% van de oude 550vh) houdt hetzelfde tempo; alleen
// het manifest krijgt de extra scrollruimte.
const HERO_HEIGHT_VH = 800;
const ORIGINAL_HERO_HEIGHT_VH = 550;
const HERO_INTRO_PROGRESS = 0.2;
const HERO_INTRO_VH = (ORIGINAL_HERO_HEIGHT_VH - 100) * HERO_INTRO_PROGRESS;
const heroRawProgress = sectionProgress('hero');
const heroProgress = computed(() => {
    const travelledVh = heroRawProgress.value * (HERO_HEIGHT_VH - 100);

    if (travelledVh <= HERO_INTRO_VH) {
        return travelledVh / (ORIGINAL_HERO_HEIGHT_VH - 100);
    }

    return (
        HERO_INTRO_PROGRESS +
        ((1 - HERO_INTRO_PROGRESS) * (travelledVh - HERO_INTRO_VH)) /
            (HERO_HEIGHT_VH - 100 - HERO_INTRO_VH)
    );
});
const servicesProgress = sectionProgress('services');

const isDesktop = computed(() => viewportWidth.value >= 768);

function sy(value: number): string {
    return scaleY(value, viewportHeight.value);
}

// ─── Nav kleur ────────────────────────────────────────────────────────────────
const HEADER_PROBE_OFFSET = 40;
/**
 * Services-voortgang waarop de video (bijna) schermvullend achter de header
 * staat (zie HomeServicesLayers); daarvoor is het nog een kaart op geel.
 */
const SERVICES_FULLSCREEN_PROGRESS = 0.06;
const navOnYellow = computed(() => {
    if (
        servicesProgress.value > SERVICES_FULLSCREEN_PROGRESS &&
        servicesProgress.value < 0.99
    ) {
        return false;
    }

    // Cases en testimonial: kijk of de (donkere) sectie achter de header ligt.
    if (isBehindHeader('cases') || isBehindHeader('testimonial')) {
        return false;
    }

    // Pas omschakelen als de gele about-sectie echt achter de header ligt;
    // aan het eind van de hero staat de video nog schermvullend in beeld.
    const about = boxes.value.about;

    return !!about && scrollY.value + HEADER_PROBE_OFFSET >= about.top;
});

/** Ligt de sectie onder de header (gemeten op de hoogte van logo en menu)? */
function isBehindHeader(key: 'cases' | 'testimonial'): boolean {
    const box = boxes.value[key];

    if (!box) {
        return false;
    }

    const headerLine = scrollY.value + HEADER_PROBE_OFFSET;

    return headerLine >= box.top && headerLine < box.top + box.height;
}

// ─── Services ─────────────────────────────────────────────────────────────────
const servicesLeadProgress = computed(() => {
    const about = boxes.value.about;
    const sectionTop = boxes.value.services?.top ?? Infinity;
    const aboutBottom = about ? about.top + about.height : sectionTop;
    const start = aboutBottom - viewportHeight.value * 1.2;
    const end = sectionTop + viewportHeight.value * 0.08;

    return rangeProgress(scrollY.value, start, end);
});

/** Desktop: afstand van de schermrand tot de gele titel als die verticaal gecentreerd is. */
const aboutTitleTop = computed(
    () => (viewportHeight.value - (boxes.value.aboutText?.height ?? 0)) / 2,
);

// Onderkant van de gele intro-tekst t.o.v. de viewport (positie van de services-kaart).
// Desktop: de titel is sticky, dus reken vanuit de sectie in plaats van de gemeten positie.
const aboutTextBottom = computed(() => {
    const text = boxes.value.aboutText;
    const about = boxes.value.about;

    if (!text || !about) {
        return null;
    }

    if (!isDesktop.value) {
        return text.top + text.height - scrollY.value;
    }

    const sectionTop = about.top - scrollY.value;
    const pinnedTop = aboutTitleTop.value;

    return Math.min(
        Math.max(sectionTop + pinnedTop, pinnedTop) + text.height,
        sectionTop + about.height,
    );
});

// ─── Cases ────────────────────────────────────────────────────────────────────
/** Extra scrollafstand (vh) waarin het cases-blok schermvullend blijft staan. */
const CASES_PIN_VH = 100;

/** Blok staat stil: geen kopverloop, dat zou de titel "Cases" half vervagen. */
const casesPinned = computed(() => {
    const box = boxes.value.cases;

    return (
        !!box &&
        scrollY.value >= box.top - 1 &&
        scrollY.value <= box.top + box.height - viewportHeight.value + 1
    );
});

// Geen achtergrond achter de header zolang het services-blok eronder ligt: vanaf
// het moment dat de gele intro onder de header uit is tot de cases eronder schuiven.
const HEADER_AREA_HEIGHT = 110;
const headerOverServices = computed(() => {
    // scrollY als afhankelijkheid: herbereken bij elke scroll-frame.
    void scrollY.value;

    if (!aboutRef.value || !casesRef.value) {
        return false;
    }

    return (
        aboutRef.value.getBoundingClientRect().bottom < HEADER_AREA_HEIGHT &&
        casesRef.value.getBoundingClientRect().top > HEADER_AREA_HEIGHT
    );
});
const heroBackdropHidden = computed(() => servicesProgress.value >= 1);

// Voortgang (0–1) van de team-sectie van binnenkomen tot verlaten van de viewport.
const teamPassProgress = computed(() => {
    const box = boxes.value.team;

    if (!box) {
        return 0;
    }

    return rangeProgress(
        scrollY.value,
        box.top - viewportHeight.value,
        box.top + box.height,
    );
});

// Preview voor de klant: /?team=white toont de titel "Team Lemon" wit op de gele
// achtergrond (feedback 04-12: titel wit i.p.v. achtergrond); bodytekst blijft zwart.
const page = usePage();
const teamOnWhite = computed(
    () =>
        new URLSearchParams(page.url.split('?')[1] ?? '').get('team') ===
        'white',
);

const resolvedClientLogos = computed(() =>
    props.clientLogos && props.clientLogos.length > 0
        ? props.clientLogos
        : FALLBACK_CLIENT_LOGOS,
);
</script>

<template>
    <Head :title="seoTitle ?? 'Lemon Scented Tea — Credible Creativity'" />

    <SiteHeader
        :nav-on-yellow="navOnYellow"
        :no-scrolled-backdrop="headerOverServices || casesPinned"
        :glass-cta="headerOverServices"
    />

    <HomeHeroBackdrop
        :bg-image="heroBgImage"
        :hero-progress="heroProgress"
        :hidden="heroBackdropHidden"
        :viewport-width="viewportWidth"
        :viewport-height="viewportHeight"
    />

    <HomeServicesLayers
        :services="services"
        :visual-progress="servicesProgress"
        :lead-progress="servicesLeadProgress"
        :about-text-bottom="aboutTextBottom"
        :viewport-width="viewportWidth"
        :viewport-height="viewportHeight"
    />

    <!-- ═══════════════════════════════════════════════
         HERO — 800vh sticky (manifest)
    ════════════════════════════════════════════════ -->
    <section
        id="home"
        ref="heroRef"
        data-pill-section="hero"
        class="bg-[#0c0c0c]"
        :style="{ height: `${HERO_HEIGHT_VH}vh` }"
    >
        <HomeHero
            :title="heroTitle"
            :body-text="heroBodyText"
            :floating-images="heroFloatingImages"
            :hero-progress="heroProgress"
            :viewport-width="viewportWidth"
            :viewport-height="viewportHeight"
        />
    </section>

    <!-- ═══════════════════════════════════════════════
         GELE INTRO SECTIE
    ════════════════════════════════════════════════ -->
    <section
        id="about"
        data-pill-section="about"
        ref="aboutRef"
        class="bg-[#ffc700]"
        :style="{
            position: 'relative',
            zIndex: 5,
            // Desktop: extra hoogte zodat de titel langer staat. Mobiel: het gele
            // vlak eindigt vlak onder de titel, de foto volgt ~90px eronder (Figma).
            minHeight: isDesktop ? `max(${sy(601)}, 165vh)` : undefined,
            paddingTop: isDesktop
                ? `${aboutTitleTop}px`
                : `max(${sy(194)}, 110px)`,
            paddingBottom: isDesktop ? undefined : '70px',
        }"
    >
        <!-- Slot van het manifest ("That's what we call ...") op een eigen regel.
             Desktop: de titel staat precies midden in beeld en blijft daar staan (sticky).
             De kleine verschuiving vangt op dat schuine letters rechts uitsteken. -->
        <h2
            ref="aboutTextRef"
            :style="
                isDesktop
                    ? {
                          top: `${aboutTitleTop}px`,
                          transform: 'translateX(-0.09em)',
                      }
                    : undefined
            "
            class="mx-auto px-6 text-center font-avenir text-[clamp(52px,9vw,150px)] leading-[0.92] tracking-[-0.04em] text-balance text-[#101010] md:sticky"
            style="font-weight: 900; font-style: oblique"
        >
            {{ introStatement }}
        </h2>
    </section>

    <!-- ═══════════════════════════════════════════════
         SERVICES — 650vh scroll tracking
         Alle visuele content (video, gele bg, tekst) is fixed — geen sticky nodig.
    ════════════════════════════════════════════════ -->
    <section
        id="services"
        ref="servicesRef"
        data-pill-section="services"
        style="height: 650vh"
    />

    <!-- ═══════════════════════════════════════════════
         CASES
    ════════════════════════════════════════════════ -->
    <section
        id="cases"
        data-pill-section="cases"
        ref="casesRef"
        :style="{
            height: `${100 + CASES_PIN_VH}vh`,
            marginTop: '-80vh',
            position: 'relative',
            zIndex: 8,
            background: '#0c0c0c',
        }"
    >
        <!-- Sticky: het blok staat even stil, zodat je er niet te snel doorheen scrolt -->
        <div class="sticky top-0 h-screen">
            <HomeCasesCarousel :cases="cases" :viewport-width="viewportWidth" />
        </div>
    </section>

    <!-- ═══════════════════════════════════════════════
         TESTIMONIAL
    ════════════════════════════════════════════════ -->
    <section
        ref="testimonialRef"
        data-pill-section="testimonial"
        style="position: relative; z-index: 9; background: #0c0c0c"
    >
        <HomeTestimonial
            :quote="testimonialQuote"
            :author="testimonialAuthor"
            :author-avatar="testimonialAuthorAvatar"
            :logo="testimonialLogo"
            :client-logos="resolvedClientLogos"
            :client-logos-color="clientLogosColor"
            :viewport-width="viewportWidth"
        />
    </section>

    <!-- ═══════════════════════════════════════════════
         TEAM
    ════════════════════════════════════════════════ -->
    <section
        id="team"
        data-pill-section="team"
        ref="teamRef"
        style="position: relative; z-index: 10; background: #ffc700"
    >
        <HomeTeam
            :description="teamDescription"
            :button-text="teamButtonText"
            :button-href="teamButtonHref"
            :photos="teamPhotos"
            :pass-progress="teamPassProgress"
            :viewport-width="viewportWidth"
            :viewport-height="viewportHeight"
            :title-white="teamOnWhite"
        />
    </section>

    <PagePills page="home" />

    <!-- ═══════════════════════════════════════════════
         FOOTER
    ════════════════════════════════════════════════ -->
    <SiteFooter />
</template>

<style>
html,
body {
    overflow-x: clip;
}
</style>
