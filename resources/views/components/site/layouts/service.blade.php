@props(['page'])
<x-site.shell :page="$page">
    <x-site.page-hero :page="$page" scene="estate" />

    <x-filament-fabricator::page-blocks :blocks="$page->blocks ?? []" />
</x-site.shell>
