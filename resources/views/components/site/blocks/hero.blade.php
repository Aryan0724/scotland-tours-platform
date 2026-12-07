@aware(['page'])
@props(['heading' => '', 'text' => null, 'image' => null, 'scene' => 'hero', 'caption' => null, 'show_booking' => true, 'booking_mode' => 'transfer'])
@php
    $heroImage = $image ?: 'images/landing/hero-glencoe.jpg';
    $isHome = ($page?->layout === 'home' || $page?->slug === '/' || $page?->slug === '' || blank($page));
@endphp
<section class="hero sovereign-hero" aria-label="Introduction">
    <div class="hero-media-wrap">
        <x-site.frame :image="$heroImage" :scene="$scene" :caption="$caption" eager class="hero-frame" />
        <div class="hero-scrim"></div>
    </div>
    <div class="hero-copy">
        <div class="wrap">
            <div class="hero-badge">
                <span class="badge-icon-box">
                    <svg class="badge-svg" width="13" height="13" aria-hidden="true"><use href="#i-shield"/></svg>
                </span>
                <span class="badge-txt">Council-Licensed Scottish Chauffeurs</span>
            </div>
            <h1>{{ $heading }}</h1>
            @if ($text)<p class="hero-desc">{{ $text }}</p>@endif

            @if ($show_booking)
                <div class="hero-console-slot">
                    <x-site.booking-panel :mode="$booking_mode" :partner="$page?->partner?->booking_slug" :location="$page?->location_id" />
                </div>
            @endif
        </div>
    </div>
</section>

@if ($isHome)
    {{-- Marquee Credentials Ticker --}}
    <div class="marquee-ribbon" aria-hidden="true">
        <div class="marquee-track">
            <span>COUNCIL-LICENSED CHAUFFEURS</span> <span class="sep">★</span>
            <span>LIVE FLIGHT TRACKING</span> <span class="sep">★</span>
            <span>FIXED VAT-INCLUSIVE FARES</span> <span class="sep">★</span>
            <span>EDINBURGH &amp; GLASGOW AIRPORTS</span> <span class="sep">★</span>
            <span>ST ANDREWS &amp; GLENEAGLES</span> <span class="sep">★</span>
            <span>PRIVATE HIGHLAND TOURS</span> <span class="sep">★</span>
            <span>60 MIN COMPLIMENTARY WAIT</span> <span class="sep">★</span>
            <span>COUNCIL-LICENSED CHAUFFEURS</span> <span class="sep">★</span>
            <span>LIVE FLIGHT TRACKING</span> <span class="sep">★</span>
            <span>FIXED VAT-INCLUSIVE FARES</span> <span class="sep">★</span>
            <span>EDINBURGH &amp; GLASGOW AIRPORTS</span> <span class="sep">★</span>
            <span>ST ANDREWS &amp; GLENEAGLES</span> <span class="sep">★</span>
            <span>PRIVATE HIGHLAND TOURS</span> <span class="sep">★</span>
            <span>60 MIN COMPLIMENTARY WAIT</span> <span class="sep">★</span>
        </div>
    </div>

    {{-- Operational Service Standards Banner --}}
    <section class="stats-banner" aria-label="Service guarantees">
        <div class="wrap">
            <div class="stats-grid">
                <div class="stat-col">
                    <span class="stat-num">100<small>%</small></span>
                    <span class="stat-lbl">Fixed Fares Up Front</span>
                </div>
                <div class="stat-col">
                    <span class="stat-num">60<small>m</small></span>
                    <span class="stat-lbl">Free Airport Waiting</span>
                </div>
                <div class="stat-col">
                    <span class="stat-num">24<small>h</small></span>
                    <span class="stat-lbl">Free Cancellation</span>
                </div>
                <div class="stat-col">
                    <span class="stat-num">24/7</span>
                    <span class="stat-lbl">Live Flight Tracking</span>
                </div>
            </div>
        </div>
    </section>
@endif
