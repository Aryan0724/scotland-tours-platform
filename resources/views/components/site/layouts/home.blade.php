@props(['page'])
<x-site.shell :page="$page">
    <x-filament-fabricator::page-blocks :blocks="$page->blocks ?? []" />
</x-site.shell>
