@props([
    'heading' => 'Tail-Number Telemetry & FBO Apron Transfers',
    'eyebrow' => 'Private Aviation Protocol',
    'subtitle' => 'Seamlessly connecting private jet charters at Edinburgh, Glasgow, and Aberdeen directly to castle estates and boardrooms.',
    'items' => [],
])

@php
    if (empty($items)) {
        $items = [
            ['code' => 'EDI-FBO', 'title' => 'Signature Flight Support · Edinburgh', 'desc' => 'Direct liaison with ramp ground handlers, apron airside clearances, and discreet VIP luggage custody.', 'url' => '/airports/edinburgh-airport'],
            ['code' => 'GLA-FBO', 'title' => 'Jet Centre · Glasgow International', 'desc' => 'Executive airside apron positioning thirty minutes prior to wheels-down regardless of weather divert.', 'url' => '/airports/glasgow-airport'],
            ['code' => 'ABZ-HELI', 'title' => 'Aberdeen Private & Offshore Terminals', 'desc' => 'Priority executive saloons & Range Rovers serving Dyce North Sea corporate and energy charters.', 'url' => '/airports'],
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