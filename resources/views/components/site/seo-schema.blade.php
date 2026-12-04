@props([
    'page' => null,
    'site' => [],
])
@php
    $siteName = $site['name'] ?? config('app.name', 'Scotland Tours');
    $siteUrl = url('/');
    $phone = $site['phone'] ?? '+44 131 555 0199';
    $email = $site['email'] ?? 'bookings@scotlandtours.co.uk';
    $logoUrl = !empty($site['logo_url']) ? $site['logo_url'] : asset('images/logo.png');
    $heroImg = asset('images/editorial/heritage-hq.png');
    $socialLinks = array_values(array_filter($site['social'] ?? []));
    $address = array_filter([
        '@type' => 'PostalAddress',
        'streetAddress' => $site['address'] ?? null,
        'addressLocality' => 'Edinburgh',
        'addressRegion' => 'Scotland',
        'addressCountry' => 'GB',
    ]);

    $reviewStats = \App\Domain\Content\Models\Review::query()
        ->where('is_published', true)
        ->selectRaw('COUNT(*) as cnt, ROUND(AVG(rating), 1) as avg_rating')
        ->first();

    $orgSchema = [
        '@context' => 'https://schema.org',
        '@type' => ['LimousineService', 'TaxiService', 'TravelAgency'],
        '@id' => $siteUrl . '#organization',
        'name' => $siteName,
        'alternateName' => 'Scotland Tours Executive Chauffeurs',
        'url' => $siteUrl,
        'logo' => [
            '@type' => 'ImageObject',
            'url' => $logoUrl,
        ],
        'image' => $heroImg,
        'description' => 'Scotland luxury airport transfer, executive chauffeur hire, and private tour platform with guaranteed fixed tariffs.',
        'telephone' => $phone,
        'email' => $email,
        'priceRange' => '£££',
        'currenciesAccepted' => 'GBP',
        'paymentAccepted' => 'Credit Card, Debit Card, Stripe',
        'areaServed' => [
            ['@type' => 'AdministrativeArea', 'name' => 'Scotland'],
            ['@type' => 'City', 'name' => 'Edinburgh'],
            ['@type' => 'City', 'name' => 'Glasgow'],
            ['@type' => 'City', 'name' => 'Aberdeen'],
            ['@type' => 'City', 'name' => 'Inverness'],
            ['@type' => 'City', 'name' => 'St Andrews'],
            ['@type' => 'AdministrativeArea', 'name' => 'Scottish Highlands'],
        ],
        'address' => $address,
        'openingHoursSpecification' => [
            '@type' => 'OpeningHoursSpecification',
            'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
            'opens' => '00:00',
            'closes' => '23:59',
        ],
        'hasOfferCatalog' => [
            '@type' => 'OfferCatalog',
            'name' => 'Executive Transport & Private Tours',
            'itemListElement' => [
                [
                    '@type' => 'Offer',
                    'itemOffered' => [
                        '@type' => 'Service',
                        'name' => 'Airport & FBO Chauffeur Transfers',
                        'description' => 'Commercial and executive arrivals across Edinburgh (EDI), Glasgow (GLA), Aberdeen (ABZ) and Inverness (INV) with flight tracking and waiting allowance.',
                    ],
                ],
                [
                    '@type' => 'Offer',
                    'itemOffered' => [
                        '@type' => 'Service',
                        'name' => 'Point-to-Point Executive Transfers',
                        'description' => 'Guaranteed fixed-tariff journeys between Edinburgh, Glasgow, St Andrews, Gleneagles, and Scottish destinations.',
                    ],
                ],
                [
                    '@type' => 'Offer',
                    'itemOffered' => [
                        '@type' => 'Service',
                        'name' => 'Hourly As-Directed Chauffeur Hire',
                        'description' => 'Dedicated vehicle and chauffeur for corporate meetings, roadshows, events, and evening engagements.',
                    ],
                ],
                [
                    '@type' => 'Offer',
                    'itemOffered' => [
                        '@type' => 'Service',
                        'name' => 'Private Highland Tours',
                        'description' => 'Curated Glen Coe, Loch Ness, St Andrews, and Speyside whisky trail tours with a dedicated executive vehicle and chauffeur.',
                    ],
                ],
            ],
        ],
    ];

    if ($socialLinks !== []) {
        $orgSchema['sameAs'] = $socialLinks;
    }
    if (! empty($site['licence'])) {
        $orgSchema['identifier'] = trim((($site['authority'] ?? '') ? $site['authority'] . ' ' : '') . $site['licence']);
    }
    if ($reviewStats && (int) $reviewStats->cnt > 0 && $reviewStats->avg_rating !== null) {
        $orgSchema['aggregateRating'] = [
            '@type' => 'AggregateRating',
            'ratingValue' => (float) $reviewStats->avg_rating,
            'reviewCount' => (int) $reviewStats->cnt,
            'bestRating' => 5,
            'worstRating' => 1,
        ];
    }

    $websiteSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'WebSite',
        '@id' => $siteUrl . '#website',
        'url' => $siteUrl,
        'name' => $siteName,
        'description' => 'Book executive chauffeur transfers, airport arrivals, and private tours across Scotland.',
        'publisher' => [
            '@id' => $siteUrl . '#organization',
        ],
        'inLanguage' => 'en-GB',
    ];

    $pageSchema = null;
    if ($page) {
        $pageUrl = $page->absoluteUrl();
        $pageImg = \App\Support\Site\SiteData::imageUrl($page->hero_image) ?: $heroImg;

        if ($page->route_id) {
            $minPence = \App\Domain\Catalog\Models\RouteFare::query()
                ->where('route_id', $page->route_id)
                ->min('one_way_pence');

            $pageSchema = array_filter([
                '@context' => 'https://schema.org',
                '@type' => 'Service',
                'serviceType' => 'Private Chauffeur Route Transfer',
                'name' => $page->title,
                'description' => $page->excerpt,
                'url' => $pageUrl,
                'image' => $pageImg,
                'provider' => ['@id' => $siteUrl . '#organization'],
                'offers' => $minPence ? [
                    '@type' => 'Offer',
                    'priceCurrency' => 'GBP',
                    'price' => number_format(((int) $minPence) / 100, 2, '.', ''),
                    'availability' => 'https://schema.org/InStock',
                    'url' => route('site.book', ['route' => $page->route_id]),
                ] : null,
            ]);
        } elseif ($page->location_id) {
            $fromIds = \App\Support\Site\SiteData::routeIdsForLocation($page->location_id);
            $minPence = $fromIds
                ? \App\Domain\Catalog\Models\RouteFare::query()->whereIn('route_id', $fromIds)->min('one_way_pence')
                : null;

            $pageSchema = array_filter([
                '@context' => 'https://schema.org',
                '@type' => 'Service',
                'serviceType' => 'Airport Chauffeur Transfer',
                'name' => $page->title,
                'description' => $page->excerpt,
                'url' => $pageUrl,
                'image' => $pageImg,
                'provider' => ['@id' => $siteUrl . '#organization'],
                'offers' => $minPence ? [
                    '@type' => 'AggregateOffer',
                    'priceCurrency' => 'GBP',
                    'lowPrice' => number_format(((int) $minPence) / 100, 2, '.', ''),
                    'offerCount' => count($fromIds),
                    'url' => route('site.book'),
                ] : null,
            ]);
        } elseif ($page->layout === \App\Domain\Content\Enums\PageType::Tour->value) {
            $pageSchema = [
                '@context' => 'https://schema.org',
                '@type' => 'TouristTrip',
                'name' => $page->title,
                'description' => $page->excerpt,
                'url' => $pageUrl,
                'image' => $pageImg,
                'touristType' => 'Private Chauffeur Tour',
                'provider' => ['@id' => $siteUrl . '#organization'],
            ];
        }
    }
@endphp

<script type="application/ld+json">
{!! json_encode($orgSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
<script type="application/ld+json">
{!! json_encode($websiteSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
@if ($pageSchema)
<script type="application/ld+json">
{!! json_encode($pageSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
@endif