@props(['page'])
<x-site.shell :page="$page">
    <x-site.page-head :page="$page" :date="$page->published_at" />
    @if ($page->hero_image)<div class="wrap" style="margin-top:32px"><x-site.frame :image="$page->hero_image" :alt="$page->title" eager /></div>@endif
    <x-filament-fabricator::page-blocks :blocks="$page->blocks ?? []" />
</x-site.shell>
