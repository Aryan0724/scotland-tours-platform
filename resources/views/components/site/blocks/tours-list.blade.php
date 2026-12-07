@props(['heading' => null, 'eyebrow' => 'Private Highland Expeditions', 'intro' => null, 'source' => 'pages', 'page_ids' => [], 'items' => []])
@php
    use App\Domain\Content\Models\Page;
    use App\Support\Site\SiteData;
    if ($source !== 'manual') {
        $pages = Page::query()->published()->where('layout', 'tour')
            ->when(filled($page_ids), fn ($q) => $q->whereIn('id', $page_ids), fn ($q) => $q->where('show_in_listings', true)->orderBy('sort_order'))
            ->get();
        if (filled($page_ids)) { $pages = $pages->sortBy(fn ($p) => array_search((string) $p->id, array_map('strval', $page_ids), true)); }
        $items = $pages->map(function (Page $p) {
            $facts = SiteData::tourFacts($p);
            $tourImage = $p->hero_image ?: match ($p->slug) {
                'speyside-whisky-trail' => 'images/landing/tour-speyside.jpg',
                'golf-st-andrews' => 'images/landing/tour-golf-st-andrews.jpg',
                default => 'images/landing/tour-loch-ness.jpg',
            };
            return [
                'title' => $p->title,
                'image' => $tourImage,
                'scene' => 'loch',
                'caption' => null,
                'tag' => null,
                'duration' => $facts['duration'] ?? null,
                'area' => $facts['area'] ?? null,
                'text' => $p->excerpt,
                'price_label' => $facts['price_label'] ?? null,
                'button_label' => 'Explore Tour Itinerary',
                'button_url' => $p->getUrl(),
            ];
        })->values()->all();
    }
@endphp

@if (count($items))
<section class="band tours-section" id="tours">
    <div class="wrap">
        <div class="sovereign-section-head">
            @if ($eyebrow)
                <div class="sovereign-eyebrow">
                    <span class="sovereign-eyebrow-line"></span>
                    <span>{{ $eyebrow }}</span>
                </div>
            @endif
            @if ($heading)
                <h2 class="sovereign-title">{{ $heading }}</h2>
            @endif
            @if ($intro)
                <p class="sovereign-subtitle">{{ $intro }}</p>
            @endif
        </div>

        <div class="tours-stack">
            @foreach ($items as $item)
                <article class="tour-item-card">
                    <div class="tour-frame-box">
                        <x-site.frame :image="$item['image'] ?? null" :scene="$item['scene'] ?? 'loch'" :caption="$item['caption'] ?? null" :tag="$item['tag'] ?? null" :alt="$item['title'] ?? ''" />
                    </div>
                    <div class="tour-info-box">
                        <div class="tour-facts-bar">
                            @if (filled($item['duration'] ?? null))
                                <span class="tour-fact-pill">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
                                    {{ $item['duration'] }}
                                </span>
                            @endif
                            @if (filled($item['area'] ?? null))
                                <span class="tour-fact-pill">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                                    {{ $item['area'] }}
                                </span>
                            @endif
                        </div>

                        <h3 class="tour-item-title">{{ $item['title'] ?? '' }}</h3>
                        @if (filled($item['text'] ?? null))
                            <p class="tour-item-desc">{{ $item['text'] }}</p>
                        @endif

                        <div class="tour-action-row">
                            <a href="{{ ($item['button_url'] ?? null) ?: route('site.enquiry', ['service' => 'tour', 'subject' => $item['title'] ?? null]) }}" class="btn btn-sovereign">
                                <span>{{ $item['button_label'] ?? 'Plan This Tour' }}</span>
                                <svg class="arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width: 16px; height: 16px;"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                            </a>
                            @if (filled($item['price_label'] ?? null))
                                <div class="tour-from-badge">
                                    <small>Private Chauffeur</small>
                                    <strong>{{ $item['price_label'] }}</strong>
                                </div>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif
