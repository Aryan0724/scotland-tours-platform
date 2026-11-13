@props([
    'heading' => null,
    'eyebrow' => null,
    'badge' => null,
    'body' => '',
    'image' => null,
    'scene' => 'drivers',
    'caption' => null,
    'image_side' => 'left',
    'button_label' => null,
    'button_url' => null,
])

<section class="band editorial-split-section">
    <div class="wrap drivers @if ($image_side === 'right') flip @endif">
        <div class="editorial-image-box">
            <x-site.frame :image="$image" :scene="$scene" :caption="$caption" :alt="$heading ?? ''" />
            @if ($badge)
                <div class="editorial-badge">{{ $badge }}</div>
            @endif
        </div>
        <div class="txt prose editorial-content">
            @if ($eyebrow)
                <div class="sovereign-eyebrow">
                    <span class="sovereign-eyebrow-line"></span>
                    <span>{{ $eyebrow }}</span>
                </div>
            @endif
            @if ($heading)
                <h2 class="sovereign-title" style="margin-bottom: 20px;">{{ $heading }}</h2>
            @endif
            <div class="editorial-body">
                {!! \App\Support\Site\RichText::render($body) !!}
            </div>
            @if ($button_label && $button_url)
                <div style="margin-top: 28px;">
                    <a href="{{ $button_url }}" class="btn btn-sovereign">
                        <span>{{ html_entity_decode((string) $button_label, ENT_QUOTES, 'UTF-8') }}</span>
                        <svg class="arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width: 16px; height: 16px;"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                    </a>
                </div>
            @endif
        </div>
    </div>
</section>
