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
 * `crop` (fractions of the image, measured on the server) cuts away the
 * transparent margins many logo files have, so only the visible logo counts.
 * It applies to `area` and `height` sizing; `ratio` is then the ratio of the
 * visible part.
 *
 * Sizes scale with the CSS variable `--logo-scale` (default 1), so a parent
 * can shrink a logo wall on small screens.
 */
import { computed, onMounted, ref } from 'vue';
import type { CSSProperties } from 'vue';
import CmsImage from '@/components/CmsImage.vue';

export type LogoColor = 'yellow' | 'white' | 'black' | 'original';

export type LogoCrop = { x: number; y: number; w: number; h: number };

const props = defineProps<{
    src: string;
    /** Brand name for screen readers; leave empty for a decorative logo. */
    label?: string | null;
    color?: LogoColor | null;
    /** Width ÷ height from the server; measured in the browser when missing. */
    ratio?: number | null;
    crop?: LogoCrop | null;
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

const hasServerRatio = computed(() => !!props.ratio && props.ratio > 0);

const effectiveRatio = computed(
    () =>
        (hasServerRatio.value ? props.ratio : null) ??
        measuredRatio.value ??
        FALLBACK_RATIO,
);

onMounted(() => {
    const sized = props.area !== undefined || props.height !== undefined;

    if (!sized || hasServerRatio.value) {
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

/** Size of the visible logo in px (before `--logo-scale`), or null when the parent sizes it. */
const box = computed<{ width: number; height: number } | null>(() => {
    const ratio = effectiveRatio.value;

    if (props.height !== undefined) {
        return { width: props.height * ratio, height: props.height };
    }

    if (props.area === undefined) {
        return null;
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

    return { width, height };
});

function scaled(px: number): string {
    return `calc(${px.toFixed(2)}px * var(--logo-scale, 1))`;
}

/** Crop only with a known ratio of the visible part, else the margins would be guessed. */
const activeCrop = computed<LogoCrop | null>(() =>
    box.value &&
    hasServerRatio.value &&
    props.crop &&
    props.crop.w > 0 &&
    props.crop.h > 0
        ? props.crop
        : null,
);

const sizeStyle = computed<CSSProperties>(() =>
    box.value
        ? { width: scaled(box.value.width), height: scaled(box.value.height) }
        : {},
);

/** The whole image, scaled so its visible part fills the box, and shifted onto it. */
const fullImage = computed(() => {
    if (!box.value || !activeCrop.value) {
        return null;
    }

    const width = box.value.width / activeCrop.value.w;
    const height = box.value.height / activeCrop.value.h;

    return {
        width: scaled(width),
        height: scaled(height),
        left: scaled(-activeCrop.value.x * width),
        top: scaled(-activeCrop.value.y * height),
    };
});

const maskColor = computed(() =>
    props.color && props.color !== 'original' ? MASK_COLORS[props.color] : null,
);

const maskStyle = computed<CSSProperties>(() => {
    const image = fullImage.value;
    const mask = `url("${props.src}")`;
    const size = image ? `${image.width} ${image.height}` : 'contain';
    const position = image ? `${image.left} ${image.top}` : 'center';

    return {
        ...sizeStyle.value,
        backgroundColor: maskColor.value ?? undefined,
        maskImage: mask,
        WebkitMaskImage: mask,
        maskRepeat: 'no-repeat',
        WebkitMaskRepeat: 'no-repeat',
        maskSize: size,
        WebkitMaskSize: size,
        maskPosition: position,
        WebkitMaskPosition: position,
    };
});

const croppedImageStyle = computed<CSSProperties>(() => ({
    position: 'absolute',
    maxWidth: 'none',
    ...fullImage.value,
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
    <span
        v-else-if="fullImage"
        class="relative block shrink-0 overflow-hidden"
        :style="sizeStyle"
    >
        <CmsImage
            :src="src"
            :alt="label || ''"
            :sizes="sizes ?? '200px'"
            :style="croppedImageStyle"
        />
    </span>
    <CmsImage
        v-else
        :src="src"
        :alt="label || ''"
        :sizes="sizes ?? '200px'"
        class="block shrink-0 object-contain"
        :style="sizeStyle"
    />
</template>
