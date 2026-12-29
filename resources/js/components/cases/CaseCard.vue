<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import CmsImage from '@/components/CmsImage.vue';
import HlsVideo from '@/components/HlsVideo.vue';

export type CaseCardItem = {
    name: string;
    slug: string;
    photo: string | null;
    video: string | null;
    autoplayVideo: boolean;
    touchpoints: string[];
};

const props = defineProps<{
    caseItem: CaseCardItem;
    rotation: string;
    widthClass: string;
    /** Verhouding van de kaart; Figma gebruikt bredere kaarten dan 4:3. */
    aspectClass?: string;
    /** Toont de services van de case als witte pills rechtsonder (zoals op CXbyEX). */
    showTags?: boolean;
}>();

const videoRef = ref<InstanceType<typeof HlsVideo> | null>(null);

function onMouseEnter(): void {
    if (props.caseItem.autoplayVideo) {
        return;
    }

    void videoRef.value?.videoEl?.play().catch(() => undefined);
}

function onMouseLeave(): void {
    const video = videoRef.value?.videoEl;

    if (props.caseItem.autoplayVideo || !video) {
        return;
    }

    video.pause();
    video.currentTime = 0;
}
</script>

<template>
    <div :class="widthClass" :style="{ transform: `rotate(${rotation})` }">
        <Link
            :href="`/cases/${caseItem.slug}`"
            class="group relative block overflow-hidden rounded-[16px]"
            @mouseenter="onMouseEnter"
            @mouseleave="onMouseLeave"
        >
            <div
                class="relative bg-neutral-900"
                :class="aspectClass ?? 'aspect-[4/3]'"
            >
                <CmsImage
                    sizes="(min-width: 1024px) 50vw, 100vw"
                    v-if="caseItem.photo && !caseItem.autoplayVideo"
                    :src="caseItem.photo"
                    :alt="caseItem.name"
                    class="absolute inset-0 h-full w-full object-cover transition-transform duration-700 group-hover:scale-[1.03]"
                />
                <HlsVideo
                    v-if="caseItem.video"
                    ref="videoRef"
                    :src="caseItem.video"
                    :autoplay="caseItem.autoplayVideo"
                    muted
                    loop
                    playsinline
                    :preload="caseItem.autoplayVideo ? 'auto' : 'none'"
                    class="absolute inset-0 h-full w-full object-cover transition-transform duration-700 group-hover:scale-[1.03]"
                    :class="
                        caseItem.autoplayVideo
                            ? ''
                            : 'opacity-0 transition-opacity duration-300 group-hover:opacity-100'
                    "
                />
            </div>
            <div
                class="pointer-events-none absolute inset-0 bg-gradient-to-b from-black/35 via-transparent to-transparent"
            />
            <p
                class="absolute top-[20px] left-[20px] font-avenir text-[26px] leading-[28px] tracking-[-0.8px] text-[#ffc700]"
                style="font-weight: 900; font-style: oblique"
            >
                {{ caseItem.name }}
            </p>
            <div
                v-if="showTags && caseItem.touchpoints?.length"
                class="pointer-events-none absolute inset-x-0 bottom-0 flex justify-end bg-gradient-to-t from-black/45 to-transparent px-4 pt-16 pb-4 md:px-6 md:pb-6"
            >
                <ul
                    class="flex max-w-[85%] flex-wrap justify-end gap-1.5 md:gap-2"
                >
                    <li
                        v-for="tag in caseItem.touchpoints"
                        :key="tag"
                        class="flex h-[28px] items-center rounded-full border border-white px-3 font-avenir text-[12px] tracking-[-0.12px] whitespace-nowrap text-white md:h-[36px] md:px-4 md:text-[14px] md:tracking-[-0.14px]"
                    >
                        {{ tag }}
                    </li>
                </ul>
            </div>
        </Link>
    </div>
</template>
