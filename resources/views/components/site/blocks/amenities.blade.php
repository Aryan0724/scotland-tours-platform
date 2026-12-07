@props([
    'heading' => 'Thoughtful Details Inside Every Cabin',
    'eyebrow' => 'Onboard Comfort',
    'subtitle' => 'Every vehicle is prepared before pickup so you can work, rest or simply enjoy the Scottish landscape.',
    'items' => [],
])

@php
    if (empty($items)) {
        $items = [
            ['icon' => 'wifi', 'title' => 'High-Speed 5G Cabin Wi-Fi', 'desc' => 'Dual-SIM connectivity keeps calls and emails steady even across Highland glens.'],
            ['icon' => 'water', 'title' => 'Deeside Scottish Spring Water', 'desc' => 'Chilled glass-bottled still and sparkling Scottish spring water for every passenger.'],
            ['icon' => 'power', 'title' => 'USB-C PD & Wireless Charging', 'desc' => 'Fast-charge ports ready for laptops, tablets and phones in both front and rear rows.'],
            ['icon' => 'shield', 'title' => 'All-Weather Readiness', 'desc' => 'Large golf umbrellas and warm wool travel throws stocked for coastal links and mountain stops.'],
            ['icon' => 'paper', 'title' => 'Morning Newspapers', 'desc' => 'Financial Times, The Scotsman or The Times arranged upon request for corporate journeys.'],
            ['icon' => 'child', 'title' => 'Sanitised Isofix Child Seats', 'desc' => 'Group 0+, 1 and booster seats fitted securely ahead of your arrival at no extra cost.'],
        ];
    }
@endphp

<section class="band amenities-section">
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

        <div class="amenities-grid">
            @foreach ($items as $item)
                <div class="amenity-card">
                    <div class="amenity-icon-wrap">
                        <svg class="amenity-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            @if (($item['icon'] ?? '') === 'wifi')
                                <path
                                    d="M5 12.55a11 11 0 0 1 14.08 0M1.42 9a16 16 0 0 1 21.16 0M8.53 16.11a6 6 0 0 1 6.95 0M12 20h.01" />
                            @elseif (($item['icon'] ?? '') === 'water')
                                <path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z" />
                            @elseif (($item['icon'] ?? '') === 'power')
                                <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2" />
                            @elseif (($item['icon'] ?? '') === 'child')
                                <circle cx="12" cy="8" r="5" />
                                <path d="M20 21a8 8 0 0 0-16 0" />
                            @elseif (($item['icon'] ?? '') === 'paper')
                                <path
                                    d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20M4 4.5A2.5 2.5 0 0 1 6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15z" />
                            @else
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                            @endif
                        </svg>
                    </div>
                    <h3 class="amenity-title">{{ $item['title'] }}</h3>
                    <p class="amenity-desc">{{ $item['desc'] }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>