@props(['heading' => null, 'items' => []])
<section class="band" style="padding-top:0">
    <div class="wrap">
        <div class="card card-pad stack steps-card">
            @if ($heading)<h2 class="h3">{{ $heading }}</h2>@endif
            <ol class="ways">
                @foreach ($items as $item)
                    <li><div><b>{{ $item['title'] ?? '' }}</b>@if (filled($item['text'] ?? null))<p class="small muted">{{ $item['text'] }}</p>@endif</div></li>
                @endforeach
            </ol>
        </div>
    </div>
</section>
