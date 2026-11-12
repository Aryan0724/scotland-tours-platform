@props(['page'])
@php
    $hasHero = collect($page->blocks ?? [])->contains(fn ($b) => ($b['type'] ?? '') === 'hero');
@endphp
<x-site.shell :page="$page">
    @if (! $hasHero)
        <x-site.page-hero :page="$page" scene="hero" />
    @endif
    @if ($page->route_id)
        <section class="band" style="padding-top:40px;padding-bottom:0"><div class="wrap">
            <div class="btnrow"><x-site.button size="lg" label="Book this route" :url="route('site.book', ['route' => $page->route_id])" />
            @if ($from = \App\Support\Site\SiteData::fromPrice($page->route_id))<span class="muted">Fixed fares from <b>{{ $from }}</b> per car</span>@endif</div>
        </div></section>
    @endif
    <x-filament-fabricator::page-blocks :blocks="$page->blocks ?? []" />
</x-site.shell>
