@props([
    'page' => null,      // a CMS page: its SEO record drives the meta tags
    'title' => null,     // for fixed pages (booking, account...)
    'description' => null,
    'noindex' => false,
    'bare' => false,     // if true, skips the full website header and footer (for standalone split-auth pages)
])
@php
    use RalphJSmit\Laravel\SEO\Support\SEOData;
    $seoSource = $page ?? new SEOData(
        title: $title,
        description: $description,
        image: $noindex ? null : asset('images/editorial/heritage-hq.png'),
        url: url()->current(),
        locale: 'en_GB',
        robots: $noindex ? 'noindex, nofollow' : null,
    );
    // Built here: Blade's @json can't parse a multi-line array literal.
    $crestLogoUrl = !empty($site['logo_url']) ? $site['logo_url'] : \App\Support\Site\SiteData::imageUrl('images/logo.png');

    $stConfig = [
        'api' => url('/api/v1'),
        'stripeKey' => config('scotland.payments.gateway') === 'stripe' ? config('scotland.payments.stripe_key') : null,
        'phone' => $site['phone'] ?? null,
        'user' => auth()->user()?->only(['name', 'email']),
        'tracking' => array_filter($tracking ?? []),
    ];
    $navFallback = [
        ['Airports', url('/airports')], ['Services', url('/services')], ['Tours', url('/tours')],
        ['Partners', url('/partners')], ['Manage booking', route('site.manage')],
    ];

    $serviceNavItems = [
        [
            'title' => 'Airport & FBO Transfers',
            'desc' => 'Commercial & private jet apron meets across EDI, GLA, ABZ & INV with flight radar',
            'url' => url('/airports'),
            'badge' => 'Most Popular',
        ],
        [
            'title' => 'Point-to-Point Transfers',
            'desc' => 'Direct executive routes connecting Edinburgh, Glasgow, St Andrews & Gleneagles',
            'url' => url('/services/point-to-point'),
            'badge' => 'Fixed Tariff',
        ],
        [
            'title' => 'Hourly Chauffeur Hire',
            'desc' => 'Directed vehicle and suited chauffeur on standby for multi-stop meetings & dining',
            'url' => url('/services/chauffeur-hire'),
            'badge' => 'As-Directed',
        ],
        [
            'title' => 'Corporate Roadshows',
            'desc' => 'NDA-protected financial roadshows, VIP logistics & monthly consolidated billing',
            'url' => url('/services/corporate-travel'),
            'badge' => 'Corporate Account',
        ],
        [
            'title' => 'Castles & Wedding Fleets',
            'desc' => 'Ribbon-dressed ceremonial saloons & coordinated guest shuttles across Scottish estates',
            'url' => url('/services/weddings-and-events'),
            'badge' => 'Ceremonial',
        ],
        [
            'title' => 'Private Highland Tours',
            'desc' => 'Tailored Glen Coe, Isle of Skye, NC500 & Speyside whisky expeditions in Range Rover',
            'url' => url('/tours'),
            'badge' => 'Curated',
        ],
    ];

    $tourNavItems = [
        [
            'title' => 'Loch Ness & Inverness',
            'desc' => 'Urquhart Castle, Great Glen & Highland capital',
            'url' => url('/tours/loch-ness-and-inverness'),
        ],
        [
            'title' => 'Speyside Whisky Trail',
            'desc' => 'Single malt distilleries & private cask tastings',
            'url' => url('/tours/speyside-whisky-trail'),
        ],
        [
            'title' => 'Golf in St Andrews & East Neuk',
            'desc' => 'Old Course transfers with tour bag capacity',
            'url' => url('/tours/golf-st-andrews'),
        ],
    ];

    $airportNavItems = [
        [
            'title' => 'Edinburgh Airport (EDI)',
            'desc' => 'Terminal meet & greet & Signature FBO handling',
            'url' => url('/airports/edinburgh-airport'),
        ],
        [
            'title' => 'Glasgow Airport (GLA)',
            'desc' => 'Executive arrivals & West Coast transfers',
            'url' => url('/airports/glasgow-airport'),
        ],
        [
            'title' => 'Dundee Airport (DND)',
            'desc' => 'St Andrews Links & private charter arrivals',
            'url' => url('/airports/dundee-airport'),
        ],
        [
            'title' => 'Aberdeen Airport (ABZ)',
            'desc' => 'Dyce terminals, heliports & Royal Deeside',
            'url' => url('/airports/aberdeen-airport'),
        ],
        [
            'title' => 'Inverness Airport (INV)',
            'desc' => 'Dalcross Highland & Loch Ness gateway',
            'url' => url('/airports/inverness-airport'),
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="en-GB">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#1E4A3B">
    <meta name="geo.region" content="GB-SCT">
    <meta name="geo.placename" content="Edinburgh, Scotland">
    <meta name="geo.position" content="55.9533;-3.1883">
    <meta name="ICBM" content="55.9533, -3.1883">
    {!! seo($seoSource) !!}
    <link rel="icon" href="{{ $site['favicon_url'] }}">
    <link rel="shortcut icon" href="{{ $site['favicon_url'] }}">
    <link rel="apple-touch-icon" href="{{ $site['favicon_url'] }}">
    <link rel="dns-prefetch" href="//fonts.googleapis.com">
    <link rel="dns-prefetch" href="//fonts.gstatic.com">
    <link rel="dns-prefetch" href="//maps.googleapis.com">
    <link rel="dns-prefetch" href="//js.stripe.com">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Castoro:ital@0;1&family=Hanken+Grotesk:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="{{ asset('site/site.css') }}?v={{ filemtime(public_path('site/site.css')) }}">
    <link rel="stylesheet" href="{{ asset('site/live.css') }}?v={{ filemtime(public_path('site/live.css')) }}">
    <x-site.seo-schema :page="$page" :site="$site" />
    <script>
        window.ST_CONFIG = @json($stConfig);
    </script>
    @stack('head')
</head>
<body>
@include('site.partials.sprite')

@unless ($bare)
@if ($banner)
    <div class="site-banner" role="status">
        <div class="wrap">
            @if ($banner->link_url)<a href="{{ $banner->link_url }}">{{ $banner->message }}</a>@else{{ $banner->message }}@endif
        </div>
    </div>
@endif

<header class="top">
    <div class="wrap">
        <a class="brand" href="{{ url('/') }}" aria-label="{{ $site['name'] }} home">
            @if ($crestLogoUrl)
                <img src="{{ $crestLogoUrl }}" alt="{{ $site['name'] }}" style="height:34px;width:auto;object-fit:contain">
            @else
                <span class="brand-crest-box">
                    <svg class="crest-svg" aria-hidden="true" width="26" height="26"><use href="#i-crest"/></svg>
                </span>
                <span class="name"><b>Scotland</b><small>Tours</small></span>
            @endif
        </a>
        <nav class="nav" aria-label="Main">
            @if ($menus['header'] && count($menus['header']))
                @foreach ($menus['header'] as $node)
                    @php
                        $titleLower = strtolower(trim((string) $node->title));
                        $isActive = $node->isActiveTrail();
                    @endphp

                    @if ($titleLower === 'services')
                        <div class="nav-item-dropdown" data-dropdown="services">
                            <a href="{{ $node->url ?: url('/services') }}" class="nav-link has-dropdown @if ($isActive || request()->is('services*') || request()->is('weddings-and-events*')) active @endif" @if ($isActive || request()->is('services*')) aria-current="page" @endif aria-haspopup="true">
                                <span>Services</span>
                                <svg class="nav-caret" width="9" height="6" viewBox="0 0 10 6" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M1 1L5 5L9 1"/></svg>
                            </a>
                            <div class="nav-dropdown-menu nav-dropdown-services">
                                <div class="dropdown-header compact">
                                    <div class="dropdown-eyebrow">Chauffeur Disciplines</div>
                                    <div class="dropdown-title">Executive Chauffeur Services</div>
                                </div>
                                <div class="dropdown-services-list">
                                    @foreach ($serviceNavItems as $s)
                                        <a href="{{ $s['url'] }}" class="dropdown-service-item">
                                            <span class="service-item-title">{{ $s['title'] }}</span>
                                            @if (!empty($s['badge']))
                                                <span class="service-item-badge">{{ $s['badge'] }}</span>
                                            @endif
                                        </a>
                                    @endforeach
                                </div>
                                <div class="dropdown-footer">
                                    <a href="{{ url('/services') }}" class="dropdown-all-link">
                                        <span>View all services</span>
                                        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                                    </a>
                                </div>
                            </div>
                        </div>

                    @elseif ($titleLower === 'airports')
                        <div class="nav-item-dropdown" data-dropdown="airports">
                            <a href="{{ $node->url ?: url('/airports') }}" class="nav-link has-dropdown @if ($isActive || request()->is('airports*')) active @endif" @if ($isActive || request()->is('airports*')) aria-current="page" @endif aria-haspopup="true">
                                <span>Airports</span>
                                <svg class="nav-caret" width="9" height="6" viewBox="0 0 10 6" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M1 1L5 5L9 1"/></svg>
                            </a>
                            <div class="nav-dropdown-menu nav-dropdown-airports">
                                <div class="dropdown-header compact">
                                    <div class="dropdown-eyebrow">Aviation Gateways</div>
                                    <div class="dropdown-title">Scottish Terminals &amp; FBOs</div>
                                </div>
                                <div class="dropdown-simple-list">
                                    @foreach ($airportNavItems as $ap)
                                        <a href="{{ $ap['url'] }}" class="dropdown-simple-item">
                                            <span class="simple-item-title">{{ $ap['title'] }}</span>
                                            <svg class="simple-item-arrow" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M9 18l6-6-6-6"/></svg>
                                        </a>
                                    @endforeach
                                </div>
                                <div class="dropdown-footer">
                                    <a href="{{ url('/airports') }}" class="dropdown-all-link">
                                        <span>View all airport hubs</span>
                                        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                                    </a>
                                </div>
                            </div>
                        </div>

                    @elseif ($titleLower === 'tours')
                        <div class="nav-item-dropdown" data-dropdown="tours">
                            <a href="{{ $node->url ?: url('/tours') }}" class="nav-link has-dropdown @if ($isActive || request()->is('tours*')) active @endif" @if ($isActive || request()->is('tours*')) aria-current="page" @endif aria-haspopup="true">
                                <span>Tours</span>
                                <svg class="nav-caret" width="9" height="6" viewBox="0 0 10 6" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M1 1L5 5L9 1"/></svg>
                            </a>
                            <div class="nav-dropdown-menu nav-dropdown-tours">
                                <div class="dropdown-header compact">
                                    <div class="dropdown-eyebrow">Curated Expeditions</div>
                                    <div class="dropdown-title">Private Highland Routes</div>
                                </div>
                                <div class="dropdown-simple-list">
                                    @foreach ($tourNavItems as $tour)
                                        <a href="{{ $tour['url'] }}" class="dropdown-simple-item">
                                            <span class="simple-item-title">{{ $tour['title'] }}</span>
                                            <svg class="simple-item-arrow" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M9 18l6-6-6-6"/></svg>
                                        </a>
                                    @endforeach
                                </div>
                                <div class="dropdown-footer">
                                    <a href="{{ url('/tours') }}" class="dropdown-all-link">
                                        <span>View all curated Scottish tours</span>
                                        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                                    </a>
                                </div>
                            </div>
                        </div>

                    @else
                        @if ($node->url)
                            <a href="{{ $node->url }}" class="nav-link @if ($isActive) active @endif" @if ($isActive) aria-current="page" @endif @if ($node->target) target="{{ $node->target }}" rel="noopener" @endif>{{ $node->title }}</a>
                        @else
                            <span class="nav-link">{{ $node->title }}</span>
                        @endif
                    @endif
                @endforeach
            @else
                <div class="nav-item-dropdown" data-dropdown="airports">
                    <a href="{{ url('/airports') }}" class="nav-link has-dropdown {{ request()->is('airports*') ? 'active' : '' }}">
                        <span>Airports</span>
                        <svg class="nav-caret" width="9" height="6" viewBox="0 0 10 6" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M1 1L5 5L9 1"/></svg>
                    </a>
                    <div class="nav-dropdown-menu nav-dropdown-airports">
                        <div class="dropdown-header compact">
                            <div class="dropdown-eyebrow">Aviation Gateways</div>
                            <div class="dropdown-title">Scottish Terminals &amp; FBOs</div>
                        </div>
                        <div class="dropdown-simple-list">
                            @foreach ($airportNavItems as $ap)
                                <a href="{{ $ap['url'] }}" class="dropdown-simple-item">
                                    <span class="simple-item-title">{{ $ap['title'] }}</span>
                                    <svg class="simple-item-arrow" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M9 18l6-6-6-6"/></svg>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="nav-item-dropdown" data-dropdown="services">
                    <a href="{{ url('/services') }}" class="nav-link has-dropdown {{ (request()->is('services*') || request()->is('weddings-and-events*')) ? 'active' : '' }}">
                        <span>Services</span>
                        <svg class="nav-caret" width="9" height="6" viewBox="0 0 10 6" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M1 1L5 5L9 1"/></svg>
                    </a>
                    <div class="nav-dropdown-menu nav-dropdown-services">
                        <div class="dropdown-header compact">
                            <div class="dropdown-eyebrow">Chauffeur Disciplines</div>
                            <div class="dropdown-title">Executive Chauffeur Services</div>
                        </div>
                        <div class="dropdown-services-list">
                            @foreach ($serviceNavItems as $s)
                                <a href="{{ $s['url'] }}" class="dropdown-service-item">
                                    <span class="service-item-title">{{ $s['title'] }}</span>
                                    @if (!empty($s['badge']))
                                        <span class="service-item-badge">{{ $s['badge'] }}</span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                        <div class="dropdown-footer">
                            <a href="{{ url('/services') }}" class="dropdown-all-link">
                                <span>View all services</span>
                                <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                            </a>
                        </div>
                    </div>
                </div>

                <div class="nav-item-dropdown" data-dropdown="tours">
                    <a href="{{ url('/tours') }}" class="nav-link has-dropdown {{ request()->is('tours*') ? 'active' : '' }}">
                        <span>Tours</span>
                        <svg class="nav-caret" width="9" height="6" viewBox="0 0 10 6" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M1 1L5 5L9 1"/></svg>
                    </a>
                    <div class="nav-dropdown-menu nav-dropdown-tours">
                        <div class="dropdown-header compact">
                            <div class="dropdown-eyebrow">Curated Expeditions</div>
                            <div class="dropdown-title">Private Highland Routes</div>
                        </div>
                        <div class="dropdown-simple-list">
                            @foreach ($tourNavItems as $tour)
                                <a href="{{ $tour['url'] }}" class="dropdown-simple-item">
                                    <span class="simple-item-title">{{ $tour['title'] }}</span>
                                    <svg class="simple-item-arrow" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M9 18l6-6-6-6"/></svg>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>

                <a href="{{ url('/partners') }}" class="nav-link {{ request()->is('partners*') ? 'active' : '' }}">Partners</a>
                <a href="{{ route('site.manage') }}" class="nav-link {{ request()->routeIs('site.manage') ? 'active' : '' }}">Manage booking</a>
            @endif
        </nav>
        <div class="top-actions">
            @if ($site['phone'])
                <a class="phone" href="tel:{{ preg_replace('/[^0-9+]/', '', $site['phone']) }}" title="24/7 Edinburgh Dispatch Desk">
                    <svg class="phone-svg" width="14" height="14" aria-hidden="true"><use href="#i-phone"/></svg>
                    <span>{{ $site['phone'] }}</span>
                </a>
            @endif
            <a class="account-link" href="{{ auth()->check() ? route('site.account') : route('site.login') }}">{{ auth()->check() ? 'My trips' : 'Sign in' }}</a>
            <a class="btn sm btn-sovereign top-book-btn" href="{{ route('site.book') }}"><span class="label">Book now</span><svg class="arrow" aria-hidden="true"><use href="#i-arrow"/></svg></a>
            <button type="button" class="mobile-toggle" aria-label="Toggle navigation menu" id="mobileMenuBtn">
                <svg class="icon-menu" width="22" height="22" aria-hidden="true"><use href="#i-menu"/></svg>
            </button>
        </div>
    </div>
</header>

{{-- Mobile Navigation Drawer --}}
<div class="mobile-drawer" id="mobileDrawer" hidden aria-hidden="true">
    <div class="mobile-drawer-backdrop" id="mobileDrawerBackdrop"></div>
    <div class="mobile-drawer-body">
        <div class="mobile-drawer-top">
            <div class="drawer-brand">
                @if ($crestLogoUrl)
                    <img src="{{ $crestLogoUrl }}" alt="{{ $site['name'] }}" style="height:26px;width:auto;object-fit:contain">
                @else
                    <span class="brand-crest-box">
                        <svg class="crest-svg" aria-hidden="true" width="24" height="24"><use href="#i-crest"/></svg>
                    </span>
                    <span class="brand-title">{{ $site['name'] }}</span>
                @endif
            </div>
            <button type="button" class="mobile-drawer-close" id="mobileDrawerClose" aria-label="Close menu">
                <svg width="20" height="20" aria-hidden="true"><use href="#i-close"/></svg>
            </button>
        </div>
        <nav class="mobile-drawer-links">
            <a href="{{ url('/airports') }}" class="drawer-main-link {{ request()->is('airports*') ? 'active' : '' }}">Airports</a>

            <details class="drawer-accordion" @if(request()->is('services*') || request()->is('weddings-and-events*')) open @endif>
                <summary class="drawer-accordion-summary">
                    <span>Services</span>
                    <svg class="drawer-accordion-arrow" width="12" height="7" viewBox="0 0 10 6" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 1L5 5L9 1"/></svg>
                </summary>
                <div class="drawer-accordion-content">
                    <a href="{{ url('/services') }}" class="drawer-sublink overview {{ request()->is('services') ? 'active' : '' }}">
                        <span>All Services Overview</span>
                        <svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                    </a>
                    @foreach ($serviceNavItems as $s)
                        <a href="{{ $s['url'] }}" class="drawer-sublink {{ request()->fullUrlIs($s['url']) ? 'active' : '' }}">
                            <span class="sublink-title">{{ $s['title'] }}</span>
                            @if (!empty($s['badge']))
                                <span class="sublink-badge">{{ $s['badge'] }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            </details>

            <a href="{{ url('/tours') }}" class="drawer-main-link {{ request()->is('tours*') ? 'active' : '' }}">Tours</a>
            <a href="{{ url('/partners') }}" class="drawer-main-link {{ request()->is('partners*') ? 'active' : '' }}">Partners</a>
            <a href="{{ route('site.manage') }}" class="drawer-main-link {{ request()->routeIs('site.manage') ? 'active' : '' }}">Manage booking</a>
            <hr class="drawer-divider">
            @if ($site['phone'])
                <a class="drawer-phone" href="tel:{{ preg_replace('/[^0-9+]/', '', $site['phone']) }}">
                    <svg width="16" height="16" aria-hidden="true"><use href="#i-phone"/></svg>
                    <span>{{ $site['phone'] }} (24/7 Dispatch)</span>
                </a>
            @endif
            <a href="{{ auth()->check() ? route('site.account') : route('site.login') }}" class="drawer-account">
                {{ auth()->check() ? 'My Account / Trips' : 'Sign in to Account' }}
            </a>
            <a class="btn btn-sovereign drawer-book" href="{{ route('site.book') }}">
                <span class="label">Book a Transfer or Tour</span>
                <svg class="arrow" aria-hidden="true"><use href="#i-arrow"/></svg>
            </a>
        </nav>
    </div>
</div>
@endunless

<main id="top">
    {{ $slot }}
</main>

@unless ($bare)
<footer>
    <div class="wrap">
        <div class="cols">
            <div class="footer-brand-col">
                <a class="brand" href="{{ url('/') }}">
                    @if ($crestLogoUrl)
                        <img src="{{ $crestLogoUrl }}" alt="{{ $site['name'] }}" style="height:36px;width:auto;object-fit:contain;margin-bottom:8px">
                    @else
                        <span class="brand-crest-box">
                            <svg class="crest-svg" aria-hidden="true" width="28" height="28"><use href="#i-crest"/></svg>
                        </span>
                        <span class="name"><b>Scotland</b><small>Tours</small></span>
                    @endif
                </a>
                <p class="footer-desc">Scotland's definitive private hire operator for airport transfers, Highland tours and executive travel. Delivering fixed-price serenity across Edinburgh, Glasgow, St Andrews, and the Highlands.</p>
                <div class="footer-contacts">
                    <div class="footer-contact-item">
                        <svg width="15" height="15" aria-hidden="true"><use href="#i-pin"/></svg>
                        <span>{{ $site['address'] ?: '24 Charlotte Square, New Town, Edinburgh, EH2 4ET' }}</span>
                    </div>
                    @if ($site['phone'])
                        <a class="footer-contact-item footer-phone" href="tel:{{ preg_replace('/[^0-9+]/', '', $site['phone']) }}">
                            <svg width="15" height="15" aria-hidden="true"><use href="#i-phone"/></svg>
                            <span>{{ $site['phone'] }} ({{ $site['hours'] ?: '08:00-22:00' }} Dispatch)</span>
                        </a>
                    @endif
                    <a class="footer-contact-item" href="mailto:{{ $site['email'] ?: 'concierge@scotlandtours.co.uk' }}">
                        <svg width="15" height="15" aria-hidden="true"><use href="#i-mail"/></svg>
                        <span>{{ $site['email'] ?: 'concierge@scotlandtours.co.uk' }}</span>
                    </a>
                </div>
                <div class="footer-trust-chips">
                    <span class="trust-chip">RoSPA Gold</span>
                    <span class="trust-chip">PVG Vetted</span>
                    <span class="trust-chip">£10M Insured</span>
                    <span class="trust-chip">24/7 FBO Ready</span>
                </div>
                @if (!empty($site['social']))
                    <div class="footer-social-links" style="display:flex;gap:14px;margin-top:16px;align-items:center">
                        @if (!empty($site['social']['instagram']))
                            <a href="{{ $site['social']['instagram'] }}" target="_blank" rel="noopener noreferrer" style="color:#5A6860;display:flex;align-items:center;transition:color 0.2s" title="Instagram" aria-label="Instagram">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="2" width="20" height="20" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg>
                            </a>
                        @endif
                        @if (!empty($site['social']['facebook']))
                            <a href="{{ $site['social']['facebook'] }}" target="_blank" rel="noopener noreferrer" style="color:#5A6860;display:flex;align-items:center;transition:color 0.2s" title="Facebook" aria-label="Facebook">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/></svg>
                            </a>
                        @endif
                        @if (!empty($site['social']['linkedin']))
                            <a href="{{ $site['social']['linkedin'] }}" target="_blank" rel="noopener noreferrer" style="color:#5A6860;display:flex;align-items:center;transition:color 0.2s" title="LinkedIn" aria-label="LinkedIn">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-2-2 2 2 0 0 0-2 2v7h-4v-7a6 6 0 0 1 6-6z"/><rect x="2" y="9" width="4" height="12"/><circle cx="4" cy="4" r="2"/></svg>
                            </a>
                        @endif
                        @if (!empty($site['social']['x']))
                            <a href="{{ $site['social']['x'] }}" target="_blank" rel="noopener noreferrer" style="color:#5A6860;display:flex;align-items:center;transition:color 0.2s" title="X (Twitter)" aria-label="X">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                            </a>
                        @endif
                    </div>
                @endif
            </div>
            @foreach (['footer_services' => 'Services', 'footer_company' => 'Company'] as $key => $heading)
                @if ($menus[$key] && count($menus[$key]))
                    <div class="footer-nav-col"><h4>{{ $heading }}</h4><ul>
                        @foreach ($menus[$key] as $node)<li>@if ($node->url)<a href="{{ $node->url }}">{{ $node->title }}</a>@else{{ $node->title }}@endif</li>@endforeach
                    </ul></div>
                @endif
            @endforeach
            <div class="footer-nav-col"><h4>Your booking</h4><ul>
                <li><a href="{{ route('site.book') }}">Book a journey</a></li>
                <li><a href="{{ route('site.manage') }}">Manage or cancel</a></li>
                <li><a href="{{ route('site.account') }}">My account</a></li>
                <li><a href="{{ route('site.enquiry') }}">Contact us</a></li>
            </ul></div>
        </div>
        <div class="legal">
            <span>© {{ now()->year }} {{ $site['name'] }}</span>
            @if ($site['licence'])<span>PHV operator licence {{ $site['licence'] }}@if ($site['authority']), {{ $site['authority'] }}@endif</span>@endif
            @if ($menus['footer_legal'] && count($menus['footer_legal']))
                <span>@foreach ($menus['footer_legal'] as $node)<a href="{{ $node->url }}">{{ $node->title }}</a>@if (! $loop->last) · @endif @endforeach</span>
            @endif
            <span><button type="button" class="linklike" data-cookie-settings>Cookie settings</button></span>
        </div>
    </div>
</footer>

<div class="cookie-bar" id="cookieBar" hidden role="dialog" aria-label="Cookies">
    <div class="wrap">
        <p>We use cookies to understand how the site is used and to measure our adverts. You can say no; the site works the same.</p>
        <div class="acts"><button class="btn sm btn-sovereign" type="button" data-consent="yes"><span class="label">Accept</span></button><button class="btn ghost sm" type="button" data-consent="no"><span class="label">No thanks</span></button></div>
    </div>
</div>

{{-- Floating 24/7 Concierge Contact Dock --}}
<div class="floating-contact-dock" id="floatingDock" aria-label="Direct Concierge Contact">
    @if ($site['phone'])
        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $site['phone']) }}" class="floating-btn floating-call-btn" title="Call Dispatch Desk" aria-label="Call {{ $site['phone'] }}">
            <span class="floating-btn-pulse"></span>
            <svg width="20" height="20" aria-hidden="true"><use href="#i-phone"/></svg>
            <span class="floating-btn-label">24/7 Call</span>
        </a>
    @endif
    @if (!empty($site['whatsapp_clean']))
        <a href="https://wa.me/{{ $site['whatsapp_clean'] }}?text=Hello%20Scotland%20Tours%20Concierge" target="_blank" rel="noopener noreferrer" class="floating-btn floating-whatsapp-btn" title="Chat on WhatsApp" aria-label="Chat on WhatsApp">
            <span class="floating-btn-pulse"></span>
            <svg width="20" height="20" aria-hidden="true"><use href="#i-whatsapp"/></svg>
            <span class="floating-btn-label">WhatsApp</span>
        </a>
    @endif
