<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import SiteFooter from '@/components/SiteFooter.vue';
import SiteHeader from '@/components/SiteHeader.vue';
import { home } from '@/routes';
</script>

<template>
    <Head title="Page not found" />

    <div class="overflow-x-clip bg-black">
        <SiteHeader hide-top-gradient no-top-gradient />

        <main
            class="flex min-h-[calc(100svh+2px)] flex-col items-center justify-center px-6 pt-[120px] pb-[80px] text-center font-avenir"
        >
            <p
                class="text-[clamp(150px,30vw,420px)] leading-[0.8] font-black tracking-[-0.05em] text-[#ffc700] italic"
                aria-hidden="true"
            >
                404
            </p>
            <h1
                class="mt-10 text-[clamp(32px,4.4vw,64px)] leading-none font-black tracking-[-0.03em] text-white italic md:mt-14"
            >
                This tea has gone cold
            </h1>
            <p
                class="mt-5 max-w-[440px] text-[18px] leading-[1.45] tracking-[-0.01em] text-white/80 md:text-[22px]"
            >
                The page you’re looking for doesn’t exist or has moved.
            </p>
            <Link
                :href="home()"
                class="mt-10 inline-flex h-[50px] items-center justify-center rounded-[30px] bg-[#ffc700] px-7 text-[16px] tracking-[-0.03em] text-black transition-opacity hover:opacity-80"
            >
                Back to home
            </Link>
        </main>

        <SiteFooter id="contact" />
    </div>
</template>
