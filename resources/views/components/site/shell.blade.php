@props([
    'page' => null,      // a CMS page: its SEO record drives the meta tags
    'title' => null,     // for fixed pages (booking, account...)
    'description' => null,
    'noindex' => false,
    'bare' => false,     // if true, skips the full website header and footer (for standalone split-auth pages)
])
@php
    use RalphJSmit\Laravel\SEO\Support\SEOData;
    $seoSource = $page ?? new SEOData(title: $title, description: $description, robots: $noindex ? 'noindex, nofollow' : null);
    // Built here: Blade's @json can't parse a multi-line array literal.
    $stConfig = [
        'api' => url('/api/v1'),
        'stripeKey' => config('scotland.payments.gateway') === 'stripe' ? config('scotland.payments.stripe_key') : null,
        'phone' => $site['phone'] ?? null,
        'user' => auth()->user()?->only(['name', 'email']),
        'tracking' => array_filter($tracking ?? []),
    ];
    $navFallback = [
        ['Airports', url('/airports')], ['Tours', url('/tours')], ['Weddings & events', route('site.enquiry')],
        ['Partners', url('/partners')], ['Manage booking', route('site.manage')],
    ];
@endphp
<!DOCTYPE html>
<html lang="en-GB">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    {!! seo($seoSource) !!}
    <link rel="icon" href="{{ asset('images/favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Castoro:ital@0;1&family=Hanken+Grotesk:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="{{ asset('site/site.css') }}?v={{ filemtime(public_path('site/site.css')) }}">
    <link rel="stylesheet" href="{{ asset('site/live.css') }}?v={{ filemtime(public_path('site/live.css')) }}">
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
            <span class="brand-crest-box">
                <svg class="crest-svg" aria-hidden="true" width="28" height="28"><use href="#i-crest"/></svg>
            </span>
            <span class="name"><b>Scotland</b><small>Tours</small></span>
        </a>
        <nav class="nav" aria-label="Main">
            @if ($menus['header'] && count($menus['header']))
                @foreach ($menus['header'] as $node)
                    @if ($node->url)
                        <a href="{{ $node->url }}" @if ($node->isActiveTrail()) aria-current="page" @endif @if ($node->target) target="{{ $node->target }}" rel="noopener" @endif>{{ $node->title }}</a>
                    @else
                        <span>{{ $node->title }}</span>
                    @endif
                @endforeach
            @else
                @foreach ($navFallback as [$label, $href])<a href="{{ $href }}">{{ $label }}</a>@endforeach
            @endif
        </nav>
        @if ($site['phone'])<a class="phone" href="tel:{{ preg_replace('/[^0-9+]/', '', $site['phone']) }}">{{ $site['phone'] }}</a>@endif
        <a class="account-link" href="{{ auth()->check() ? route('site.account') : route('site.login') }}">{{ auth()->check() ? 'My trips' : 'Sign in' }}</a>
        <a class="btn sm btn-sovereign" href="{{ route('site.book') }}"><span class="label">Book now</span><svg class="arrow" aria-hidden="true"><use href="#i-arrow"/></svg></a>
    </div>
</header>
@endunless

<main id="top">
    {{ $slot }}
</main>

@unless ($bare)
<footer>
    <div class="wrap">
        <div class="cols">
            <div>
                <a class="brand" href="{{ url('/') }}">
                    <span class="brand-crest-box">
                        <svg class="crest-svg" aria-hidden="true" width="28" height="28"><use href="#i-crest"/></svg>
                    </span>
                    <span class="name"><b>Scotland</b><small>Tours</small></span>
                </a>
                <p style="margin-top:14px;max-width:34ch">Licensed private hire operator for airport transfers, Highland tours and corporate travel across Scotland.</p>
            </div>
            @foreach (['footer_services' => 'Services', 'footer_company' => 'Company'] as $key => $heading)
                @if ($menus[$key] && count($menus[$key]))
                    <div><h4>{{ $heading }}</h4><ul>
                        @foreach ($menus[$key] as $node)<li>@if ($node->url)<a href="{{ $node->url }}">{{ $node->title }}</a>@else{{ $node->title }}@endif</li>@endforeach
                    </ul></div>
                @endif
            @endforeach
            <div><h4>Your booking</h4><ul>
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
@endunless

<script src="{{ asset('site/scenes.js') }}" defer></script>
<script src="{{ asset('site/site.js') }}?v={{ filemtime(public_path('site/site.js')) }}" defer></script>
@stack('scripts')
</body>
</html>
