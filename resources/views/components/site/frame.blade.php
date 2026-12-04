@props(['image' => null, 'scene' => 'hero', 'caption' => null, 'tag' => null, 'alt' => '', 'eager' => false])
@php
    $src = \App\Support\Site\SiteData::imageUrl($image);
    if (! $src) {
        $src = match ($scene) {
            'loch', 'glen' => asset('images/editorial/glencoe-tour.png'),
            'estate' => asset('images/editorial/baronial-wedding.png'),
            'city', 'car1' => asset('images/editorial/heritage-hq.png'),
            'car2' => asset('images/editorial/chauffeur-pickup.png'),
            default => asset('images/editorial/highlands-autumn.png'),
        };
    }
@endphp
<div {{ $attributes->merge(['class' => 'frame']) }}>
    <img src="{{ $src }}" alt="{{ $alt }}" @if ($eager) fetchpriority="high" @else loading="lazy" @endif decoding="async">
    @if ($tag)<span class="tag">{{ $tag }}</span>@endif
    @if ($caption)<span class="credit">{{ $caption }}</span>@endif
</div>
