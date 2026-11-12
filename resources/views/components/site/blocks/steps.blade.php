@props(['heading' => 'How Your Scottish Chauffeur Works', 'eyebrow' => 'Effortless Reservation', 'items' => []])
<section class="band steps-section" aria-label="How it works">
    <div class="wrap">
        <div class="section-header-center">
            @if ($eyebrow)<span class="section-eyebrow">{{ $eyebrow }}</span>@endif
            @if ($heading)<h2 class="section-headline">{{ $heading }}</h2>@endif
        </div>

        <div class="steps-grid">
            @foreach ($items as $i => $item)
                <div class="step-card">
                    <span class="step-num">{{ sprintf('%02d', $i + 1) }}</span>
                    <h3 class="step-title">{{ $item['title'] ?? '' }}</h3>
                    @if (filled($item['text'] ?? null))
                        <p class="step-desc">{{ $item['text'] }}</p>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</section>
