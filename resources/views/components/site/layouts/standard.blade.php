@props(['page'])
<x-site.shell :page="$page">
    <x-site.page-head :page="$page" />
    <x-filament-fabricator::page-blocks :blocks="$page->blocks ?? []" />
</x-site.shell>
