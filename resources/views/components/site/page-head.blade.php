@props([
    'page' => null,
    'title' => null,
    'intro' => null,
    'crumbs' => null,
    'date' => null,
    'image' => null,
    'badge' => 'Scottish Chauffeur Excellence',
    'showContactButtons' => true,
])
@php
    $heroImage = $image ?? $page?->hero_image ?? 'images/editorial/heritage-hq.png';
@endphp
<section class="pagehead sovereign-pagehead" style="position:relative;overflow:hidden;background:#0C1E16;color:#FFFFFF;padding-block:54px 44px">
    <div class="pagehead-media-wrap" style="position:absolute;inset:0;z-index:1;opacity:0.38">
        <x-site.frame :image="$heroImage" scene="hero" :alt="$title ?? $page?->title ?? ''" eager style="width:100%;height:100%;object-fit:cover" />
    </div>
    <div class="pagehead-scrim" style="position:absolute;inset:0;z-index:2;background:linear-gradient(180deg, rgba(12, 30, 22, 0.72) 0%, rgba(12, 30, 22, 0.94) 100%);pointer-events:none"></div>
    <div class="wrap" style="position:relative;z-index:3">
        <div style="margin-bottom:14px">
            <x-site.crumbs :page="$page" :items="$crumbs" light />
        </div>
        @if ($badge)
            <div class="sovereign-eyebrow" style="margin-bottom:8px;color:#D4AF37">
                <span class="sovereign-eyebrow-line"></span>
                <span>{{ $badge }}</span>
                <span class="sovereign-eyebrow-line"></span>
            </div>
        @endif
        <h1 style="font-family:'Playfair Display',Georgia,serif;font-size:clamp(1.85rem, 4.5vw, 2.75rem);font-weight:600;color:#FFFFFF;line-height:1.2;margin:0 0 10px">{{ $title ?? $page?->title }}</h1>
        @if ($date)<p class="small" style="color:#C0D0C6;margin-bottom:8px"><time datetime="{{ $date->toDateString() }}">{{ $date->format('j F Y') }}</time></p>@endif
        @if ($intro ?? $page?->excerpt)<p style="font-size:clamp(0.95rem, 2vw, 1.08rem);color:#D2DDD6;max-width:44rem;line-height:1.55;margin:0 0 20px">{{ $intro ?? $page?->excerpt }}</p>@endif

        @if ($showContactButtons)
            <div class="pagehead-quick-actions" style="display:flex;flex-wrap:wrap;align-items:center;gap:12px;margin-top:20px">
                @if (!empty($site['phone']))
                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $site['phone']) }}" class="btn btn-sovereign" style="padding:9px 18px;font-size:0.86rem;height:40px">
                        <svg viewBox="0 0 24 24" width="15" height="15" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" style="margin-right:6px;flex-shrink:0"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                        <span>Dispatch: {{ $site['phone'] }}</span>
                    </a>
                @endif
                @if (!empty($site['whatsapp_clean']))
                    <a href="https://wa.me/{{ $site['whatsapp_clean'] }}?text=Hello%20Scotland%20Tours%20Concierge" target="_blank" rel="noopener noreferrer" class="btn ghost sm" style="border:1px solid #25D366;color:#25D366;padding:9px 16px;height:40px;display:inline-flex;align-items:center;gap:6px">
                        <svg width="15" height="15" aria-hidden="true" fill="currentColor"><use href="#i-whatsapp"/></svg>
                        <span>WhatsApp Concierge</span>
                    </a>
                @endif
                <a href="{{ route('site.enquiry') }}" class="btn ghost sm" style="border:1px solid rgba(212,175,55,0.4);color:#D4AF37;padding:9px 16px;height:40px;display:inline-flex;align-items:center;gap:6px">
                    <span>Request Bespoke Quote</span>
                    <svg viewBox="0 0 24 24" width="13" height="13" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" style="flex-shrink:0"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                </a>
            </div>
        @endif

        {{ $slot }}
    </div>
</section>
