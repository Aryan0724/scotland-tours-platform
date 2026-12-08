@php
    $brandName = config('app.name', 'Scotland Tours');
    $logoUrl = null;

    try {
        $business = app(\App\Settings\BusinessSettings::class);
        if (filled($business->name)) {
            $brandName = $business->name;
        }
        if (filled($business->logo_path)) {
            $fullPath = storage_path('app/public/'.$business->logo_path);
            $version = is_file($fullPath) ? '?v='.filemtime($fullPath) : '';
            $logoUrl = asset('storage/'.$business->logo_path).$version;
        }
    } catch (\Throwable) {
        // Settings may not be migrated yet.
    }

    if ($logoUrl === null && is_file(public_path('images/logo.png'))) {
        $logoUrl = asset('images/logo.png').'?v='.filemtime(public_path('images/logo.png'));
    }
@endphp

<div class="st-brand-lockup">
    @if ($logoUrl)
        <span class="st-brand-img-wrap">
            <img src="{{ $logoUrl }}" alt="{{ $brandName }}" class="st-brand-img">
        </span>
    @else
        <div class="st-brand-mark">
            <svg width="20" height="20" viewBox="0 0 64 64" fill="none" aria-hidden="true">
                <circle cx="32" cy="32" r="29" stroke="currentColor" stroke-width="2" opacity="0.85" fill="none"/>
                <circle cx="32" cy="32" r="25" stroke="currentColor" stroke-width="1" opacity="0.4" fill="none"/>
                <path d="M32 45C29 45 27 42 27 38C27 35 28.5 32.5 30.5 30.5L29 26.5L32 28.5L35 26.5L33.5 30.5C35.5 32.5 37 35 37 38C37 42 35 45 32 45Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round" fill="none"/>
                <path d="M28.5 27C23 25 18.5 20.5 18 14.5M23.5 23.5L21 17.5M26 25.5L25.5 20" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
                <path d="M35.5 27C41 25 45.5 20.5 46 14.5M40.5 23.5L43 17.5M38 25.5L38.5 20" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
                <path d="M32 10L33.2 13.4H36.8L33.9 15.5L35 19L32 16.9L29 19L30.1 15.5L27.2 13.4H30.8L32 10Z" fill="currentColor"/>
            </svg>
        </div>
        <div class="st-brand-text">
            <span class="st-brand-name">{{ $brandName }}</span>
            <span class="st-brand-sub">Operations Console</span>
        </div>
    @endif
</div>
