@props(['page'])
@php
    $hasHero = collect($page->blocks ?? [])->contains(fn ($b) => ($b['type'] ?? '') === 'hero');
@endphp
<x-site.shell :page="$page">
    @if (! $hasHero)
        <x-site.page-hero :page="$page" scene="estate" />
    @endif

    <x-filament-fabricator::page-blocks :blocks="$page->blocks ?? []" />
</x-site.shell>

