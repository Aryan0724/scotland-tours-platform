@props([
    'heading' => 'Vetted Drivers, Licensed Vehicles & Full Cover',
    'eyebrow' => 'Licensing & Safety',
    'items' => [],
])

@php
    $crestLogoUrl = !empty($site['logo_url']) ? $site['logo_url'] : \App\Support\Site\SiteData::imageUrl('images/logo.png');

    if (empty($items)) {
        $items = [
            ['icon' => 'shield', 'label' => 'Council Private Hire Licensed', 'desc' => 'Plated and inspected under City of Edinburgh and Scottish local authority private hire regulations.'],
            ['icon' => 'greet', 'label' => 'PVG & Background Checked', 'desc' => 'Every chauffeur completes enhanced disclosure checks and reference verification before driving for guests.'],
            ['icon' => 'card', 'label' => '£10M Public Liability Cover', 'desc' => 'Comprehensive hire-and-reward commercial passenger insurance across Scotland and the UK.'],
            ['icon' => 'check', 'label' => 'Advanced All-Weather Driving', 'desc' => 'Experienced drivers trained for Scottish Highland single-track roads and winter conditions.'],
        ];
    }
@endphp

<section class="band credentials-section">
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
        </div>

        <div class="credentials-grid">
            @foreach ($items as $item)
                <div class="credential-card">
                    <div class="credential-icon-wrap{{ $crestLogoUrl ? ' has-logo' : '' }}">
                        @if ($crestLogoUrl)
                            <img src="{{ $crestLogoUrl }}" alt="{{ $site['name'] ?? 'Scotland Tours' }}" class="credential-logo-img" loading="lazy" decoding="async">
                        @else
                            <svg class="credential-icon" viewBox="0 0 24 24"><use href="#i-crest"/></svg>
                        @endif
                    </div>
                    <strong class="credential-label">{{ $item['label'] }}</strong>
                    <p class="credential-desc">{{ $item['desc'] }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

