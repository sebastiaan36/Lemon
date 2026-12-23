<script setup lang="ts">
import SiteFooter from '@/components/SiteFooter.vue';
import SiteHeader from '@/components/SiteHeader.vue';

defineProps<{
    title: string;
    content: string;
}>();
</script>

<template>
    <div class="min-h-screen overflow-x-clip bg-black text-white">
        <SiteHeader hide-top-gradient invert-logo cta-style="outline" />

        <main
            class="px-5 pt-[140px] pb-20 md:px-[8.2vw] md:pt-[200px] md:pb-[120px]"
        >
            <article class="mx-auto max-w-[860px]">
                <h1
                    class="font-avenir text-[clamp(34px,3.6vw,58px)] leading-[1.1] font-black tracking-[-0.03em] text-[#ffc700] italic"
                >
                    {{ title }}
                </h1>

                <div
                    class="legal-content mt-10 font-avenir text-[17px] leading-[1.55] tracking-[-0.01em] text-white/80 md:mt-[64px] md:text-[19px]"
                    v-html="content"
                />
            </article>
        </main>

        <SiteFooter id="contact" />
    </div>
</template>

<style scoped>
.legal-content :deep(p) {
    margin-bottom: 1em;
}

.legal-content :deep(h2),
.legal-content :deep(h3) {
    margin: 2em 0 0.6em;
    color: #fff;
    font-weight: 900;
    font-style: italic;
    letter-spacing: -0.03em;
    line-height: 1.2;
}

.legal-content :deep(h2) {
    font-size: clamp(22px, 1.8vw, 28px);
}

.legal-content :deep(h3) {
    font-size: clamp(19px, 1.4vw, 22px);
}

.legal-content :deep(:is(h2, h3):first-child) {
    margin-top: 0;
}

.legal-content :deep(strong),
.legal-content :deep(b) {
    color: #fff;
    font-weight: 800;
}

.legal-content :deep(a) {
    color: #ffc700;
    text-decoration: underline;
    text-underline-offset: 0.2em;
}

.legal-content :deep(ul),
.legal-content :deep(ol) {
    margin: 0 0 1em 1.2em;
}

.legal-content :deep(ul) {
    list-style: disc;
}

.legal-content :deep(ol) {
    list-style: decimal;
}

.legal-content :deep(li) {
    padding-left: 0.3em;
}

.legal-content :deep(li p) {
    margin-bottom: 0.4em;
}

/* Tabellen scrollen op mobiel horizontaal in plaats van de pagina te verbreden. */
.legal-content :deep(.tableWrapper),
.legal-content :deep(table) {
    display: block;
    max-width: 100%;
    overflow-x: auto;
}

.legal-content :deep(table) {
    margin: 0.5em 0 1.6em;
    border-collapse: collapse;
    font-size: 0.85em;
    line-height: 1.45;
}

.legal-content :deep(th),
.legal-content :deep(td) {
    min-width: 140px;
    border-bottom: 1px solid rgb(255 255 255 / 0.2);
    padding: 12px 16px 12px 0;
    text-align: left;
    vertical-align: top;
}

.legal-content :deep(th) {
    color: #ffc700;
    font-weight: 800;
}

.legal-content :deep(:is(th, td) p) {
    margin: 0;
}
</style>
