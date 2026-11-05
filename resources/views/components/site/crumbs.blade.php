@props(['page' => null, 'items' => null, 'light' => false])
@php
    $items ??= $page ? collect($page->trail())->map(fn ($p) => [$p->title, $p->getUrl()])->all() : [];
    $isHome = fn (?string $href): bool => $href !== null && in_array(rtrim((string) parse_url((string) $href, PHP_URL_PATH), '/'), [''], true);
    if ($items && ! $isHome($items[0][1] ?? null)) { array_unshift($items, ['Home', url('/')]); }
@endphp
@if (count($items) > 1)
<nav class="crumbs @if ($light) light @endif" aria-label="Breadcrumb">
    @foreach ($items as [$label, $href])
        @if ($loop->last)<span aria-current="page">{{ $label }}</span>@else<a href="{{ $href }}">{{ $label }}</a><span aria-hidden="true">/</span>@endif
    @endforeach
</nav>
@endif
