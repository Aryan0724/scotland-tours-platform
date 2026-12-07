@props([
    'heading' => 'Every Scottish Journey Arranged',
    'eyebrow' => 'How We Travel',
    'subtitle' => 'Book fixed-fare airport and intercity transfers online, or plan bespoke multi-day tours, weddings and corporate schedules with our dispatch desk.',
    'items' => [],
])

@php
    $crestLogoUrl = !empty($site['logo_url']) ? $site['logo_url'] : \App\Support\Site\SiteData::imageUrl('images/logo.png');

    if (empty($items)) {
        $items = [
            [
                'title' => 'Airport & FBO Transfers',
                'badge' => 'Most Popular',
                'image' => 'images/landing/service-airport.jpg',
                'description' => 'Arrivals meet-and-greet and private aviation tarmac transfers across EDI, GLA, ABZ and INV with live flight tracking.',
                'url' => '/airports',
            ],
            [
                'title' => 'Intercity Transfers',
                'badge' => 'Fixed Fare',
                'image' => 'images/landing/service-intercity.jpg',
                'description' => 'Direct door-to-door journeys connecting Edinburgh, Glasgow, St Andrews, Perthshire and Loch Lomond.',
                'url' => '/services/point-to-point',
            ],
            [
                'title' => 'Hourly Chauffeur Hire',
                'badge' => 'As-Directed',
                'image' => 'images/landing/service-hourly.jpg',
                'description' => 'A dedicated car and suited chauffeur on standby for multi-stop meetings, gallery visits, dining and shopping.',
                'url' => '/services/chauffeur-hire',
            ],
            [
                'title' => 'Corporate Roadshows',
                'badge' => 'Business Accounts',
                'image' => 'images/landing/service-corporate.jpg',
                'description' => 'Discreet executive travel across Scotland’s financial hubs with NDA protection and consolidated monthly invoicing.',
                'url' => '/services/corporate-travel',
            ],
            [
                'title' => 'Castles & Weddings',
                'badge' => 'Ceremonial',
                'image' => 'images/landing/service-weddings.jpg',
                'description' => 'Ribbon-dressed bridal cars and coordinated guest shuttles timed precisely around your venue’s ceremony schedule.',
                'url' => '/services/weddings-and-events',
            ],
            [
                'title' => 'Private Highland Tours',
                'badge' => 'Tailored',
                'image' => 'images/landing/service-tours.jpg',
                'description' => 'Single and multi-day itineraries through Glen Coe, Skye, Loch Ness and Speyside distilleries at your own pace.',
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
                        <img src="{{ \App\Support\Site\SiteData::imageUrl($s['image'] ?? 'images/editorial/chauffeur-pickup.png') }}" alt="{{ $s['title'] }}" loading="lazy" decoding="async">
                        <div class="discipline-card-scrim"></div>
                        @if (!empty($s['badge']))
                            <span class="discipline-badge">{{ $s['badge'] }}</span>
                        @endif
                    </div>
                    <div class="discipline-card-body">
                        <div class="discipline-crest-pill{{ $crestLogoUrl ? ' has-logo' : '' }}">
                            @if ($crestLogoUrl)
                                <img src="{{ $crestLogoUrl }}" alt="{{ $site['name'] ?? 'Scotland Tours' }}" class="discipline-crest-img" loading="lazy" decoding="async">
                            @else
                                <svg width="18" height="18" aria-hidden="true"><use href="#i-crest"/></svg>
                            @endif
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
