@props(['heading' => null, 'intro' => null, 'items' => []])
<section class="band" id="cars">
    <div class="wrap">
        @if ($heading || $intro)<div class="head">@if ($heading)<h2>{{ $heading }}</h2>@endif @if ($intro)<p>{{ $intro }}</p>@endif</div>@endif
        <div class="cars">
            @foreach ($items as $item)
                <article class="car">
                    <x-site.frame :image="$item['image'] ?? null" :scene="$item['scene'] ?? 'car1'" :caption="$item['caption'] ?? null" :tag="$item['tag'] ?? null" :alt="$item['title'] ?? ''" />
                    <div class="top-line"><h3>{{ $item['title'] ?? '' }}</h3>@if (filled($item['rate'] ?? null))<span class="rate">{{ $item['rate'] }}</span>@endif</div>
                    @if (filled($item['text'] ?? null))<p>{{ $item['text'] }}</p>@endif
                    @if (filled($item['specs'] ?? null))<div class="spec">@foreach ($item['specs'] as $s)<span>{{ $s }}</span>@endforeach</div>@endif
                    <div class="foot"><a class="link" href="{{ route('site.book') }}">Get a price <svg aria-hidden="true"><use href="#i-arrow"/></svg></a></div>
                </article>
            @endforeach
        </div>
    </div>
</section>
