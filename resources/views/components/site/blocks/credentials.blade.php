@props([
    'heading' => 'Credentials, Licences & Passenger Safety',
    'eyebrow' => 'Vetted Governance',
    'items' => [],
])

@php
    if (empty($items)) {
        $items = [
            ['icon' => 'shield', 'label' => 'Council Private Hire Licensed', 'desc' => 'City of Edinburgh & Glasgow Council plated executive vehicles inspected bi-annually.'],
            ['icon' => 'greet', 'label' => 'Enhanced PVG / Disclosure', 'desc' => 'Every chauffeur undergoes rigorous criminal record vetting prior to induction.'],
            ['icon' => 'card', 'label' => '£10M Public Hire Liability', 'desc' => 'Full hire & reward commercial passenger underwriting across Scotland and the UK.'],
            ['icon' => 'check', 'label' => 'RoSPA Gold Advanced Driving', 'desc' => 'Highland all-weather defensive driving certification across all senior chauffeurs.'],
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
                    <div class="credential-icon-wrap">
                        <svg class="credential-icon" viewBox="0 0 24 24"><use href="#i-crest"/></svg>
                    </div>
                    <strong class="credential-label">{{ $item['label'] }}</strong>
                    <p class="credential-desc">{{ $item['desc'] }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

