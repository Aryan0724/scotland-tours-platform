@props(['page'])
@php
    $hasHero = collect($page->blocks ?? [])->contains(fn ($b) => ($b['type'] ?? '') === 'hero');
    $children = $page->children()->where('is_published', true)->where('show_in_listings', true)->orderBy('sort_order')->orderBy('title')->get();
@endphp
<x-site.shell :page="$page">
    @if (! $hasHero)
        <x-site.page-head :page="$page" />
    @endif

    {{-- Render CMS Blocks for this Section page --}}
    <x-filament-fabricator::page-blocks :blocks="$page->blocks ?? []" />

    @if ($children->isNotEmpty())
        <section class="band section-children-band">
            <div class="wrap">
                <div class="sovereign-section-head">
                    <div class="sovereign-eyebrow">
                        <span class="sovereign-eyebrow-line"></span>
                        <span>Explore Category Portfolios</span>
                    </div>
                    <h2 class="sovereign-title">Specialised Offerings &amp; Destinations</h2>
                    <p class="sovereign-subtitle">Select a destination or service division below for detailed itineraries, vehicle allocations, and fixed fare tables.</p>
                </div>

                <div class="section-children-grid">
                    @foreach ($children as $child)
                        <a class="section-child-card" href="{{ $child->getUrl() }}">
                            <div class="section-child-frame">
                                <x-site.frame :image="$child->hero_image" :scene="['airport' => 'hero', 'tour' => 'loch', 'city' => 'city', 'route' => 'hero', 'article' => 'glen'][$child->layout] ?? 'hero'" :alt="$child->title" />
                                <span class="section-child-tag">{{ ucfirst($child->layout ?? 'Service') }}</span>
                            </div>
                            <div class="section-child-content">
                                <h3 class="section-child-title">{{ $child->title }}</h3>
                                @if ($child->excerpt)
                                    <p class="section-child-desc">{{ $child->excerpt }}</p>
                                @endif
                                <div class="section-child-footer">
                                    @if ($child->route_id && ($from = \App\Support\Site\SiteData::fromPrice($child->route_id)))
                                        <span class="section-child-price">From <strong>{{ $from }}</strong></span>
                                    @else
                                        <span class="section-child-price">Fixed bespoke rates</span>
                                    @endif
                                    <span class="section-child-btn">
                                        <span>View Details</span>
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                                    </span>
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</x-site.shell>
