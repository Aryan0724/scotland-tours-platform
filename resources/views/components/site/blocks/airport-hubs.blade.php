@props([
    'heading' => 'Commercial Terminals & Private FBOs',
    'eyebrow' => 'Aviation Gateways',
    'subtitle' => 'Select your arrival airport for terminal meeting guides and live transfer tables.',
    'items' => [],
])

@php
    if (empty($items)) {
        $items = [
            ['code' => 'EDI', 'name' => 'Edinburgh Airport', 'subtitle' => 'Main Terminal & Signature FBO', 'from_price' => '£65', 'url' => '/airports/edinburgh-airport'],
            ['code' => 'GLA', 'name' => 'Glasgow Airport', 'subtitle' => 'Main Terminal & Jet Centre', 'from_price' => '£55', 'url' => '/airports/glasgow-airport'],
            ['code' => 'DND', 'name' => 'Dundee Airport', 'subtitle' => 'St Andrews Links & Private Charter', 'from_price' => '£95', 'url' => route('site.enquiry', ['service' => 'transfer', 'subject' => 'Dundee Airport (DND) transfer']).'#quote-form'],
            ['code' => 'ABZ', 'name' => 'Aberdeen Airport', 'subtitle' => 'Dyce International & Heliports', 'from_price' => '£260', 'url' => route('site.book', ['from' => 'Aberdeen Airport'])],
            ['code' => 'INV', 'name' => 'Inverness Airport', 'subtitle' => 'Dalcross Highland Gateway', 'from_price' => '£320', 'url' => route('site.book', ['from' => 'Inverness Airport'])],
        ];
    }
@endphp

<section class="band airport-hubs-section">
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

        <div class="airport-hubs-grid">
            @foreach ($items as $ap)
                <a href="{{ $ap['url'] ?? '/airports' }}" class="airport-hub-card">
                    <div class="airport-hub-badge">{{ $ap['code'] }}</div>
                    <h3 class="airport-hub-name">{{ $ap['name'] }}</h3>
                    <p class="airport-hub-sub">{{ $ap['subtitle'] ?? '' }}</p>
                    <div class="airport-hub-action">
                        <span>Transfers from <strong>{{ $ap['from_price'] ?? '£55' }}</strong></span>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M5 12h14M12 5l7 7-7 7" />
                        </svg>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</section>