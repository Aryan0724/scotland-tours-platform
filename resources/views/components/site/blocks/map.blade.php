@props([
    'heading' => 'Scotland Chauffeur & Transfer Network',
    'eyebrow' => 'Interactive Network',
    'subtitle' => 'Live routes connecting Edinburgh, Glasgow, St Andrews, Gleneagles, Aberdeen and Inverness with fixed fares.',
    'hubs' => [],
])

@php
    if (empty($hubs)) {
        $hubs = [
            ['name' => 'Edinburgh', 'region' => 'Capital & Lothians', 'code' => 'EDI', 'transfer_time' => '25 mins', 'from_price' => '£65', 'tagline' => 'Princes St, New Town & Terminal', 'url' => '/airports/edinburgh-airport'],
            ['name' => 'Glasgow', 'region' => 'Greater Glasgow & Clyde', 'code' => 'GLA', 'transfer_time' => '20 mins', 'from_price' => '£55', 'tagline' => 'George Square & West Coast links', 'url' => '/airports/glasgow-airport'],
            ['name' => 'St Andrews', 'region' => 'Kingdom of Fife', 'code' => 'GOLF', 'transfer_time' => '70 mins', 'from_price' => '£160', 'tagline' => 'Old Course Golf Links & Rusacks', 'url' => '/routes/edinburgh-airport-to-st-andrews'],
            ['name' => 'Gleneagles', 'region' => 'Perthshire Estates', 'code' => 'HOTEL', 'transfer_time' => '55 mins', 'from_price' => '£140', 'tagline' => '850-Acre Five-Star Resort & PGA', 'url' => '/routes/edinburgh-airport-to-gleneagles'],
            ['name' => 'Aberdeen', 'region' => 'Royal Deeside & North East', 'code' => 'ABZ', 'transfer_time' => '120 mins', 'from_price' => '£260', 'tagline' => 'Dyce Terminal & Commercial Hub', 'url' => route('site.book', ['from' => 'Aberdeen Airport'])],
            ['name' => 'Highlands & Skye', 'region' => 'Glen Coe & Loch Ness', 'code' => 'TOUR', 'transfer_time' => 'Full Day', 'from_price' => '£495', 'tagline' => 'Private Range Rover Bespoke Expeditions', 'url' => '/tours'],
        ];
    }
@endphp

<section class="band map-section">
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

        <div class="map-network-grid">
            {{-- Google Maps Scottish Chauffeur Network Command Station --}}
            <div class="map-visual-card real-map-card">
                <div class="map-hud-header">
                    <div class="hud-status-badge">
                        <span class="hud-live-beacon"></span>
                        <span class="hud-status-label">GOOGLE MAPS · SCOTLAND NETWORK</span>
                    </div>
                    <div class="hud-controls-right">
                        <button type="button" class="btn-reset-map" id="btnResetScotland" title="Reset overview of Scotland">
                            <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                            <span>Overview</span>
                        </button>
                        <a id="btnGmapsDirect" href="https://www.google.com/maps/search/?api=1&query=Scotland" target="_blank" rel="noopener noreferrer" class="btn-gmaps-link" title="Open in Google Maps">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6M15 3h6v6M10 14L21 3"/></svg>
                            <span>Google Maps</span>
                        </a>
                    </div>
                </div>

                {{-- Quick Destination Filter Pills --}}
                <div class="map-pills-bar" role="tablist" aria-label="Select Scottish Destination on Google Map">
                    <button type="button" class="map-pill active" data-hub="ALL">All Scotland</button>
                    @foreach ($hubs as $hub)
                        <button type="button" class="map-pill" data-hub="{{ $hub['code'] ?? '' }}">{{ $hub['name'] }}</button>
                    @endforeach
                </div>

                <div class="scotland-map-frame">
                    <iframe 
                        id="scotlandGoogleMapIframe" 
                        class="scotland-google-iframe"
                        src="https://maps.google.com/maps?q=Scotland,%20United%20Kingdom&t=m&z=7&ie=UTF8&iwloc=&output=embed" 
                        width="100%" 
                        height="100%" 
                        style="border:0;" 
                        allowfullscreen="" 
                        loading="lazy" 
                        referrerpolicy="no-referrer-when-downgrade"
                        title="Google Map of Scottish Chauffeur & Transfer Network">
                    </iframe>
                </div>

                <div class="map-visual-footer">
                    <div class="telemetry-ticker-bar">
                        <span class="telemetry-pulse-dot"></span>
                        <span class="telemetry-ticker-text" id="gmapsTickerText"><strong>CHAUFFEUR SERVICE HUBS:</strong> Fixed-fare pickups available across Edinburgh Airport, Glasgow Airport, St Andrews Links, Gleneagles, and the Scottish Highlands.</span>
                    </div>
                </div>
            </div>

            {{-- Hubs List & Quick Cards --}}
            <div class="map-hubs-list">
                @foreach ($hubs as $hub)
                    <div class="map-hub-card" data-hub="{{ $hub['code'] ?? '' }}" role="button" tabindex="0">
                        <div class="map-hub-header">
                            <div>
                                <span class="map-hub-region">{{ $hub['region'] ?? 'Scotland' }}</span>
                                <h3 class="map-hub-title">{{ $hub['name'] }}</h3>
                            </div>
                            <div class="map-hub-code">{{ $hub['code'] ?? 'HUB' }}</div>
                        </div>
                        <p class="map-hub-tagline">{{ $hub['tagline'] ?? '' }}</p>
                        <div class="map-hub-footer">
                            <span class="map-hub-time">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
                                {{ $hub['transfer_time'] ?? 'Fixed time' }}
                            </span>
                            <a href="{{ $hub['url'] ?? '/book' }}" class="map-hub-price-link">From <strong>{{ $hub['from_price'] ?? '£55' }}</strong> →</a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>

