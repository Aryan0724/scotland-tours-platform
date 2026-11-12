@props(['heading' => 'Frequently Asked Questions', 'eyebrow' => 'Dispatch Intelligence', 'items' => []])
<section class="band faq-section" id="faq" aria-label="Frequently asked questions">
    <div class="wrap">
        <div class="section-header-center">
            @if ($eyebrow)<span class="section-eyebrow">{{ $eyebrow }}</span>@endif
            @if ($heading)<h2 class="section-headline">{{ $heading }}</h2>@endif
        </div>

        <div class="faq-container">
            @foreach ($items as $item)
                <details class="faq-item" @if ($loop->first) open @endif>
                    <summary class="faq-question">
                        <span>{{ $item['question'] ?? '' }}</span>
                        <svg class="faq-chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                    </summary>
                    <div class="faq-answer">
                        <p>{!! nl2br(e($item['answer'] ?? '')) !!}</p>
                    </div>
                </details>
            @endforeach
        </div>
    </div>
</section>
