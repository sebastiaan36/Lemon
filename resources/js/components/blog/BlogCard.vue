<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import CmsImage from '@/components/CmsImage.vue';

export type BlogCardItem = {
    title: string;
    slug: string;
    /** Externe bron of eigen blogpagina. */
    url: string;
    external: boolean;
    /** "Article" of "Podcast". */
    type: string;
    source: string | null;
    headerPhoto: string | null;
    publishedAt: string | null;
};

defineProps<{
    blog: BlogCardItem;
}>();
</script>

<template>
    <!--
        Figma: staande kaart (452×550 in het overzicht, 537×653 bij "More articles").
        Beide varianten hebben dezelfde verhoudingen, dus tekst en padding schalen
        met de kaartbreedte via container query units (cqw).
    -->
    <!-- Externe insights (artikel of podcast) openen de bron in een nieuw tabblad. -->
    <component
        :is="blog.external ? 'a' : Link"
        :href="blog.url"
        :target="blog.external ? '_blank' : undefined"
        :rel="blog.external ? 'noopener noreferrer' : undefined"
        class="group [container-type:inline-size] relative block aspect-[452/550] overflow-hidden rounded-[16px] bg-neutral-900"
    >
        <CmsImage
            sizes="(min-width: 768px) 452px, 90vw"
            v-if="blog.headerPhoto"
            :src="blog.headerPhoto"
            :alt="blog.title"
            draggable="false"
            class="absolute inset-0 size-full object-cover transition-transform duration-700 group-hover:scale-[1.03]"
        />
        <div v-else class="absolute inset-0 bg-[#ffc700]/80" />

        <div
            class="pointer-events-none absolute inset-0"
            style="
                background-image: linear-gradient(
                    186deg,
                    rgba(0, 0, 0, 0) 39%,
                    rgba(0, 0, 0, 0.7) 69%
                );
            "
        />

        <!-- Type (en bron) linksboven; bij een podcast een koptelefoon-icoon -->
        <div
            class="absolute top-[6cqw] left-[6cqw] flex items-center gap-2 rounded-full bg-black/55 px-[max(12px,3.4cqw)] py-[max(5px,1.4cqw)] font-avenir text-[max(12px,3cqw)] tracking-[-0.01em] text-white backdrop-blur-[6px]"
        >
            <svg
                v-if="blog.type === 'Podcast'"
                width="14"
                height="14"
                viewBox="0 0 24 24"
                fill="none"
                class="shrink-0 text-[#ffc700]"
                aria-hidden="true"
            >
                <path
                    d="M3 18v-6a9 9 0 0 1 18 0v6M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                />
            </svg>
            <span>
                {{ blog.type
                }}<template v-if="blog.source"> · {{ blog.source }}</template>
            </span>
        </div>

        <!-- Externe link: pijl rechtsboven -->
        <span
            v-if="blog.external"
            class="absolute top-[6cqw] right-[6cqw] flex size-[max(36px,9cqw)] items-center justify-center rounded-full bg-[#ffc700] text-black transition-transform duration-300 group-hover:translate-x-0.5 group-hover:-translate-y-0.5"
            aria-hidden="true"
        >
            <svg width="16" height="16" viewBox="0 0 16 16" fill="none">
                <path
                    d="M4.5 11.5l7-7M5.5 4.5h6v6"
                    stroke="currentColor"
                    stroke-width="1.6"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                />
            </svg>
        </span>
        <span v-if="blog.external" class="sr-only">(opens in a new tab)</span>

        <div class="absolute inset-x-0 bottom-0 px-[11.5cqw] pb-[8cqw]">
            <p
                class="max-w-[77cqw] font-avenir text-[max(20px,6.33cqw)] leading-[1.29] font-black tracking-[-0.03em] text-white italic"
            >
                {{ blog.title }}
            </p>
            <p
                v-if="blog.publishedAt"
                class="mt-[3.2cqw] font-avenir text-[max(14px,3.54cqw)] tracking-[-0.03em] text-[#ffc700]"
            >
                {{ blog.publishedAt }}
            </p>
        </div>
    </component>
</template>
