@props(['heading' => null, 'items' => []])
{{-- The page's FAQ structured data is added in the head from these items (Page::getDynamicSEOData). --}}
<section class="band" id="faq">
    <div class="wrap">
        @if ($heading)<div class="head"><h2>{{ $heading }}</h2></div>@endif
        <div class="faq">
            @foreach ($items as $item)
                <details @if ($loop->first) open @endif><summary>{{ $item['question'] ?? '' }}</summary><p>{!! nl2br(e($item['answer'] ?? '')) !!}</p></details>
            @endforeach
        </div>
    </div>
</section>
