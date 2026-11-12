@props([
    'heading' => 'Trusted Across Five Continents',
    'eyebrow' => 'Verified Client Praise',
    'subtitle' => 'Over 15,000 fixed-fare journeys executed across Scotland with 98% on-time dispatch.',
    'items' => [],
])

@php
    if (empty($items)) {
        $items = [
            ['name' => 'James Thornton', 'location' => 'Mayfair, London', 'rating' => 5, 'text' => 'Absolutely impeccable service from Signature FBO straight to Gleneagles. The S-Class cabin was silent and our chauffeur handled four trunks effortlessly.', 'service' => 'Private Aviation'],
            ['name' => 'Claire MacPherson', 'location' => 'New Town, Edinburgh', 'rating' => 5, 'text' => 'Coordinated five vehicles for our castle wedding in East Lothian. Dressed in silver ribbons, arriving ahead of timeline with reassuring calm.', 'service' => 'Castle Wedding'],
            ['name' => 'Henrik Björnsson', 'location' => 'Stockholm, Sweden', 'rating' => 5, 'text' => 'Our three-day Glen Coe and Skye Range Rover expedition felt like an editorial documentary. Far beyond a standard tour driver.', 'service' => 'Highland Tour'],
            ['name' => 'Priya Kapoor', 'location' => 'Mumbai, India', 'rating' => 5, 'text' => 'Two-day investor roadshow spanning Edinburgh, Stirling and Glasgow. Every boardroom handover happened to the second with onboard 5G working throughout.', 'service' => 'Corporate Roadshow'],
            ['name' => 'Robert Mackenzie', 'location' => 'Cults, Aberdeen', 'rating' => 5, 'text' => 'BA1442 was diverted and delayed 95 minutes into Edinburgh. Dispatch kept our chauffeur on standby with zero extra charge or phone hassle.', 'service' => 'Airport Transfer'],
            ['name' => 'Sophie Laurent', 'location' => 'Paris, France', 'rating' => 5, 'text' => 'Transfers to the Old Course Hotel St Andrews with four hard golf travel bags fit effortlessly inside their extra-long V-Class.', 'service' => 'Golf Transfer'],
        ];
    }
@endphp

<section class="band testimonials-section">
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

        <div class="testimonials-grid">
            @foreach ($items as $item)
                <div class="testimonial-card">
                    <div class="testimonial-header">
                        <div class="testimonial-stars">
                            @for ($i = 0; $i < (int) ($item['rating'] ?? 5); $i++)
                                <svg class="star-icon" viewBox="0 0 24 24"><use href="#i-star"/></svg>
                            @endfor
                        </div>
                        @if (!empty($item['service']))
                            <span class="testimonial-service-tag">{{ $item['service'] }}</span>
                        @endif
                    </div>

                    <blockquote class="testimonial-body">
                        &ldquo;{{ $item['text'] }}&rdquo;
                    </blockquote>

                    <div class="testimonial-author">
                        <div class="testimonial-avatar">
                            <span>{{ strtoupper(substr($item['name'] ?? 'C', 0, 1)) }}</span>
                        </div>
                        <div class="testimonial-meta">
                            <strong class="testimonial-name">{{ $item['name'] }}</strong>
                            <span class="testimonial-location">{{ $item['location'] ?? 'Client' }}</span>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

