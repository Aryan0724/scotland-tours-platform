@props(['heading' => '', 'text' => null, 'button_label' => 'Request a tailored quote', 'button_url' => null, 'show_phone' => true])
@php
    $crestLogoUrl = !empty($site['logo_url']) ? $site['logo_url'] : \App\Support\Site\SiteData::imageUrl('images/logo.png');
@endphp
<section class="band conversion-hub-section" aria-label="Book or enquire">
    <div class="wrap">
        <div class="conversion-box">
            <div class="conversion-content">
                <span class="conversion-eyebrow">Direct Dispatch · 24/7</span>
                <h2 class="conversion-title">{{ html_entity_decode((string) $heading, ENT_QUOTES, 'UTF-8') }}</h2>
                @if ($text)<p class="conversion-text">{{ html_entity_decode((string) $text, ENT_QUOTES, 'UTF-8') }}</p>@endif
                <div class="conversion-acts">
                    <a class="btn btn-sovereign lg" href="{{ $button_url ?: route('site.enquiry') }}">
                        <span class="label">{{ html_entity_decode((string) $button_label, ENT_QUOTES, 'UTF-8') }}</span>
                        <svg class="arrow" aria-hidden="true"><use href="#i-arrow"/></svg>
                    </a>
                    @if ($show_phone && ($site['phone'] ?? null))
                        <a class="btn ghost lg conversion-phone-btn" href="tel:{{ preg_replace('/[^0-9+]/', '', $site['phone']) }}">
                            <svg class="phone-svg" aria-hidden="true" width="18" height="18"><use href="#i-phone"/></svg>
                            <span class="label">{{ $site['phone'] }}</span>
                        </a>
                    @endif
                </div>
            </div>
            <div class="conversion-crest-watermark" aria-hidden="true">
                @if ($crestLogoUrl)
                    <img src="{{ $crestLogoUrl }}" alt="" class="conversion-crest-img" loading="lazy" decoding="async">
                @else
                    <svg width="220" height="220" viewBox="0 0 64 64"><use href="#i-crest"/></svg>
                @endif
            </div>
        </div>
    </div>
</section>
