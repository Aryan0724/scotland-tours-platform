@props([
    'heading' => 'How Your Journey Is Prepared',
    'eyebrow' => 'Behind Every Pickup',
    'subtitle' => 'Our dispatch desk begins preparing each transfer hours before your chauffeur arrives at your door or terminal.',
    'steps' => [],
])

@php
    if (empty($steps)) {
        $steps = [
            ['time' => 'T-180 Min', 'title' => 'Full Valet & Cabin Check', 'desc' => 'Your car is hand-washed, cabin leather refreshed, child seats fitted if requested, and chilled Deeside water stocked.'],
            ['time' => 'T-90 Min', 'title' => 'Flight & Route Monitoring', 'desc' => 'Dispatch checks live flight telemetry alongside Traffic Scotland road sensors across the M8, A9 and Forth crossings.'],
            ['time' => 'T-30 Min', 'title' => 'Early Terminal Positioning', 'desc' => 'Your chauffeur arrives at the terminal bay or hotel entrance well ahead of your scheduled pickup time.'],
            ['time' => 'Touchdown', 'title' => 'Arrivals Meet & Luggage Escort', 'desc' => 'A warm greeting inside arrivals with a clear nameboard, luggage assistance and a smooth departure at your locked fare.'],
        ];
    }
@endphp

<section class="band timeline-section">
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

        <div class="protocol-grid">
            @foreach ($steps as $s)
                <div class="protocol-card">
                    <span class="protocol-badge">{{ $s['time'] }}</span>
                    <h3 class="protocol-title">{{ $s['title'] }}</h3>
                    <p class="protocol-desc">{{ $s['desc'] }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

