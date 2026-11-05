@props(['heading' => null, 'intro' => null, 'items' => [], 'note' => null])
@php
    use App\Support\Site\SiteData;
    $rows = collect(SiteData::fareRows(array_values(array_filter(array_map(fn ($i) => (int) ($i['route_id'] ?? 0), $items)))))->keyBy(fn ($r) => $r['route']->id);
@endphp
<section class="band" id="journeys">
    <div class="wrap">
        @if ($heading || $intro)<div class="head">@if ($heading)<h2>{{ $heading }}</h2>@endif @if ($intro)<p>{{ $intro }}</p>@endif</div>@endif
        <div class="journeys">
            @foreach ($items as $item)
                @php $row = $rows[(int) ($item['route_id'] ?? 0)] ?? null; @endphp
                @continue(! $row)
                @php [$from, $to] = [$row['route']->pickupLabel(), $row['route']->dropoffLabel()]; $price = SiteData::fromPrice($row['route']->id); @endphp
                <div class="j">
                    @if ($row['page_url'])<a class="route" href="{{ $row['page_url'] }}">{{ $from }} <i>to</i> {{ $to }}</a>@else<span class="route">{{ $from }} <i>to</i> {{ $to }}</span>@endif
                    <span class="meta">{{ $item['text'] ?? '' }}@if ($row['minutes']) About {{ $row['minutes'] }} minutes.@endif</span>
                    <span class="side">
                        @if ($price)<span class="price"><b>{{ $price }}</b><small>from</small></span>@endif
                        <a class="btn ghost sm" href="{{ route('site.book', ['route' => $row['route']->id]) }}"><span class="label">Book route</span><svg class="arrow" aria-hidden="true"><use href="#i-arrow"/></svg></a>
                    </span>
                </div>
            @endforeach
        </div>
        @if ($note)<p class="journeys-note">{{ $note }}</p>@endif
    </div>
</section>
