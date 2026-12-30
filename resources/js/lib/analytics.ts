import type { Page } from '@inertiajs/core';
import { router } from '@inertiajs/vue3';
import { watch } from 'vue';
import { useCookieConsent } from '@/composables/useCookieConsent';

/**
 * Google Analytics 4. Het script laadt pas na toestemming voor analytics; zonder
 * toestemming gaat er niets naar Google. Eigen events:
 * - `case_view`: een casepagina is geopend (case_name, case_slug)
 * - `contact_click`: klik op een mail- of telefoonlink (contact_method)
 *
 * Paginaweergaven telt Google zelf, ook bij Inertia-bezoeken zonder herladen. Dat
 * vraagt om 'Geoptimaliseerde meting' met browsergeschiedenis in de GA4-property.
 */
type CasePageProps = { caseStudy?: { name: string; slug: string } };

let measurementId: string | null = null;
let isLoaded = false;
let isAllowed = false;
let currentPage: Page | null = null;

function track(name: string, parameters: Record<string, string> = {}): void {
    if (isAllowed) {
        window.gtag?.('event', name, parameters);
    }
}

function trackCaseView(page: Page): void {
    const { caseStudy } = page.props as CasePageProps;

    if (page.component === 'cases/Show' && caseStudy) {
        track('case_view', {
            case_name: caseStudy.name,
            case_slug: caseStudy.slug,
        });
    }
}

function loadScript(id: string): void {
    isLoaded = true;

    window.gtag?.('js', new Date());
    window.gtag?.('config', id);

    const script = document.createElement('script');
    script.async = true;
    script.src = `https://www.googletagmanager.com/gtag/js?id=${encodeURIComponent(id)}`;
    document.head.appendChild(script);
}

/** Verwijdert de meetcookies nadat de bezoeker de toestemming heeft ingetrokken. */
function deleteAnalyticsCookies(): void {
    const parts = window.location.hostname.split('.');
    const domains = parts.map((_, index) => parts.slice(index).join('.'));

    document.cookie
        .split('; ')
        .map((cookie) => cookie.split('=')[0])
        .filter((name) => name === '_ga' || name.startsWith('_ga_'))
        .forEach((name) => {
            document.cookie = `${name}=; Max-Age=0; Path=/`;
            domains.forEach((domain) => {
                document.cookie = `${name}=; Max-Age=0; Path=/; Domain=${domain}`;
            });
        });
}

function applyConsent(granted: boolean): void {
    if (!measurementId || granted === isAllowed) {
        return;
    }

    isAllowed = granted;
    (window as unknown as Record<string, unknown>)[
        `ga-disable-${measurementId}`
    ] = !granted;

    if (!granted) {
        deleteAnalyticsCookies();

        return;
    }

    if (!isLoaded) {
        loadScript(measurementId);
    }

    if (currentPage) {
        trackCaseView(currentPage);
    }
}

function onClick(event: MouseEvent): void {
    // Een sleepbeweging in een carrousel annuleert de klik en telt niet mee.
    if (event.defaultPrevented || !(event.target instanceof Element)) {
        return;
    }

    const href = event.target.closest('a[href]')?.getAttribute('href') ?? '';

    if (href.startsWith('mailto:')) {
        track('contact_click', { contact_method: 'email' });
    } else if (href.startsWith('tel:')) {
        track('contact_click', { contact_method: 'phone' });
    }
}

export function initializeAnalytics(): void {
    measurementId =
        document.querySelector<HTMLMetaElement>(
            'meta[name="google-analytics-id"]',
        )?.content ?? null;

    if (!measurementId) {
        return;
    }

    const { choices } = useCookieConsent();

    router.on('navigate', (event) => {
        currentPage = event.detail.page;

        // Even wachten tot Inertia de nieuwe paginatitel heeft gezet.
        const page = currentPage;
        setTimeout(() => {
            if (page === currentPage) {
                trackCaseView(page);
            }
        }, 100);
    });

    applyConsent(choices.value?.analytics ?? false);
    watch(choices, (value) => applyConsent(value?.analytics ?? false));
    document.addEventListener('click', onClick);
}
