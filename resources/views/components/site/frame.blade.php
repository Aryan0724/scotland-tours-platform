@props(['image' => null, 'scene' => 'hero', 'caption' => null, 'tag' => null, 'alt' => '', 'eager' => false])
@php
    $src = \App\Support\Site\SiteData::imageUrl($image);
    if (! $src) {
        $src = match ($scene) {
            'loch', 'glen' => asset('images/landing/editorial-eilean-donan.jpg'),
            'estate' => asset('images/landing/occasion-wedding.jpg'),
            'city' => asset('images/landing/editorial-charlotte-sq.jpg'),
            'car1' => asset('images/landing/fleet-sclass.jpg'),
            'car2' => asset('images/landing/fleet-vclass.jpg'),
            'drivers' => asset('images/landing/editorial-charlotte-sq.jpg'),
            default => asset('images/landing/hero-glencoe.jpg'),
        };
    }
@endphp
<div {{ $attributes->merge(['class' => 'frame']) }}>
    <img src="{{ $src }}" alt="{{ $alt }}" @if ($eager) fetchpriority="high" @else loading="lazy" @endif decoding="async">
    @if ($tag)<span class="tag">{{ $tag }}</span>@endif
    @if ($caption)<span class="credit">{{ $caption }}</span>@endif
</div>
