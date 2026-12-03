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
        'description' => 'Scotland premier luxury airport transfer, executive chauffeur hire, and private Highland tour platform with transparent guaranteed fixed tariffs.',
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
        'address' => [
            '@type' => 'PostalAddress',
            'addressLocality' => 'Edinburgh',
            'addressRegion' => 'Scotland',
            'addressCountry' => 'GB',
        ],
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
                        'description' => 'Commercial and private jet arrivals across Edinburgh (EDI), Glasgow (GLA), Aberdeen (ABZ) and Inverness (INV) with live flight radar and 60 minutes free waiting time.',
                    ],
                ],
                [
                    '@type' => 'Offer',
                    'itemOffered' => [
                        '@type' => 'Service',
                        'name' => 'Point-to-Point Executive Transfers',
                        'description' => 'Guaranteed fixed-tariff journeys between Edinburgh, Glasgow, St Andrews, Gleneagles, and major UK cities.',
                    ],
                ],
                [
                    '@type' => 'Offer',
                    'itemOffered' => [
                        '@type' => 'Service',
                        'name' => 'Hourly As-Directed Chauffeur Hire',
                        'description' => 'Dedicated vehicle and suited chauffeur for financial roadshows, corporate meetings, and evening events.',
                    ],
                ],
                [
                    '@type' => 'Offer',
                    'itemOffered' => [
                        '@type' => 'Service',
                        'name' => 'Private Highland Tours',
                        'description' => 'Curated Glen Coe, Isle of Skye, Loch Ness, and Speyside whisky trail tours in luxury Range Rover and Mercedes-Benz fleet.',
                    ],
                ],
            ],
        ],
    ];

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
@endphp

<script type="application/ld+json">
{!! json_encode($orgSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
<script type="application/ld+json">
{!! json_encode($websiteSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>