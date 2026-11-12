@props([
    'heading' => 'Ceremonial & Executive Occasions',
    'eyebrow' => 'Tailored Chauffeur Orchestration',
    'subtitle' => 'From historic Scottish castle weddings to corporate investor roadshows, every detail is timed to the minute.',
    'items' => [],
])

<section class="band occasions-section" aria-label="Occasions">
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
            @if ($subtitle)
                <p class="sovereign-subtitle">{{ $subtitle }}</p>
            @endif
        </div>

        <div class="occasions-grid">
            @foreach ($items as $item)
                <article class="occasion-card">
                    <div class="occasion-frame">
                        <x-site.frame :image="$item['image'] ?? null" :scene="$item['scene'] ?? 'estate'" :caption="$item['caption'] ?? null" :alt="$item['title'] ?? ''" />
                    </div>
                    <div class="occasion-content">
                        <h3 class="occasion-title">{{ $item['title'] ?? '' }}</h3>
                        @if (filled($item['text'] ?? null))
                            <p class="occasion-text">{{ $item['text'] }}</p>
                        @endif
                        @if (filled($item['points'] ?? null))
                            <ul class="occasion-points">
                                @foreach ($item['points'] as $point)
                                    <li>
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                                        <span>{{ $point }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                        <div class="occasion-action">
                            <a href="{{ ($item['button_url'] ?? null) ?: route('site.enquiry') }}" class="btn btn-sovereign">
                                <span>{{ $item['button_label'] ?? 'Plan This Occasion' }}</span>
                                <svg class="arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width: 16px; height: 16px;"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
