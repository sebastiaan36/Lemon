@props([
    'item' => null,
    'src' => null,
    'controls' => null,
    'lazy' => null,
    'player' => false,
    'iconClasses' => '',
    'constrained' => false,
])

@php
    if ($item && is_array($item)) {
        $item = (object) $item;
    }

    if (!$src) {
      $src = $item->url;
    }
@endphp

@if (curator()->isPreviewable($item->ext))
    <img
        src="{{ $src }}"
        alt="{{ $item->alt ?? '' }}"
        loading="{{ $lazy ? 'lazy' : 'eager' }}"
        {{
            $attributes
                ->merge(['width' => $item->width, 'height' => $item->height])
                ->except(['src', 'alt', 'lazy', 'item'])
                ->class([
                    'object-cover' => ! $constrained,
                    'object-contain' => $constrained,
                ])
        }}
    />
@elseif (curator()->isVideo($item->ext))
    @php($posterUrl = \App\Support\VideoPoster::thumbnailUrl($item))
    <video
        src="{{ $item->url }}"
        @if ($player && $controls)
            controls
        @endif
        @if ($posterUrl)
            {{-- Generated still: shows instantly without downloading the video itself. --}}
            poster="{{ $posterUrl }}"
            preload="{{ $player ? 'metadata' : 'none' }}"
        @else
            preload="metadata"
            onloadedmetadata="this.currentTime=0.001"
        @endif
        muted
        playsinline
        {{
            $attributes
                ->except(['src', 'controls', 'lazy', 'item'])
                ->class(['object-cover w-full h-full' => ! $player])
        }}
    ></video>
@else
    <div
        @class([
            'curator-document-image grid place-items-center w-full h-full text-xs uppercase relative bg-gray-100 dark:bg-gray-900',
            $attributes->get('class')
        ])
        {{ $attributes->except(['src', 'alt', 'lazy', 'item', 'class']) }}
    >
        @if (curator()->isAudio($item->ext))
            @svg('heroicon-o-speaker-wave', ['class' => 'opacity-20 ' . $iconClasses])
            <span class="block absolute">{{ $item->ext }}</span>
        @else
            @svg('heroicon-o-document', ['class' => 'opacity-20 ' . $iconClasses])
            <span class="block absolute">{{ $item->ext }}</span>
        @endif
        <span class="sr-only">{{ $item->pretty_name }}</span>
    </div>
@endif