<script>
(function () {
    var hubsData = {
        'ALL': {
            q: 'Scotland, United Kingdom',
            z: 7,
            ticker: '<strong>CHAUFFEUR SERVICE HUBS:</strong> Fixed-fare pickups available across Edinburgh Airport, Glasgow Airport, St Andrews Links, Gleneagles, and the Scottish Highlands.',
            mapsUrl: 'https://www.google.com/maps/search/?api=1&query=Scotland'
        },
        'EDI': {
            q: 'Edinburgh Airport, Edinburgh, Scotland, UK',
            z: 12,
            ticker: '<strong>EDINBURGH AIRPORT (EDI) & NEW TOWN:</strong> Terminal meet & greet, Signature Flight Support FBO handling from £65.',
            mapsUrl: 'https://www.google.com/maps/search/?api=1&query=Edinburgh+Airport+Scotland'
        },
        'GLA': {
            q: 'Glasgow Airport, Paisley, Scotland, UK',
            z: 12,
            ticker: '<strong>GLASGOW AIRPORT (GLA) & WEST COAST:</strong> Executive terminal arrivals and central Scotland transfers from £55.',
            mapsUrl: 'https://www.google.com/maps/search/?api=1&query=Glasgow+Airport+Scotland'
        },
        'GOLF': {
            q: 'Old Course, St Andrews, Fife, Scotland',
            z: 13,
            ticker: '<strong>ST ANDREWS GOLF LINKS:</strong> Old Course transfers, Rusacks Hotel, and dedicated golf bag capacity from £160.',
            mapsUrl: 'https://www.google.com/maps/search/?api=1&query=Old+Course+St+Andrews+Scotland'
        },
        'HOTEL': {
            q: 'The Gleneagles Hotel, Auchterarder, Perthshire, Scotland',
            z: 13,
            ticker: '<strong>GLENEAGLES 850-ACRE ESTATE:</strong> Door-to-door luxury Mercedes chauffeur saloons from £140.',
            mapsUrl: 'https://www.google.com/maps/search/?api=1&query=Gleneagles+Hotel+Scotland'
        },
        'ABZ': {
            q: 'Aberdeen International Airport, Dyce, Aberdeen, Scotland',
            z: 12,
            ticker: '<strong>ABERDEEN & ROYAL DEESIDE:</strong> Dyce commercial terminal and granite city executive transfers from £260.',
            mapsUrl: 'https://www.google.com/maps/search/?api=1&query=Aberdeen+Airport+Scotland'
        },
        'TOUR': {
            q: 'Glen Coe and Loch Ness, Highlands, Scotland',
            z: 9,
            ticker: '<strong>SCOTTISH HIGHLANDS EXPEDITIONS:</strong> Private Range Rover bespoke day tours, Glen Coe & Loch Ness from £495.',
            mapsUrl: 'https://www.google.com/maps/search/?api=1&query=Glen+Coe+and+Loch+Ness+Scotland'
        }
    };

    var iframe = document.getElementById('scotlandGoogleMapIframe');
    var tickerText = document.getElementById('gmapsTickerText');
    var directLink = document.getElementById('btnGmapsDirect');
    var pills = document.querySelectorAll('.map-pill');
    var hubCards = document.querySelectorAll('.map-hub-card');
    var resetBtn = document.getElementById('btnResetScotland');

    function selectHub(code) {
        var hub = hubsData[code] || hubsData['ALL'];
        var newSrc = 'https://maps.google.com/maps?q=' + encodeURIComponent(hub.q) + '&t=m&z=' + hub.z + '&ie=UTF8&iwloc=&output=embed';
        if (iframe && iframe.getAttribute('data-current') !== code) {
            iframe.src = newSrc;
            iframe.setAttribute('data-current', code);
        }
        if (tickerText) {
            tickerText.innerHTML = hub.ticker;
        }
        if (directLink) {
            directLink.href = hub.mapsUrl;
        }
        pills.forEach(function (p) {
            if (p.getAttribute('data-hub') === code) {
                p.classList.add('active');
            } else {
                p.classList.remove('active');
            }
        });
        hubCards.forEach(function (c) {
            if (c.getAttribute('data-hub') === code) {
                c.classList.add('active');
            } else {
                c.classList.remove('active');
            }
        });
    }

    pills.forEach(function (p) {
        p.addEventListener('click', function () {
            selectHub(this.getAttribute('data-hub'));
        });
    });

    hubCards.forEach(function (c) {
        c.addEventListener('click', function (e) {
            if (e.target.closest('.map-hub-price-link')) return;
            selectHub(this.getAttribute('data-hub'));
        });
        c.addEventListener('keydown', function (e) {
            if ((e.key === 'Enter' || e.key === ' ') && !e.target.closest('.map-hub-price-link')) {
                e.preventDefault();
                selectHub(this.getAttribute('data-hub'));
            }
        });
    });

    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            selectHub('ALL');
        });
    }
})();
</script>
