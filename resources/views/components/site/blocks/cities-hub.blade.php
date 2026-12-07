@props([
    'heading' => 'Explore Scotland’s Capitals, Coast & Highlands',
    'eyebrow' => 'Cities & Estates',
    'subtitle' => 'Local route knowledge and fixed-fare transfers across Scotland’s signature cities, links courses and sporting estates.',
    'items' => [],
])

@php
    if (empty($items)) {
        $items = [
            ['name' => 'Edinburgh', 'region' => 'Capital & Lothians', 'image_url' => 'images/landing/city-edinburgh.jpg', 'transfer_time' => 'EDI: 25 mins', 'from_price' => '£65', 'url' => '/airports/edinburgh-airport'],
            ['name' => 'Glasgow', 'region' => 'Clyde & West Coast', 'image_url' => 'images/landing/city-glasgow.jpg', 'transfer_time' => 'GLA: 20 mins', 'from_price' => '£55', 'url' => '/airports/glasgow-airport'],
            ['name' => 'St Andrews', 'region' => 'Kingdom of Fife · Golf', 'image_url' => 'images/landing/city-standrews.jpg', 'transfer_time' => 'EDI: 70 mins', 'from_price' => '£160', 'url' => '/routes/edinburgh-airport-to-st-andrews'],
            ['name' => 'Gleneagles', 'region' => 'Perthshire Sporting Estate', 'image_url' => 'images/landing/city-gleneagles.jpg', 'transfer_time' => 'EDI: 55 mins', 'from_price' => '£140', 'url' => '/routes/edinburgh-airport-to-gleneagles'],
        ];
    }
@endphp

<section class="band cities-hub-section">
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

        <div class="cities-grid">
            @foreach ($items as $city)
                @php
                    $rawImg = $city['image_url'] ?? $city['image'] ?? null;
                    $imgUrl = $rawImg ? \App\Support\Site\SiteData::imageUrl($rawImg) : null;
                @endphp
                <a href="{{ $city['url'] ?? '/services' }}" class="city-card">
                    <div class="city-card-image-wrap">
                        @if ($imgUrl)
                            <img src="{{ $imgUrl }}" alt="{{ $city['name'] }}" loading="lazy" decoding="async" class="city-card-img">
                        @else
                            <div class="city-card-fallback"></div>
                        @endif
                        <div class="city-card-scrim">
                            <span class="city-card-region">{{ $city['region'] ?? 'Scotland' }}</span>
                            <h3 class="city-card-name">{{ $city['name'] }}</h3>
                        </div>
                    </div>
                    <div class="city-card-meta">
                        <span class="city-card-time">{{ $city['transfer_time'] ?? '' }}</span>
                        <span class="city-card-price">From <strong>{{ $city['from_price'] ?? '' }}</strong> →</span>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</section>