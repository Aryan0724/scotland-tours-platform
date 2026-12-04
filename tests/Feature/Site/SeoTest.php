<?php

declare(strict_types=1);

use App\Domain\Content\Models\Review;

use function Tests\Feature\seedWebsite;

beforeEach(fn () => seedWebsite());

it('emits exactly one canonical link, en_GB locale, and valid editorial og:image URLs', function (string $path): void {
    $html = $this->get($path)->assertOk()->getContent();

    expect(substr_count(strtolower($html), 'rel="canonical"'))->toBe(1)
        ->and($html)->toContain('<meta property="og:locale" content="en_GB">')
        ->and($html)->not->toContain('/storage/images/editorial/')
        ->and($html)->toContain('images/editorial/');
})->with([
    '/',
    '/airports',
    '/airports/edinburgh-airport',
    '/routes/edinburgh-airport-to-st-andrews',
    '/tours/loch-ness-and-inverness',
    '/about',
    '/book',
    '/enquiry',
]);

it('includes Home in BreadcrumbList schema and concise non-duplicated titles', function (): void {
    $airportHtml = $this->get('/airports/edinburgh-airport')->assertOk()->getContent();
    expect($airportHtml)->toContain('BreadcrumbList')
        ->and($airportHtml)->toContain('"name":"Home"')
        ->and($airportHtml)->toContain('Edinburgh Airport Chauffeur Transfers (EDI) | Scotland Tours');

    $aboutHtml = $this->get('/about')->assertOk()->getContent();
    expect($aboutHtml)->toContain('BreadcrumbList')
        ->and($aboutHtml)->toContain('"name":"Home"');

    $bookHtml = $this->get('/book')->assertOk()->getContent();
    expect($bookHtml)->toContain('<title>Book Airport Transfers &amp; Chauffeur Hire | Scotland Tours</title>');

    $enquiryHtml = $this->get('/enquiry')->assertOk()->getContent();
    expect($enquiryHtml)->toContain('<title>Request a Bespoke Chauffeur Quote | Scotland Tours</title>');
});

it('outputs route, airport, tour, and real review aggregate schemas', function (): void {
    $routeHtml = $this->get('/routes/edinburgh-airport-to-st-andrews')->assertOk()->getContent();
    expect($routeHtml)->toContain('"serviceType":"Private Chauffeur Route Transfer"')
        ->and($routeHtml)->toContain('"priceCurrency":"GBP"')
        ->and($routeHtml)->not->toContain('"aggregateRating"');

    $airportHtml = $this->get('/airports/edinburgh-airport')->assertOk()->getContent();
    expect($airportHtml)->toContain('"serviceType":"Airport Chauffeur Transfer"')
        ->and($airportHtml)->toContain('"@type":"AggregateOffer"');

    $tourHtml = $this->get('/tours/loch-ness-and-inverness')->assertOk()->getContent();
    expect($tourHtml)->toContain('"@type":"TouristTrip"');

    Review::query()->create([
        'author_name' => 'Alistair B.',
        'rating' => 5,
        'body' => 'Prompt pickup from EDI.',
        'is_published' => true,
        'reviewed_on' => now(),
    ]);

    $homeWithReview = $this->get('/')->assertOk()->getContent();
    expect($homeWithReview)->toContain('"aggregateRating"')
        ->and($homeWithReview)->toContain('"ratingValue":5')
        ->and($homeWithReview)->toContain('"reviewCount":1');
});

it('sets noindex on /legal container and 404 pages', function (): void {
    $this->get('/legal')->assertOk()->assertSee('<meta name="robots" content="noindex, follow">', false);
    $this->get('/definitely-missing-seo-route')->assertNotFound()->assertSee('<meta name="robots" content="noindex, nofollow">', false);
});

it('generates image-enriched origin-isolated sitemap without /legal container', function (): void {
    $localXml = $this->get('http://localhost/sitemap.xml')->assertOk()->getContent();
    $prodXml = $this->get('https://scotlandtours.test/sitemap.xml')->assertOk()->getContent();

    expect($localXml)
        ->toContain('<image:image>')
        ->not->toContain('<loc>http://localhost/legal</loc>')
        ->toContain('<loc>http://localhost/legal/terms</loc>');

    expect($prodXml)
        ->toContain('<loc>https://scotlandtours.test/airports/edinburgh-airport</loc>')
        ->not->toContain('http://localhost/');
});
