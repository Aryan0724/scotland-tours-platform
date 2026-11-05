@props(['page'])
<x-site.shell :page="$page">
    <x-site.page-hero :page="$page" scene="city" />

    <x-filament-fabricator::page-blocks :blocks="$page->blocks ?? []" />
</x-site.shell>
