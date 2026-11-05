@props(['page'])
<x-site.shell :page="$page">
    <x-site.page-hero :page="$page" scene="city" />
    @if ($page->partner && $page->partner->status === \App\Domain\Partner\Enums\PartnerStatus::Active)
        <x-site.booking-panel mode="transfer" :partner="$page->partner->booking_slug" :location="$page->partner->pickup_location_id" />
    @endif
    <x-filament-fabricator::page-blocks :blocks="$page->blocks ?? []" />
</x-site.shell>
