@props([
    'heading' => 'Scotland Tours vs Standard Taxis & Ride Apps',
    'eyebrow' => 'Why Travellers Switch',
    'subtitle' => 'A clear look at why hotel concierges, golf groups and corporate assistants pre-book with us.',
    'rows' => [],
])

@php
    if (empty($rows)) {
        $rows = [
            ['criterion' => 'Fare Guarantee', 'sovereign' => 'Locked fixed price at booking (tolls, barrier fees & VAT included)', 'standard' => 'Surge multipliers and unpredictable running meters'],
            ['criterion' => 'Airport Waiting Time', 'sovereign' => '60 minutes complimentary waiting after actual touchdown', 'standard' => '5 minutes free, then per-minute waiting fees'],
            ['criterion' => 'Flight Delay Handling', 'sovereign' => 'Live flight tracking automatically adjusts pickup at zero cost', 'standard' => 'Driver cancels or extra waiting hour charged'],
            ['criterion' => 'Driver Standards', 'sovereign' => 'Council-licensed, PVG-vetted local chauffeurs in formal attire', 'standard' => 'Unvetted casual app drivers unfamiliar with Highland routes'],
            ['criterion' => 'Fleet Quality & Space', 'sovereign' => 'Late-model Mercedes-Benz & Range Rover fleet with golf bag room', 'standard' => 'Mixed vehicle age and limited boot space'],
            ['criterion' => 'Private FBO Access', 'sovereign' => 'Direct airside coordination at EDI Signature & Glasgow Jet Centre', 'standard' => 'Public terminal drop-off lane only'],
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
                <div class="comp-col-sovereign">Scotland Tours</div>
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