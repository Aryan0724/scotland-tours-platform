@props([
    'heading' => 'Every Scottish Journey Arranged',
    'eyebrow' => 'Service Disciplines',
    'subtitle' => 'Book instant airport and city transfers online, or request bespoke concierge orchestration for weddings, tours, and roadshows.',
    'items' => [],
])

@php
    if (empty($items)) {
        $items = [
            ['icon' => 'plane', 'title' => 'Airport & FBO Transfers', 'badge' => 'Most Popular', 'description' => 'Commercial & private jet apron meet & greet across EDI, GLA, ABZ & INV with live radar tracking.', 'url' => '/airports'],
            ['icon' => 'pin', 'title' => 'Point-to-Point Transfers', 'badge' => null, 'description' => 'Direct executive transfers connecting Edinburgh, Glasgow, St Andrews, Perthshire, and Loch Lomond.', 'url' => '/routes'],
            ['icon' => 'clock', 'title' => 'Hourly Chauffeur Hire', 'badge' => null, 'description' => 'Directed vehicle and uniformed chauffeur on standby for multi-stop meetings, shopping, or dinners.', 'url' => '/book?mode=hourly'],
            ['icon' => 'shield', 'title' => 'Corporate Roadshows', 'badge' => 'Bespoke', 'description' => 'NDA-protected financial roadshows, VIP board logistics, and consolidated corporate monthly invoicing.', 'url' => '/services/corporate-travel'],
            ['icon' => 'greet', 'title' => 'Castles & Weddings', 'badge' => 'Ceremonial', 'description' => 'Ribbon-dressed ceremonial fleets timed with precision across Scotland’s premier historic venues.', 'url' => '/services/weddings-and-events'],
            ['icon' => 'car', 'title' => 'Private Highland Tours', 'badge' => 'Curated', 'description' => 'Tailored multi-day Glen Coe, Isle of Skye, NC500 and Speyside whisky tours in Range Rover LWB.', 'url' => '/tours'],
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
                    <div class="discipline-card-header">
                        <div class="discipline-icon-box">
                            <svg class="discipline-icon" viewBox="0 0 24 24"><use href="#i-crest"/></svg>
                        </div>
                        @if (!empty($s['badge']))
                            <span class="discipline-badge">{{ $s['badge'] }}</span>
                        @endif
                    </div>
                    <h3 class="discipline-title">{{ $s['title'] }}</h3>
                    <p class="discipline-desc">{{ $s['description'] }}</p>
                    <div class="discipline-footer">
                        <span>Explore discipline</span>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</section>

