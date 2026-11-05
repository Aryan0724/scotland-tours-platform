@props(['page'])
@php
    $children = $page->children()->where('is_published', true)->where('show_in_listings', true)->orderBy('sort_order')->orderBy('title')->get();
@endphp
<x-site.shell :page="$page">
    <x-site.page-head :page="$page" />
    <x-filament-fabricator::page-blocks :blocks="$page->blocks ?? []" />
    @if ($children->isNotEmpty())
        <section class="band">
            <div class="wrap">
                <div class="listing">
                    @foreach ($children as $child)
                        <a class="listing-item" href="{{ $child->getUrl() }}">
                            <x-site.frame :image="$child->hero_image" :scene="['airport' => 'hero', 'tour' => 'loch', 'city' => 'city', 'route' => 'hero', 'article' => 'glen'][$child->layout] ?? 'hero'" :alt="$child->title" />
                            <span class="listing-text">
                                <b>{{ $child->title }}</b>
                                @if ($child->excerpt)<span class="muted small">{{ $child->excerpt }}</span>@endif
                                @if ($child->route_id && ($from = \App\Support\Site\SiteData::fromPrice($child->route_id)))<span class="small">From <b>{{ $from }}</b></span>@endif
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</x-site.shell>
