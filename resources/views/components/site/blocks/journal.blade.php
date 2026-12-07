@props([
    'heading' => 'Seasonal Guides & Route Briefings',
    'eyebrow' => 'Travel Notes',
    'subtitle' => 'Practical insights from our senior drivers on airport arrivals, golf luggage, distillery trails and castle events.',
    'items' => [],
])

@php
    if (empty($items)) {
        $items = [
            [
                'title' => 'Arriving by Private Jet: Edinburgh & Glasgow FBO Guide',
                'category' => 'Aviation Guide',
                'image_url' => 'images/landing/journal-airport.jpg',
                'excerpt' => 'How ramp clearances, tail-number tracking and luggage transfers work seamlessly when flying privately into Scotland.',
                'read_time' => '4 min read',
                'url' => '/airports/edinburgh-airport',
            ],
            [
                'title' => 'Packing for St Andrews: Choosing the Right Vehicle for Golf Groups',
                'category' => 'Golf Travel',
                'image_url' => 'images/landing/journal-golf.jpg',
                'excerpt' => 'Why fourballs travelling with hard flight cases and caddie bags rely on our extra-long Mercedes V-Class fleet.',
                'read_time' => '4 min read',
                'url' => '/routes/edinburgh-airport-to-st-andrews',
            ],
            [
                'title' => 'Autumn in Speyside: Planning a Single Malt Tour Without Driving',
                'category' => 'Whisky Trails',
                'image_url' => 'images/landing/journal-distillery.jpg',
                'excerpt' => 'Pairing classic Dufftown and Craigellachie tastings with unhurried country-inn lunches and a dedicated driver.',
                'read_time' => '5 min read',
                'url' => '/tours/speyside-whisky-trail',
            ],
            [
                'title' => 'Castle Wedding Logistics: Timing Multi-Car Guest Shuttles',
                'category' => 'Events & Weddings',
                'image_url' => 'images/landing/journal-gleneagles.jpg',
                'excerpt' => 'Coordinating bridal arrivals, photographer windows and late-evening estate shuttles without a single missed cue.',
                'read_time' => '4 min read',
                'url' => '/services/weddings-and-events',
            ],
        ];
    }
@endphp

<section class="band journal-section">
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

        <div class="journal-grid">
            @foreach ($items as $post)
                @php
                    $rawImg = $post['image_url'] ?? $post['image'] ?? null;
                    $imgUrl = $rawImg ? \App\Support\Site\SiteData::imageUrl($rawImg) : null;
                @endphp
                <a href="{{ $post['url'] ?? '/about' }}" class="journal-card">
                    <div class="journal-card-image-wrap">
                        @if ($imgUrl)
                            <img src="{{ $imgUrl }}" alt="{{ $post['title'] }}" loading="lazy" decoding="async" class="journal-card-img">
                        @else
                            <div class="journal-card-fallback"></div>
                        @endif
                    </div>
                    <div class="journal-card-body">
                        <span class="journal-card-category">{{ $post['category'] ?? 'Guide' }}</span>
                        <h3 class="journal-card-title">{{ $post['title'] }}</h3>
                        <p class="journal-card-excerpt">{{ $post['excerpt'] }}</p>
                        <span class="journal-card-time">{{ $post['read_time'] ?? '' }}</span>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</section>

