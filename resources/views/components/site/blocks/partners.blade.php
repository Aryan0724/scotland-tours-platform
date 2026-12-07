@aware(['page'])
@props([
    'heading' => 'Direct Door-to-Concierge Estate Coverage',
    'eyebrow' => 'Concierge Partnerships',
    'subtitle' => 'We maintain daily relationships with Scotland’s finest five-star hotels, castle estates, and sporting resorts.',
    'items' => [],
])

@php
    $fromName = $page?->location?->name;

    if (empty($items)) {
        $items = [
            [
                'name' => 'The Balmoral Edinburgh',
                'location' => 'Princes Street · Edinburgh',
                'url' => route('site.book', array_filter(['from' => $fromName, 'to' => 'The Balmoral'])),
            ],
            [
                'name' => 'The Gleneagles Hotel',
                'location' => 'Auchterarder · Perthshire',
                'url' => ($fromName && $fromName !== 'Edinburgh Airport')
                    ? route('site.book', ['from' => $fromName, 'to' => 'Gleneagles Hotel'])
                    : url('/routes/edinburgh-airport-to-gleneagles'),
            ],
            [
                'name' => 'Old Course Hotel',
                'location' => 'St Andrews · Fife',
                'url' => ($fromName && $fromName !== 'Edinburgh Airport')
                    ? route('site.book', ['from' => $fromName, 'to' => 'Old Course Hotel'])
                    : url('/routes/edinburgh-airport-to-st-andrews'),
            ],
            [
                'name' => 'Cameron House',
                'location' => 'Loch Lomond · Dunbartonshire',
                'url' => route('site.enquiry', ['service' => 'transfer', 'subject' => ($fromName ? "{$fromName} to " : '').'Cameron House, Loch Lomond']).'#quote-form',
            ],
            [
                'name' => 'The Fife Arms',
                'location' => 'Braemar · Royal Deeside',
                'url' => route('site.enquiry', ['service' => 'tour', 'subject' => ($fromName ? "{$fromName} to " : '').'The Fife Arms, Braemar']).'#quote-form',
            ],
            [
                'name' => 'Inverlochy Castle',
                'location' => 'Fort William · Highlands',
                'url' => route('site.enquiry', ['service' => 'tour', 'subject' => ($fromName ? "{$fromName} to " : '').'Inverlochy Castle, Fort William']).'#quote-form',
            ],
            [
                'name' => 'Waldorf Astoria Caledonian',
                'location' => 'West End · Edinburgh',
                'url' => route('site.enquiry', ['service' => 'transfer', 'subject' => ($fromName ? "{$fromName} to " : '').'Waldorf Astoria Caledonian, Edinburgh']).'#quote-form',
            ],
            [
                'name' => 'Prestonfield House',
                'location' => 'Priestfield Road · Edinburgh',
                'url' => route('site.enquiry', ['service' => 'transfer', 'subject' => ($fromName ? "{$fromName} to " : '').'Prestonfield House, Edinburgh']).'#quote-form',
            ],
        ];
    }
@endphp

<section class="band partners-section">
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

        <div class="partners-grid">
            @foreach ($items as $item)
                <a href="{{ $item['url'] ?? '/partners' }}" class="partner-card">
                    <div class="partner-card-top">
                        <span class="partner-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M3 21h18M3 7v14M21 7v14M6 7V3h12v4M9 11v4M15 11v4"/></svg>
                        </span>
                        <span class="partner-arrow">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                        </span>
                    </div>
                    <strong class="partner-name">{{ $item['name'] }}</strong>
                    <span class="partner-location">{{ $item['location'] ?? 'Scotland' }}</span>
                </a>
            @endforeach
        </div>
    </div>
</section>

