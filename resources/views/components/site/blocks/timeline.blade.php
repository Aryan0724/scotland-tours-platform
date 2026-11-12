@props([
    'heading' => 'Pre-Journey Dispatch Protocol',
    'eyebrow' => 'Operational Telemetry',
    'subtitle' => 'Every transfer begins three hours before engine ignition with forensic dispatch preparation.',
    'steps' => [],
])

@php
    if (empty($steps)) {
        $steps = [
            ['time' => 'T-180 Min', 'title' => '40-Point Valet & Mechanical Check', 'desc' => 'Vehicle undergoes hand-wash, interior steam sterilisation, Nappa leather conditioning, and chilled spring water stocking.'],
            ['time' => 'T-90 Min', 'title' => 'Live ATC & Trunk Road Telemetry', 'desc' => 'Dispatch cross-references your flight tail or airline code with Traffic Scotland sensors across the M8, A9, and Queensferry Crossing.'],
            ['time' => 'T-30 Min', 'title' => 'On-Station Arrivals Positioning', 'desc' => 'Your chauffeur arrives inside the designated terminal bay or concierge porte-cochère thirty minutes ahead of schedule.'],
            ['time' => 'Touchdown', 'title' => 'Digital Nameboard & Porterage', 'desc' => 'Greeting inside arrivals hall, direct luggage handling to boot, and smooth departure at fixed agreed tariff.'],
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

