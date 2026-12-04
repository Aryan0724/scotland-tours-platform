@props([
    'heading' => 'Every Scottish Journey Arranged',
    'eyebrow' => 'Service Disciplines',
    'subtitle' => 'Book instant airport and city transfers online, or request bespoke concierge orchestration for weddings, tours, and roadshows.',
    'items' => [],
])

@php
    if (empty($items)) {
        $items = [
            [
                'title' => 'Airport & FBO Transfers',
                'badge' => 'Most Popular',
                'image' => 'images/editorial/edinburgh-fbo.png',
                'description' => 'Commercial & private jet apron meet & greet across EDI, GLA, ABZ & INV with live radar tracking.',
                'url' => '/airports',
            ],
            [
                'title' => 'Point-to-Point Transfers',
                'badge' => 'Intercity',
                'image' => 'images/editorial/chauffeur-pickup.png',
                'description' => 'Direct executive transfers connecting Edinburgh, Glasgow, St Andrews, Perthshire, and Loch Lomond.',
                'url' => '/services/point-to-point',
            ],
            [
                'title' => 'Hourly Chauffeur Hire',
                'badge' => 'By the Hour',
                'image' => 'images/editorial/heritage-hq.png',
                'description' => 'Directed vehicle and uniformed chauffeur on standby for multi-stop meetings, shopping, or dinners.',
                'url' => '/services/chauffeur-hire',
            ],
            [
                'title' => 'Corporate Roadshows',
                'badge' => 'Bespoke',
                'image' => 'images/editorial/chauffeur-pickup.png',
                'description' => 'NDA-protected financial roadshows, VIP board logistics, and consolidated corporate monthly invoicing.',
                'url' => '/services/corporate-travel',
            ],
            [
                'title' => 'Castles & Weddings',
                'badge' => 'Ceremonial',
                'image' => 'images/editorial/baronial-wedding.png',
                'description' => 'Ribbon-dressed ceremonial fleets timed with precision across Scotland’s premier historic venues.',
                'url' => '/services/weddings-and-events',
            ],
            [
                'title' => 'Private Highland Tours',
                'badge' => 'Curated',
                'image' => 'images/editorial/glencoe-tour.png',
                'description' => 'Tailored multi-day Glen Coe, Isle of Skye, NC500 and Speyside whisky tours in Range Rover LWB.',
                'url' => '/tours',
            ],
        ];
    }
@endphp

<section class="band service-disciplines-section">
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

        <div class="services-portfolio-grid">
            @foreach ($items as $s)
                <a href="{{ $s['url'] }}" class="discipline-card">
                    <div class="discipline-card-media">
                        <img src="{{ asset($s['image'] ?? 'images/editorial/chauffeur-pickup.png') }}" alt="{{ $s['title'] }}" loading="lazy" decoding="async">
                        <div class="discipline-card-scrim"></div>
                        @if (!empty($s['badge']))
                            <span class="discipline-badge">{{ $s['badge'] }}</span>
                        @endif
                    </div>
                    <div class="discipline-card-body">
                        <div class="discipline-crest-pill">
                            <svg width="18" height="18" aria-hidden="true"><use href="#i-crest"/></svg>
                        </div>
                        <h3 class="discipline-title">{{ $s['title'] }}</h3>
                        <p class="discipline-desc">{{ $s['description'] }}</p>
                        <div class="discipline-footer">
                            <span>Explore discipline</span>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                        </div>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</section>
