<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Catalog\Models\Location;
use App\Domain\Catalog\Models\TransferRoute;
use App\Domain\Content\Enums\PageType;
use App\Domain\Content\Models\Page;
use Datlechin\FilamentMenuBuilder\Models\Menu;
use Datlechin\FilamentMenuBuilder\Models\MenuItem;
use Datlechin\FilamentMenuBuilder\Models\MenuLocation;
use Illuminate\Database\Seeder;

/**
 * Starter website: the home page from the agreed design, section pages, example airport,
 * route, tour and service pages, legal pages and the header and footer menus. Everything is
 * editable in Admin › Website. Runs only on an empty site, so it never overwrites edits.
 *
 * Wording is a starting point. Reviews are not seeded: only real reviews should appear.
 */
final class ContentSeeder extends Seeder
{
    public function run(): void
    {
        if (Page::query()->exists()) {
            $this->command?->info('Pages already exist; content seeder skipped.');

            return;
        }

        $route = fn (string $slug): ?int => TransferRoute::query()->where('slug', $slug)->value('id');
        $location = fn (string $slug): ?int => Location::query()->where('slug', $slug)->value('id');

        // ---- Sections (index pages that list their children)
        $airports = $this->page('Airport transfers', 'airports', PageType::Section, null, 'Fixed-fare transfers from Edinburgh, Glasgow, Aberdeen and Inverness airports, with flight tracking and meet and greet.');
        $routes = $this->page('Popular routes', 'routes', PageType::Section, null, 'Fixed fares on the journeys our passengers book most.');
        $tours = $this->page('Private tours', 'tours', PageType::Section, null, 'Private day and multi-day tours with a local driver. Every stop is yours to choose.');
        $services = $this->page('Services', 'services', PageType::Section, null, 'Weddings, events and corporate travel across Scotland.');
        $legal = $this->page('Legal', 'legal', PageType::Section, null, 'Terms, privacy and cookies.', listed: false);

        // ---- Airports
        $edi = $this->page('Edinburgh Airport transfers', 'edinburgh-airport', PageType::Airport, $airports,
            'Fixed-fare transfers from EDI to Edinburgh, Glasgow, St Andrews, Gleneagles and anywhere in Scotland. We track your flight and meet you in arrivals.',
            ['location_id' => $location('edinburgh-airport')], [
                $this->block('booking_panel', ['booking_mode' => 'transfer']),
                $this->block('fares_table', ['heading' => 'Fixed fares from Edinburgh Airport', 'intro' => 'One price per car, including VAT, tolls and airport pick-up charges. Night fares (11pm to 6am) add 20%.']),
                $this->block('image_text', ['heading' => 'Where your driver meets you', 'scene' => 'hero', 'image_side' => 'right',
                    'body' => '<p>After you collect your bags and walk through into the arrivals hall, your driver will be waiting holding a name board with the lead passenger\'s name. They will help with your luggage and walk you to the car.</p><p>We follow your flight from take-off. If it lands early or late, your pick-up time moves with it.</p>']),
                $this->block('steps', ['heading' => 'Arrival checklist', 'items' => [
                    ['title' => 'Add your flight number', 'text' => 'We track it live, so a delay never costs you extra.'],
                    ['title' => 'Collect your bags', 'text' => 'Take your time. Waiting is free after landing.'],
                    ['title' => 'Look for your name', 'text' => 'Your driver stands in the arrivals hall with a name board.'],
                    ['title' => 'Relax', 'text' => 'Water and phone chargers are in every car.'],
                ]]),
                $this->faq('Edinburgh Airport transfer questions', [
                    ['How long is the drive to the city centre?', 'About 25 to 30 minutes to Princes Street and most city-centre hotels, depending on traffic.'],
                    ['Is the fare per person or per car?', 'Per car. The fare covers everyone in your party up to the car\'s seats, plus their luggage.'],
                    ['What if my flight is delayed by hours?', 'Your pick-up moves to your new landing time at no charge.'],
                    ['Can you take golf bags?', 'Yes. Tell us when you book so we send a car with room, usually the people carrier for groups of golfers.'],
                ]),
                $this->cta('Landing in Edinburgh soon?', 'Book in two minutes. Free cancellation up to 24 hours before pick-up.', 'Book your transfer', '/book'),
            ]);
        $this->page('Glasgow Airport transfers', 'glasgow-airport', PageType::Airport, $airports,
            'Fixed-fare transfers from GLA to Glasgow, Edinburgh, Loch Lomond and the west coast.',
            ['location_id' => $location('glasgow-airport')], [
                $this->block('booking_panel', ['booking_mode' => 'transfer']),
                $this->block('fares_table', ['heading' => 'Fixed fares from Glasgow Airport']),
                $this->cta('Flying into Glasgow?', 'Fixed price, flight tracking and a driver waiting in arrivals.', 'Book your transfer', '/book'),
            ]);

        // ---- Route
        $this->page('Edinburgh Airport to St Andrews', 'edinburgh-airport-to-st-andrews', PageType::Route, $routes,
            'A golfers\' transfer with room for clubs. Drop-off at the Old Course, your hotel or rental. About 1 hour 10 minutes.',
            ['route_id' => $route('edinburgh-airport-to-st-andrews')], [
                $this->block('fares_table', ['heading' => 'Fixed fares for this journey']),
                $this->block('rich_text', ['body' => '<h2>The journey</h2><p>From the airport we cross the Queensferry Crossing into Fife and follow the coast road to St Andrews. Your driver can stop on the way if you would like a coffee or a view of the Forth bridges.</p>']),
                $this->faq('Questions about this route', [
                    ['Is there room for golf clubs?', 'Yes. A saloon takes two sets of clubs; the people carrier takes up to six with luggage.'],
                    ['Can I book a return?', 'Yes. Add a return journey when you book.'],
                ]),
                $this->cta('Heading to St Andrews?', 'Fixed price, agreed when you book.', 'Book this route', '/book?route='.$route('edinburgh-airport-to-st-andrews')),
            ]);

        // ---- Tours
        $tourPages = [];
        foreach ([
            ['Loch Ness and Inverness', 'loch-ness-and-inverness', 'loch', 'Full day, bespoke', 'Central Belt to Inverness', 'from £495',
                'A custom itinerary through the Highlands to Loch Ness, with Urquhart Castle, whisky tastings and quiet viewpoints on the way.'],
            ['Speyside whisky trail', 'speyside-whisky-trail', 'glen', 'Full day', 'Speyside distilleries', 'Price on request',
                'Private tastings at Speyside\'s distilleries. Your driver drives, so everyone in your party can taste.'],
            ['Golf in St Andrews and the East Neuk', 'golf-st-andrews', 'coast', 'Single or multi-day', 'St Andrews, Kingsbarns, Carnoustie', 'Price on request',
                'Door-to-door travel between Scotland\'s championship links, with space for every bag and set of clubs.'],
        ] as $i => [$title, $slug, $scene, $duration, $area, $price, $summary]) {
            $tourPages[] = $this->page($title, $slug, PageType::Tour, $tours, $summary, ['sort_order' => $i], [
                $this->block('tour_facts', ['duration' => $duration, 'area' => $area, 'price_label' => $price, 'highlights' => []]),
                $this->block('rich_text', ['body' => '<p>'.$summary.'</p><p>Tell us your dates and what you would like to see, and we will plan the day around you.</p>']),
                $this->block('enquiry_form', ['heading' => 'Plan this tour', 'service' => 'tour']),
            ]);
        }

        // ---- Services
        $this->page('Weddings and events', 'weddings-and-events', PageType::Service, $services,
            'Cars for the couple, family and guests, with shuttles between hotel and venue timed to the minute.', [], [
                $this->block('image_text', ['heading' => 'Your day, on time', 'scene' => 'estate',
                    'body' => '<p>We coordinate every car around your timings, from the bridal car to guest shuttles at the end of the night.</p><ul><li>Cars for the couple, family and guests</li><li>Guest shuttles between hotel and venue</li><li>One point of contact on the day</li></ul>']),
                $this->block('enquiry_form', ['heading' => 'Ask about your date', 'service' => 'wedding']),
            ]);
        $this->page('Corporate travel', 'corporate-travel', PageType::Service, $services,
            'Discreet executive travel, roadshows and event transport with monthly invoicing.', [], [
                $this->block('image_text', ['heading' => 'One account for your team', 'scene' => 'city',
                    'body' => '<p>Airport runs, multi-stop days and investor roadshows, invoiced monthly with one point of contact.</p>']),
                $this->block('enquiry_form', ['heading' => 'Open a business account', 'service' => 'corporate']),
            ]);
        $this->page('Hotels and partners', 'partners', PageType::Service, null,
            'Give your guests reliable, fixed-price transfers. Partners get their own booking link, special rates and monthly statements.', [], [
                $this->block('promises', ['items' => [
                    ['icon' => 'fare', 'title' => 'Partner rates', 'text' => 'A discount or fixed fares for your guests.'],
                    ['icon' => 'card', 'title' => 'Monthly statements', 'text' => 'Commission and invoices in one statement each month.'],
                    ['icon' => 'greet', 'title' => 'Your own booking link', 'text' => 'A link and QR code for your concierge desk and website.'],
                ]]),
                $this->block('enquiry_form', ['heading' => 'Become a partner', 'intro' => 'Tell us about your hotel or business.', 'service' => 'corporate']),
            ]);

        // ---- About and legal
        $about = $this->page('About us', 'about', PageType::Standard, null, 'A small Scottish team of licensed drivers.', [], [
            $this->block('rich_text', ['body' => '<p>Write a short introduction to the business here: who you are, where you are based and what makes your service different.</p>']),
        ]);
        $legalPages = [];
        foreach (['terms' => 'Terms and conditions', 'privacy' => 'Privacy policy', 'cookies' => 'Cookie policy'] as $slug => $title) {
            $legalPages[$slug] = $this->page($title, $slug, PageType::Standard, $legal, null, ['show_in_listings' => true], [
                $this->block('rich_text', ['body' => '<p>Add your '.strtolower($title).' here. Ask your solicitor to review it before you go live.</p>']),
            ]);
        }

        // ---- Home
        $this->page('Home', '/', PageType::Home, null,
            'Airport transfers, chauffeur hire and private tours across Scotland at fixed prices.', [], [
                $this->block('hero', [
                    'heading' => 'Airport transfers and private tours across Scotland',
                    'text' => 'Edinburgh, Glasgow, Aberdeen, St Andrews, Gleneagles and the Highlands. Fixed fares, licensed chauffeurs and live flight tracking 24/7.',
                    'image' => 'images/editorial/highlands-autumn.png',
                    'scene' => 'hero',
                    'show_booking' => true,
                    'booking_mode' => 'transfer',
                ]),
                $this->block('promises', [
                    'heading' => 'Uncompromising Poise on Every Mile',
                    'eyebrow' => 'The Caledonian Standard',
                    'subtitle' => 'Every detail—from tyre tread checks to chilled glass Deeside water—is governed by strict dispatch protocol.',
                    'items' => [
                        ['icon' => 'shield', 'title' => 'Licensed & Underwritten', 'text' => 'Scottish council-plated executive vehicles with enhanced PVG vetted chauffeurs and £10M cover.'],
                        ['icon' => 'plane', 'title' => 'Live Flight Telemetry', 'text' => 'We track commercial & FBO flights from take-off. Delays never trigger extra waiting surcharges.'],
                        ['icon' => 'fare', 'title' => 'Transparent Fixed Tariffs', 'text' => 'The fare calculated before confirmation covers VAT, terminal drop-off charges, and motorway tolls.'],
                        ['icon' => 'phone', 'title' => '24/7 Edinburgh Dispatch', 'text' => 'Real human route controllers stationed at Charlotte Square around the clock.'],
                        ['icon' => 'greet', 'title' => 'Inside Terminal Meet & Greet', 'text' => 'Formal dressed chauffeurs await inside arrivals holding bespoke digital nameboards with luggage assistance.'],
                        ['icon' => 'cal', 'title' => 'Free 24-Hour Cancellation', 'text' => 'Plans shift—cancel up to 24 hours prior to scheduled pickup for an automatic 100% card refund.'],
                    ],
                ]),
                $this->block('steps', [
                    'heading' => 'How Your Scottish Chauffeur Works',
                    'eyebrow' => 'Effortless Reservation',
                    'items' => [
                        ['title' => 'Enter Route & Schedule', 'text' => 'Select Airport, Point-to-Point or Hourly Hire and confirm passenger & luggage capacity.'],
                        ['title' => 'Select Vehicle & Extras', 'text' => 'Compare live fixed pricing across S-Class LWB, V-Class, Range Rover and add child seats.'],
                        ['title' => 'Instant Dispatch Confirmation', 'text' => 'Receive immediate booking reference, VAT receipt, and live chauffeur telemetry.'],
                    ],
                ]),
                $this->block('fleet', [
                    'heading' => 'Acoustic Serenity in Every Cabin Class',
                    'eyebrow' => 'Sovereign Fleet',
                    'intro' => 'Inspect our live fleet categories—each maintained below 36 months of age and valeted before dispatch.',
                    'items' => [
                        ['title' => 'Mercedes-Benz E-Class Saloon', 'image' => 'images/editorial/heritage-hq.png', 'scene' => 'car1', 'tag' => 'Executive Saloon', 'rate' => 'from £45/hr', 'text' => 'Refined business transit across Edinburgh, Glasgow and airport links.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz S-Class LWB', 'image' => 'images/editorial/chauffeur-pickup.png', 'scene' => 'car1', 'tag' => 'First Class Saloon', 'rate' => 'from £85/hr', 'text' => 'Flagship executive saloon with reclining Nappa leather seats and acoustic glass.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz V-Class Extra-Long', 'image' => 'images/editorial/edinburgh-fbo.png', 'scene' => 'car2', 'tag' => 'Executive MPV', 'rate' => 'from £90/hr', 'text' => 'Conference lounge seating holding 7 passengers and 7 tour golf bags.', 'specs' => ['7 passengers', '7 large cases']],
                        ['title' => 'Range Rover Autobiography LWB', 'image' => 'images/editorial/glencoe-tour.png', 'scene' => 'car2', 'tag' => 'Luxury Highland SUV', 'rate' => 'from £110/hr', 'text' => 'All-wheel drive sovereign elevation tailored for Glen Coe and Highland tracks.', 'specs' => ['4 passengers', '4 large cases']],
                    ],
                ]),
                $this->block('routes_list', [
                    'heading' => 'Most Requested Scottish Routes',
                    'eyebrow' => 'Fixed Fare Matrix',
                    'intro' => 'Guaranteed locked pricing between Scotland\'s airports, city capitals, and championship estates.',
                    'items' => array_values(array_filter([
                        ['route_id' => $route('edinburgh-airport-to-edinburgh-city-centre'), 'text' => 'Direct to Princes Street, the Old Town and New Town hotels.'],
                        ['route_id' => $route('edinburgh-airport-to-glasgow-city-centre'), 'text' => 'Terminal pick-up to George Square, the SEC and the Hydro.'],
                        ['route_id' => $route('edinburgh-airport-to-st-andrews'), 'text' => 'Golfers\' transfer with room for clubs.'],
                        ['route_id' => $route('edinburgh-airport-to-gleneagles'), 'text' => 'A quiet drive into Perthshire for golf and spa weekends.'],
                    ], fn ($i) => $i['route_id'] !== null)),
                    'note' => 'Times are typical and depend on traffic. Prices shown are the lowest fare; every car is priced when you book.',
                ]),
                $this->block('tours_list', [
                    'heading' => 'Highland, castle and whisky tours',
                    'intro' => 'Private tours with a local driver. We plan single or multi-day routes around you.',
                    'source' => 'pages',
                    'page_ids' => array_map(fn (Page $p) => (string) $p->id, $tourPages),
                ]),
                $this->block('occasions', [
                    'items' => [
                        ['title' => 'Weddings and events', 'image' => 'images/editorial/baronial-wedding.png', 'scene' => 'estate', 'text' => 'Coordinated timings for ceremonies at castles, country houses and venues across Scotland.',
                            'points' => ['Cars for the couple, family and guests', 'Guest shuttles between hotel and venue'], 'button_label' => 'Ask about your date', 'button_url' => '/services/weddings-and-events'],
                        ['title' => 'Corporate travel', 'image' => 'images/editorial/heritage-hq.png', 'scene' => 'city', 'text' => 'Discreet executive travel between Edinburgh and Glasgow, with monthly invoicing and one point of contact.',
                            'points' => ['Multi-stop days and roadshows', 'Event transport and VIP arrivals'], 'button_label' => 'Open a business account', 'button_url' => '/services/corporate-travel'],
                    ],
                ]),
                $this->block('reviews', ['heading' => 'What our passengers say', 'count' => 3, 'minimum_rating' => 4]),
                $this->block('image_text', [
                    'heading' => 'Driven by people who live here',
                    'image' => 'images/editorial/glencoe-tour.png',
                    'scene' => 'drivers',
                    'image_side' => 'left',
                    'body' => '<p>Our drivers are local, council-licensed and know Scotland\'s roads in every season. On a tour, they know where to stop for the view, the coffee and the quiet bit of shore.</p>',
                ]),
                $this->faq('Frequently Asked Questions', [
                    ['How far in advance should I reserve my Scottish chauffeur?', 'We recommend reserving airport transfers at least 12–24 hours ahead. For Peak Festival August dates, castle weddings, or multi-day Highland expeditions, booking 2–4 weeks prior secures specific flagship models.'],
                    ['Do you track commercial and private jet flights automatically?', 'Yes. Whether you share an airline code like BA1442 or a private charter tail number, our dispatch centre monitors radar telemetry continuously and adjusts terminal positioning without late fees.'],
                    ['What is included in your cancellation guarantee?', 'Cancel more than 24 hours before pickup for a 100% refund. Cancel 12–24 hours ahead for a 50% refund. Inside 12 hours our concierge always seeks to accommodate flight schedule shifts.'],
                    ['Are airport drop-off fees, bridge tolls, and UK VAT included?', 'Every fixed fare displayed by our quote engine is 100% inclusive of VAT, airport pickup/dropoff barrier fees, and all Scottish motorway tolls.'],
                    ['Can your V-Class fleet accommodate golf foursomes with tour bags?', 'Yes. Our Mercedes-Benz V-Class Extra-Long is specifically commissioned for St Andrews, Troon, and Carnoustie golf transfers—holding up to 7 passengers plus 7 large tour cases cleanly.'],
                    ['Where will my driver meet me at the airport?', 'Inside the arrivals hall holding a bespoke digital nameboard. You will receive your chauffeur\'s name and direct mobile number prior to landing.'],
                ]),
                $this->cta('Planning a tour, wedding or corporate trip?', 'Tell us your dates and what you have in mind. We reply with a tailored plan and quote.', 'Request a quote', '/enquiry'),
            ]);

        $this->menus($airports, $tours, $services, $about, $legalPages, $edi);
    }

