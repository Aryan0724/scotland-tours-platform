@aware(['page'])
@props(['heading' => '', 'text' => null, 'image' => null, 'scene' => 'hero', 'caption' => null, 'show_booking' => true, 'booking_mode' => 'transfer'])
<section class="hero" aria-label="Introduction">
    <x-site.frame :image="$image" :scene="$scene" :caption="$caption" eager />
    <div class="hero-copy"><div class="wrap">
        <h1>{{ $heading }}</h1>
        @if ($text)<p>{{ $text }}</p>@endif
    </div></div>
</section>
@if ($show_booking)
    <x-site.booking-panel :mode="$booking_mode" :partner="$page?->partner?->booking_slug" :location="$page?->location_id" />
@endif
