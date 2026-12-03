@props([
    'heading' => 'What Our Guests Value',
    'eyebrow' => 'Chauffeur Standards',
    'subtitle' => 'Executive airport transfers and private Highland tours delivered with transparent fixed pricing and licensed chauffeurs.',
    'items' => [],
])

@php
    if (empty($items)) {
        $dbReviews = \App\Support\Site\SiteData::reviews(6, 4);
        if ($dbReviews->isNotEmpty()) {
            $items = $dbReviews->map(fn (\App\Domain\Content\Models\Review $r) => [
                'name' => $r->author_name,
                'location' => $r->author_location ?? 'Scotland',
                'rating' => $r->rating,
                'text' => $r->body,
                'service' => 'Verified Booking',
            ])->all();
        }
    }
@endphp

@if (count($items))
<section class="band testimonials-section">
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

        <div class="testimonials-grid">
            @foreach ($items as $item)
                <div class="testimonial-card">
                    <div class="testimonial-header">
                        <div class="testimonial-stars">
                            @for ($i = 0; $i < (int) ($item['rating'] ?? 5); $i++)
                                <svg class="star-icon" viewBox="0 0 24 24">
                                    <use href="#i-star" />
                                </svg>
                            @endfor
                        </div>
                        @if (!empty($item['service']))
                            <span class="testimonial-service-tag">{{ $item['service'] }}</span>
                        @endif
                    </div>

                    <blockquote class="testimonial-body">
                        &ldquo;{{ $item['text'] }}&rdquo;
                    </blockquote>

                    <div class="testimonial-author">
                        <div class="testimonial-avatar">
                            <span>{{ strtoupper(substr($item['name'] ?? 'C', 0, 1)) }}</span>
                        </div>
                        <div class="testimonial-meta">
                            <strong class="testimonial-name">{{ $item['name'] }}</strong>
                            <span class="testimonial-location">{{ $item['location'] ?? 'Client' }}</span>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif