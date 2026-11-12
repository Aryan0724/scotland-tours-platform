@props(['page'])
@php
    $hasHero = collect($page->blocks ?? [])->contains(fn ($b) => ($b['type'] ?? '') === 'hero');
@endphp
<x-site.shell :page="$page">
    @if (! $hasHero)
        <x-site.page-hero :page="$page" scene="hero" />
    @endif
    @php $loc = $page->location; @endphp
    @if ($loc)
        <section class="band" style="padding-top:40px;padding-bottom:0"><div class="wrap"><div class="facts-row"><dl>
            @if ($loc->free_waiting_minutes)<div><dt>Free waiting</dt><dd>{{ $loc->free_waiting_minutes }} minutes</dd></div>@endif
            @if ($loc->code)<div><dt>Airport code</dt><dd>{{ $loc->code }}</dd></div>@endif
            @php $fromIds = \App\Support\Site\SiteData::routeIdsForLocation($loc->id); $cheapest = collect($fromIds)->map(fn ($id) => \App\Domain\Catalog\Models\RouteFare::query()->where("route_id", $id)->min("one_way_pence"))->filter()->min(); @endphp
            @if ($cheapest)<div><dt>Fares from</dt><dd>{{ \App\Domain\Pricing\Engine\Money::pence((int) $cheapest)->format() }} fixed</dd></div>@endif
            <div><dt>Flight tracking</dt><dd>Included</dd></div>
        </dl></div>
        @if ($loc->meeting_point)<div class="notice" style="margin-top:20px"><svg aria-hidden="true"><use href="#i-greet"/></svg><span><b>Where we meet you.</b> {{ $loc->meeting_point }}</span></div>@endif
        </div></section>
    @endif
    <x-filament-fabricator::page-blocks :blocks="$page->blocks ?? []" />
</x-site.shell>
