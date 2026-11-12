@props([
    'heading' => 'Scotland Chauffeur & Transfer Network',
    'eyebrow' => 'Interactive Network',
    'subtitle' => 'Live routes connecting Edinburgh, Glasgow, St Andrews, Gleneagles, Aberdeen and Inverness with fixed fares.',
    'hubs' => [],
])

@php
    if (empty($hubs)) {
        $hubs = [
            ['name' => 'Edinburgh', 'region' => 'Capital & Lothians', 'code' => 'EDI', 'transfer_time' => '25 mins', 'from_price' => '£65', 'tagline' => 'Royal Mile, New Town & Signature FBO', 'url' => '/edinburgh-airport'],
            ['name' => 'Glasgow', 'region' => 'Greater Glasgow & Clyde', 'code' => 'GLA', 'transfer_time' => '20 mins', 'from_price' => '£55', 'tagline' => 'Blythswood Square & Jet Centre', 'url' => '/glasgow-airport'],
            ['name' => 'St Andrews', 'region' => 'Kingdom of Fife', 'code' => 'GOLF', 'transfer_time' => '70 mins', 'from_price' => '£160', 'tagline' => 'Old Course Golf Links & Rusacks', 'url' => '/routes/edinburgh-airport-to-st-andrews'],
            ['name' => 'Gleneagles', 'region' => 'Perthshire Estates', 'code' => 'HOTEL', 'transfer_time' => '55 mins', 'from_price' => '£140', 'tagline' => '850-Acre Five-Star Resort & PGA', 'url' => '/routes/edinburgh-airport-to-gleneagles'],
            ['name' => 'Aberdeen', 'region' => 'Royal Deeside & North East', 'code' => 'ABZ', 'transfer_time' => '120 mins', 'from_price' => '£260', 'tagline' => 'Dyce Terminal & Commercial Hub', 'url' => '/airports'],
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
            {{-- Visual Vector Map Presentation --}}
            <div class="map-visual-card">
                <div class="map-svg-container">
                    <svg viewBox="0 0 500 550" class="scotland-vector-map" aria-label="Map of Scotland Chauffeur Network">
                        <!-- Scotland Outline Simplified Stylised Paths -->
                        <path class="map-land" d="M220,40 C270,30 330,60 350,90 C360,110 390,130 380,170 C360,200 380,240 370,270 C350,290 320,290 310,320 C320,350 300,380 270,390 C250,420 280,450 250,480 C230,500 190,510 170,490 C150,470 140,430 160,400 C140,380 120,340 140,300 C110,270 90,230 110,190 C130,160 120,130 150,90 C180,60 190,50 220,40 Z" />
                        
                        <!-- Route Connection Lines -->
                        <polyline class="map-route-line main-trunk" points="265,375 220,385" />
                        <polyline class="map-route-line" points="265,375 295,335" />
                        <polyline class="map-route-line" points="265,375 255,340" />
                        <polyline class="map-route-line" points="265,375 350,230" />
                        <polyline class="map-route-line" points="220,385 255,340" />
                        <polyline class="map-route-line" points="255,340 230,220" />

                        <!-- Hotspot Pins -->
                        <!-- Edinburgh (265, 375) -->
                        <g class="map-pin-group active" data-hub="EDI">
                            <circle cx="265" cy="375" r="14" class="pin-pulse" />
                            <circle cx="265" cy="375" r="6" class="pin-dot" />
                            <text x="282" y="380" class="pin-label">Edinburgh (EDI)</text>
                        </g>

                        <!-- Glasgow (220, 385) -->
                        <g class="map-pin-group" data-hub="GLA">
                            <circle cx="220" cy="385" r="12" class="pin-pulse" />
                            <circle cx="220" cy="385" r="5" class="pin-dot" />
                            <text x="145" y="390" class="pin-label">Glasgow (GLA)</text>
                        </g>

                        <!-- St Andrews (295, 335) -->
                        <g class="map-pin-group" data-hub="GOLF">
                            <circle cx="295" cy="335" r="12" class="pin-pulse" />
                            <circle cx="295" cy="335" r="5" class="pin-dot" />
                            <text x="310" y="340" class="pin-label">St Andrews Links</text>
                        </g>

                        <!-- Gleneagles (255, 340) -->
                        <g class="map-pin-group" data-hub="HOTEL">
                            <circle cx="255" cy="340" r="12" class="pin-pulse" />
                            <circle cx="255" cy="340" r="5" class="pin-dot" />
                            <text x="175" y="340" class="pin-label">Gleneagles</text>
                        </g>

                        <!-- Aberdeen (350, 230) -->
                        <g class="map-pin-group" data-hub="ABZ">
                            <circle cx="350" cy="230" r="12" class="pin-pulse" />
                            <circle cx="350" cy="230" r="5" class="pin-dot" />
                            <text x="365" y="235" class="pin-label">Aberdeen (ABZ)</text>
                        </g>

                        <!-- Inverness & Highlands (230, 220) -->
                        <g class="map-pin-group" data-hub="TOUR">
                            <circle cx="230" cy="220" r="12" class="pin-pulse" />
                            <circle cx="230" cy="220" r="5" class="pin-dot" />
                            <text x="135" y="225" class="pin-label">Inverness / Loch Ness</text>
                        </g>
                    </svg>
                </div>
                <div class="map-visual-footer">
                    <span class="map-live-badge"><span class="live-dot"></span> Live GPS & Radar Telemetry Active</span>
                    <span class="map-caption">All routes priced with zero hidden tolls or parking surcharges</span>
                </div>
            </div>

            {{-- Hubs List & Quick Cards --}}
            <div class="map-hubs-list">
                @foreach ($hubs as $hub)
                    <a href="{{ $hub['url'] ?? '/book' }}" class="map-hub-card">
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
                            <span class="map-hub-price">From <strong>{{ $hub['from_price'] ?? '£55' }}</strong> →</span>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </div>
</section>