    /**
     * @param  array<string, mixed>  $extra
     * @param  list<array<string, mixed>>  $blocks
     */
    private function page(string $title, string $slug, PageType $type, ?Page $parent, ?string $excerpt, array $extra = [], array $blocks = [], bool $listed = true): Page
    {
        return Page::query()->create([
            'title' => $title,
            'slug' => $slug,
            'layout' => $type->value,
            'parent_id' => $parent?->id,
            'excerpt' => $excerpt,
            'blocks' => $blocks,
            'is_published' => true,
            'show_in_listings' => $listed,
            ...$extra,
        ]);
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    private function block(string $type, array $data): array
    {
        return ['type' => $type, 'data' => $data];
    }

    /** @param list<array{0: string, 1: string}> $items @return array<string, mixed> */
    private function faq(string $heading, array $items): array
    {
        return $this->block('faq', ['heading' => $heading, 'items' => array_map(fn (array $i): array => ['question' => $i[0], 'answer' => $i[1]], $items)]);
    }

    /** @return array<string, mixed> */
    private function cta(string $heading, string $text, string $label, string $url): array
    {
        return $this->block('cta', ['heading' => $heading, 'text' => $text, 'button_label' => $label, 'button_url' => $url, 'show_phone' => true]);
    }

    /** @param array<string, Page> $legal */
    private function menus(Page $airports, Page $tours, Page $services, Page $about, array $legal, Page $edi): void
    {
        $make = function (string $name, string $location, array $items): void {
            $menu = Menu::query()->create(['name' => $name, 'is_visible' => true]);
            MenuLocation::query()->create(['menu_id' => $menu->id, 'location' => $location]);
            foreach ($items as $order => $item) {
                $attrs = ['menu_id' => $menu->id, 'order' => $order, 'title' => $item[0]];
                $attrs += match (true) {
                    $item[1] instanceof Page => ['type' => 'model', 'linkable_type' => $item[1]->getMorphClass(), 'linkable_id' => $item[1]->id],
                    str_starts_with((string) $item[1], 'site.') => ['type' => 'route', 'route' => $item[1], 'route_parameters' => []],
                    default => ['type' => 'link', 'url' => $item[1]],
                };
                MenuItem::query()->create($attrs);
            }
        };

        $make('Main menu', 'header', [['Airports', $airports], ['Tours', $tours], ['Weddings & events', $services], ['Partners', '/partners'], ['Manage booking', 'site.manage']]);
        $make('Services', 'footer_services', [['Edinburgh Airport', $edi], ['All airport transfers', $airports], ['Private tours', $tours], ['Weddings and corporate', $services], ['Hotels and partners', '/partners']]);
        $make('Company', 'footer_company', [['About us', $about], ['Request a quote', 'site.enquiry']]);
        $make('Legal', 'footer_legal', array_map(fn (Page $p): array => [$p->title, $p], array_values($legal)));
    }
}
