<?php

declare(strict_types=1);

use App\Domain\Catalog\Models\TransferRoute;
use App\Domain\Content\Models\Page;
use App\Support\Auth\Role;

use function Tests\Feature\seedWebsite;
use function Tests\Feature\staff;

beforeEach(fn () => seedWebsite());

it('serves the home page from the page builder, with SEO tags and menus', function (): void {
    $this->get('/')->assertOk()
        ->assertSee('Private chauffeurs and bespoke tours across Scotland')
        ->assertSee('<meta name="description"', false)
        ->assertSee('Weddings &amp; events', false)       // header menu
        ->assertSee('data-quick-book', false);           // booking form
});

it('renders each page type', function (string $path, string $text): void {
    $this->get($path)->assertOk()->assertSee($text, false);
})->with([
    'section' => ['/airports', 'Edinburgh Airport transfers'],
    'airport with live fares' => ['/airports/edinburgh-airport', '£35'],
    'route' => ['/routes/edinburgh-airport-to-st-andrews', '£145'],
    'tour' => ['/tours/loch-ness-and-inverness', 'Plan this tour'],
    'service' => ['/services/weddings-and-events', 'Ask about your date'],
    'legal' => ['/legal/terms', 'Terms and conditions'],
]);

it('adds FAQ structured data from FAQ blocks', function (): void {
    $this->get('/airports/edinburgh-airport')->assertSee('FAQPage', false);
});

it('hides drafts from visitors but lets content staff preview them', function (): void {
    Page::query()->where('slug', 'edinburgh-airport')->update(['is_published' => false]);

    $this->get('/airports/edinburgh-airport')->assertNotFound();
    $this->actingAs(staff(Role::OperationsManager))->get('/airports/edinburgh-airport')
        ->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
});

it('lists published pages in the sitemap', function (): void {
    $xml = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml')->getContent();

    expect($xml)->toContain('/airports/edinburgh-airport')->toContain('/book');
});

it('shows the fixed pages', function (string $path): void {
    $this->get($path)->assertOk();
})->with(['/book', '/manage', '/enquiry', '/account/register', '/account/login', '/account/forgot']);

it('prefills the booking page from a route link', function (): void {
    $id = TransferRoute::query()->where('slug', 'edinburgh-airport-to-st-andrews')->value('id');

    $this->get('/book?route='.$id)->assertOk()->assertSee('Edinburgh Airport', false);
});
