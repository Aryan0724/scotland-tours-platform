@props([
    'heading' => 'Tail-Number Tracking & FBO Apron Transfers',
    'eyebrow' => 'Private Charter Handling',
    'subtitle' => 'Coordinating directly with ground handlers at Edinburgh Signature FBO, Glasgow Jet Centre and Aberdeen Dyce for seamless ramp-to-estate arrivals.',
    'items' => [],
])

@php
    if (empty($items)) {
        $items = [
            ['code' => 'EDI-FBO', 'title' => 'Signature Flight Support · Edinburgh', 'desc' => 'Direct liaison with ramp handlers for airside clearances, tail-number tracking and discreet luggage transfer.', 'url' => '/airports/edinburgh-airport'],
            ['code' => 'GLA-FBO', 'title' => 'Jet Centre · Glasgow Airport', 'desc' => 'Vehicles positioned airside ahead of wheels-down for West Coast transfers, Loch Lomond and Ayrshire golf.', 'url' => '/airports/glasgow-airport'],
            ['code' => 'ABZ-HELI', 'title' => 'Aberdeen Private & Heliport Terminals', 'desc' => 'Executive saloons and 4x4s serving Dyce corporate aviation, Royal Deeside estates and energy charters.', 'url' => route('site.book', ['from' => 'Aberdeen Airport'])],
        ];
    }
@endphp

<section class="band aviation-section">
    <div class="wrap">
        <div class="sovereign-section-head">
            @if ($eyebrow)
                <div class="sovereign-eyebrow">
                    <span class="sovereign-eyebrow-line"></span>
                    <span>{{ $eyebrow }}</span>
                </div>
            @endif
            @if ($heading)
                <h2 class="sovereign-title">{{ $heading }}</h2>
            @endif
            @if ($subtitle)
                <p class="sovereign-subtitle">{{ $subtitle }}</p>
            @endif
        </div>

        <div class="aviation-grid">
            @foreach ($items as $item)
                <div class="aviation-card">
                    <span class="aviation-code">{{ $item['code'] }}</span>
                    <h3 class="aviation-title">{{ $item['title'] }}</h3>
                    <p class="aviation-desc">{{ $item['desc'] }}</p>
                    <a href="{{ $item['url'] ?? '/airports' }}" class="aviation-link">
                        <span>View aviation gateway protocol</span>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M5 12h14M12 5l7 7-7 7" />
                        </svg>
                    </a>
                </div>
            @endforeach
        </div>
    </div>
</section>