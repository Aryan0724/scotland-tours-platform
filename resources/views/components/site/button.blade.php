@props(['label' => null, 'url' => null, 'variant' => '', 'size' => ''])
@if (filled($label))
    <a {{ $attributes->merge(['class' => trim("btn {$variant} {$size}")]) }} href="{{ filled($url) ? $url : route('site.book') }}"><span class="label">{{ $label }}</span><svg class="arrow" aria-hidden="true"><use href="#i-arrow"/></svg></a>
@endif
