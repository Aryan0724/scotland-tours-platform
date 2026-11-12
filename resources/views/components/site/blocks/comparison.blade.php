@props([
    'heading' => 'Caledonian Sovereign vs Unlicensed Alternatives',
    'eyebrow' => 'Service Benchmark',
    'subtitle' => 'Why discerning travellers, diplomatic missions, and five-star concierges refuse standard app taxis.',
    'rows' => [],
])

@php
    if (empty($rows)) {
        $rows = [
            ['criterion' => 'Fare Guarantee', 'sovereign' => '100% Fixed at Quote Time (All Tolls & VAT Included)', 'standard' => 'Surge Pricing & Unpredictable Live Meter'],
            ['criterion' => 'Arrivals Waiting Allowance', 'sovereign' => '60 Minutes Complimentary Waiting Post-Touchdown', 'standard' => '5 Minutes Free, Then Per-Minute Penalties'],
            ['criterion' => 'Flight Delay Protection', 'sovereign' => 'Real-Time Radar & ATC Auto-Sync Without Fees', 'standard' => 'Driver Cancels or Extra Hour Waiting Charged'],
            ['criterion' => 'Chauffeur Credentialing', 'sovereign' => 'RoSPA Gold Certified + Enhanced PVG Vetting + NDA', 'standard' => 'Minimal Unverified App Registration'],
            ['criterion' => 'Vehicle Fleet Age', 'sovereign' => 'Current-Generation LWB Mercedes & Range Rover (<36 mo)', 'standard' => 'Mixed Age, High Mileage, Variable Cleanliness'],
            ['criterion' => 'Private Jet FBO Clearance', 'sovereign' => 'Direct Signature EDI & Glasgow Jet Centre Apron Access', 'standard' => 'Public Terminal Barrier Drop-Off Only'],
        ];
    }
@endphp

<section class="band comparison-section">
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

        <div class="comparison-table-wrapper">
            <div class="comparison-header-row">
                <div class="comp-col-criterion">Operational Standard</div>
                <div class="comp-col-sovereign">Caledonian Sovereign</div>
                <div class="comp-col-standard">Standard App / Taxi</div>
            </div>

            @foreach ($rows as $row)
                <div class="comparison-row">
                    <div class="comp-cell-criterion">
                        <strong>{{ $row['criterion'] }}</strong>
                    </div>
                    <div class="comp-cell-sovereign">
                        <span class="comp-check-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                <polyline points="20 6 9 17 4 12" />
                            </svg>
                        </span>
                        <span>{{ $row['sovereign'] }}</span>
                    </div>
                    <div class="comp-cell-standard">
                        <span class="comp-mobile-label">Standard: </span>
                        <span>{{ $row['standard'] }}</span>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>