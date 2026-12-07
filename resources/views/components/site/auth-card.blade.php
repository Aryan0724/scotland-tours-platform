@props(['title', 'intro' => null])
@php
    $crestLogoUrl = !empty($site['logo_url']) ? $site['logo_url'] : \App\Support\Site\SiteData::imageUrl('images/logo.png');
@endphp
<x-site.shell :title="$title" noindex :bare="true">
<div class="auth-split">
    {{-- Left Editorial Showcase Panel --}}
    <aside class="auth-editorial">
        <img src="{{ asset('images/editorial/highlands-autumn.png') }}" alt="Scottish Highlands executive chauffeur route" class="auth-bg-img">
        <div class="auth-overlay"></div>

        <div class="auth-editorial-top">
            <a href="{{ url('/') }}" class="auth-brand-link">
                <div class="auth-crest-wrap{{ $crestLogoUrl ? ' has-logo' : '' }}">
                    @if ($crestLogoUrl)
                        <img src="{{ $crestLogoUrl }}" alt="{{ $site['name'] ?? 'Scotland Tours' }}" class="auth-crest-img">
                    @else
                        <svg class="auth-crest-svg" aria-hidden="true"><use href="#i-crest"/></svg>
                    @endif
                </div>
                <div class="auth-brand-text">
                    <span class="auth-brand-name">Scotland Tours</span>
                    <span class="auth-brand-sub">Executive Chauffeurs &amp; Highland Tours</span>
                </div>
            </a>
        </div>

        <div class="auth-editorial-middle">
            <div class="auth-badge">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                <span>Scottish PHV Licensed Operations Desk</span>
            </div>
            <h2 class="auth-editorial-title">Your Scottish journeys, managed in one place.</h2>
            <p class="auth-editorial-desc">Review upcoming transfers, update pickup notes, manage bookings online, and download instant VAT receipts.</p>

            <div class="auth-stats-grid">
                <div class="auth-stat-item">
                    <strong>24/7 Dispatch</strong>
                    <span>Edinburgh · Glasgow · Aberdeen</span>
                </div>
                <div class="auth-stat-item">
                    <strong>RoSPA Gold</strong>
                    <span>Checked &amp; insured fleet</span>
                </div>
            </div>
        </div>

        <div class="auth-editorial-bottom">
            <span>&copy; {{ now()->year }} Scotland Tours</span>
            <a href="{{ url('/') }}" class="auth-back-link">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
                Back to website
            </a>
        </div>
    </aside>

    {{-- Right Form Panel --}}
    <main class="auth-main">
        <div class="auth-mobile-header">
            <a href="{{ url('/') }}" class="auth-brand-link-mobile">
                <div class="auth-crest-wrap-mobile{{ $crestLogoUrl ? ' has-logo' : '' }}">
                    @if ($crestLogoUrl)
                        <img src="{{ $crestLogoUrl }}" alt="{{ $site['name'] ?? 'Scotland Tours' }}" class="auth-crest-img-mobile">
                    @else
                        <svg class="auth-crest-svg-mobile" aria-hidden="true"><use href="#i-crest"/></svg>
                    @endif
                </div>
                <div>
                    <b>Scotland Tours</b>
                    <small>Executive Chauffeurs</small>
                </div>
            </a>
            <a href="{{ url('/') }}" class="auth-back-link-mobile">Website &rarr;</a>
        </div>

        <div class="auth-card-box">
            <div class="auth-card-header">
                <h1 class="auth-card-title">{{ $title }}</h1>
                @if ($intro)<p class="auth-card-desc">{{ $intro }}</p>@endif
            </div>

            @if (session('status'))
                <p class="notice"><svg aria-hidden="true"><use href="#i-check"/></svg><span>{{ session('status') }}</span></p>
            @endif
            @foreach ((array) session('warnings', []) as $warning)
                <p class="notice warn">{{ $warning }}</p>
            @endforeach

            {{ $slot }}
        </div>

        <p class="auth-security-note">
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:inline-block;vertical-align:middle;margin-right:4px" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            Protected with TLS encryption &amp; role-based access control.
        </p>
    </main>
</div>
</x-site.shell>
