@aware(['page'])
@props(['booking_mode' => 'transfer', 'heading' => null])
@if ($heading)<div class="wrap"><h2 class="section-title">{{ $heading }}</h2></div>@endif
<x-site.booking-panel :mode="$booking_mode" :partner="$page?->partner?->booking_slug" :location="$page?->location_id" />
