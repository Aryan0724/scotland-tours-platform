@props([
    'heading' => '24/7 Edinburgh Concierge & Dispatch',
    'eyebrow' => 'Always On Duty',
    'subtitle' => 'Speak directly with our Edinburgh route controllers stationed at Charlotte Square.',
    'cards' => [],
])

@php
    if (empty($cards)) {
        $phone = !empty($site['phone']) ? $site['phone'] : '+44 131 555 0199';
        $phoneTel = preg_replace('/[^0-9+]/', '', (string) $phone);
        $email = !empty($site['email']) ? $site['email'] : 'concierge@scotlandtours.co.uk';
        $address = !empty($site['address']) ? $site['address'] : '24 Charlotte Square, Edinburgh, EH2 4ET';
        $waClean = $site['whatsapp_clean'] ?? null;

        $cards = array_values(array_filter([
            [
                'title' => '24/7 Dispatch Control',
                'subtitle' => 'Immediate Flight & Booking Assistance',
                'detail' => $phone,
                'icon' => 'phone',
                'url' => 'tel:' . $phoneTel,
            ],
            [
                'title' => 'VIP Concierge & Enquiries',
                'subtitle' => 'Tailored Tours, Weddings & Accounts',
                'detail' => $email,
                'icon' => 'mail',
                'url' => 'mailto:' . $email,
            ],
            [
                'title' => 'Edinburgh Operations HQ',
                'subtitle' => 'Stationed in New Town Diplomatic Quarter',
                'detail' => $address,
                'icon' => 'map-pin',
                'url' => 'https://maps.google.com/?q=' . urlencode((string) $address),
            ],
            $waClean ? [
                'title' => 'Instant WhatsApp Chauffeur Link',
                'subtitle' => 'Live Flight Telemetry Updates',
                'detail' => 'Start Chauffeur Chat',
                'icon' => 'chat',
                'url' => 'https://wa.me/' . $waClean,
            ] : null,
        ]));
    }
@endphp

<section class="band contact-cards-section">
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

        <div class="contact-cards-grid">
            @foreach ($cards as $c)
                <a href="{{ $c['url'] ?? '#' }}" class="contact-card" @if(str_starts_with($c['url'] ?? '', 'http')) target="_blank" rel="noopener" @endif>
                    <div class="contact-card-icon-wrap">
                        <svg class="contact-card-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            @if (($c['icon'] ?? '') === 'phone')
                                <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
                            @elseif (($c['icon'] ?? '') === 'mail')
                                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/>
                            @elseif (($c['icon'] ?? '') === 'map-pin')
                                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>
                            @else
                                <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>
                            @endif
                        </svg>
                    </div>
                    <div class="contact-card-info">
                        <h3 class="contact-card-title">{{ $c['title'] }}</h3>
                        <p class="contact-card-sub">{{ $c['subtitle'] ?? '' }}</p>
                        <strong class="contact-card-detail">{{ $c['detail'] }}</strong>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</section>

