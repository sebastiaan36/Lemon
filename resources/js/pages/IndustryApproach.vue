<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import SiteFooter from '@/components/SiteFooter.vue';
import SiteHeader from '@/components/SiteHeader.vue';

type ApproachItem = {
    title: string;
    subtitle: string | null;
    body: string | null;
    bullets: string[];
};

defineProps<{
    industryName: string;
    industryUrl: string;
    title: string;
    intro: string | null;
    items: ApproachItem[];
    ctaPrimaryText: string;
    ctaPrimaryHref: string;
}>();
</script>

<template>
    <Head :title="`${title} — ${industryName}`" />

    <SiteHeader />

    <main class="bg-black font-avenir text-white">
        <section
            class="px-6 pt-36 pb-20 lg:pt-[12vw] lg:pr-[5.4vw] lg:pb-[8vw] lg:pl-[8.2vw]"
        >
            <Link
                :href="industryUrl"
                class="inline-flex items-center gap-2 text-[16px] tracking-[-0.01em] text-white/70 transition-colors hover:text-[#ffc700]"
            >
                <svg
                    width="18"
                    height="18"
                    viewBox="0 0 18 18"
                    fill="none"
                    aria-hidden="true"
                >
                    <path
                        d="M15 9H3M3 9l5-5M3 9l5 5"
                        stroke="currentColor"
                        stroke-width="1.6"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    />
                </svg>
                {{ industryName }}
            </Link>

            <h1
                class="mt-6 text-[clamp(52px,6.1vw,100px)] leading-[0.95] font-black tracking-[-0.03em] text-[#ffc700] italic"
            >
                {{ title }}
            </h1>
            <p
                v-if="intro"
                class="mt-6 max-w-[814px] text-[clamp(24px,2.44vw,40px)] leading-[1.25] tracking-[-0.03em] lg:mt-8"
            >
                {{ intro }}
            </p>

            <ol class="mt-14 max-w-[936px] space-y-[29px] lg:mt-[80px]">
                <li
                    v-for="(item, i) in items"
                    :key="item.title"
                    class="rounded-[15px] border border-white/30 px-6 py-8 md:px-[60px] md:pt-[44px] md:pb-[48px]"
                >
                    <h2
                        class="text-[clamp(30px,2.93vw,48px)] leading-[1.1] font-black tracking-[-0.03em] italic"
                    >
                        {{ i + 1 }}. {{ item.title }}
                    </h2>
                    <p
                        v-if="item.subtitle"
                        class="mt-2 text-[clamp(20px,1.71vw,28px)] leading-[1.357] tracking-[-0.03em] text-[#ffc700]"
                    >
                        {{ item.subtitle }}
                    </p>
                    <p
                        v-if="item.body"
                        class="mt-1 text-[clamp(17px,1.34vw,22px)] leading-[1.455] tracking-[-0.03em] text-[#b8b8b8]"
                    >
                        {{ item.body }}
                    </p>
                    <ul
                        v-if="item.bullets.length"
                        class="list-disc pl-[33px] text-[clamp(17px,1.34vw,22px)] leading-[1.455] tracking-[-0.03em] text-[#b8b8b8]"
                    >
                        <li v-for="bullet in item.bullets" :key="bullet">
                            {{ bullet }}
                        </li>
                    </ul>
                </li>
            </ol>

            <div class="mt-14 flex flex-wrap gap-4 lg:mt-[80px]">
                <Link
                    :href="ctaPrimaryHref"
                    class="flex h-[62px] items-center rounded-[30px] bg-[#ffc700] px-9 text-[16px] tracking-[-0.03em] text-black transition-opacity hover:opacity-80"
                >
                    {{ ctaPrimaryText }}
                </Link>
                <Link
                    :href="industryUrl"
                    class="flex h-[62px] items-center rounded-[30px] border border-white/60 px-7 text-[16px] tracking-[-0.03em] transition-colors hover:border-[#ffc700] hover:text-[#ffc700]"
                >
                    Back to {{ industryName }}
                </Link>
            </div>
        </section>
    </main>

    <SiteFooter />
</template>
