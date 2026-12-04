@props([
    'controls' => true,
    'src' => null,
    'lazy' => true,
])

@php($posterUrl = \App\Support\VideoPoster::thumbnailUrl($item ?? null))
<video
    src="{{ $item->url }}"
    @if ($controls)
        controls
    @endif
    @if ($posterUrl)
        poster="{{ $posterUrl }}"
        preload="metadata"
    @else
        preload="metadata"
        onloadedmetadata="this.currentTime=0.001"
    @endif
    muted
    playsinline
    {{ $attributes->merge() }}
></video>