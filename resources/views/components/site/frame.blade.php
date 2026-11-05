@props(['image' => null, 'scene' => 'hero', 'caption' => null, 'tag' => null, 'alt' => '', 'eager' => false])
@php $src = \App\Support\Site\SiteData::imageUrl($image); @endphp
<div {{ $attributes->merge(['class' => 'frame']) }}>
    @if ($src)
        <img src="{{ $src }}" alt="{{ $alt }}" @if (! $eager) loading="lazy" @endif decoding="async">
    @else
        <canvas data-scene="{{ $scene ?: 'hero' }}" aria-hidden="true"></canvas>
    @endif
    @if ($tag)<span class="tag">{{ $tag }}</span>@endif
    @if ($caption)<span class="credit">{{ $caption }}</span>@endif
</div>
