@props([
    'heading' => 'Travel Intelligence & Seasonal Guides',
    'eyebrow' => 'The Sovereign Journal',
    'subtitle' => 'Dispatches from our senior chauffeurs on aviation logistics, golf trips, and Scottish Highland routing.',
    'items' => [],
])

@php
    if (empty($items)) {
        $items = [
            [
                'title' => 'Signature FBO Protocol: Navigating Edinburgh Private Aviation',
                'category' => 'Aviation Intelligence',
                'image_url' => 'images/editorial/edinburgh-fbo.png',
                'excerpt' => 'A practical briefing for executive flight coordinators on ramp transfers, luggage handling, and direct highway clearance to Gleneagles.',
                'read_time' => '5 min read',
                'url' => '/about',
            ],
            [
                'title' => 'The Open Championship: Golf Luggage Logistics for St Andrews Links',
                'category' => 'Championship Golf',
                'image_url' => 'images/editorial/highlands-autumn.png',
                'excerpt' => 'Why extra-long Mercedes V-Class configurations are essential for foursomes with hard travel flight covers and tournament bags.',
                'read_time' => '4 min read',
                'url' => '/routes/edinburgh-airport-to-st-andrews',
            ],
            [
                'title' => 'Speyside in Autumn: Single Malt Distilleries Without Driving Worries',
                'category' => 'Highland Trails',
                'image_url' => 'images/editorial/glencoe-tour.png',
                'excerpt' => 'Crafting the ultimate three-day Aberlour and Macallan tasting circuit with a knowledgeable designated private chauffeur.',
                'read_time' => '6 min read',
                'url' => '/tours',
            ],
            [
                'title' => 'Scottish Castle Wedding Transport: Managing Arrival Timelines',
                'category' => 'Ceremonial Travel',
                'image_url' => 'images/editorial/baronial-wedding.png',
                'excerpt' => 'Synchronising multi-car bridal movements and estate guest shuttles across remote Scottish baronial estates with zero delays.',
                'read_time' => '5 min read',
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

