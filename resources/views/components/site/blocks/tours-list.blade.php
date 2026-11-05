@props(['heading' => null, 'intro' => null, 'source' => 'pages', 'page_ids' => [], 'items' => []])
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
            return ['title' => $p->title, 'image' => $p->hero_image, 'scene' => 'loch', 'caption' => null, 'tag' => null,
                'duration' => $facts['duration'] ?? null, 'area' => $facts['area'] ?? null, 'text' => $p->excerpt,
                'price_label' => $facts['price_label'] ?? null, 'button_label' => 'See this tour', 'button_url' => $p->getUrl()];
        })->values()->all();
    }
@endphp
@if (count($items))
<section class="band tours" id="tours">
    <div class="wrap">
        @if ($heading || $intro)<div class="head">@if ($heading)<h2>{{ $heading }}</h2>@endif @if ($intro)<p>{{ $intro }}</p>@endif</div>@endif
        <div>
            @foreach ($items as $item)
                <article class="tour">
                    <x-site.frame :image="$item['image'] ?? null" :scene="$item['scene'] ?? 'loch'" :caption="$item['caption'] ?? null" :tag="$item['tag'] ?? null" :alt="$item['title'] ?? ''" />
                    <div class="txt">
                        <h3>{{ $item['title'] ?? '' }}</h3>
                        @if (filled($item['duration'] ?? null) || filled($item['area'] ?? null))
                            <div class="facts">
                                @if (filled($item['duration'] ?? null))<span><svg aria-hidden="true"><use href="#i-clock"/></svg>{{ $item['duration'] }}</span>@endif
                                @if (filled($item['area'] ?? null))<span><svg aria-hidden="true"><use href="#i-pin"/></svg>{{ $item['area'] }}</span>@endif
                            </div>
                        @endif
                        @if (filled($item['text'] ?? null))<p>{{ $item['text'] }}</p>@endif
                        <div class="cta">
                            <x-site.button :label="$item['button_label'] ?? 'Plan this tour'" :url="($item['button_url'] ?? null) ?: route('site.enquiry', ['service' => 'tour', 'subject' => $item['title'] ?? null])" />
                            @if (filled($item['price_label'] ?? null))<span class="from">{{ $item['price_label'] }}</span>@endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif
