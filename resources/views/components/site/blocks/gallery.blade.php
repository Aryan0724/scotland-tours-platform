@props([
    'heading' => 'Across City, Loch & Aviation Apron',
    'eyebrow' => 'Photographic Dossier',
    'subtitle' => 'Real moments captured across our Edinburgh headquarters, Scottish Highlands expeditions, and castle ceremonies.',
    'items' => [],
])

<section class="band gallery-section">
    <div class="wrap">
        <div class="sovereign-section-head">
            @if ($eyebrow)
                <div class="sovereign-eyebrow">
                    <span class="sovereign-eyebrow-line"></span>
                    <span>{{ $eyebrow }}</span>
                </div>
            @endif
            @if ($heading)
                <h2 class="sovereign-title" style="color:#0D1F17 !important">{{ $heading }}</h2>
            @endif
            @if ($subtitle)
                <p class="sovereign-subtitle" style="color:#53675E !important">{{ $subtitle }}</p>
            @endif
        </div>

        @php
            $crestLogoUrl = !empty($site['logo_url']) ? $site['logo_url'] : \App\Support\Site\SiteData::imageUrl('images/logo.png');
        @endphp

        <div class="gallery-grid">
            @foreach ($items as $item)
                @php
                    $rawImg = $item['image_url'] ?? $item['image'] ?? null;
                    $imgUrl = $rawImg ? \App\Support\Site\SiteData::imageUrl($rawImg) : null;
                    $url = $item['link_url'] ?? null;
                @endphp
                <div class="gallery-card">
                    @if ($url)
                        <a href="{{ $url }}" class="gallery-card-inner">
                    @else
                        <div class="gallery-card-inner">
                    @endif

                        @if ($imgUrl)
                            <img src="{{ $imgUrl }}" alt="{{ $item['title'] ?? 'Gallery image' }}" loading="lazy" class="gallery-img">
                        @else
                            <div class="gallery-fallback">
                                @if ($crestLogoUrl)
                                    <img src="{{ $crestLogoUrl }}" alt="{{ $site['name'] ?? 'Scotland Tours' }}" class="gallery-fallback-logo" loading="lazy" decoding="async">
                                @else
                                    <svg class="gallery-fallback-icon" viewBox="0 0 24 24"><use href="#i-crest"/></svg>
                                @endif
                            </div>
                        @endif

                        <div class="gallery-overlay">
                            <div class="gallery-overlay-content">
                                <span class="gallery-item-title">{{ $item['title'] ?? '' }}</span>
                                @if (!empty($item['caption']))
                                    <span class="gallery-item-caption">{{ $item['caption'] }}</span>
                                @endif
                            </div>
                            <span class="gallery-arrow">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                            </span>
                        </div>

                    @if ($url)
                        </a>
                    @else
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</section>