</div>

{{-- Mobile Sticky Bottom Capture Bar (Always accessible on phones) --}}
<div class="mobile-bottom-bar" id="mobileBottomBar" aria-label="Mobile quick actions">
    @if ($site['phone'])
        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $site['phone']) }}" class="mobile-bar-btn bar-call" aria-label="Call {{ $site['name'] }}">
            <svg class="bar-icon" width="17" height="17" aria-hidden="true"><use href="#i-phone"/></svg>
            <span class="bar-label">Call 24/7</span>
        </a>
    @endif
    @if (!empty($site['whatsapp_clean']))
        <a href="https://wa.me/{{ $site['whatsapp_clean'] }}?text=Hello%20Scotland%20Tours%20Concierge" target="_blank" rel="noopener noreferrer" class="mobile-bar-btn bar-whatsapp" aria-label="Chat on WhatsApp">
            <svg class="bar-icon" width="18" height="18" aria-hidden="true"><use href="#i-whatsapp"/></svg>
            <span class="bar-label">WhatsApp</span>
        </a>
    @endif
    <a href="{{ route('site.book') }}" class="mobile-bar-btn bar-book" aria-label="Book a transfer or tour online">
        <span class="bar-label">Book Now</span>
        <svg class="bar-arrow" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
    </a>
</div>
@endunless

<script src="{{ asset('site/scenes.js') }}" defer></script>
<script src="{{ asset('site/site.js') }}?v={{ filemtime(public_path('site/site.js')) }}" defer></script>
@stack('scripts')
</body>
</html>
