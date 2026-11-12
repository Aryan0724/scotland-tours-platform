@props(['heading' => 'Uncompromising Poise on Every Mile', 'eyebrow' => 'The Caledonian Standard', 'subtitle' => 'Every detail—from tyre tread checks to chilled glass Deeside water—is governed by strict dispatch protocol.', 'items' => []])
<section class="band sovereign-standards" aria-label="What you can count on">
    <div class="wrap">
        <div class="section-header-center">
            @if ($eyebrow)<span class="section-eyebrow">{{ $eyebrow }}</span>@endif
            @if ($heading)<h2 class="section-headline">{{ $heading }}</h2>@endif
            @if ($subtitle)<p class="section-subtitle">{{ $subtitle }}</p>@endif
        </div>

        <div class="standards-grid">
            @foreach ($items as $item)
                <div class="standard-card">
                    <div class="standard-icon-box">
                        <svg class="standard-svg" aria-hidden="true" width="22" height="22">
                            <use href="#i-{{ $item['icon'] ?? 'check' }}"/>
                        </svg>
                    </div>
                    <h3 class="standard-title">{{ $item['title'] ?? '' }}</h3>
                    @if (filled($item['text'] ?? null))
                        <p class="standard-text">{{ $item['text'] }}</p>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</section>
