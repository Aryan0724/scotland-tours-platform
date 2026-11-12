@props(['heading' => 'Most Requested Scottish Routes', 'intro' => 'Guaranteed locked pricing between Scotland\'s airports, city capitals, and championship estates.', 'eyebrow' => 'Fixed Fare Matrix', 'items' => [], 'note' => null])
@php
    use App\Support\Site\SiteData;
    $rows = collect(SiteData::fareRows(array_values(array_filter(array_map(fn ($i) => (int) ($i['route_id'] ?? 0), $items)))))->keyBy(fn ($r) => $r['route']->id);
@endphp
<section class="band routes-section" id="journeys" aria-label="Popular routes">
    <div class="wrap">
        <div class="section-header-center">
            @if ($eyebrow)<span class="section-eyebrow">{{ $eyebrow }}</span>@endif
            @if ($heading)<h2 class="section-headline">{{ $heading }}</h2>@endif
            @if ($intro)<p class="section-subtitle">{{ $intro }}</p>@endif
        </div>

        <div class="routes-matrix-grid">
            @foreach ($items as $item)
                @php $row = $rows[(int) ($item['route_id'] ?? 0)] ?? null; @endphp
                @continue(! $row)
                @php
                    [$from, $to] = [$row['route']->pickupLabel(), $row['route']->dropoffLabel()];
                    $price = SiteData::fromPrice($row['route']->id);
                @endphp
                <div class="route-matrix-card">
                    <div class="route-card-meta">
                        @if ($row['route']->miles)
                            <span class="route-miles">{{ round($row['route']->miles) }} mi</span>
                        @endif
                        @if ($row['minutes'])
                            <span class="route-dur">{{ $row['minutes'] }} mins</span>
                        @endif
                    </div>
                    <h3 class="route-card-title">
                        @if ($row['page_url'])
                            <a href="{{ $row['page_url'] }}">{{ $from }} <span class="route-to-sep">to</span> {{ $to }}</a>
                        @else
                            {{ $from }} <span class="route-to-sep">to</span> {{ $to }}
                        @endif
                    </h3>
                    @if (filled($item['text'] ?? null))
                        <p class="route-card-desc">{{ $item['text'] }}</p>
                    @endif
                    <div class="route-card-foot">
                        <div class="route-price-box">
                            <span class="route-price-lbl">Fixed Saloon from</span>
                            @if ($price)<b class="route-price-val">{{ $price }}</b>@endif
                        </div>
                        <a class="btn ghost sm route-btn" href="{{ route('site.book', ['route' => $row['route']->id]) }}">
                            <span class="label">Book</span>
                            <svg class="arrow" aria-hidden="true"><use href="#i-arrow"/></svg>
                        </a>
                    </div>
                </div>
            @endforeach
        </div>

        @if ($note)<p class="journeys-note">{{ $note }}</p>@endif

        <div class="routes-action-row">
            <a href="{{ url('/airports') }}" class="btn ghost">
                <span>Explore Airport Transfers</span>
                <svg class="arrow" aria-hidden="true"><use href="#i-arrow"/></svg>
            </a>
            <a href="{{ route('site.book') }}" class="btn btn-sovereign">
                <span>Calculate Custom Route</span>
            </a>
        </div>
    </div>
</section>
