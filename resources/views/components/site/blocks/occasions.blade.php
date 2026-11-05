@props(['items' => []])
<section aria-label="Occasions">
    <div class="occasions">
        @foreach ($items as $item)
            <article class="occ">
                <x-site.frame :image="$item['image'] ?? null" :scene="$item['scene'] ?? 'estate'" :caption="$item['caption'] ?? null" :alt="$item['title'] ?? ''" />
                <div class="txt">
                    <h3>{{ $item['title'] ?? '' }}</h3>
                    @if (filled($item['text'] ?? null))<p>{{ $item['text'] }}</p>@endif
                    @if (filled($item['points'] ?? null))<ul>@foreach ($item['points'] as $point)<li>{{ $point }}</li>@endforeach</ul>@endif
                    <div><x-site.button variant="ghost" :label="$item['button_label'] ?? null" :url="($item['button_url'] ?? null) ?: route('site.enquiry')" /></div>
                </div>
            </article>
        @endforeach
    </div>
</section>
