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
            {{-- Real Interactive Scottish Chauffeur Map & GPS Command Station --}}
            <div class="map-visual-card real-map-card">
                <div class="map-hud-header">
                    <div class="hud-status-badge">
                        <span class="hud-live-beacon"></span>
                        <span class="hud-status-label">LIVE RADAR &amp; GPS TELEMETRY</span>
                    </div>
                    <div class="hud-controls-right">
                        <span class="hud-fleet-counter">4 Saloons En Route</span>
                        <button type="button" class="btn-reset-map" id="btnResetScotland" title="Reset overview of Scotland">
                            <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                            <span>Overview</span>
                        </button>
                    </div>
                </div>

                <div class="scotland-map-frame">
                    <div id="scotlandLiveLeafletMap" class="scotland-leaflet-canvas"></div>
                </div>

                <div class="map-visual-footer">
                    <div class="telemetry-ticker-bar">
                        <span class="telemetry-pulse-dot"></span>
                        <span class="telemetry-ticker-text"><strong>DISPATCH TELEMETRY:</strong> Flight radar &amp; terminal staging synchronized 24/7 across Edinburgh (EDI), Glasgow (GLA), St Andrews &amp; Gleneagles.</span>
                    </div>
                </div>
            </div>

            {{-- Hubs List & Quick Cards --}}
            <div class="map-hubs-list">
                @foreach ($hubs as $hub)
                    <a href="{{ $hub['url'] ?? '/book' }}" class="map-hub-card" data-hub="{{ $hub['code'] ?? '' }}">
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

@push('head')
    <link rel="stylesheet" href="{{ asset('site/leaflet/leaflet.css') }}">
@endpush

<script src="{{ asset('site/leaflet/leaflet.js') }}"></script>
<script>
(function () {
    function initScotlandMap() {
        var el = document.getElementById('scotlandLiveLeafletMap');
        if (!el || el._leaflet_id) return;
        if (typeof L === 'undefined') {
            setTimeout(initScotlandMap, 100);
            return;
        }

        // Initialize Real Scotland Map with dark luxury aesthetic
        var map = L.map('scotlandLiveLeafletMap', {
            center: [56.45, -3.95],
            zoom: 7,
            minZoom: 6,
            maxZoom: 12,
            zoomControl: false,
            attributionControl: false,
            scrollWheelZoom: false
        });

        L.control.zoom({ position: 'topright' }).addTo(map);

        // CartoDB Dark Matter / Alidade dark map tiles
        L.tileLayer('https://{s}.basemaps.cartocdn.com/rastertiles/dark_all/{z}/{x}/{y}{r}.png', {
            maxZoom: 19,
            subdomains: 'abcd'
        }).addTo(map);

        var hubs = {
            'EDI': { name: 'Edinburgh (EDI)', region: 'Capital & Lothians', coords: [55.9533, -3.1883], fare: '£65', time: '25 mins', desc: 'Royal Mile, New Town & Signature FBO', url: '/airports/edinburgh-airport' },
            'GLA': { name: 'Glasgow (GLA)', region: 'Greater Glasgow & Clyde', coords: [55.8642, -4.2518], fare: '£55', time: '20 mins', desc: 'Blythswood Square & Jet Centre', url: '/airports/glasgow-airport' },
            'GOLF': { name: 'St Andrews', region: 'Kingdom of Fife', coords: [56.3398, -2.7967], fare: '£160', time: '70 mins', desc: 'Old Course Golf Links & Rusacks', url: '/tours/golf-st-andrews' },
            'HOTEL': { name: 'Gleneagles', region: 'Perthshire Estates', coords: [56.2825, -3.7508], fare: '£140', time: '55 mins', desc: '850-Acre Five-Star Resort & PGA', url: '/services/point-to-point' },
            'ABZ': { name: 'Aberdeen (ABZ)', region: 'Royal Deeside & North East', coords: [57.1497, -2.0943], fare: '£260', time: '120 mins', desc: 'Dyce Terminal & Commercial Hub', url: '/airports' },
            'TOUR': { name: 'Highlands & Skye', region: 'Glen Coe & Loch Ness', coords: [57.4778, -4.2247], fare: '£495', time: 'Full Day', desc: 'Private Range Rover Bespoke Expeditions', url: '/tours' }
        };

        // Real Scottish Highway Routes
        var routes = [
            // M8 Edinburgh <-> Glasgow
            [[55.9533, -3.1883], [55.9385, -3.3750], [55.9030, -3.5350], [55.8750, -3.8500], [55.8600, -4.0500], [55.8642, -4.2518]],
            // M90 / A92 Edinburgh <-> St Andrews via Queensferry
            [[55.9533, -3.1883], [55.9900, -3.4000], [56.0020, -3.4050], [56.0700, -3.3500], [56.1700, -3.1500], [56.2700, -2.9600], [56.3398, -2.7967]],
            // A9 Edinburgh to Gleneagles
            [[55.9533, -3.1883], [56.0020, -3.4050], [56.1200, -3.9400], [56.2825, -3.7508]],
            // A9 Gleneagles into Highlands (Inverness)
            [[56.2825, -3.7508], [56.3950, -3.4300], [56.6300, -3.6100], [56.8000, -3.8500], [57.0800, -4.0500], [57.3000, -4.1500], [57.4778, -4.2247]],
            // A90 Fife / Perth to Aberdeen
            [[56.3398, -2.7967], [56.4600, -2.9700], [56.7100, -2.4700], [56.9600, -2.2100], [57.1497, -2.0943]]
        ];

        routes.forEach(function (pts) {
            L.polyline(pts, {
                color: '#D4AF37',
                weight: 4,
                opacity: 0.35,
                lineCap: 'round'
            }).addTo(map);

            L.polyline(pts, {
                color: '#F4D23B',
                weight: 2,
                opacity: 0.9,
                dashArray: '5, 8'
            }).addTo(map);
        });

        // Add Hub Markers
        var hubMarkers = {};
        Object.keys(hubs).forEach(function (k) {
            var h = hubs[k];
            var markerHtml = '<div class="sovereign-hub-pin" data-hub="' + k + '">' +
                '<span class="pin-radar-ring"></span>' +
                '<span class="pin-center-core"></span>' +
                '<span class="pin-label-pill">' + h.name + '</span>' +
            '</div>';

            var icon = L.divIcon({
                className: 'hub-pin-container',
                html: markerHtml,
                iconSize: [120, 32],
                iconAnchor: [60, 16]
            });

            var popupHtml = '<div class="sovereign-map-popup">' +
                '<span class="popup-eyebrow">' + h.region + '</span>' +
                '<h4 class="popup-title">' + h.name + '</h4>' +
                '<p class="popup-desc">' + h.desc + '</p>' +
                '<div class="popup-stats">' +
                    '<span>⏱ ' + h.time + '</span>' +
                    '<span class="popup-fare">From ' + h.fare + '</span>' +
                '</div>' +
                '<a href="' + h.url + '" class="popup-cta">Book Journey →</a>' +
            '</div>';

            var m = L.marker(h.coords, { icon: icon }).addTo(map);
            m.bindPopup(popupHtml, { offset: [0, -12], closeButton: false });
            hubMarkers[k] = m;
        });

        // Moving Fleet Telemetry Simulation (4 Vehicles)
        var vehicles = [
            { id: 'ST-204', model: 'Mercedes-Benz S-Class', route: routes[2], t: 0.3, speed: 0.0020, forward: true, status: 'M90 to Gleneagles · 62 mph' },
            { id: 'ST-318', model: 'Mercedes V-Class Extra-Long', route: routes[0], t: 0.7, speed: 0.0024, forward: false, status: 'M8 Airport Express · 58 mph' },
            { id: 'ST-114', model: 'Mercedes E-Class Saloon', route: routes[1], t: 0.45, speed: 0.0019, forward: true, status: 'Queensferry to St Andrews · 52 mph' },
            { id: 'ST-502', model: 'Range Rover Autobiography', route: routes[3], t: 0.25, speed: 0.0016, forward: true, status: 'A9 Highland Route · 48 mph' }
        ];

        function interpolatePolyline(pts, progress) {
            if (progress <= 0) return pts[0];
            if (progress >= 1) return pts[pts.length - 1];
            var totalSegs = pts.length - 1;
            var segIdx = Math.floor(progress * totalSegs);
            if (segIdx >= totalSegs) segIdx = totalSegs - 1;
            var segT = (progress * totalSegs) - segIdx;
            var p1 = pts[segIdx];
            var p2 = pts[segIdx + 1];
            return [
                p1[0] + (p2[0] - p1[0]) * segT,
                p1[1] + (p2[1] - p1[1]) * segT
            ];
        }

        vehicles.forEach(function (v) {
            var vIcon = L.divIcon({
                className: 'vehicle-pin-container',
                html: '<div class="fleet-vehicle-pin">' +
                    '<span class="vehicle-gps-pulse"></span>' +
                    '<svg viewBox="0 0 24 24" class="vehicle-svg"><rect x="1" y="3" width="15" height="13" rx="2" fill="none" stroke="#FFFFFF" stroke-width="2"/><polygon points="16 8 20 8 23 11 23 16 16 16" fill="none" stroke="#FFFFFF" stroke-width="2"/><circle cx="5.5" cy="18.5" r="2.5" fill="#D4AF37"/><circle cx="18.5" cy="18.5" r="2.5" fill="#D4AF37"/></svg>' +
                    '<span class="vehicle-code">' + v.id + '</span>' +
                '</div>',
                iconSize: [52, 26],
                iconAnchor: [26, 13]
            });

            var startPos = interpolatePolyline(v.route, v.t);
            v.marker = L.marker(startPos, { icon: vIcon, zIndexOffset: 600 }).addTo(map);

            v.marker.bindPopup(
                '<div class="vehicle-popup">' +
                    '<span class="v-badge">● LIVE RADAR TELEMETRY</span>' +
                    '<h5>' + v.id + ' · ' + v.model + '</h5>' +
                    '<p class="v-status">' + v.status + '</p>' +
                    '<div class="v-telemetry"><span>Radar Sync: Active</span> · <span>VAT Inclusive</span></div>' +
                '</div>',
                { closeButton: false }
            );
        });

        // Animation Loop
        function animateFleet() {
            vehicles.forEach(function (v) {
                if (v.forward) {
                    v.t += v.speed;
                    if (v.t >= 1) { v.t = 1; v.forward = false; }
                } else {
                    v.t -= v.speed;
                    if (v.t <= 0) { v.t = 0; v.forward = true; }
                }
                var newPos = interpolatePolyline(v.route, v.t);
                v.marker.setLatLng(newPos);
            });
            requestAnimationFrame(animateFleet);
        }
        requestAnimationFrame(animateFleet);

        // Interactive sync with cards
        var cards = document.querySelectorAll('.map-hub-card');
        cards.forEach(function (card) {
            var code = card.getAttribute('data-hub');
            card.addEventListener('mouseenter', function () {
                if (hubs[code] && hubMarkers[code]) {
                    hubMarkers[code].openPopup();
                    map.panTo(hubs[code].coords, { animate: true, duration: 0.6 });
                }
            });
        });

        var resetBtn = document.getElementById('btnResetScotland');
        if (resetBtn) {
            resetBtn.addEventListener('click', function () {
                map.closePopup();
                map.flyTo([56.45, -3.95], 7, { duration: 0.8 });
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initScotlandMap);
    } else {
        initScotlandMap();
    }
})();
</script>

