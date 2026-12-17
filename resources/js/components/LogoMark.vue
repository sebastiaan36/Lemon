<script setup lang="ts">
/**
 * One client logo in the colour chosen for its block in the CMS.
 *
 * - `yellow` / `white` / `black` recolour the logo with a CSS mask, whatever
 *   colour the uploaded file has (the file needs a transparent background).
 * - `original` shows the file as it is.
 *
 * Sizing:
 * - `area`: every logo gets the same surface (area² px), so wide and square
 *   logos look equally heavy, capped at `maxWidth` × `maxHeight`.
 * - `height`: fixed height, width follows the logo's proportions.
 * - neither: the parent sizes the element through its class.
 *
 * Sizes scale with the CSS variable `--logo-scale` (default 1), so a parent
 * can shrink a logo wall on small screens.
 */
import { computed, onMounted, ref } from 'vue';
import type { CSSProperties } from 'vue';
import CmsImage from '@/components/CmsImage.vue';

export type LogoColor = 'yellow' | 'white' | 'black' | 'original';

const props = defineProps<{
    src: string;
    /** Brand name for screen readers; leave empty for a decorative logo. */
    label?: string | null;
    color?: LogoColor | null;
    /** Width ÷ height from the server; measured in the browser when missing. */
    ratio?: number | null;
    area?: number;
    maxWidth?: number;
    maxHeight?: number;
    height?: number;
    /** `sizes` for the original-colour image. */
    sizes?: string;
}>();

const MASK_COLORS: Record<Exclude<LogoColor, 'original'>, string> = {
    yellow: '#ffc700',
    white: '#ffffff',
    black: '#000000',
};

/** Typical logo proportions, used until the real ratio is known. */
const FALLBACK_RATIO = 2.5;

const measuredRatio = ref<number | null>(null);

const needsRatio = computed(
    () => props.area !== undefined || props.height !== undefined,
);

const effectiveRatio = computed(
    () =>
        (props.ratio && props.ratio > 0 ? props.ratio : null) ??
        measuredRatio.value ??
        FALLBACK_RATIO,
);

onMounted(() => {
    if (!needsRatio.value || (props.ratio && props.ratio > 0)) {
        return;
    }

    const image = new Image();
    image.onload = () => {
        if (image.naturalWidth > 0 && image.naturalHeight > 0) {
            measuredRatio.value = image.naturalWidth / image.naturalHeight;
        }
    };
    image.src = props.src;
});

function scaled(px: number): string {
    return `calc(${px.toFixed(1)}px * var(--logo-scale, 1))`;
}

const sizeStyle = computed<CSSProperties>(() => {
    const ratio = effectiveRatio.value;

    if (props.height !== undefined) {
        return {
            height: scaled(props.height),
            width: scaled(props.height * ratio),
        };
    }

    if (props.area === undefined) {
        return {};
    }

    let width = props.area * Math.sqrt(ratio);
    let height = props.area / Math.sqrt(ratio);

    if (props.maxWidth && width > props.maxWidth) {
        height *= props.maxWidth / width;
        width = props.maxWidth;
    }

    if (props.maxHeight && height > props.maxHeight) {
        width *= props.maxHeight / height;
        height = props.maxHeight;
    }

    return { width: scaled(width), height: scaled(height) };
});

const maskColor = computed(() =>
    props.color && props.color !== 'original' ? MASK_COLORS[props.color] : null,
);

const maskStyle = computed<CSSProperties>(() => ({
    ...sizeStyle.value,
    backgroundColor: maskColor.value ?? undefined,
    maskImage: `url("${props.src}")`,
    WebkitMaskImage: `url("${props.src}")`,
    maskRepeat: 'no-repeat',
    WebkitMaskRepeat: 'no-repeat',
    maskPosition: 'center',
    WebkitMaskPosition: 'center',
    maskSize: 'contain',
    WebkitMaskSize: 'contain',
}));
</script>

<template>
    <span
        v-if="maskColor"
        class="block shrink-0"
        :style="maskStyle"
        :role="label ? 'img' : undefined"
        :aria-label="label || undefined"
        :aria-hidden="label ? undefined : 'true'"
    />
    <CmsImage
        v-else
        :src="src"
        :alt="label || ''"
        :sizes="sizes ?? '200px'"
        class="block shrink-0 object-contain"
        :style="sizeStyle"
    />
</template>
