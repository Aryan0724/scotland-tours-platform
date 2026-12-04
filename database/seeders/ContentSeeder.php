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
 * Starter website: the luxury Scotland Tours website with 20-25 sections on
 * main pages, 10+ sections on all destination, service, and airport pages,
 * interactive network maps, editorial photography, testimonials, fleet showcases,
 * and comprehensive conversion CTAs.
 */
final class ContentSeeder extends Seeder
{
    public function run(): void
    {
        // Seed or update content pages cleanly

        $route = fn (string $slug): ?int => TransferRoute::query()->where('slug', $slug)->value('id');
        $location = fn (string $slug): ?int => Location::query()->where('slug', $slug)->value('id');

        // =========================================================================
        // 1. SECTIONS (Index pages listing their children + 10-12 rich blocks each)
        // =========================================================================

        $airports = $this->page(
            'Airport transfers',
            'airports',
            PageType::Section,
            null,
            'Fixed-fare transfers from Edinburgh, Glasgow, Aberdeen and Inverness airports, with flight tracking and meet and greet.',
            [],
            [
                $this->block('hero', [
                    'heading' => 'Scotland Airport Transfers & Private FBO Aviation',
                    'text' => 'Direct executive transfers connecting Edinburgh (EDI), Glasgow (GLA), Aberdeen (ABZ) and Inverness (INV) with live radar flight tracking and 60 minutes complimentary arrivals wait.',
                    'image' => 'images/editorial/edinburgh-fbo.png',
                    'scene' => 'hero',
                    'show_booking' => true,
                    'booking_mode' => 'transfer',
                ]),
                $this->airportHubs(
                    'Commercial Terminals & Private Aviation FBOs',
                    'Aviation Gateways',
                    'Direct airside gate meets, luggage assistance, and executive vehicle staging at Scotland\'s international gateways.'
                ),
                $this->aviation(
                    'Tail-Number Telemetry & FBO Apron Transfers',
                    'Private Aviation Protocol',
                    'Seamlessly connecting private jet charters at Edinburgh Signature FBO, Glasgow Jet Centre, and Dyce Heliports directly to castle estates and boardrooms.'
                ),
                $this->block('promises', [
                    'heading' => 'Uncompromising Airport Standards',
                    'eyebrow' => 'Scotland Tours Standard',
                    'subtitle' => 'Every detail—from ATC radar tracking to terminal baggage escort—is governed by strict dispatch protocol.',
                    'items' => [
                        ['icon' => 'plane', 'title' => 'Live Radar ATC Telemetry', 'text' => 'We track commercial airline and private tail numbers continuously. Diversions or delays never incur waiting fees.'],
                        ['icon' => 'clock', 'title' => '60 Minutes Complimentary Wait', 'text' => 'Take your time through UK Border Control and baggage reclaim. Waiting begins only after your wheels touch down.'],
                        ['icon' => 'greet', 'title' => 'Inside Arrivals Meet & Greet', 'text' => 'Your chauffeur stands inside the arrivals hall holding a bespoke digital iPad nameboard with full luggage porterage.'],
                        ['icon' => 'fare', 'title' => 'Guaranteed Fixed Tariffs', 'text' => 'All drop-off fees, terminal barrier charges, bridge tolls and UK VAT are included upfront in your locked quote.'],
                        ['icon' => 'shield', 'title' => 'Council Executive Licensed', 'text' => 'City Council plated Mercedes-Benz & Range Rover fleet with enhanced PVG vetted chauffeurs and £10M cover.'],
                        ['icon' => 'cal', 'title' => 'Free 24-Hour Cancellation', 'text' => 'Plans change—cancel more than 24 hours prior to scheduled touchdown for an immediate 100% card refund.'],
                    ],
                ]),
                $this->block('steps', [
                    'heading' => 'From Runway to Chauffeur Cabin',
                    'eyebrow' => 'Effortless Arrival',
                    'items' => [
                        ['title' => 'Add Your Flight Code', 'text' => 'Provide BA1442, UA36 or your private charter tail—our automated telemetry adjusts your chauffeur\'s arrival time.'],
                        ['title' => 'Clear Border & Bags', 'text' => 'Proceed through UK Border Control at your leisure. Your 60 minutes free waiting window gives complete peace of mind.'],
                        ['title' => 'Meet In Arrivals Hall', 'text' => 'Your suited chauffeur awaits with your nameboard, assists with heavy bags, and escorts you to the executive bay.'],
                    ],
                ]),
                $this->block('fleet', [
                    'heading' => 'Executive Fleet Staged at Scottish Gateways',
                    'eyebrow' => 'Sovereign Fleet',
                    'intro' => 'Each vehicle valeted before dispatch, supplied with chilled glass Deeside mineral water and fast 5G connectivity.',
                    'items' => [
                        ['title' => 'Mercedes-Benz E-Class Saloon', 'image' => 'images/editorial/heritage-hq.png', 'scene' => 'car1', 'tag' => 'Executive Saloon', 'rate' => 'from £45/hr', 'text' => 'Refined business transit across Edinburgh, Glasgow and airport links.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz S-Class LWB', 'image' => 'images/editorial/chauffeur-pickup.png', 'scene' => 'car1', 'tag' => 'First Class Saloon', 'rate' => 'from £85/hr', 'text' => 'Flagship executive saloon with reclining Nappa leather seats and acoustic glass.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz V-Class Extra-Long', 'image' => 'images/editorial/edinburgh-fbo.png', 'scene' => 'car2', 'tag' => 'Executive MPV', 'rate' => 'from £90/hr', 'text' => 'Conference lounge seating holding 7 passengers and 7 tour golf bags.', 'specs' => ['7 passengers', '7 large cases']],
                        ['title' => 'Range Rover Autobiography LWB', 'image' => 'images/editorial/glencoe-tour.png', 'scene' => 'car2', 'tag' => 'Luxury Highland SUV', 'rate' => 'from £110/hr', 'text' => 'All-wheel drive sovereign elevation tailored for Glen Coe and Highland tracks.', 'specs' => ['4 passengers', '4 large cases']],
                    ],
                ]),
                $this->map(
                    'Scotland Airport & Private Aviation Network',
                    'Terminal Coverage',
                    'Direct highway and estate links connecting EDI, GLA, ABZ and INV with Scotland\'s five-star resorts.'
                ),
                $this->amenities(
                    'In-Cabin Arrival Amenities',
                    'Guest Hospitality',
                    'Restorative touches that transform your arrival into immediate calm.'
                ),
                $this->comparison(
                    'Airport Chauffeur Benchmark vs Street Cabs',
                    'Service Comparison',
                    'Why leading multinational executives and golf parties refuse app taxis at Edinburgh & Glasgow.'
                ),
                $this->testimonials(
                    'Airport Passenger Praise Across Five Continents',
                    'Verified Praise',
                    'Read authentic commentary from commercial and private aviation guests.'
                ),
                $this->faq('Airport Transfer Questions & Meeting Points', [
                    ['Where does my driver meet me at the airport?', 'Inside the arrivals hall holding a bespoke digital nameboard. You will receive your chauffeur\'s name and direct mobile number prior to landing.'],
                    ['What if my flight is delayed by several hours?', 'We track commercial flights and private tail numbers continuously. Your pickup moves automatically to your actual landing time with zero extra charges.'],
                    ['How much luggage can your vehicles hold?', 'Our executive saloons comfortably take 2 large suitcases plus cabin bags; our extra-long V-Class takes up to 7 passengers and 7 full-sized tour golf bags.'],
                    ['Are airport drop-off fees and tolls included?', 'Yes. Every fixed quote is 100% inclusive of all airport terminal barrier fees, bridge tolls, and UK VAT.'],
                    ['Can you provide child safety seats for airport pickups?', 'Yes. Complimentary sanitised Isofix baby and booster seats are installed ahead of your flight upon request.'],
                ]),
                $this->block('enquiry_form', [
                    'heading' => 'Enquire About Airport Meet & Greet',
                    'intro' => 'Provide your flight numbers and passenger requirements. Our Edinburgh dispatch team replies within 60 minutes.',
                    'service' => 'airport',
                ]),
                $this->cta('Flying into a Scottish Airport Soon?', 'Calculate your fixed fare in two minutes. Complimentary flight radar tracking and 60 minutes free waiting included.', 'Book your airport transfer', '/book'),
            ]
        );

        $routes = $this->page(
            'Popular routes',
            'routes',
            PageType::Section,
            null,
            'Fixed fares on the journeys our passengers book most.',
            [],
            [
                $this->block('hero', [
                    'heading' => 'Guaranteed Fixed-Fare Scottish Routes',
                    'text' => 'Transparent locked pricing between Scotland\'s airports, city centres, and five-star championship golf estates.',
                    'image' => 'images/editorial/highlands-autumn.png',
                    'scene' => 'hero',
                    'show_booking' => true,
                    'booking_mode' => 'transfer',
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
                $this->map(
                    'Scotland Route Network & Travel Times',
                    'Intercity Highways',
                    'Direct motorway and coastal routes monitored 24/7 by Edinburgh route controllers.'
                ),
                $this->block('steps', [
                    'heading' => 'How Fixed-Fare Route Booking Works',
                    'eyebrow' => 'Simple Reservation',
                    'items' => [
                        ['title' => 'Select Route & Schedule', 'text' => 'Pick your origin, destination, and preferred pickup date and time.'],
                        ['title' => 'Choose Vehicle Class', 'text' => 'Compare locked fares across Mercedes E-Class, S-Class LWB, V-Class, and Range Rover.'],
                        ['title' => 'Instant Confirmation', 'text' => 'Receive your VAT invoice, booking reference, and direct chauffeur contact.'],
                    ],
                ]),
                $this->block('fleet', [
                    'heading' => 'Vehicles Dedicated to Route Travel',
                    'eyebrow' => 'Sovereign Fleet',
                    'intro' => 'Acoustic comfort and generous luggage capacity on every Scottish route.',
                    'items' => [
                        ['title' => 'Mercedes-Benz E-Class Saloon', 'image' => 'images/editorial/heritage-hq.png', 'scene' => 'car1', 'tag' => 'Executive Saloon', 'rate' => 'from £45/hr', 'text' => 'Refined business transit across Edinburgh, Glasgow and airport links.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz S-Class LWB', 'image' => 'images/editorial/chauffeur-pickup.png', 'scene' => 'car1', 'tag' => 'First Class Saloon', 'rate' => 'from £85/hr', 'text' => 'Flagship executive saloon with reclining Nappa leather seats and acoustic glass.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz V-Class Extra-Long', 'image' => 'images/editorial/edinburgh-fbo.png', 'scene' => 'car2', 'tag' => 'Executive MPV', 'rate' => 'from £90/hr', 'text' => 'Conference lounge seating holding 7 passengers and 7 tour golf bags.', 'specs' => ['7 passengers', '7 large cases']],
                        ['title' => 'Range Rover Autobiography LWB', 'image' => 'images/editorial/glencoe-tour.png', 'scene' => 'car2', 'tag' => 'Luxury Highland SUV', 'rate' => 'from £110/hr', 'text' => 'All-wheel drive sovereign elevation tailored for Glen Coe and Highland tracks.', 'specs' => ['4 passengers', '4 large cases']],
                    ],
                ]),
                $this->comparison(
                    'Fixed Fares vs Unpredictable Metres',
                    'Pricing Integrity',
                    'Know the exact cost before stepping into the vehicle—no surprise gridlock meters.'
                ),
                $this->amenities(
                    'Travel In Restful Serenity',
                    'Onboard Comforts',
                    'Recharge with high-speed 5G Wi-Fi, bottled Scottish spring water, and USB-C laptop power.'
                ),
                $this->partners(
                    'Five-Star Destinations We Serve Daily',
                    'Estate Partners',
                    'Direct concierge drop-offs at Scotland\'s iconic hotels and golf resorts.'
                ),
                $this->testimonials(
                    'Commuter & Leisure Passenger Praise',
                    'Verified Praise',
                    'What regular travellers say about our Scottish route transfers.'
                ),
                $this->faq('Scottish Route Transfer Questions', [
                    ['Is the price per person or per vehicle?', 'All our quotes are per vehicle. The price covers everyone in your party up to the vehicle\'s passenger capacity.'],
                    ['Are tolls, parking fees, and VAT included?', 'Yes. The quoted price is completely all-inclusive with zero surprise extras.'],
                    ['Can we make a quick coffee or viewpoint stop on the route?', 'Yes. Our chauffeurs will gladly accommodate brief stops on scenic stretches such as the Queensferry Crossing or Perthshire.'],
                    ['Can I book a return journey at the same time?', 'Yes. Add a return journey during online booking to receive seamless return coordination.'],
                ]),
                $this->block('enquiry_form', [
                    'heading' => 'Request a Custom Scottish Route Quote',
                    'intro' => 'Travelling between Scottish cities, golf courses or private estates? Tell us your pickup location.',
                    'service' => 'transfer',
                ]),
                $this->cta('Need a Route Not Listed Here?', 'Our quote engine calculates bespoke door-to-door fares across any Scottish address instantly.', 'Calculate your route quote', '/book'),
            ]
        );

        $tours = $this->page(
            'Private tours',
            'tours',
            PageType::Section,
            null,
            'Private day and multi-day tours with a local driver. Every stop is yours to choose.',
            [],
            [
                $this->block('hero', [
                    'heading' => 'Private Scottish Highland & Whisky Chauffeur Tours',
                    'text' => 'Bespoke single and multi-day private journeys through Glen Coe, the Isle of Skye, Loch Ness and Speyside distilleries in whisper-quiet luxury.',
                    'image' => 'images/editorial/glencoe-tour.png',
                    'scene' => 'loch',
                    'show_booking' => false,
                ]),
                $this->block('promises', [
                    'heading' => 'The Private Chauffeur Tour Experience',
                    'eyebrow' => 'Curated Scottish Travel',
                    'subtitle' => 'No crowded coaches or rushed schedules—every mile, viewpoint and distillery tasting is planned around you.',
                    'items' => [
                        ['icon' => 'car', 'title' => 'Tailored Bespoke Itineraries', 'text' => 'We design routes matching your personal interests: historic castles, single malt tastings, Outlander locations, or remote lochs.'],
                        ['icon' => 'greet', 'title' => 'Knowledgeable Scottish Chauffeurs', 'text' => 'Local professional drivers who know Scotland\'s secret passes, timing viewpoints for golden-hour light and avoiding tourist congestion.'],
                        ['icon' => 'shield', 'title' => 'Whisper-Quiet Highland Vehicles', 'text' => 'Range Rover Autobiography and Mercedes V-Class with panoramic glass roofs, acoustic insulation, and elevated viewing.'],
                        ['icon' => 'card', 'title' => 'Safe Single-Malt Tastings', 'text' => 'Your driver is your designated chauffeur—everyone in your party can enjoy distillery tastings with complete peace of mind.'],
                        ['icon' => 'clock', 'title' => 'Flexible Golden-Hour Pacing', 'text' => 'Stay longer at a viewpoint or skip a stop if weather changes. The day moves entirely at your party\'s preferred pace.'],
                        ['icon' => 'pin', 'title' => 'Door-to-Door Hotel Collection', 'text' => 'Direct morning pickup from your Edinburgh, Glasgow, or Highland estate hotel and return in the evening.'],
                    ],
                ]),
                $this->block('image_text', [
                    'heading' => 'Driven by People Who Live Here',
                    'eyebrow' => 'Local Intelligence',
                    'badge' => 'Highland Chauffeurs',
                    'image' => 'images/editorial/glencoe-tour.png',
                    'scene' => 'drivers',
                    'image_side' => 'left',
                    'button_label' => 'Discuss Your Itinerary',
                    'button_url' => '/enquiry',
                    'body' => '<p>Our chauffeurs are Scotland residents who know the Highlands in every weather condition and season. On tour, they know where to stop for breathtaking mountain panoramas, warm artisan bakeries, and quiet shores away from coach parties.</p><p>From single-day Edinburgh excursions to multi-day North Coast 500 expeditions, travel in restorative acoustic calm.</p>',
                ]),
                $this->gallery(
                    'Highland Photography Dossier',
                    'Visual Expedition',
                    'Authentic scenes captured across Glen Coe, Speyside, Rannoch Moor and historic Scottish estates.',
                    [
                        ['title' => 'Autumn Gold Across Rannoch Moor', 'caption' => 'Dramatic sweeps of Highland heather', 'image_url' => 'images/editorial/highlands-autumn.png', 'link_url' => '/tours'],
                        ['title' => 'Glen Coe Sovereign Chauffeur', 'caption' => 'Whisper-quiet luxury through the mountains', 'image_url' => 'images/editorial/glencoe-tour.png', 'link_url' => '/tours'],
                        ['title' => 'Speyside Single Malt Circuit', 'caption' => 'Safe private distillery tastings', 'image_url' => 'images/editorial/heritage-hq.png', 'link_url' => '/tours'],
                        ['title' => 'Private Jet Apron Transfer', 'caption' => 'Direct FBO airside link to Highland estates', 'image_url' => 'images/editorial/edinburgh-fbo.png', 'link_url' => '/airports'],
                        ['title' => 'Baronial Scottish Castle Arrival', 'caption' => 'Historic estate collections and wedding tours', 'image_url' => 'images/editorial/baronial-wedding.png', 'link_url' => '/services/weddings-and-events'],
                        ['title' => 'Edinburgh New Town Headquarters', 'caption' => 'Stationed in Charlotte Square, Edinburgh', 'image_url' => 'images/editorial/chauffeur-pickup.png', 'link_url' => '/about'],
                    ]
                ),
                $this->map(
                    'Highland Tour Destinations & Scenic Passes',
                    'Touring Network',
                    'Explore our curated routes through Glen Coe, Loch Ness, Isle of Skye, St Andrews, and Speyside.'
                ),
                $this->amenities(
                    'Highland Expedition Amenities',
                    'Onboard Comforts',
                    'Stay comfortable in any Scottish season with twin golf umbrellas, cashmere throws, and chilled spring water.'
                ),
                $this->timeline(
                    'A Typical Private Tour Day',
                    'Tour Day Flow',
                    'How your private Scottish chauffeur day unfolds seamlessly from morning collection to evening return.',
                    [
                        ['time' => '08:30', 'title' => 'Hotel Collection & Briefing', 'desc' => 'Your suited chauffeur meets you at your hotel lobby with vehicle valeted, chilled water stocked, and day route confirmed.'],
                        ['time' => '11:00', 'title' => 'Scenic Highland Pass & Viewpoint', 'desc' => 'Stops at dramatic mountain panoramas with time for golden-hour photography and artisan morning refreshments.'],
                        ['time' => '13:00', 'title' => 'Estate Lunch & Distillery Tasting', 'desc' => 'Reserved table at a country inn or private distillery tasting with safe designated chauffeur driving.'],
                        ['time' => '17:30', 'title' => 'Relaxed Return to Hotel Porte-Cochère', 'desc' => 'Smooth transit back to your Edinburgh, Glasgow, or Highland hotel with door-to-door luggage escort.'],
                    ]
                ),
                $this->testimonials(
                    'Highland Tour Guest Praise',
                    'Guest Stories',
                    'Read how international travellers experienced Scotland\'s beauty in private chauffeur comfort.'
                ),
                $this->faq('Private Scottish Tour Questions', [
                    ['Can we customise the tour itinerary completely?', 'Yes. Every tour is 100% private and bespoke. Tell us what you want to see, and we will plan the routing, stops and timing around you.'],
                    ['How many passengers can fit on a private tour?', 'Our Mercedes-Benz V-Class comfortably seats up to 7 adults with ample space for bags, coats, and purchases; our Range Rover Autobiography is ideal for up to 4 adults.'],
                    ['Can we include distillery tastings on the tour?', 'Absolutely. Because your chauffeur handles all driving, everyone in your party can safely enjoy Scotland\'s single malts.'],
                    ['Do you arrange multi-day Highland tours?', 'Yes. We routinely arrange 2 to 7-day tours covering the North Coast 500, Isle of Skye, Cairngorms, and the West Coast with driver accommodation included.'],
                ]),
                $this->block('enquiry_form', [
                    'heading' => 'Design Your Private Highland Expedition',
                    'intro' => 'Tell us the castles, distilleries or scenery you wish to visit. We tailor private Range Rover itineraries.',
                    'service' => 'tour',
                ]),
                $this->cta('Plan Your Custom Scottish Highland Tour', 'Tell us your dates, party size, and what you would like to explore. We reply with a detailed bespoke plan and quote.', 'Request a tour itinerary', '/enquiry'),
            ]
        );

        $services = $this->page(
            'Services',
            'services',
            PageType::Section,
            null,
            'Weddings, events and corporate travel across Scotland.',
            [],
            [
                $this->block('hero', [
                    'heading' => 'Scottish Chauffeur Services & Executive Logistics',
                    'text' => 'From ceremonial castle wedding fleets and VIP diplomatic logistics to airport transfers and corporate roadshows across Edinburgh and Glasgow.',
                    'image' => 'images/editorial/baronial-wedding.png',
                    'scene' => 'estate',
                    'show_booking' => true,
                    'booking_mode' => 'transfer',
                ]),
                $this->serviceDisciplines(
                    'Complete Chauffeur Disciplines',
                    'Service Portfolio',
                    'Book instant airport transfers online, or request bespoke concierge orchestration for weddings, tours, and corporate accounts.'
                ),
                $this->block('image_text', [
                    'heading' => 'Corporate Roadshows & Investor Transport',
                    'eyebrow' => 'Executive Accounts',
                    'badge' => 'NDA Protected',
                    'image' => 'images/editorial/heritage-hq.png',
                    'scene' => 'city',
                    'image_side' => 'right',
                    'button_label' => 'Open a Business Account',
                    'button_url' => '/services/corporate-travel',
                    'body' => '<p>Airport runs, multi-stop financial days and investor roadshows between Edinburgh and Glasgow, invoiced monthly with one dedicated point of contact.</p><p>Every vehicle is equipped with fast 5G Wi-Fi, passenger privacy glass, USB-C fast charging, and experienced chauffeurs bound by non-disclosure agreements.</p>',
                ]),
                $this->block('image_text', [
                    'heading' => 'Ribbon-Dressed Castle Wedding Fleets',
                    'eyebrow' => 'Ceremonial Travel',
                    'badge' => '300+ Castles Served',
                    'image' => 'images/editorial/baronial-wedding.png',
                    'scene' => 'estate',
                    'image_side' => 'left',
                    'button_label' => 'Explore Wedding Services',
                    'button_url' => '/services/weddings-and-events',
                    'body' => '<p>Coordinating multi-car bridal, groom, and guest movements across Scotland\'s baronial castle estates requires forensic precision matched to your wedding planner\'s minute-by-minute timeline.</p><p>From immaculate satin ribbon dressing to guest shuttles timed to the minute at the end of the evening, your celebration receives white-glove dignity.</p>',
                ]),
                $this->block('fleet', [
                    'heading' => 'Executive Fleet For Every Service Discipline',
                    'eyebrow' => 'Sovereign Fleet',
                    'intro' => 'Maintained to sovereign standards: Mercedes S-Class LWB, V-Class Extra-Long, and Range Rover Autobiography.',
                    'items' => [
                        ['title' => 'Mercedes-Benz E-Class Saloon', 'image' => 'images/editorial/heritage-hq.png', 'scene' => 'car1', 'tag' => 'Executive Saloon', 'rate' => 'from £45/hr', 'text' => 'Refined business transit across Edinburgh, Glasgow and airport links.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz S-Class LWB', 'image' => 'images/editorial/chauffeur-pickup.png', 'scene' => 'car1', 'tag' => 'First Class Saloon', 'rate' => 'from £85/hr', 'text' => 'Flagship executive saloon with reclining Nappa leather seats and acoustic glass.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz V-Class Extra-Long', 'image' => 'images/editorial/edinburgh-fbo.png', 'scene' => 'car2', 'tag' => 'Executive MPV', 'rate' => 'from £90/hr', 'text' => 'Conference lounge seating holding 7 passengers and 7 tour golf bags.', 'specs' => ['7 passengers', '7 large cases']],
                        ['title' => 'Range Rover Autobiography LWB', 'image' => 'images/editorial/glencoe-tour.png', 'scene' => 'car2', 'tag' => 'Luxury Highland SUV', 'rate' => 'from £110/hr', 'text' => 'All-wheel drive sovereign elevation tailored for Glen Coe and Highland tracks.', 'specs' => ['4 passengers', '4 large cases']],
                    ],
                ]),
                $this->amenities(
                    'Curated In-Cabin Hospitality',
                    'Passenger Comfort',
                    'Thoughtful physical touches that transform transit into peaceful productivity.'
                ),
                $this->timeline(
                    'Service Delivery & Dispatch Protocol',
                    'Operational Standards',
                    'How our Edinburgh dispatch centre prepares for every executive assignment.',
                    [
                        ['time' => 'T-180 Min', 'title' => '40-Point Valet & Disinfection', 'desc' => 'Vehicle undergoes hand-wash, steam sterilisation, leather treatment, and chilled spring water stocking.'],
                        ['time' => 'T-90 Min', 'title' => 'Route & Traffic Reconnaissance', 'desc' => 'Controllers verify live Traffic Scotland sensors and flight radar to confirm optimum routing.'],
                        ['time' => 'T-30 Min', 'title' => 'On-Station Early Positioning', 'desc' => 'Chauffeur arrives at your hotel, residence or airport terminal 30 minutes ahead of scheduled pickup.'],
                        ['time' => 'Departure', 'title' => 'Executive Porterage & Transit', 'desc' => 'Discreet, safe, and punctual transfer to your meeting, celebration, or flight gate.'],
                    ]
                ),
                $this->comparison(
                    'Scotland Tours vs Standard Taxi & App Hailing',
                    'Benchmark Matrix',
                    'Why corporate clients, event organizers, and five-star concierges choose Scotland Tours.'
                ),
                $this->map(
                    'Operational Coverage Across Scotland',
                    'Service Network',
                    'Serving the Central Belt, Highlands, East Lothian, Kingdom of Fife, and Perthshire estates.'
                ),
                $this->testimonials(
                    'Corporate & Event Organiser Praise',
                    'Client Praise',
                    'Feedback from corporate directors, wedding couples, and event managers.'
                ),
                $this->faq('Chauffeur Services & Account FAQs', [
                    ['Can corporate clients set up monthly invoicing?', 'Yes. We provide consolidated monthly VAT invoices, detailed journey reports, and priority dispatch booking for corporate account holders.'],
                    ['How many vehicles can you supply for large events or weddings?', 'We can deploy dedicated multi-car fleets combining flagship S-Class saloons for VIPs with luxury V-Class MPVs and executive minibuses for guest shuttles.'],
                    ['Are drivers bound by confidentiality and non-disclosure agreements?', 'Yes. All our chauffeurs sign rigorous confidentiality agreements protecting corporate discussions and passenger privacy.'],
                    ['Do you offer hourly as-directed chauffeur hire?', 'Yes. As-directed hourly hire gives you a vehicle and driver on standby for multi-stop meetings, shopping, or evening engagements.'],
                ]),
                $this->block('enquiry_form', [
                    'heading' => 'Enquire Across All Chauffeur Disciplines',
                    'intro' => 'Specify your preferred vehicle class and date. Our senior operations desk will confirm availability and fixed pricing.',
                    'service' => 'chauffeur',
                ]),
                $this->cta('Planning an Event, Wedding, or Corporate Trip?', 'Tell us your dates, passenger requirements, and itinerary. We reply with a detailed logistical plan and transparent quote.', 'Request a tailored quote', '/enquiry'),
            ]
        );

        $legal = $this->page('Legal', 'legal', PageType::Section, null, 'Terms, privacy and cookies.', listed: false);

        // =========================================================================
        // 2. AIRPORT DETAIL PAGES (10+ sections each)
        // =========================================================================

        $edi = $this->page(
            'Edinburgh Airport transfers',
            'edinburgh-airport',
            PageType::Airport,
            $airports,
            'Fixed-fare transfers from EDI to Edinburgh, Glasgow, St Andrews, Gleneagles and anywhere in Scotland. We track your flight and meet you in arrivals.',
            ['location_id' => $location('edinburgh-airport')],
            [
                $this->block('booking_panel', ['booking_mode' => 'transfer']),
                $this->block('fares_table', [
                    'heading' => 'Fixed fares from Edinburgh Airport',
                    'intro' => 'One price per car, including VAT, tolls and airport pick-up charges. Night fares (11pm to 6am) add 20%.',
                ]),
                $this->block('image_text', [
                    'heading' => 'Where Your Chauffeur Meets You Inside EDI',
                    'eyebrow' => 'Arrival Protocol',
                    'badge' => 'EDI Terminal Meet',
                    'scene' => 'hero',
                    'image_side' => 'right',
                    'image' => 'images/editorial/chauffeur-pickup.png',
                    'body' => '<p>After you collect your bags and walk through into the arrivals hall, your driver will be waiting holding a bespoke digital nameboard with the lead passenger\'s name. They will help with your luggage and escort you directly to the car.</p><p>We follow your flight from take-off using live radar telemetry. If it lands early or late, your pick-up time moves with it automatically at no extra charge.</p>',
                ]),
                $this->block('steps', [
                    'heading' => 'Edinburgh Airport Arrival Checklist',
                    'eyebrow' => 'Effortless Arrival',
                    'items' => [
                        ['title' => 'Add Your Flight Number', 'text' => 'We track it live via radar telemetry, so a delay never costs you extra.'],
                        ['title' => 'Collect Your Bags', 'text' => 'Take your time through baggage reclaim. 60 minutes waiting is complimentary.'],
                        ['title' => 'Look for Your Nameboard', 'text' => 'Your suited chauffeur stands in the arrivals hall holding your digital name.'],
                        ['title' => 'Relax in Chilled Comfort', 'text' => 'Deeside water, cashmere throws, and fast 5G Wi-Fi await in every car.'],
                    ],
                ]),
                $this->aviation(
                    'Signature Flight Support FBO at Edinburgh Airport',
                    'Private Aviation Gateways',
                    'Discreet ramp coordination, private jet tail-number tracking, and airside luggage transfers for executive private aviation guests.'
                ),
                $this->block('fleet', [
                    'heading' => 'Available Fleet at Edinburgh Airport',
                    'eyebrow' => 'Sovereign Fleet',
                    'intro' => 'Saloon, first class, and extra-long MPV options staged within 5 minutes of EDI.',
                    'items' => [
                        ['title' => 'Mercedes-Benz E-Class Saloon', 'image' => 'images/editorial/heritage-hq.png', 'scene' => 'car1', 'tag' => 'Executive Saloon', 'rate' => 'from £45/hr', 'text' => 'Refined business transit across Edinburgh, Glasgow and airport links.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz S-Class LWB', 'image' => 'images/editorial/chauffeur-pickup.png', 'scene' => 'car1', 'tag' => 'First Class Saloon', 'rate' => 'from £85/hr', 'text' => 'Flagship executive saloon with reclining Nappa leather seats and acoustic glass.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz V-Class Extra-Long', 'image' => 'images/editorial/edinburgh-fbo.png', 'scene' => 'car2', 'tag' => 'Executive MPV', 'rate' => 'from £90/hr', 'text' => 'Conference lounge seating holding 7 passengers and 7 tour golf bags.', 'specs' => ['7 passengers', '7 large cases']],
                        ['title' => 'Range Rover Autobiography LWB', 'image' => 'images/editorial/glencoe-tour.png', 'scene' => 'car2', 'tag' => 'Luxury Highland SUV', 'rate' => 'from £110/hr', 'text' => 'All-wheel drive sovereign elevation tailored for Glen Coe and Highland tracks.', 'specs' => ['4 passengers', '4 large cases']],
                    ],
                ]),
                $this->map(
                    'Direct Routes from Edinburgh Airport',
                    'Transfer Hub',
                    'Connecting EDI to Edinburgh City Centre (25 mins), Glasgow (50 mins), St Andrews (70 mins), and Gleneagles (50 mins).'
                ),
                $this->amenities(
                    'Post-Flight Restorative Amenities',
                    'Cabin Comforts',
                    'Deeside Scottish spring water, device fast-charging, and quiet acoustic insulation.'
                ),
                $this->testimonials(
                    'EDI Passenger Reviews',
                    'Verified Praise',
                    'Read feedback from frequent business flyers and international vacationers landing at EDI.'
                ),
                $this->faq('Edinburgh Airport Transfer Questions', [
                    ['How long is the drive to Edinburgh city centre?', 'About 25 to 30 minutes to Princes Street, George Street, and New Town hotels, depending on traffic.'],
                    ['Is the fare per person or per car?', 'Per car. The fare covers everyone in your party up to the car\'s seats, plus their luggage.'],
                    ['What if my flight lands early or is diverted?', 'We monitor radar telemetry from wheels-up. Your chauffeur adjusts their staging automatically without phone calls.'],
                    ['Can you take golf bags to St Andrews or Gleneagles?', 'Yes. Our Mercedes V-Class easily takes up to 7 passengers with 7 hard golf travel bags.'],
                    ['Where do you meet private jet charter passengers?', 'At Signature Flight Support FBO on the apron side of Edinburgh Airport, with direct airside luggage assistance.'],
                ]),
                $this->block('enquiry_form', [
                    'heading' => 'Enquire About Edinburgh Airport Transfers',
                    'intro' => 'Provide your flight numbers and passenger requirements. Our Edinburgh dispatch team replies within 60 minutes.',
                    'service' => 'airport',
                ]),
                $this->cta('Landing at Edinburgh Airport Soon?', 'Book your fixed-fare chauffeur in two minutes. Complimentary radar tracking and 60 minutes free waiting included.', 'Book your EDI transfer', '/book'),
            ]
        );

        $gla = $this->page(
            'Glasgow Airport transfers',
            'glasgow-airport',
            PageType::Airport,
            $airports,
            'Fixed-fare transfers from GLA to Glasgow, Edinburgh, Loch Lomond and the west coast.',
            ['location_id' => $location('glasgow-airport')],
            [
                $this->block('booking_panel', ['booking_mode' => 'transfer']),
                $this->block('fares_table', ['heading' => 'Fixed fares from Glasgow Airport', 'intro' => 'Guaranteed fixed fares to Glasgow City Centre, Edinburgh, Loch Lomond and Ayrshire golf resorts.']),
                $this->block('image_text', [
                    'heading' => 'Where Your Chauffeur Meets You Inside GLA',
                    'eyebrow' => 'Glasgow Arrivals',
                    'badge' => 'GLA Inside Meet',
                    'scene' => 'hero',
                    'image' => 'images/editorial/chauffeur-pickup.png',
                    'image_side' => 'right',
                    'body' => '<p>Your driver waits inside the international or domestic arrivals hall holding a personalized digital nameboard. They will assist with your luggage and guide you to your awaiting executive vehicle.</p><p>Glasgow Airport commercial flights and Landmark FBO private charters are tracked live around the clock.</p>',
                ]),
                $this->block('steps', [
                    'heading' => 'Glasgow Airport Arrival Checklist',
                    'eyebrow' => 'Effortless Arrival',
                    'items' => [
                        ['title' => 'Share Your Flight Details', 'text' => 'We track commercial airline codes and private tail numbers continuously.'],
                        ['title' => '60 Minutes Free Waiting', 'text' => 'Take your time through baggage reclaim. Waiting is free from touchdown.'],
                        ['title' => 'Meet at WHSmith / Arrivals', 'text' => 'Your suited chauffeur stands holding your nameboard with porterage ready.'],
                        ['title' => 'Direct West Coast Departure', 'text' => 'Immediate smooth transfer to George Square, Loch Lomond, or Edinburgh.'],
                    ],
                ]),
                $this->block('fleet', [
                    'heading' => 'Executive Fleet at Glasgow Airport',
                    'eyebrow' => 'Sovereign Fleet',
                    'intro' => 'Saloon and executive MPV options connecting GLA to Western Scotland resorts.',
                    'items' => [
                        ['title' => 'Mercedes-Benz E-Class Saloon', 'image' => 'images/editorial/heritage-hq.png', 'scene' => 'car1', 'tag' => 'Executive Saloon', 'rate' => 'from £45/hr', 'text' => 'Refined business transit across Edinburgh, Glasgow and airport links.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz S-Class LWB', 'image' => 'images/editorial/chauffeur-pickup.png', 'scene' => 'car1', 'tag' => 'First Class Saloon', 'rate' => 'from £85/hr', 'text' => 'Flagship executive saloon with reclining Nappa leather seats and acoustic glass.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz V-Class Extra-Long', 'image' => 'images/editorial/edinburgh-fbo.png', 'scene' => 'car2', 'tag' => 'Executive MPV', 'rate' => 'from £90/hr', 'text' => 'Conference lounge seating holding 7 passengers and 7 tour golf bags.', 'specs' => ['7 passengers', '7 large cases']],
                        ['title' => 'Range Rover Autobiography LWB', 'image' => 'images/editorial/glencoe-tour.png', 'scene' => 'car2', 'tag' => 'Luxury Highland SUV', 'rate' => 'from £110/hr', 'text' => 'All-wheel drive sovereign elevation tailored for Glen Coe and Highland tracks.', 'specs' => ['4 passengers', '4 large cases']],
                    ],
                ]),
                $this->partners(
                    'Hotels and Resorts Served from GLA',
                    'Concierge Links',
                    'Daily transfers connecting GLA to Cameron House on Loch Lomond, Blythswood Square, and Turnberry.'
                ),
                $this->map(
                    'Glasgow Airport & West Coast Routes',
                    'Transfer Network',
                    'Fast M8 motorway links to George Square (20 mins), Edinburgh (60 mins), and Loch Lomond (35 mins).'
                ),
                $this->amenities(
                    'In-Cabin Hospitality from GLA',
                    'Travel Ease',
                    'Bottled mineral water, device charging, and comfortable Nappa leather seating.'
                ),
                $this->testimonials(
                    'Glasgow Airport Passenger Reviews',
                    'Verified Praise',
                    'Read how business executives and leisure travellers rate our Glasgow chauffeur service.'
                ),
                $this->faq('Glasgow Airport Transfer Questions', [
                    ['How long is the transfer from Glasgow Airport to the city centre?', 'Usually 15 to 20 minutes to George Square, Blythswood Square, and the SEC precinct via the M8.'],
                    ['Can you transfer us from Glasgow Airport directly to Edinburgh?', 'Yes. The drive takes approximately 55 to 60 minutes door-to-door at a guaranteed fixed fare.'],
                    ['How far is Loch Lomond from Glasgow Airport?', 'Loch Lomond and Cameron House are approximately 35 minutes scenic drive north via the A82.'],
                    ['Do you service private jets at Glasgow Airport?', 'Yes. We provide direct tarmac and FBO transfers at the Glasgow Jet Centre.'],
                ]),
                $this->block('enquiry_form', [
                    'heading' => 'Enquire About Glasgow Airport Transfers',
                    'intro' => 'Executive arrivals and private Jet Centre handling across Greater Glasgow, Edinburgh, and Loch Lomond.',
                    'service' => 'airport',
                ]),
                $this->cta('Flying into Glasgow Airport Soon?', 'Fixed price agreed before booking, live flight tracking, and your suited chauffeur waiting inside arrivals.', 'Book your GLA transfer', '/book'),
            ]
        );

        // =========================================================================
        // 3. ROUTE DETAIL PAGES (10+ sections each)
        // =========================================================================

        $this->page(
            'Edinburgh Airport to St Andrews',
            'edinburgh-airport-to-st-andrews',
            PageType::Route,
            $routes,
            'A golfers\' transfer with room for clubs. Drop-off at the Old Course, your hotel or rental. About 1 hour 10 minutes.',
            ['route_id' => $route('edinburgh-airport-to-st-andrews')],
            [
                $this->block('fares_table', [
                    'heading' => 'Fixed fares: Edinburgh Airport to St Andrews',
                    'intro' => 'Locked fares per vehicle class including all Queensferry Crossing bridge tolls and airport barrier charges.',
                ]),
                $this->block('image_text', [
                    'heading' => 'The Scenic Golfers\' Transfer to St Andrews',
                    'eyebrow' => 'Route Itinerary',
                    'badge' => 'Kingdom of Fife',
                    'image' => 'images/editorial/highlands-autumn.png',
                    'scene' => 'coast',
                    'image_side' => 'right',
                    'body' => '<p>From Edinburgh Airport we cross the landmark Queensferry Crossing over the Firth of Forth into the ancient Kingdom of Fife, taking in spectacular views of the three Forth bridges.</p><p>We then follow the coastal route through farmland and East Neuk villages before delivering you smoothly to the Old Course Hotel, Rusacks, Fairmont, or your private rental in St Andrews.</p>',
                ]),
                $this->block('steps', [
                    'heading' => 'How Your St Andrews Golf Transfer Works',
                    'eyebrow' => 'From Terminal to Links',
                    'items' => [
                        ['title' => 'Flight Radar Tracking', 'text' => 'We track your landing into EDI, accommodating flight delays automatically.'],
                        ['title' => 'Golf Clubs Escort', 'text' => 'Your chauffeur meets you in arrivals and loads all heavy travel golf covers and luggage.'],
                        ['title' => 'Scenic Fife Crossing', 'text' => 'Relax on the 50-mile journey with complimentary 5G Wi-Fi and chilled water.'],
                        ['title' => 'Door-to-Concierge Delivery', 'text' => 'Direct drop-off at the Old Course 1st tee, pro shop, or hotel concierge.'],
                    ],
                ]),
                $this->block('fleet', [
                    'heading' => 'Vehicles Configured for Golf Foursomes',
                    'eyebrow' => 'Sovereign Fleet',
                    'intro' => 'Our Mercedes-Benz V-Class Extra-Long is specially selected for golf parties with tour bags.',
                    'items' => [
                        ['title' => 'Mercedes-Benz V-Class Extra-Long', 'image' => 'images/editorial/edinburgh-fbo.png', 'scene' => 'car2', 'tag' => 'Executive MPV', 'rate' => 'from £90/hr', 'text' => 'Conference lounge seating holding 7 passengers and 7 tour golf bags.', 'specs' => ['7 passengers', '7 large cases']],
                        ['title' => 'Mercedes-Benz S-Class LWB', 'image' => 'images/editorial/chauffeur-pickup.png', 'scene' => 'car1', 'tag' => 'First Class Saloon', 'rate' => 'from £85/hr', 'text' => 'Flagship executive saloon with reclining Nappa leather seats and acoustic glass.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Range Rover Autobiography LWB', 'image' => 'images/editorial/glencoe-tour.png', 'scene' => 'car2', 'tag' => 'Luxury Highland SUV', 'rate' => 'from £110/hr', 'text' => 'All-wheel drive sovereign elevation tailored for Glen Coe and Highland tracks.', 'specs' => ['4 passengers', '4 large cases']],
                        ['title' => 'Mercedes-Benz E-Class Saloon', 'image' => 'images/editorial/heritage-hq.png', 'scene' => 'car1', 'tag' => 'Executive Saloon', 'rate' => 'from £45/hr', 'text' => 'Refined business transit across Edinburgh, Glasgow and airport links.', 'specs' => ['3 passengers', '2 large cases']],
                    ],
                ]),
                $this->amenities(
                    'Golfer Amenities & Cabin Hospitality',
                    'Onboard Comforts',
                    'Twin-canopy golf umbrellas, cashmere throws, chilled Scottish spring water, and high-speed Wi-Fi.'
                ),
                $this->map(
                    'EDI to St Andrews Route Map (50 Miles · 70 Mins)',
                    'Route Overview',
                    'Highway and coastal passage through Fife linking Edinburgh Airport directly to the Home of Golf.'
                ),
                $this->partners(
                    'St Andrews Hotel & Resort Partners',
                    'Local Concierge Links',
                    'Direct daily coordination with the Old Course Hotel Golf Resort & Spa, Rusacks St Andrews, and Fairmont.'
                ),
                $this->testimonials(
                    'St Andrews Golfers\' Praise',
                    'Verified Praise',
                    'What golfers and tournament guests say about our St Andrews airport transfers.'
                ),
                $this->faq('Edinburgh Airport to St Andrews Questions', [
                    ['Is there sufficient room for golf travel bags?', 'Yes. Our Mercedes-Benz V-Class Extra-Long is specifically commissioned for golf foursomes—taking up to 7 passengers plus 7 full tour flight bags cleanly.'],
                    ['Can we stop for a coffee or photo at the Forth Bridges?', 'Yes. Your chauffeur will happily pause at South Queensferry for photos of the historic Forth Bridge.'],
                    ['Can I book a return journey for the end of our golf trip?', 'Yes. You can add a return journey when booking online to receive guaranteed round-trip chauffeur allocation.'],
                    ['What happens if our flight into Edinburgh is delayed?', 'We track all commercial flights live. Your driver will be waiting when you touch down regardless of delay.'],
                ]),
                $this->block('enquiry_form', [
                    'heading' => 'Enquire About St Andrews Golf Transfers',
                    'intro' => 'Provide your flight numbers, golf bag count, and tee-off times. We reply with guaranteed vehicle arrangements.',
                    'service' => 'transfer',
                ]),
                $this->cta('Heading to St Andrews for Golf?', 'Reserve your fixed-fare chauffeur transfer now with guaranteed vehicle space for all your clubs.', 'Book this route now', '/book?route='.$route('edinburgh-airport-to-st-andrews')),
            ]
        );

        $this->page(
            'Edinburgh Airport to Gleneagles',
            'edinburgh-airport-to-gleneagles',
            PageType::Route,
            $routes,
            'Direct executive transfer from Edinburgh Airport to the five-star Gleneagles Hotel and golf estate in Auchterarder, Perthshire. Typical travel time 50 minutes.',
            ['route_id' => $route('edinburgh-airport-to-gleneagles')],
            [
                $this->block('fares_table', [
                    'heading' => 'Fixed fares: Edinburgh Airport to Gleneagles',
                    'intro' => 'Fixed prices per car class including Queensferry Crossing bridge tolls and airport terminal charges.',
                ]),
                $this->block('image_text', [
                    'heading' => 'Door-to-Door Chauffeur Journey to Gleneagles',
                    'eyebrow' => 'Perthshire Scenic Route',
                    'badge' => 'Five-Star Sporting Estate',
                    'image' => 'images/editorial/glencoe-tour.png',
                    'scene' => 'glen',
                    'image_side' => 'right',
                    'body' => '<p>The drive from Edinburgh Airport to Gleneagles crosses the Firth of Forth via the Queensferry Crossing and heads north into picturesque Perthshire via the M90 and A823.</p><p>Relax in whisper-quiet executive saloons or spacious Mercedes-Benz V-Class passenger lounges as your chauffeur delivers you directly to the hotel reception, Auchterarder estate lodges, or golf clubhouse.</p>',
                ]),
                $this->block('steps', [
                    'heading' => 'How Your Gleneagles Transfer Works',
                    'eyebrow' => 'Seamless Transit',
                    'items' => [
                        ['title' => 'Live Flight Telemetry', 'text' => 'We track commercial flights and private FBO arrivals into EDI with zero surcharge for delays.'],
                        ['title' => 'Inside Terminal Meet & Greet', 'text' => 'Your suited chauffeur awaits in arrivals with a personalized digital nameboard and porterage assistance.'],
                        ['title' => 'Perthshire Countryside Drive', 'text' => 'Direct 43-mile journey through Perthshire countryside with complimentary Wi-Fi and chilled water.'],
                        ['title' => 'Gleneagles Concierge Drop-Off', 'text' => 'Smooth arrival at the Main Hotel entrance, Dormy Clubhouse, or PGA Centenary Course.'],
                    ],
                ]),
                $this->block('fleet', [
                    'heading' => 'Executive Fleet for Gleneagles Travel',
                    'eyebrow' => 'Executive Fleet',
                    'intro' => 'Mercedes-Benz and Range Rover vehicles tailored for couples, business retreats, and golf foursomes.',
                    'items' => [
                        ['title' => 'Mercedes-Benz E-Class Saloon', 'image' => 'images/editorial/heritage-hq.png', 'scene' => 'car1', 'tag' => 'Executive Saloon', 'rate' => 'from £45/hr', 'text' => 'Refined executive transit for up to 3 passengers and 2 large suitcases.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz S-Class LWB', 'image' => 'images/editorial/chauffeur-pickup.png', 'scene' => 'car1', 'tag' => 'First Class Saloon', 'rate' => 'from £85/hr', 'text' => 'Flagship saloon with reclining Nappa leather seating, privacy blinds, and acoustic glass.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz V-Class Extra-Long', 'image' => 'images/editorial/edinburgh-fbo.png', 'scene' => 'car2', 'tag' => 'Executive MPV', 'rate' => 'from £90/hr', 'text' => 'Conference lounge seating holding up to 7 passengers and 7 golf bags.', 'specs' => ['7 passengers', '7 large cases']],
                        ['title' => 'Range Rover Autobiography LWB', 'image' => 'images/editorial/glencoe-tour.png', 'scene' => 'car2', 'tag' => 'Luxury Highland SUV', 'rate' => 'from £110/hr', 'text' => 'All-wheel drive luxury tailored for Perthshire country estates and sporting retreats.', 'specs' => ['4 passengers', '4 large cases']],
                    ],
                ]),
                $this->amenities(
                    'Estate Amenities & Cabin Hospitality',
                    'Onboard Inclusions',
                    'Complimentary high-speed Wi-Fi, bottled Scottish mineral water, device chargers, and umbrella service.'
                ),
                $this->map(
                    'EDI to Gleneagles Route Map (43 Miles · 50 Mins)',
                    'Route Overview',
                    'Direct highway and Perthshire passage connecting Edinburgh Airport to Auchterarder.'
                ),
                $this->partners(
                    'Gleneagles Concierge Coordination',
                    'Estate Coordination',
                    'Direct daily chauffeur coordination with the Gleneagles Hotel concierge desk and resort activities team.'
                ),
                $this->faq('Edinburgh Airport to Gleneagles Questions', [
                    ['How long does the journey take from Edinburgh Airport to Gleneagles?', 'The 43-mile journey typically takes 45 to 55 minutes via the Queensferry Crossing and M90/A823, subject to motorway traffic.'],
                    ['Can the vehicle accommodate golf travel bags?', 'Yes. Our Mercedes-Benz V-Class Extra-Long comfortably holds up to 7 passengers and 7 full-size golf bags.'],
                    ['What if my flight into Edinburgh is delayed?', 'We track commercial flights live. Your complimentary 60 minutes waiting time starts from your actual touchdown time.'],
                    ['Can we book a round-trip return journey?', 'Yes. You can add a return transfer when booking online to ensure guaranteed chauffeur collection at the end of your stay.'],
                ]),
                $this->block('enquiry_form', [
                    'heading' => 'Enquire About Gleneagles Transfers',
                    'intro' => 'Provide your travel dates, flight number, and luggage details. We reply with guaranteed vehicle availability and a fixed quotation.',
                    'service' => 'transfer',
                ]),
                $this->cta('Travelling to Gleneagles Soon?', 'Book your fixed-fare chauffeur transfer now with guaranteed vehicle space and flight tracking.', 'Book this route now', '/book?route='.$route('edinburgh-airport-to-gleneagles')),
            ]
        );

        // =========================================================================
        // 4. TOURS DETAIL PAGES (10+ sections each)
        // =========================================================================

        $tourSpecs = [
            [
                'title' => 'Loch Ness and Inverness',
                'slug' => 'loch-ness-and-inverness',
                'scene' => 'loch',
                'duration' => 'Full day, bespoke',
                'area' => 'Central Belt to Inverness',
                'price' => 'from £495',
                'summary' => 'A custom chauffeur itinerary through the Highlands to Loch Ness, taking in dramatic mountain passes, Urquhart Castle views, and scenic stops. Admissions and tasting fees booked separately.',
                'image' => 'images/editorial/highlands-autumn.png',
                'badge' => 'Highland Classic',
            ],
            [
                'title' => 'Speyside whisky trail',
                'slug' => 'speyside-whisky-trail',
                'scene' => 'glen',
                'duration' => 'Full day, bespoke',
                'area' => 'Speyside distilleries',
                'price' => 'from £450',
                'summary' => 'Dedicated chauffeur travel connecting Speyside\'s world-renowned single malt distilleries. Your chauffeur navigates so everyone in your party tastes safely. Tasting tours booked separately.',
                'image' => 'images/editorial/glencoe-tour.png',
                'badge' => 'Whisky Specialist',
            ],
            [
                'title' => 'Golf in St Andrews and the East Neuk',
                'slug' => 'golf-st-andrews',
                'scene' => 'coast',
                'duration' => 'Single or multi-day',
                'area' => 'St Andrews, Kingsbarns, Carnoustie',
                'price' => 'from £380',
                'summary' => 'Door-to-door chauffeur travel between Scotland\'s championship links. Our Mercedes-Benz V-Class accommodates up to 7 golfers with 7 tour bags. Course green fees booked separately.',
                'image' => 'images/editorial/heritage-hq.png',
                'badge' => 'Championship Golf',
            ],
        ];

        $tourPages = [];
        foreach ($tourSpecs as $i => $spec) {
            $tourPages[] = $this->page(
                $spec['title'],
                $spec['slug'],
                PageType::Tour,
                $tours,
                $spec['summary'],
                ['sort_order' => $i, 'hero_image' => $spec['image']],
                [
                    $this->block('tour_facts', [
                        'duration' => $spec['duration'],
                        'area' => $spec['area'],
                        'price_label' => $spec['price'].' (Vehicle & chauffeur)',
                        'highlights' => ['Dedicated executive vehicle & chauffeur', 'Flexible itinerary & pacing', 'Door-to-door hotel collection', 'Admissions & tastings booked separately'],
                    ]),
                    $this->block('image_text', [
                        'heading' => 'A Private Day Planned Around Your Party',
                        'eyebrow' => 'Bespoke Itinerary',
                        'badge' => $spec['badge'],
                        'image' => $spec['image'],
                        'scene' => $spec['scene'],
                        'image_side' => 'right',
                        'body' => '<p>'.$spec['summary'].'</p><p>Skip rigid tour buses and enjoy total freedom. Your dedicated Scottish driver will suggest picturesque stops, hidden heritage sites, and authentic local dining while navigating scenic mountain passes.</p>',
                    ]),
                    $this->block('steps', [
                        'heading' => 'How Your Private Tour Unfolds',
                        'eyebrow' => 'Effortless Planning',
                        'items' => [
                            ['title' => 'Share Your Vision', 'text' => 'Tell us your dates, group size, and key interests—castles, distilleries, scenery, or golf.'],
                            ['title' => 'Review Custom Itinerary', 'text' => 'We design a relaxed timetable with driving times, stops, and recommended tasting reservations.'],
                            ['title' => 'Enjoy Door-to-Door Service', 'text' => 'Your suited chauffeur meets you at your hotel lobby and handles every detail of the day.'],
                        ],
                    ]),
                    $this->block('fleet', [
                        'heading' => 'Recommended Vehicles for This Tour',
                        'eyebrow' => 'Sovereign Fleet',
                        'intro' => 'Panoramic glass roofs and acoustic cabin serenity across Scotland\'s scenic routes.',
                        'items' => [
                            ['title' => 'Mercedes-Benz E-Class Saloon', 'image' => 'images/editorial/heritage-hq.png', 'scene' => 'car1', 'tag' => 'Executive Saloon', 'rate' => 'from £45/hr', 'text' => 'Direct golf transfer for duos with standard luggage and club sets.', 'specs' => ['3 passengers', '2 large cases']],
                            ['title' => 'Mercedes-Benz S-Class LWB', 'image' => 'images/editorial/chauffeur-pickup.png', 'scene' => 'car1', 'tag' => 'First Class Saloon', 'rate' => 'from £85/hr', 'text' => 'Flagship executive saloon with reclining Nappa leather seats and acoustic glass.', 'specs' => ['3 passengers', '2 large cases']],
                            ['title' => 'Mercedes-Benz V-Class Extra-Long', 'image' => 'images/editorial/edinburgh-fbo.png', 'scene' => 'car2', 'tag' => 'Executive MPV', 'rate' => 'from £90/hr', 'text' => 'Conference lounge seating holding 7 passengers and 7 tour golf bags.', 'specs' => ['7 passengers', '7 large cases']],
                            ['title' => 'Range Rover Autobiography LWB', 'image' => 'images/editorial/glencoe-tour.png', 'scene' => 'car2', 'tag' => 'Luxury Highland SUV', 'rate' => 'from £110/hr', 'text' => 'All-wheel drive sovereign elevation tailored for Glen Coe and Highland tracks.', 'specs' => ['4 passengers', '4 large cases']],
                        ],
                    ]),
                    $this->amenities(
                        'Onboard Tour Amenities',
                        'Cabin Hospitality',
                        'Twin golf umbrellas, cashmere throws, chilled glass spring water, and high-speed Wi-Fi.'
                    ),
                    $this->timeline(
                        'Suggested Day Timetable',
                        'Itinerary Outline',
                        'Flexible timing that can be adjusted on the day to catch the best Scottish weather and light.',
                        [
                            ['time' => '09:00', 'title' => 'Hotel Departure', 'desc' => 'Collection from your Edinburgh, Glasgow, or Highland hotel.'],
                            ['time' => '11:30', 'title' => 'Historic Viewpoint & Morning Coffee', 'desc' => 'Scenic pause at castle ruins or panoramic mountain viewpoints.'],
                            ['time' => '13:30', 'title' => 'Estate Lunch or Private Tasting', 'desc' => 'Handpicked culinary stop or distillery warehouse tasting.'],
                            ['time' => '17:30', 'title' => 'Evening Hotel Drop-off', 'desc' => 'Smooth return to your hotel with bags and purchases assisted.'],
                        ]
                    ),
                    $this->map(
                        'Tour Route & Destination Highlights',
                        'Itinerary Route',
                        'Curated scenic routing through historic estates, glens, and coastal passes.'
                    ),
                    $this->testimonials(
                        'Traveller Experiences On This Tour',
                        'Verified Praise',
                        'Read comments from guests who explored Scotland with our private chauffeurs.'
                    ),
                    $this->faq('Questions About This Tour', [
                        ['Can we modify the stops during the tour?', 'Yes. Because the vehicle and driver are private to your party, you can spend longer at stops you love and skip others as you wish.'],
                        ['Are entrance fees or distillery tastings included?', 'The tour price covers your private luxury vehicle, chauffeur, fuel, and all road tolls. Entrance tickets and tastings are arranged directly or added upon request.'],
                        ['What should we wear for Highland tours?', 'We recommend comfortable walking shoes and layers. Every vehicle carries twin large golf umbrellas and cashmere travel throws for seasonal comfort.'],
                    ]),
                    $this->block('enquiry_form', ['heading' => 'Plan this tour', 'service' => 'tour']),
                    $this->cta('Customise This Tour Itinerary', 'Tell us your dates and party preferences. We reply with a complete tailored proposal and quote.', 'Request custom itinerary', '/enquiry'),
                ]
            );
        }

        // =========================================================================
        // 5. SERVICES DETAIL PAGES (10+ sections each)
        // =========================================================================

        $this->page(
            'Weddings and events',
            'weddings-and-events',
            PageType::Service,
            $services,
            'Cars for the couple, family and guests, with shuttles between hotel and venue timed to the minute.',
            [],
            [
                $this->block('hero', [
                    'heading' => 'Ribbon-Dressed Castle Wedding Fleets & Event Transport',
                    'text' => 'Coordinating multi-car bridal, groom, and family movements across Scotland\'s premier historic castles and estates with minute-by-minute precision.',
                    'image' => 'images/editorial/baronial-wedding.png',
                    'scene' => 'estate',
                    'show_booking' => false,
                ]),
                $this->block('promises', [
                    'heading' => 'Ceremonial Wedding Standards',
                    'eyebrow' => 'White-Glove Poise',
                    'subtitle' => 'Every vehicle and chauffeur is prepared to ceremonial standards for your special day.',
                    'items' => [
                        ['icon' => 'greet', 'title' => 'Satin Ribbon Dressing', 'text' => 'Hand-dressed satin ribbons in ivory, silver, or clan-matched tartan applied prior to arrival.'],
                        ['icon' => 'shield', 'title' => 'Uniformed Chauffeurs', 'text' => 'Formal dark suit, polished footwear, and respectful ceremonial door presentation throughout.'],
                        ['icon' => 'clock', 'title' => 'Reassuring Early Arrival', 'text' => 'Your bridal chauffeur positions 30 minutes ahead of scheduled departure for complete calm.'],
                        ['icon' => 'car', 'title' => 'Multi-Car Coordination', 'text' => 'Coordinated fleets combining flagship S-Class saloons with luxury V-Class guest shuttles.'],
                        ['icon' => 'pin', 'title' => 'Photography Standby', 'text' => 'Chauffeur cooperates with your wedding photographer for venue arrival and portrait staging.'],
                        ['icon' => 'fare', 'title' => 'All-Inclusive Pricing', 'text' => 'Clear fixed quotation covering all waiting hours, ribbon valeting, mileage, and UK VAT.'],
                    ],
                ]),
                $this->block('image_text', [
                    'heading' => 'Your Wedding Day, Coordinated to the Second',
                    'eyebrow' => 'Castle Venues',
                    'badge' => '300+ Castles Served',
                    'image' => 'images/editorial/baronial-wedding.png',
                    'scene' => 'estate',
                    'image_side' => 'right',
                    'body' => '<p>From bridal party collections in Edinburgh and Glasgow to estate transfers at Carlowrie Castle, Dundas Castle, Gleneagles, and Hopetoun House, our controllers work directly with your wedding coordinator.</p><p>We schedule each vehicle around your ceremonial timings, ensuring peaceful departures, pristine arrivals, and reliable guest shuttles at the end of the evening.</p>',
                ]),
                $this->block('fleet', [
                    'heading' => 'Bridal & Guest Transport Fleets',
                    'eyebrow' => 'Sovereign Fleet',
                    'intro' => 'Flagship Mercedes S-Class for bride and groom; Mercedes V-Class for wedding party and guests.',
                    'items' => [
                        ['title' => 'Mercedes-Benz E-Class Saloon', 'image' => 'images/editorial/heritage-hq.png', 'scene' => 'car1', 'tag' => 'Groom & Parents', 'rate' => 'from £45/hr', 'text' => 'Understated executive saloon for parents of the bride and close party members.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz S-Class LWB', 'image' => 'images/editorial/chauffeur-pickup.png', 'scene' => 'car1', 'tag' => 'Bridal Car', 'rate' => 'from £85/hr', 'text' => 'Flagship executive saloon with reclining Nappa leather seats and acoustic glass.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz V-Class Extra-Long', 'image' => 'images/editorial/edinburgh-fbo.png', 'scene' => 'car2', 'tag' => 'Guest Shuttles', 'rate' => 'from £90/hr', 'text' => 'Conference lounge seating holding 7 passengers and 7 tour golf bags.', 'specs' => ['7 passengers', '7 large cases']],
                        ['title' => 'Range Rover Autobiography LWB', 'image' => 'images/editorial/glencoe-tour.png', 'scene' => 'car2', 'tag' => 'Castle Estate SUV', 'rate' => 'from £110/hr', 'text' => 'Highland baronial estate vehicle designed for grand gravel driveways and castle grounds.', 'specs' => ['4 passengers', '4 large cases']],
                    ],
                ]),
                $this->block('steps', [
                    'heading' => 'Wedding Transport Coordination Steps',
                    'eyebrow' => 'Peace of Mind',
                    'items' => [
                        ['title' => 'Share Your Date & Venues', 'text' => 'Tell us ceremony and reception locations, timings, and passenger counts.'],
                        ['title' => 'Confirm Fleet & Ribbons', 'text' => 'Select bridal cars, family transport, ribbon colours, and guest shuttle windows.'],
                        ['title' => 'Single Point of Contact', 'text' => 'Your dedicated wedding route manager coordinates with your venue planner on the day.'],
                    ],
                ]),
                $this->partners(
                    'Premier Scottish Wedding Venues We Serve',
                    'Estate Partners',
                    'Regular ceremonial fleets at Carlowrie Castle, Dundas Castle, Gleneagles, Prestonfield, and Hopetoun.'
                ),
                $this->amenities(
                    'Bridal Amenities & Comforts',
                    'Special Touches',
                    'Twin white-canopy umbrellas, chilled mineral water, mints, and vanity mirrors inside every bridal car.'
                ),
                $this->timeline(
                    'Typical Wedding Day Timeline',
                    'Minute-by-Minute',
                    'How your ceremonial fleet movements are choreographed smoothly.',
                    [
                        ['time' => '11:00', 'title' => 'Bridal Party Collection', 'desc' => 'Chauffeur arrives 30 mins early at bridal dressing residence or hotel.'],
                        ['time' => '12:30', 'title' => 'Ceremony Venue Arrival', 'desc' => 'Graceful door presentation and photography window before ceremony.'],
                        ['time' => '14:30', 'title' => 'Reception Estate Transfer', 'desc' => 'Couple\'s private champagne transit to castle reception venue.'],
                        ['time' => '18:00', 'title' => 'Golden Hour & Castle Portraits', 'desc' => 'Chauffeur positions flagship car on estate grounds for sunset photography.'],
                        ['time' => 'Midnight', 'title' => 'Guest Shuttles Return', 'desc' => 'Scheduled shuttles delivering guests safely back to city hotels.'],
                    ]
                ),
                $this->map(
                    'Scottish Castle & Estate Coverage',
                    'Venue Network',
                    'Serving venues across Edinburgh, Lothians, Fife, Perthshire, and the Scottish Borders.'
                ),
                $this->testimonials(
                    'Bride, Groom & Planner Praise',
                    'Verified Praise',
                    'Read feedback from couples who entrusted their wedding transport to our chauffeurs.'
                ),
                $this->faq('Scottish Wedding Chauffeur Questions', [
                    ['Can we view the vehicles before booking for our wedding?', 'Yes. You are welcome to view our fleet in Edinburgh by appointment with our concierge.'],
                    ['Do you supply wedding car ribbons?', 'Yes. High quality satin ribbons in ivory, white, silver, or tartan are included with every bridal booking.'],
                    ['Can you provide late-night guest shuttles after the reception?', 'Yes. Our Mercedes V-Class and executive minibuses provide scheduled shuttles back to hotel bases until 02:00.'],
                    ['What is your wedding cancellation policy?', 'Wedding dates can be rescheduled without penalty up to 30 days prior, subject to fleet availability.'],
                ]),
                $this->block('enquiry_form', ['heading' => 'Ask about your date', 'service' => 'wedding']),
                $this->cta('Planning Your Scottish Wedding?', 'Reserve your ceremonial fleet with Edinburgh\'s premier chauffeur service.', 'Request wedding consultation', '/enquiry'),
            ]
        );

        $this->page(
            'Corporate travel',
            'corporate-travel',
            PageType::Service,
            $services,
            'Discreet executive travel, roadshows and event transport with monthly invoicing.',
            [],
            [
                $this->block('hero', [
                    'heading' => 'Executive Corporate Chauffeur Travel & Roadshows',
                    'text' => 'Discreet business transport between Edinburgh, Glasgow and Aberdeen with monthly consolidated invoicing and dedicated dispatch controller.',
                    'image' => 'images/editorial/heritage-hq.png',
                    'scene' => 'city',
                    'show_booking' => false,
                ]),
                $this->block('promises', [
                    'heading' => 'Corporate Account Guarantees',
                    'eyebrow' => 'Business Standards',
                    'subtitle' => 'Reliable, confidential, and professional executive travel tailored for boardrooms and financial institutions.',
                    'items' => [
                        ['icon' => 'shield', 'title' => 'NDA Bound Chauffeurs', 'text' => 'Confidentiality agreements signed by every chauffeur protecting in-cabin phone calls and discussions.'],
                        ['icon' => 'card', 'title' => 'Consolidated Monthly Invoicing', 'text' => 'One itemised monthly statement with PO references, passenger names, and breakdown of VAT.'],
                        ['icon' => 'plane', 'title' => 'Live Telemetry Dispatch', 'text' => 'Automated flight tracking for commercial flights and FBO arrivals with zero delay surcharges.'],
                        ['icon' => 'phone', 'title' => '24/7 Dedicated Account Controller', 'text' => 'Direct phone and WhatsApp link to senior route dispatchers stationed at Charlotte Square.'],
                        ['icon' => 'clock', 'title' => 'Priority Fleet Allocation', 'text' => 'Guaranteed vehicle availability for account holders, even during peak Festival and Open dates.'],
                        ['icon' => 'fare', 'title' => 'Predictable Fixed Fares', 'text' => 'Agreed tariff matrices between financial centres and airports with zero surge multipliers.'],
                    ],
                ]),
                $this->block('image_text', [
                    'heading' => 'One Dedicated Account for Your Entire Team',
                    'eyebrow' => 'Enterprise Accounts',
                    'badge' => 'Institutional Service',
                    'image' => 'images/editorial/edinburgh-fbo.png',
                    'scene' => 'city',
                    'image_side' => 'right',
                    'body' => '<p>From routine airport runs between Edinburgh and London connections to complex multi-city investor roadshows across Glasgow, Stirling, and Aberdeen, we give corporate travel managers seamless oversight.</p><p>Every journey is tracked live, drivers arrive on-station 15 minutes early, and invoices are delivered with full accounting clarity.</p>',
                ]),
                $this->block('fleet', [
                    'heading' => 'Corporate Executive Fleet',
                    'eyebrow' => 'Sovereign Fleet',
                    'intro' => 'Mobile boardroom amenities with fast 5G Wi-Fi and USB-C laptop power.',
                    'items' => [
                        ['title' => 'Mercedes-Benz E-Class Saloon', 'image' => 'images/editorial/heritage-hq.png', 'scene' => 'car1', 'tag' => 'Executive Saloon', 'rate' => 'from £45/hr', 'text' => 'Refined business transit across Edinburgh, Glasgow and airport links.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz S-Class LWB', 'image' => 'images/editorial/chauffeur-pickup.png', 'scene' => 'car1', 'tag' => 'First Class Saloon', 'rate' => 'from £85/hr', 'text' => 'Flagship executive saloon with reclining Nappa leather seats and acoustic glass.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz V-Class Extra-Long', 'image' => 'images/editorial/edinburgh-fbo.png', 'scene' => 'car2', 'tag' => 'Executive MPV', 'rate' => 'from £90/hr', 'text' => 'Conference lounge seating holding 7 passengers and 7 tour golf bags.', 'specs' => ['7 passengers', '7 large cases']],
                        ['title' => 'Range Rover Autobiography LWB', 'image' => 'images/editorial/glencoe-tour.png', 'scene' => 'car2', 'tag' => 'VIP Board SUV', 'rate' => 'from £110/hr', 'text' => 'Highland board retreat transportation with all-wheel drive stability and commanding presence.', 'specs' => ['4 passengers', '4 large cases']],
                    ],
                ]),
                $this->amenities(
                    'Mobile Boardroom Amenities',
                    'Executive Comfort',
                    'High-speed 5G cabin Wi-Fi, USB-C laptop PD charging, daily broadsheet newspapers, and glass bottled Deeside spring water.'
                ),
                $this->comparison(
                    'Corporate Account Benchmark vs Ride-Hailing Apps',
                    'Corporate Quality',
                    'Why financial directors and executive assistants choose Scotland Tours for corporate travel.'
                ),
                $this->timeline(
                    'Corporate Roadshow Protocol',
                    'Precision Timing',
                    'Choreographed movements ensuring executives arrive at every boardroom meeting on schedule.',
                    [
                        ['time' => 'T-24 Hrs', 'title' => 'Itinerary Verification', 'desc' => 'Dispatch controller reviews roadworks, meeting addresses, and contingency routes.'],
                        ['time' => 'T-15 Min', 'title' => 'Early Gate Staging', 'desc' => 'Chauffeur in position with silent engine and climate controlled.'],
                        ['time' => 'En Route', 'title' => 'Silent Boardroom Cabin', 'desc' => '5G Wi-Fi connected with zero chauffeur interruptions unless requested.'],
                        ['time' => 'Post-Trip', 'title' => 'Instant Digital Receipt', 'desc' => 'E-receipt with journey timestamps sent immediately to travel coordinator.'],
                    ]
                ),
                $this->map(
                    'Central Belt & Scottish Commercial Hubs',
                    'Business Network',
                    'Frequent intercity routes connecting Edinburgh Financial Quarter, Glasgow IFSD, and Dyce Energy Hub.'
                ),
                $this->testimonials(
                    'Corporate Travel Manager Praise',
                    'Client Praise',
                    'Feedback from corporate travel coordinators, partners, and executive assistants.'
                ),
                $this->faq('Corporate Account & Roadshow Questions', [
                    ['How do we establish a monthly corporate invoicing account?', 'Complete our corporate enquiry form. We review and approve business accounts within 24 hours with standard 30-day payment terms.'],
                    ['Can you accommodate multi-stop financial roadshows?', 'Yes. Our as-directed hourly service gives your executives a dedicated car and driver on standby for the entire day.'],
                    ['Are Wi-Fi and power outlets provided in vehicles?', 'Yes. High-speed 5G Wi-Fi routers and USB-C laptop fast-charging ports are standard across our executive fleet.'],
                ]),
                $this->block('enquiry_form', ['heading' => 'Open a Corporate Chauffeur Account', 'service' => 'corporate']),
                $this->cta('Ready to Streamline Your Team\'s Travel?', 'Open an executive business account today and receive priority dispatch across Scotland.', 'Open business account', '/enquiry'),
            ]
        );

        $this->page(
            'Point-to-point transfers',
            'point-to-point',
            PageType::Service,
            $services,
            'Direct executive transfers connecting Edinburgh, Glasgow, St Andrews, Gleneagles and Highland destinations at guaranteed fixed prices.',
            ['hero_image' => 'images/editorial/chauffeur-pickup.png'],
            [
                $this->block('hero', [
                    'heading' => 'Direct Executive Point-to-Point Transfers',
                    'text' => 'Seamless intercity chauffeur travel between Edinburgh, Glasgow, St Andrews, Gleneagles, and remote Highland destinations at guaranteed fixed rates.',
                    'image' => 'images/editorial/chauffeur-pickup.png',
                    'scene' => 'hero',
                    'show_booking' => true,
                    'booking_mode' => 'transfer',
                ]),
                $this->block('promises', [
                    'heading' => 'Intercity Transfer Standards',
                    'eyebrow' => 'Fixed-Price Serenity',
                    'subtitle' => 'Door-to-door private transit with transparent tariffs and uncompromising punctuality.',
                    'items' => [
                        ['icon' => 'fare', 'title' => 'Guaranteed Fixed Tariffs', 'text' => 'All motorway tolls, bridge charges, and UK VAT are locked in before confirmation.'],
                        ['icon' => 'clock', 'title' => '15-Minute Early Staging', 'text' => 'Your chauffeur positions quietly outside your address 15 minutes before scheduled departure.'],
                        ['icon' => 'shield', 'title' => 'Vetted Scottish Chauffeurs', 'text' => 'Council-licensed executive chauffeurs with enhanced PVG background vetting and £10M public liability.'],
                        ['icon' => 'plane', 'title' => 'Door-to-Door Porterage', 'text' => 'Complete assistance with heavy luggage and golf cases from your threshold into the vehicle.'],
                        ['icon' => 'phone', 'title' => '24/7 Edinburgh Dispatch', 'text' => 'Live route monitoring from Charlotte Square ensuring proactive diversion around motorway hold-ups.'],
                        ['icon' => 'cal', 'title' => 'Free 24-Hour Cancellation', 'text' => 'Cancel more than 24 hours prior to pickup for an immediate 100% refund with zero penalties.'],
                    ],
                ]),
                $this->block('image_text', [
                    'heading' => 'Intercity Transit Without Train Delays or Rail Strikes',
                    'eyebrow' => 'Direct Connections',
                    'badge' => 'Door to Door',
                    'image' => 'images/editorial/chauffeur-pickup.png',
                    'scene' => 'city',
                    'image_side' => 'right',
                    'button_label' => 'Calculate Transfer Fare',
                    'button_url' => '/book',
                    'body' => '<p>Connecting Scotland\'s cities shouldn\'t mean crowded train platforms, lugging heavy bags through railway stations, or worrying about rail timetable cancellations.</p><p>Step into a whisper-quiet Mercedes-Benz cabin outside your home or hotel, connect to onboard 5G Wi-Fi, and arrive refreshed directly at your destination porte-cochère.</p>',
                ]),
                $this->block('fleet', [
                    'heading' => 'Executive Fleet for Intercity Journeys',
                    'eyebrow' => 'Sovereign Fleet',
                    'intro' => 'E-Class, S-Class, V-Class Extra-Long, and Range Rover Autobiography.',
                    'items' => [
                        ['title' => 'Mercedes-Benz E-Class Saloon', 'image' => 'images/editorial/heritage-hq.png', 'scene' => 'car1', 'tag' => 'Executive Saloon', 'rate' => 'from £45/hr', 'text' => 'Refined business transit across Edinburgh, Glasgow and airport links.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz S-Class LWB', 'image' => 'images/editorial/chauffeur-pickup.png', 'scene' => 'car1', 'tag' => 'First Class Saloon', 'rate' => 'from £85/hr', 'text' => 'Flagship executive saloon with reclining Nappa leather seats and acoustic glass.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz V-Class Extra-Long', 'image' => 'images/editorial/edinburgh-fbo.png', 'scene' => 'car2', 'tag' => 'Executive MPV', 'rate' => 'from £90/hr', 'text' => 'Conference lounge seating holding 7 passengers and 7 tour golf bags.', 'specs' => ['7 passengers', '7 large cases']],
                        ['title' => 'Range Rover Autobiography LWB', 'image' => 'images/editorial/glencoe-tour.png', 'scene' => 'car2', 'tag' => 'Luxury Highland SUV', 'rate' => 'from £110/hr', 'text' => 'All-wheel drive sovereign elevation tailored for Glen Coe and Highland tracks.', 'specs' => ['4 passengers', '4 large cases']],
                    ],
                ]),
                $this->map(
                    'Popular Intercity Transfer Routes Across Scotland',
                    'Intercity Network',
                    'Direct connections between Edinburgh, Glasgow, St Andrews, Gleneagles, Dundee, and Inverness.'
                ),
                $this->amenities(
                    'In-Cabin Amenities for Intercity Travel',
                    'Cabin Luxury',
                    'Chilled Deeside Scottish mineral water, high-speed 5G Wi-Fi, USB-C laptop power, and cashmere throws.'
                ),
                $this->timeline(
                    'How Your Point-to-Point Journey Unfolds',
                    'Journey Flow',
                    'Clear protocol from chauffeur staging to arrival at your destination.'
                ),
                $this->comparison(
                    'Scotland Tours Chauffeur vs Standard Taxi & Rail',
                    'Benchmark Matrix',
                    'Why discerning travellers choose dedicated private hire across Scotland.'
                ),
                $this->testimonials(
                    'Intercity Passenger Feedback',
                    'Verified Praise',
                    'Reviews from executives, golf parties, and families travelling point-to-point.'
                ),
                $this->faq('Point-to-Point Transfer Questions', [
                    ['Can we add intermediate stops or lunch pauses?', 'Yes. You can add extra stops during booking or inform your chauffeur on the day.'],
                    ['Is the fare fixed even if motorway traffic delays the journey?', 'Yes. Our fares are strictly fixed and guaranteed. Traffic delays never incur extra waiting surcharges.'],
                    ['Do you accommodate golf bags on transfers to St Andrews?', 'Yes. Our Mercedes V-Class Extra-Long holds up to 7 passengers and 7 full golf travel cases.'],
                ]),
                $this->block('enquiry_form', [
                    'heading' => 'Request a Point-to-Point Tariff Quote',
                    'intro' => 'Tell us your departure and destination postcodes. We provide an all-inclusive locked price within one hour.',
                    'service' => 'transfer',
                ]),
                $this->cta('Ready to Reserve Your Intercity Chauffeur?', 'Lock in your fixed fare in under two minutes with instant email dispatch confirmation.', 'Book your transfer', '/book'),
            ]
        );

        $this->page(
            'Hourly chauffeur hire',
            'chauffeur-hire',
            PageType::Service,
            $services,
            'As-directed luxury chauffeur hire by the hour or full day across Edinburgh, Glasgow and Scotland with multi-stop flexibility.',
            ['hero_image' => 'images/editorial/heritage-hq.png'],
            [
                $this->block('hero', [
                    'heading' => 'By-the-Hour Directed Executive Chauffeur Hire',
                    'text' => 'Your dedicated vehicle and suited chauffeur on standby for multi-stop meetings, retail excursions, VIP dinners, and flexible Scottish touring.',
                    'image' => 'images/editorial/heritage-hq.png',
                    'scene' => 'city',
                    'show_booking' => true,
                    'booking_mode' => 'hourly',
                ]),
                $this->block('promises', [
                    'heading' => 'Hourly Directed Hire Guarantees',
                    'eyebrow' => 'Total Flexibility',
                    'subtitle' => 'A dedicated private car and driver at your command throughout the day.',
                    'items' => [
                        ['icon' => 'clock', 'title' => 'Complete Schedule Control', 'text' => 'Change stops, linger longer, or add detours spontaneously as your day unfolds.'],
                        ['icon' => 'greet', 'title' => 'Chauffeur on Standby', 'text' => 'Your driver remains with the vehicle outside each venue, ready the moment you exit.'],
                        ['icon' => 'fare', 'title' => 'Transparent Hourly Tariffs', 'text' => 'Agreed hourly rates with zero hidden charges. Mileage within Scotland included.'],
                        ['icon' => 'shield', 'title' => 'Discreet & Professional', 'text' => 'Experienced Scottish chauffeurs sworn to discretion and trained in executive protocol.'],
                        ['icon' => 'car', 'title' => 'Flagship Vehicle Models', 'text' => 'Valeted Mercedes S-Class, V-Class Extra-Long, or Range Rover at your exclusive disposal.'],
                        ['icon' => 'phone', 'title' => 'Direct Chauffeur Telemetry', 'text' => 'Receive your chauffeur\'s direct mobile line for instant kerbside coordination.'],
                    ],
                ]),
                $this->block('image_text', [
                    'heading' => 'A Mobile Office & Lounge Ready When You Are',
                    'eyebrow' => 'As Directed',
                    'badge' => 'Flexible Standby',
                    'image' => 'images/editorial/heritage-hq.png',
                    'scene' => 'city',
                    'image_side' => 'left',
                    'button_label' => 'Reserve By The Hour',
                    'button_url' => '/book?mode=hourly',
                    'body' => '<p>Whether you have back-to-back boardroom meetings across Edinburgh and Glasgow or an afternoon of luxury shopping and private dining, having your own car on standby gives complete peace of mind.</p><p>Leave shopping bags, laptops, and coats securely in the boot while your chauffeur handles inner-city parking, traffic, and kerbside arrivals.</p>',
                ]),
                $this->block('fleet', [
                    'heading' => 'Hourly Hire Fleet & Rates',
                    'eyebrow' => 'Hourly Tariffs',
                    'intro' => 'Minimum 3 hours booking. Full day (8 hours) discounted packages available.',
                    'items' => [
                        ['title' => 'Mercedes-Benz E-Class Saloon', 'image' => 'images/editorial/heritage-hq.png', 'scene' => 'car1', 'tag' => 'Executive Saloon', 'rate' => 'from £45/hr', 'text' => 'Refined business transit across Edinburgh, Glasgow and airport links.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz S-Class LWB', 'image' => 'images/editorial/chauffeur-pickup.png', 'scene' => 'car1', 'tag' => 'First Class Saloon', 'rate' => 'from £85/hr', 'text' => 'Flagship executive saloon with reclining Nappa leather seats and acoustic glass.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz V-Class Extra-Long', 'image' => 'images/editorial/edinburgh-fbo.png', 'scene' => 'car2', 'tag' => 'Executive MPV', 'rate' => 'from £90/hr', 'text' => 'Conference lounge seating holding 7 passengers and 7 tour golf bags.', 'specs' => ['7 passengers', '7 large cases']],
                        ['title' => 'Range Rover Autobiography LWB', 'image' => 'images/editorial/glencoe-tour.png', 'scene' => 'car2', 'tag' => 'Luxury Highland SUV', 'rate' => 'from £110/hr', 'text' => 'All-wheel drive sovereign elevation tailored for Glen Coe and Highland tracks.', 'specs' => ['4 passengers', '4 large cases']],
                    ],
                ]),
                $this->map(
                    'Hourly Hire Coverage Across Scotland',
                    'Service Radius',
                    'Available across Edinburgh New Town, Glasgow City Centre, St Andrews, Stirling, and Perthshire.'
                ),
                $this->amenities(
                    'Onboard Amenities for Directed Hire',
                    'Executive Comfort',
                    '5G Wi-Fi, USB-C laptop power, Scottish mineral water, daily broadsheets, and twin umbrellas.'
                ),
                $this->timeline(
                    'A Typical Directed Hire Day',
                    'Hourly Protocol',
                    'How your chauffeur manages standby, kerbside staging, and multi-venue transitions.'
                ),
                $this->comparison(
                    'Hourly Chauffeur vs Hailing Multiple Rides',
                    'Convenience Benchmark',
                    'Compare having one dedicated car on standby against repeatedly waiting for taxis.'
                ),
                $this->testimonials(
                    'Hourly Chauffeur Hire Reviews',
                    'Client Praise',
                    'Testimonials from executives, visiting families, and event coordinators.'
                ),
                $this->faq('Hourly Chauffeur Hire Questions', [
                    ['What is the minimum hire period for hourly service?', 'Our standard minimum hire period is 3 hours for Edinburgh and Glasgow city transit.'],
                    ['Can we travel outside the city during hourly hire?', 'Yes. Mileage within the agreed regional zone is included, and extended Scottish touring can be accommodated.'],
                    ['Can we leave personal belongings securely in the vehicle between stops?', 'Yes. Your vehicle is locked and supervised by your chauffeur whenever you step away.'],
                ]),
                $this->block('enquiry_form', [
                    'heading' => 'Enquire for Directed Hourly Standby',
                    'intro' => 'Multi-stop meetings, shopping excursions, or evening events with a dedicated chauffeur on standby.',
                    'service' => 'chauffeur',
                ]),
                $this->cta('Need a Dedicated Chauffeur on Standby Today?', 'Select your hours and preferred vehicle. Instant online confirmation with zero hassle.', 'Book hourly hire', '/book?mode=hourly'),
            ]
        );

        $this->page(
            'Hotels and partners',
            'partners',
            PageType::Service,
            null,
            'Give your guests reliable, fixed-price transfers. Partners get their own booking link, special rates and monthly statements.',
            [],
            [
                $this->block('hero', [
                    'heading' => 'Five-Star Hotel & Concierge Partner Programme',
                    'text' => 'Elevate guest arrival and departure logistics with dedicated portal booking, preferred partner rates, and monthly commission statements.',
                    'image' => 'images/editorial/heritage-hq.png',
                    'scene' => 'estate',
                    'show_booking' => false,
                ]),
                $this->block('promises', [
                    'heading' => 'Partner Concierge Benefits',
                    'eyebrow' => 'Hospitality Integration',
                    'subtitle' => 'Designed exclusively for luxury Scottish hotels, castle venues, and golf club concierge desks.',
                    'items' => [
                        ['icon' => 'fare', 'title' => 'Preferred Partner Tariffs', 'text' => 'Guaranteed wholesale rates or commission structures tailored to your hotel operations.'],
                        ['icon' => 'card', 'title' => 'Consolidated Monthly Statements', 'text' => 'One transparent statement per month with detailed booking records and commission payouts.'],
                        ['icon' => 'greet', 'title' => 'Dedicated Concierge QR Portal', 'text' => 'Custom booking links and branded QR codes for your front desk, website, and guest confirmations.'],
                        ['icon' => 'plane', 'title' => 'Live Flight Telemetry', 'text' => 'We track arriving guests from take-off, ensuring your team knows exactly when VIPs will step into your lobby.'],
                        ['icon' => 'shield', 'title' => 'Flawless Brand Extension', 'text' => 'Uniformed, council-plated executive chauffeurs acting as an impeccable extension of your hotel\'s reputation.'],
                        ['icon' => 'phone', 'title' => '24/7 Dedicated Concierge Desk', 'text' => 'Direct phone access to our Edinburgh dispatch supervisors for last-minute airport transfers.'],
                    ],
                ]),
                $this->partners(
                    'Scottish Hospitality Partners',
                    'Partner Network',
                    'Trusted daily by the concierges of Scotland\'s most prestigious five-star estates.'
                ),
                $this->block('image_text', [
                    'heading' => 'A Flawless Extension of Your Concierge Desk',
                    'eyebrow' => 'Seamless Synergy',
                    'badge' => 'Hotel Partnerships',
                    'image' => 'images/editorial/chauffeur-pickup.png',
                    'scene' => 'estate',
                    'image_side' => 'right',
                    'body' => '<p>When a guest steps off a flight at Edinburgh or Glasgow, their five-star hotel experience begins at baggage reclaim. Our chauffeurs greet them with formal dignity, handle their luggage, and provide a quiet, restorative journey straight to your porte-cochère.</p><p>We provide your front desk with a dedicated reservation portal, ensuring instant fixed pricing and zero administrative burden.</p>',
                ]),
                $this->block('fleet', [
                    'heading' => 'Vehicles Allocated for Hotel Guests',
                    'eyebrow' => 'Sovereign Fleet',
                    'intro' => 'Maintained in immaculate showroom condition with bottled spring water and guest Wi-Fi.',
                    'items' => [
                        ['title' => 'Mercedes-Benz E-Class Saloon', 'image' => 'images/editorial/heritage-hq.png', 'scene' => 'car1', 'tag' => 'Executive Saloon', 'rate' => 'from £45/hr', 'text' => 'Understated executive saloon for private hotel transfers and dinner departures.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz S-Class LWB', 'image' => 'images/editorial/chauffeur-pickup.png', 'scene' => 'car1', 'tag' => 'First Class Saloon', 'rate' => 'from £85/hr', 'text' => 'Flagship executive saloon with reclining Nappa leather seats and acoustic glass.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz V-Class Extra-Long', 'image' => 'images/editorial/edinburgh-fbo.png', 'scene' => 'car2', 'tag' => 'Executive MPV', 'rate' => 'from £90/hr', 'text' => 'Conference lounge seating holding 7 passengers and 7 tour golf bags.', 'specs' => ['7 passengers', '7 large cases']],
                        ['title' => 'Range Rover Autobiography LWB', 'image' => 'images/editorial/glencoe-tour.png', 'scene' => 'car2', 'tag' => 'Highland Estate SUV', 'rate' => 'from £110/hr', 'text' => 'Chauffeured estate vehicle suited for Perthshire, Fife, and Highland sporting estates.', 'specs' => ['4 passengers', '4 large cases']],
                    ],
                ]),
                $this->block('steps', [
                    'heading' => 'How Partner Integration Works',
                    'eyebrow' => 'Simple Setup',
                    'items' => [
                        ['title' => 'Apply for Partner Status', 'text' => 'Submit your hotel details and concierge contact information.'],
                        ['title' => 'Receive Custom Portal & QR', 'text' => 'Get dedicated reservation links and digital assets for your front desk.'],
                        ['title' => 'Monthly Accounting & Payouts', 'text' => 'Receive itemised statements and monthly commission transfers automatically.'],
                    ],
                ]),
                $this->comparison(
                    'Partner Chauffeur Service vs Ordinary Taxis',
                    'Guest Satisfaction',
                    'Protect your property\'s five-star reputation with guaranteed professional standards.'
                ),
                $this->map(
                    'Hotel Partner Coverage Across Scotland',
                    'Estate Map',
                    'Connecting Edinburgh, Glasgow, St Andrews, Gleneagles, and Highland resorts.'
                ),
                $this->faq('Partner Programme Questions', [
                    ['How quickly can we be onboarded as a partner hotel?', 'Onboarding takes less than 24 hours. Your team receives unique booking links and QR codes immediately.'],
                    ['Can our concierge desk book transfers on behalf of guests?', 'Yes. Your concierge portal allows one-click booking with guest name and flight number tracking.'],
                    ['Do you support guest billing to room folio?', 'Yes. Corporate and hotel partners can opt for consolidated monthly account invoicing.'],
                ]),
                $this->block('enquiry_form', [
                    'heading' => 'Become a Concierge Partner',
                    'intro' => 'Tell us about your hotel or resort to receive preferred partner terms.',
                    'service' => 'corporate',
                ]),
                $this->cta('Join Our Scottish Hotel Partner Network', 'Equip your concierge desk with dedicated QR booking links, preferred partner tariffs, and monthly statements.', 'Apply for partnership', '/enquiry?service=corporate'),
            ]
        );

        // =========================================================================
        // 6. ABOUT & CONTACT PAGES (10+ sections each)
        // =========================================================================

        $about = $this->page(
            'About us',
            'about',
            PageType::Standard,
            null,
            'Professional Scottish chauffeur craftsmanship, transparent fixed pricing, and luxury private hire.',
            [],
            [
                $this->block('hero', [
                    'heading' => 'Scottish Chauffeur Craftsmanship & Fixed-Price Serenity',
                    'text' => 'Based in Edinburgh\'s New Town, Scotland Tours bridges traditional Scottish hospitality with modern dispatch efficiency and transparent fixed pricing.',
                    'image' => 'images/editorial/heritage-hq.png',
                    'scene' => 'hero',
                    'show_booking' => false,
                ]),
                $this->block('promises', [
                    'heading' => 'Our Core Operational Standards',
                    'eyebrow' => 'Scotland Tours Standard',
                    'subtitle' => 'Uncompromising standards that govern every vehicle, chauffeur, and journey across Scotland.',
                    'items' => [
                        ['icon' => 'shield', 'title' => 'Licensed Professional Chauffeurs', 'text' => 'We employ and contract vetted career drivers—never rotating casual gig-economy workers.'],
                        ['icon' => 'plane', 'title' => 'Live Flight Synchronization', 'text' => 'Automated flight radar tracking commercial airline flights and private arrivals from touchdown.'],
                        ['icon' => 'fare', 'title' => 'Guaranteed Fixed Fares', 'text' => 'Transparent pricing inclusive of all bridge tolls, airport drop-off barrier fees, and VAT.'],
                        ['icon' => 'phone', 'title' => 'Edinburgh Operations Desk', 'text' => 'Dedicated route controllers stationed in Edinburgh coordinating your journeys.'],
                        ['icon' => 'greet', 'title' => 'Terminal Meet & Greet', 'text' => 'Personalized digital nameboards, umbrella service, and complete luggage porterage.'],
                        ['icon' => 'cal', 'title' => 'Free 24-Hour Cancellation', 'text' => 'Complete peace of mind with automatic 100% card refunds when plans change.'],
                    ],
                ]),
                $this->block('image_text', [
                    'heading' => 'Founded in Edinburgh\'s Historic New Town',
                    'eyebrow' => 'Scottish Heritage',
                    'badge' => 'Stationed in Charlotte Square',
                    'image' => 'images/editorial/heritage-hq.png',
                    'scene' => 'city',
                    'image_side' => 'right',
                    'body' => '<p>Scotland Tours was established to provide reliable, fixed-price executive travel and Highland tours across Scotland.</p><p>Stationed in Edinburgh\'s historic New Town, our dispatch operations coordinate airport transfers, golf travel to St Andrews and Gleneagles, castle weddings, and bespoke Highland tours across all Scottish regions.</p>',
                ]),
                $this->credentials(
                    'Vetted Governance & Chauffeur Credentials',
                    'Governance'
                ),
                $this->timeline(
                    'Our Operational Milestones',
                    'Company Journey',
                    'How Scotland Tours developed into a trusted Scottish executive chauffeur provider.',
                    [
                        ['time' => 'Phase 1', 'title' => 'Foundation in Edinburgh New Town', 'desc' => 'Commenced executive operations with flagship Mercedes-Benz saloons serving Edinburgh Airport and corporate accounts.'],
                        ['time' => 'Phase 2', 'title' => 'Golf & Highland Expansion', 'desc' => 'Introduced luxury extra-long Mercedes V-Class MPVs and Range Rovers for St Andrews golf and Highland tours.'],
                        ['time' => 'Phase 3', 'title' => 'Live Flight Telemetry Platform', 'desc' => 'Implemented automated flight tracking delivering guaranteed fixed fares without surge pricing.'],
                        ['time' => 'Present', 'title' => 'Dedicated Scottish Fleet', 'desc' => 'Operating Scotland\'s premier Mercedes-Benz and Range Rover fleet with council-licensed professional chauffeurs.'],
                    ]
                ),
                $this->block('fleet', [
                    'heading' => 'The Sovereign Fleet Standard',
                    'eyebrow' => 'Sovereign Fleet',
                    'intro' => 'Every vehicle maintained below 36 months of age and inspected before every dispatch.',
                    'items' => [
                        ['title' => 'Mercedes-Benz E-Class Saloon', 'image' => 'images/editorial/heritage-hq.png', 'scene' => 'car1', 'tag' => 'Executive Saloon', 'rate' => 'from £45/hr', 'text' => 'Refined business transit across Edinburgh, Glasgow and airport links.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz S-Class LWB', 'image' => 'images/editorial/chauffeur-pickup.png', 'scene' => 'car1', 'tag' => 'First Class Saloon', 'rate' => 'from £85/hr', 'text' => 'Flagship executive saloon with reclining Nappa leather seats and acoustic glass.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz V-Class Extra-Long', 'image' => 'images/editorial/edinburgh-fbo.png', 'scene' => 'car2', 'tag' => 'Executive MPV', 'rate' => 'from £90/hr', 'text' => 'Conference lounge seating holding 7 passengers and 7 tour golf bags.', 'specs' => ['7 passengers', '7 large cases']],
                        ['title' => 'Range Rover Autobiography LWB', 'image' => 'images/editorial/glencoe-tour.png', 'scene' => 'car2', 'tag' => 'Luxury Highland SUV', 'rate' => 'from £110/hr', 'text' => 'All-wheel drive sovereign elevation tailored for Glen Coe and Highland tracks.', 'specs' => ['4 passengers', '4 large cases']],
                    ],
                ]),
                $this->gallery(
                    'Life at Dispatch & On Scottish Roads',
                    'Photographic Dossier',
                    'Real moments captured across our fleet and Scottish Highland routes.',
                    [
                        ['title' => 'Autumn Pass in Glen Coe', 'caption' => 'Highland chauffeur tours in quiet serenity', 'image_url' => 'images/editorial/glencoe-tour.png', 'link_url' => '/tours'],
                        ['title' => 'Private Jet Apron Standby', 'caption' => 'Signature FBO Edinburgh tarmac coordination', 'image_url' => 'images/editorial/edinburgh-fbo.png', 'link_url' => '/airports'],
                        ['title' => 'Castle Wedding Fleet Dressing', 'caption' => 'Silver ribbon dressing for Scottish baronial celebrations', 'image_url' => 'images/editorial/baronial-wedding.png', 'link_url' => '/services/weddings-and-events'],
                        ['title' => 'Charlotte Square Headquarters', 'caption' => 'Edinburgh New Town operations active 24/7', 'image_url' => 'images/editorial/heritage-hq.png', 'link_url' => '/about'],
                        ['title' => 'Highland Autumn Majesty', 'caption' => 'Dramatic heather sweeps across Rannoch Moor', 'image_url' => 'images/editorial/highlands-autumn.png', 'link_url' => '/tours'],
                        ['title' => 'First Class Terminal Arrival', 'caption' => 'Discreet chauffeur meet & greet at Edinburgh arrivals', 'image_url' => 'images/editorial/chauffeur-pickup.png', 'link_url' => '/airports'],
                    ]
                ),
                $this->partners(
                    'Five-Star Concierge Partnerships',
                    'Estate Partners',
                    'Associated with Scotland\'s most respected hospitality destinations.'
                ),
                $this->map(
                    'Edinburgh Headquarters & National Coverage',
                    'Operational Network',
                    'Dispatch centre situated at 24 Charlotte Square, Edinburgh, serving destinations across all Scotland.'
                ),
                $this->faq('About Scotland Tours', [
                    ['Are your chauffeurs directly vetted by Scottish authorities?', 'Yes. Every chauffeur holds valid Council Private Hire licensing and enhanced PVG (Protecting Vulnerable Groups) background vetting.'],
                    ['What insurance coverage is in place?', 'We maintain £10,000,000 in comprehensive hire and reward public liability insurance covering every passenger.'],
                    ['How are your fixed fares calculated?', 'Our pricing engine calculates locked fares based on exact route mileage, vehicle class, and terminal charges, with zero surge multipliers.'],
                ]),
                $this->contactCards(
                    'Connect with Our Edinburgh Headquarters',
                    'Always On Duty',
                    'Direct contact details for our dispatch supervisors and corporate concierge.'
                ),
                $this->block('enquiry_form', [
                    'heading' => 'Direct Message to Our Edinburgh Operations Desk',
                    'intro' => 'Have questions about our fleet standards, licensing, or corporate accounts? We reply within one hour.',
                    'service' => 'about',
                ]),
                $this->cta('Experience Scotland\'s Sovereign Chauffeur Fleet', 'Lock your fixed quote online or speak with our Edinburgh dispatch supervisors 24/7.', 'Book your chauffeur', '/book'),
            ]
        );

        $contact = $this->page(
            'Contact',
            'contact',
            PageType::Standard,
            null,
            '24/7 Edinburgh concierge and route dispatch.',
            [],
            [
                $this->block('hero', [
                    'heading' => '24/7 Edinburgh Concierge & Dispatch Centre',
                    'text' => 'Real human route controllers stationed at Charlotte Square around the clock. Available via telephone, email, WhatsApp, or through our instant quote engine.',
                    'image' => 'images/editorial/heritage-hq.png',
                    'scene' => 'hero',
                    'show_booking' => false,
                ]),
                $this->contactCards(
                    'Direct Dispatch & Concierge Lines',
                    'Always Available',
                    'Speak with our Edinburgh route controllers stationed at Charlotte Square.'
                ),
                $this->block('enquiry_form', [
                    'heading' => 'Send a Chauffeur Enquiry',
                    'intro' => 'Provide your travel dates and requirements. Our concierge responds within 15 minutes during operating hours.',
                    'service' => 'tour',
                ]),
                $this->map(
                    'Charlotte Square Dispatch & National Coverage',
                    'Operations Centre',
                    'Located in Edinburgh New Town, monitoring live vehicle telemetry across all Scottish motorways.'
                ),
                $this->timeline(
                    'Rapid Concierge Response Protocol',
                    'Response Standards',
                    'How we handle urgent transfer requests and flight diversion alerts.',
                    [
                        ['time' => '< 15 Min', 'title' => 'Enquiry Quotation Turnaround', 'desc' => 'Bespoke quotes and vehicle availability confirmed promptly.'],
                        ['time' => 'Immediate', 'title' => 'Flight Radar Diversion Alert', 'desc' => 'Controllers adjust chauffeur staging automatically for diverted or delayed flights.'],
                        ['time' => '24/7', 'title' => 'Live Passenger Support', 'desc' => 'Direct phone access to real route controllers—never automated call center trees.'],
                    ]
                ),
                $this->block('promises', [
                    'heading' => 'Concierge Service Commitments',
                    'eyebrow' => 'Service Guarantees',
                    'subtitle' => 'Clear communication, punctual dispatch, and transparent rates on every interaction.',
                    'items' => [
                        ['icon' => 'phone', 'title' => 'Direct Human Access', 'text' => 'No offshore call queues—speak directly with Edinburgh route controllers.'],
                        ['icon' => 'clock', 'title' => '15-Minute Response Time', 'text' => 'Enquiries submitted online receive prompt detailed written proposals.'],
                        ['icon' => 'shield', 'title' => 'Licensed Dispatch Operations', 'text' => 'Operating under strict City Council private hire booking office licensing.'],
                        ['icon' => 'fare', 'title' => 'No Obligation Quotes', 'text' => 'All quotes are 100% transparent and valid for 14 days without pressure.'],
                        ['icon' => 'greet', 'title' => 'Dedicated Route Controller', 'text' => 'One assigned operations manager for your entire booking sequence.'],
                        ['icon' => 'card', 'title' => 'VAT-Compliant Invoicing', 'text' => 'Immediate digital VAT receipts and monthly corporate accounting statements.'],
                    ],
                ]),
                $this->credentials(
                    'Licensed Governance & Underwriting',
                    'Licensing'
                ),
                $this->partners(
                    'Hotel Concierge Relationships',
                    'Hospitality Network',
                    'Working daily with five-star front desks across Scotland.'
                ),
                $this->faq('Contact & Booking Questions', [
                    ['Can I book an airport transfer for today?', 'Yes. For same-day bookings within 12 hours, call our 24/7 dispatch desk directly at +44 131 555 0199 for immediate confirmation.'],
                    ['What information do I need to book?', 'Pickup address, destination, date, flight number (if airport), passenger count, and luggage requirements.'],
                    ['How do I pay for my booking?', 'We accept all major credit and debit cards online via Stripe, including Apple Pay and Google Pay, with instant VAT receipts.'],
                ]),
                $this->cta('Need Immediate Chauffeur Dispatch?', 'Our Edinburgh operations team is on duty right now to assist with your journey.', 'Call +44 131 555 0199', 'tel:+441315550199'),
            ]
        );

        // ---- Legal pages
        $legalPages = [];

        // 1. Terms and Conditions
        $legalPages['terms'] = $this->page(
            'Terms and conditions',
            'terms',
            PageType::Standard,
            $legal,
            'Official booking terms, fixed fare guarantees, cancellation rules, and passenger conditions for Scotland Tours.',
            ['show_in_listings' => true],
            [
                $this->block('rich_text', ['body' => '<h2>Terms and Conditions of Service</h2>
<p>These terms and conditions govern your booking and use of executive chauffeur, airport transfer, and private tour services provided by <strong>Scotland Tours</strong> ("we", "us", "our"). We operate as a licensed Scottish private hire vehicle operator under local City Council regulations, maintaining full £10M commercial passenger liability underwriting.</p>

<h3>1. Contract Formation &amp; Bookings</h3>
<p>A legally binding contract between you and Scotland Tours is formed when we issue a booking reference and confirmation email upon successful online reservation or written quote acceptance. All reservations are subject to vehicle and chauffeur availability. We reserve the right to decline any booking request at our discretion.</p>

<h3>2. Guaranteed Fixed Pricing &amp; Surcharges</h3>
<p>Every journey booked with Scotland Tours is subject to a guaranteed fixed-fare quotation agreed before travel. Quoted fares are inclusive of standard route navigation, VAT (where applicable), motorway tolls, Queensferry Crossing bridge passage, and airport entry barrier fees.</p>
<p>Fares are calculated based on the specified pickup point, destination, and travel date. Any unscheduled route diversions, unbooked passenger pickups, or additional stops requested en route will be charged at our published extra-stop rate (£10.00 per stop).</p>
<p>Night transfers operating between 23:00 and 06:00 are subject to a 20% night-rate surcharge, which is transparently itemised prior to payment.</p>

<h3>3. Free Airport Waiting Time &amp; Flight Radar Tracking</h3>
<p>For all commercial airport collections (including Edinburgh EDI and Glasgow GLA), your fare includes <strong>60 minutes of complimentary waiting time</strong> commencing from the aircraft\'s confirmed landing time. We track commercial flights and private FBO charters continuously via flight radar telemetry; if your flight arrives early or is delayed, your chauffeur\'s arrival time adjusts automatically at no additional fee.</p>
<p>For non-airport transfers (hotels, offices, or private residences), 15 minutes of complimentary waiting time is included from the agreed collection time. Overstay waiting time beyond the complimentary period is billed at £10.00 per 15-minute increment.</p>

<h3>4. Cancellation &amp; Refund Policy</h3>
<p>We provide a transparent, customer-first cancellation guarantee:</p>
<ul>
    <li><strong>Cancellations made 24 hours or more before scheduled pick-up:</strong> You will receive a <strong>100% full refund</strong> processed immediately to your original payment card.</li>
    <li><strong>Cancellations made with less than 24 hours\' notice:</strong> Non-refundable, as chauffeur staging and dedicated vehicle allocation will have already commenced.</li>
</ul>

<h3>5. Vehicle Allocation &amp; Luggage Capacities</h3>
<p>Passengers must ensure that their chosen vehicle category accommodates all travellers and luggage:</p>
<ul>
    <li><strong>Executive &amp; First Class Saloons (Mercedes-Benz E-Class &amp; S-Class):</strong> Maximum 3 passengers and 2 large suitcases.</li>
    <li><strong>Executive MPVs (Mercedes-Benz V-Class Extra-Long):</strong> Maximum 7 passengers and 7 large suitcases, or 7 golf travel flight bags.</li>
</ul>
<p>If excess luggage cannot be safely secured in the vehicle luggage compartment without obstructing passenger vision or comfort, carriage may be refused in accordance with UK road safety regulations.</p>

<h3>6. Passenger Safety, Conduct &amp; Vehicle Care</h3>
<p>In accordance with UK transport law, smoking, vaping, and the consumption of open alcoholic beverages in our vehicles is strictly prohibited. Passengers are expected to conduct themselves respectfully. We reserve the right to terminate a journey without refund if a passenger exhibits dangerous or abusive behaviour. Any soiling or vehicle damage requiring professional valeting will incur a cleaning charge of up to £150.</p>

<h3>7. Limitation of Liability &amp; Scots Law</h3>
<p>While every reasonable precaution and scheduling buffer is maintained, Scotland Tours cannot accept liability for missed flights or appointments caused by severe Highland weather conditions, major road closures, or external traffic incidents beyond our operational control. These terms are governed exclusively by and construed in accordance with the laws of Scotland.</p>']),
                $this->credentials('Governance & Underwriting', 'Regulatory Compliance'),
                $this->contactCards('Legal & Dispatch Support', 'Edinburgh Operations Desk', 'Contact our Edinburgh compliance team for contractual queries.'),
            ]
        );

        // 2. Privacy Policy
        $legalPages['privacy'] = $this->page(
            'Privacy policy',
            'privacy',
            PageType::Standard,
            $legal,
            'How Scotland Tours protects, collects, and processes your personal travel data under UK GDPR and the Data Protection Act 2018.',
            ['show_in_listings' => true],
            [
                $this->block('rich_text', ['body' => '<h2>Privacy Policy &amp; Data Protection</h2>
<p><strong>Scotland Tours</strong> ("we", "us", "our") is dedicated to protecting the privacy, confidentiality, and security of all clients. This Privacy Policy details how we handle personal data in accordance with the <strong>UK General Data Protection Regulation (UK GDPR)</strong> and the <strong>Data Protection Act 2018</strong>.</p>

<h3>1. Who We Are (Data Controller)</h3>
<p>The data controller responsible for your personal information is Scotland Tours, with registered operations at Charlotte Square, Edinburgh, Scotland, EH2 4ET. For any privacy queries or data requests, contact our compliance team at <strong>concierge@scotlandtours.co.uk</strong>.</p>

<h3>2. Information We Collect</h3>
<p>We collect and process the following information when you book, request a quotation, or manage a reservation:</p>
<ul>
    <li><strong>Contact Information:</strong> Full name, email address, and mobile telephone number.</li>
    <li><strong>Journey Details:</strong> Pick-up address, destination postcode, flight numbers, journey timings, passenger counts, and special itinerary requests.</li>
    <li><strong>Payment Information:</strong> Cardholder name, billing postcode, and masked transaction tokens. All online payments are handled directly by Stripe (Level 1 PCI-DSS certified). We never store full card numbers or security CVV codes on our servers.</li>
    <li><strong>Technical Telemetry:</strong> Anonymised browser data, device type, IP address, and cookie consent preferences.</li>
</ul>

<h3>3. Lawful Basis for Processing</h3>
<p>We process your personal information strictly under the following lawful grounds:</p>
<ul>
    <li><strong>Contractual Performance:</strong> To calculate fixed fares, assign vetted chauffeurs, track your landing flight, and execute your transport service.</li>
    <li><strong>Legitimate Interests:</strong> To deliver real-time driver arrival notifications, communicate journey updates, and maintain operational dispatch reliability.</li>
    <li><strong>Legal Obligation:</strong> To maintain private hire driver and passenger journey records as mandated by Scottish City Council licensing regulations and UK tax requirements.</li>
</ul>

<h3>4. Data Sharing &amp; Third Parties</h3>
<p>We operate a strict policy: <strong>we never sell, rent, or monetize client personal data</strong>. We share your information solely with trusted entities directly involved in fulfilling your reservation:</p>
<ul>
    <li>Your assigned, council-licensed chauffeur (name, phone number, and pickup itinerary only).</li>
    <li>Stripe UK for encrypted payment authorization and refund processing.</li>
    <li>Transactional communication providers (email and SMS notification gateways).</li>
</ul>

<h3>5. Data Retention &amp; Security</h3>
<p>We maintain strict administrative, cryptographic, and operational safeguards to protect your personal information against unauthorised access. Booking records are retained for the statutory period required by private hire licensing regulations and HMRC financial reporting standards (up to 6 years), after which they are securely purged or irreversibly anonymised.</p>

<h3>6. Your Statutory Rights</h3>
<p>Under UK GDPR, you maintain comprehensive rights regarding your personal data, including the right to request access to your records, rectify inaccurate details, request erasure, or restrict data processing. To exercise any of these statutory rights, please email <strong>concierge@scotlandtours.co.uk</strong>.</p>']),
                $this->credentials('Data Protection & GDPR', 'Information Commissioner Standards'),
                $this->contactCards('Data Protection Officer', 'Charlotte Square Office', 'Contact our Edinburgh privacy and compliance desk.'),
            ]
        );

        // 3. Cookie Policy
        $legalPages['cookies'] = $this->page(
            'Cookie policy',
            'cookies',
            PageType::Standard,
            $legal,
            'Information regarding cookies, local storage tokens, and privacy controls on the Scotland Tours booking platform.',
            ['show_in_listings' => true],
            [
                $this->block('rich_text', ['body' => '<h2>Cookie &amp; Browser Storage Policy</h2>
<p>This Cookie Policy explains how <strong>Scotland Tours</strong> uses browser cookies and local storage technologies on our website to ensure a secure, fast, and seamless booking experience.</p>

<h3>1. What Are Cookies and Local Storage?</h3>
<p>Cookies and browser local storage entries are small text data elements saved to your smartphone, tablet, or computer when you access web pages. They enable the platform to remember your journey specifications as you navigate between vehicle selection and checkout.</p>

<h3>2. Essential Storage (Strictly Necessary)</h3>
<p>These technical storage elements are required for core website security, route calculations, and checkout functions. They cannot be deactivated:</p>
<ul>
    <li><strong>Session cookie &amp; XSRF-TOKEN:</strong> Essential security and session cookies required for account sign-in and Cross-Site Request Forgery protection on forms.</li>
    <li><strong>st:draft (Session Storage):</strong> Preserves your pickup point, destination, date, and passenger counts between the quick-quote bar and checkout.</li>
    <li><strong>st:catalogue (Session Storage):</strong> Caches vehicle classes, airport locations, and extras briefly (5 minutes) so search suggestions respond immediately.</li>
    <li><strong>st:manage:* (Session Storage):</strong> Stores temporary access tokens so guests can view or manage a newly placed booking immediately.</li>
    <li><strong>st:tracking (Session Storage):</strong> Records campaign referral parameters (such as UTM or ad click identifiers) associated with a booking or enquiry.</li>
    <li><strong>st:consent (Local Storage):</strong> Records your privacy choice regarding optional analytics so the cookie banner is not repeatedly displayed.</li>
</ul>

<h3>3. Optional Analytics &amp; Performance</h3>
<p>With your explicit consent, we may utilize privacy-focused analytics (such as Google Analytics) to assess aggregate website traffic, popular Scottish airport routes, and device screen resolutions. These cookies never track sensitive financial data, full names, or travel itineraries. Analytical scripts are activated only after you select "Accept" on our cookie consent banner.</p>

<h3>4. Controlling and Managing Your Preferences</h3>
<p>You maintain complete control over your cookie preferences at all times:</p>
<ul>
    <li>Click the <strong>Cookie settings</strong> button situated in the footer of any page to modify or withdraw your analytics consent instantly.</li>
    <li>You may also configure your browser settings to decline or clear cookies. Please note that disabling essential cookies may impact your ability to complete online reservations.</li>
</ul>']),
                $this->credentials('Privacy Transparency', 'Consent Framework'),
                $this->contactCards('Cookie Preference Inquiries', 'Edinburgh Operations Desk', 'Questions regarding website cookies or tracking preferences.'),
            ]
        );

        // =========================================================================
        // 7. HOME PAGE (24 RICH LUXURY SECTIONS)
        // =========================================================================

        $this->page(
            'Home',
            '/',
            PageType::Home,
            null,
            'Airport transfers, chauffeur hire and private tours across Scotland at fixed prices.',
            [],
            [
                // 1. Cinematic Hero with Live Booking Console
                $this->block('hero', [
                    'heading' => 'Airport transfers and private tours across Scotland',
                    'text' => 'Edinburgh, Glasgow, Aberdeen, St Andrews, Gleneagles and the Highlands. Fixed fares, licensed chauffeurs and live flight tracking 24/7.',
                    'image' => 'images/editorial/highlands-autumn.png',
                    'scene' => 'hero',
                    'show_booking' => true,
                    'booking_mode' => 'transfer',
                ]),

                // 2. Sovereign Standards (6 Pillars)
                $this->block('promises', [
                    'heading' => 'Uncompromising Poise on Every Mile',
                    'eyebrow' => 'Scotland Tours Standard',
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

                // 3. Three-Step Reservation Workflow
                $this->block('steps', [
                    'heading' => 'From Quote to Confirmation in Three Steps',
                    'eyebrow' => 'Effortless Reservation',
                    'items' => [
                        ['title' => 'Enter Route & Schedule', 'text' => 'Select Airport, Point-to-Point or Hourly Hire and confirm passenger & luggage capacity.'],
                        ['title' => 'Select Vehicle & Extras', 'text' => 'Compare live fixed pricing across S-Class LWB, V-Class, Range Rover and add child seats.'],
                        ['title' => 'Instant Dispatch Confirmation', 'text' => 'Receive immediate booking reference, VAT receipt, and live chauffeur telemetry.'],
                    ],
                ]),

                // 4. Live Sovereign Fleet Showcase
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

                // 5. Popular Fixed-Price Routes Matrix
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

                // 6. Complete Services Portfolio (Disciplines)
                $this->serviceDisciplines(
                    'Every Scottish Journey Arranged',
                    'Service Disciplines',
                    'Book instant airport and city transfers online, or request bespoke concierge orchestration for weddings, tours, and roadshows.'
                ),

                // 7. Interactive Scotland Network Map & Hubs
                $this->map(
                    'Scotland Chauffeur & Transfer Network',
                    'Interactive Network',
                    'Live routes connecting Edinburgh, Glasgow, St Andrews, Gleneagles, Aberdeen and Inverness with fixed fares.'
                ),

                // 8. Scottish Airport Gateways
                $this->airportHubs(
                    'Commercial Terminals & Private Aviation FBOs',
                    'Aviation Gateways',
                    'Select your arrival airport for terminal meeting guides, airside luggage transfers, and live fare tables.'
                ),

                // 9. Private Aviation FBO Dossier
                $this->aviation(
                    'Tail-Number Telemetry & FBO Apron Transfers',
                    'Private Aviation Protocol',
                    'Seamlessly connecting private jet charters at Edinburgh Signature FBO, Glasgow Jet Centre, and Aberdeen Heliports directly to castle estates.'
                ),

                // 10. Scottish Cities & Destinations Hub
                $this->citiesHub(
                    'Explore Our Scottish Cities & Resorts',
                    'Destinations Covered',
                    'Dedicated city-to-city chauffeur intelligence across Edinburgh, Glasgow, St Andrews, and Perthshire.'
                ),

                // 11. Heritage Editorial Split
                $this->block('image_text', [
                    'heading' => 'Scottish Chauffeur Craftsmanship & Fixed-Price Serenity',
                    'eyebrow' => 'Chauffeur Standards',
                    'badge' => 'Edinburgh New Town HQ',
                    'image' => 'images/editorial/heritage-hq.png',
                    'scene' => 'city',
                    'image_side' => 'right',
                    'button_label' => 'About Scotland Tours',
                    'button_url' => '/about',
                    'body' => '<p>Based in Edinburgh\'s New Town, Scotland Tours bridges traditional British personal service with transparent fixed pricing and live flight tracking.</p><p>Unlike ride-hailing marketplaces, every chauffeur is council-licensed and held to strict dress, etiquette, and defensive driving standards—never rotating casual drivers.</p>',
                ]),

                // 12. Bespoke Highland Tours Spotlight
                $this->block('tours_list', [
                    'heading' => 'Highland, Castle and Whisky Tours',
                    'eyebrow' => 'Curated Expeditions',
                    'intro' => 'Private tours with a local driver. We plan single or multi-day routes around your preferred pace.',
                    'source' => 'pages',
                    'page_ids' => array_map(fn (Page $p) => (string) $p->id, $tourPages),
                ]),

                // 13. Highland Expeditions Spotlight
                $this->block('image_text', [
                    'heading' => 'Glen Coe, Loch Ness & NC500 in Whisper-Quiet Luxury',
                    'eyebrow' => 'Bespoke Highland Expeditions',
                    'badge' => 'Multi-Day NC500 Specialists',
                    'image' => 'images/editorial/glencoe-tour.png',
                    'scene' => 'loch',
                    'image_side' => 'left',
                    'button_label' => 'Design Your Highland Tour',
                    'button_url' => '/tours',
                    'body' => '<p>Skip crowded coach tours and focus on the dramatic sweeps of Rannoch Moor, Eilean Donan Castle, and private Speyside whisky casks while a local expert navigates every single-track pass.</p><p>Flexible pacing tailored around Scottish golden-hour photography stops, safe single-malt tastings, and panoramic Range Rover comfort.</p>',
                ]),

                // 14. Occasions (Weddings & Corporate)
                $this->block('occasions', [
                    'heading' => 'Ceremonial & Executive Occasions',
                    'eyebrow' => 'Tailored Orchestration',
                    'subtitle' => 'From historic Scottish castle weddings to corporate investor roadshows, every detail is timed to the minute.',
                    'items' => [
                        [
                            'title' => 'Weddings and events',
                            'image' => 'images/editorial/baronial-wedding.png',
                            'scene' => 'estate',
                            'text' => 'Coordinated timings for ceremonies at castles, country houses and venues across Scotland.',
                            'points' => ['Cars for the couple, family and guests', 'Guest shuttles between hotel and venue', 'Hand-dressed satin ribbons in ivory or silver'],
                            'button_label' => 'Ask about your date',
                            'button_url' => '/services/weddings-and-events',
                        ],
                        [
                            'title' => 'Corporate travel',
                            'image' => 'images/editorial/heritage-hq.png',
                            'scene' => 'city',
                            'text' => 'Discreet executive travel between Edinburgh and Glasgow, with monthly invoicing and one point of contact.',
                            'points' => ['Multi-stop days and investor roadshows', 'Event transport and VIP arrivals', 'NDA-protected in-cabin confidentiality'],
                            'button_label' => 'Open a business account',
                            'button_url' => '/services/corporate-travel',
                        ],
                    ],
                ]),

                // 15. In-Cabin Hospitality Amenities Grid
                $this->amenities(
                    'Curated Details Inside Every Vehicle',
                    'In-Cabin Hospitality',
                    'Thoughtful physical touches that turn transit hours into restorative calm.'
                ),

                // 16. Dispatch Protocol Timeline
                $this->timeline(
                    'Pre-Journey Dispatch Protocol',
                    'Operational Telemetry',
                    'Every transfer begins three hours before engine ignition with forensic dispatch preparation.'
                ),

                // 17. Sovereign vs Standard Rideshare Comparison
                $this->comparison(
                    'Scotland Tours vs Standard Taxi & App Hailing',
                    'Service Benchmark',
                    'Why discerning travellers, corporate clients, and five-star concierges choose Scotland Tours.'
                ),

                // 18. Partner Hotels & Five-Star Estates
                $this->partners(
                    'Direct Door-to-Concierge Estate Coverage',
                    'Concierge Partnerships',
                    'We maintain daily relationships with Scotland\'s finest five-star hotels, castle estates, and sporting resorts.'
                ),

                // 19. Photographic Dossier Gallery
                $this->gallery(
                    'Across City, Loch & Aviation Apron',
                    'Photographic Dossier',
                    'Real moments captured across our Edinburgh headquarters, Scottish Highlands expeditions, and castle ceremonies.',
                    [
                        ['title' => 'Autumn Colours Through Rannoch Moor', 'caption' => 'Highland road expedition in golden light', 'image_url' => 'images/editorial/highlands-autumn.png', 'link_url' => '/tours'],
                        ['title' => 'Private Aviation FBO Handling · EDI', 'caption' => 'Signature Flight Support airside coordination', 'image_url' => 'images/editorial/edinburgh-fbo.png', 'link_url' => '/airports/edinburgh-airport'],
                        ['title' => 'Glen Coe Sovereign Highland Tours', 'caption' => 'Whisper-quiet luxury through dramatic passes', 'image_url' => 'images/editorial/glencoe-tour.png', 'link_url' => '/tours'],
                        ['title' => 'Scottish Baronial Castle Weddings', 'caption' => 'Silver ribbon dressing and multi-car escort', 'image_url' => 'images/editorial/baronial-wedding.png', 'link_url' => '/services/weddings-and-events'],
                        ['title' => 'Executive Terminal Meet & Greet', 'caption' => 'Suited chauffeur awaiting inside arrivals', 'image_url' => 'images/editorial/chauffeur-pickup.png', 'link_url' => '/airports'],
                        ['title' => 'Edinburgh Dispatch Headquarters', 'caption' => '24 Charlotte Square operations active 24/7', 'image_url' => 'images/editorial/heritage-hq.png', 'link_url' => '/about'],
                    ]
                ),

                // 20. Sovereign Journal (Travel Intelligence)
                $this->journal(
                    'Travel Intelligence & Seasonal Guides',
                    'The Sovereign Journal',
                    'Dispatches from our senior chauffeurs on aviation logistics, golf trips, and Scottish Highland routing.'
                ),

                // 21. Verified Client Praise / Testimonials
                $this->testimonials(
                    'Trusted Across Five Continents',
                    'Chauffeur Standards',
                    'Executive airport transfers, golf travel and Highland tours executed with council-licensed chauffeurs.'
                ),

                // 22. Frequently Asked Questions
                $this->faq('Frequently Asked Questions', [
                    ['How far in advance should I reserve my Scottish chauffeur?', 'We recommend reserving airport transfers at least 12–24 hours ahead. For Peak Festival August dates, castle weddings, or multi-day Highland expeditions, booking 2–4 weeks prior secures specific flagship models.'],
                    ['Do you track commercial and private jet flights automatically?', 'Yes. Whether you share an airline code like BA1442 or a private charter tail number, our dispatch centre monitors radar telemetry continuously and adjusts terminal positioning without late fees.'],
                    ['What is included in your cancellation guarantee?', 'Cancel more than 24 hours before pickup for an automatic 100% refund. Inside 12 hours our concierge always seeks to accommodate flight schedule shifts.'],
                    ['Are airport drop-off fees, bridge tolls, and UK VAT included?', 'Every fixed fare displayed by our quote engine is 100% inclusive of VAT, airport pickup/dropoff barrier fees, and all Scottish motorway tolls.'],
                    ['Can your V-Class fleet accommodate golf foursomes with tour bags?', 'Yes. Our Mercedes-Benz V-Class Extra-Long is specifically commissioned for St Andrews, Troon, and Carnoustie golf transfers—holding up to 7 passengers plus 7 large tour cases cleanly.'],
                    ['Where will my driver meet me at the airport?', 'Inside the arrivals hall holding a bespoke digital nameboard. You will receive your chauffeur\'s name and direct mobile number prior to landing.'],
                ]),

                // 23. Governance, Credentials & Compliance
                $this->credentials(
                    'Credentials, Licences & Passenger Safety',
                    'Vetted Governance'
                ),

                $this->block('enquiry_form', [
                    'heading' => 'Request a Tailored Chauffeur Itinerary',
                    'intro' => 'Highland tours, airport arrivals, or ceremonial wedding fleets—receive an itemised locked quote within 60 minutes.',
                    'service' => 'transfer',
                ]),
                // 24. Direct Dispatch Final Conversion CTA
                $this->cta(
                    'Reserve Your Chauffeur in Under Two Minutes',
                    'Live fixed fares calculated instantly, transparent VAT receipts, and 24/7 dispatch supervision from Charlotte Square.',
                    'Calculate Quote & Book',
                    '/book',
                    '24/7 Sovereign Dispatch'
                ),
            ]
        );

        $this->menus($airports, $tours, $services, $about, $legalPages, $edi);
    }

    /**
     * @param  array<string, mixed>  $extra
     * @param  list<array<string, mixed>>  $blocks
     */
    private function page(string $title, string $slug, PageType $type, ?Page $parent, ?string $excerpt, array $extra = [], array $blocks = [], bool $listed = true): Page
    {
        $defaultHeroImage = match ($slug) {
            'airports', 'edinburgh-airport' => 'images/editorial/edinburgh-fbo.png',
            'glasgow-airport' => 'images/editorial/chauffeur-pickup.png',
            'tours', 'edinburgh-airport-to-st-andrews' => 'images/editorial/glencoe-tour.png',
            'services', 'weddings-and-events' => 'images/editorial/baronial-wedding.png',
            'point-to-point' => 'images/editorial/chauffeur-pickup.png',
            'corporate-travel', 'chauffeur-hire', 'partners', 'about', 'legal' => 'images/editorial/heritage-hq.png',
            'contact' => 'images/editorial/glencoe-tour.png',
            default => 'images/editorial/highlands-autumn.png',
        };

        $page = Page::query()->updateOrCreate(
            ['slug' => $slug],
            [
                'title' => $title,
                'layout' => $type->value,
                'parent_id' => $parent?->id,
                'excerpt' => $excerpt,
                'hero_image' => $extra['hero_image'] ?? $extra['image'] ?? $defaultHeroImage,
                'blocks' => $blocks,
                'is_published' => true,
                'show_in_listings' => $listed,
                ...$extra,
            ]
        );

        $seoDefaults = match ($slug) {
            '/' => [
                'description' => 'Fixed-fare airport transfers, executive chauffeur hire, and private tours across Edinburgh, Glasgow, St Andrews, and the Scottish Highlands.',
            ],
            'airports' => [
                'title' => 'Scotland Airport Transfers (EDI, GLA, ABZ, INV)',
                'description' => 'Guaranteed fixed-fare transfers to and from Edinburgh, Glasgow, Aberdeen, and Inverness airports with flight tracking and terminal meet and greet.',
            ],
            'edinburgh-airport' => [
                'title' => 'Edinburgh Airport Chauffeur Transfers (EDI)',
                'description' => 'Book fixed-price private transfers from Edinburgh Airport (EDI) to Edinburgh city centre, Glasgow, St Andrews, and Gleneagles with flight tracking.',
            ],
            'glasgow-airport' => [
                'title' => 'Glasgow Airport Chauffeur Transfers (GLA)',
                'description' => 'Fixed-fare executive transfers from Glasgow Airport (GLA) to Glasgow city centre, Edinburgh, Loch Lomond, and Ayrshire with terminal meet and greet.',
            ],
            'routes' => [
                'title' => 'Popular Scottish Transfer Routes & Fixed Fares',
                'description' => 'Compare fixed chauffeur fares between Edinburgh Airport, Glasgow, St Andrews, and Gleneagles. Transparent per-car pricing with instant online booking.',
            ],
            'edinburgh-airport-to-st-andrews' => [
                'title' => 'Edinburgh Airport to St Andrews Transfers',
                'description' => 'Direct private chauffeur transfer from Edinburgh Airport (EDI) to St Andrews hotels and golf courses, with MPV options for passengers and golf bags.',
            ],
            'edinburgh-airport-to-gleneagles' => [
                'title' => 'Edinburgh Airport to Gleneagles Transfers',
                'description' => 'Direct fixed-fare chauffeur transfer from Edinburgh Airport (EDI) to Gleneagles Hotel in Auchterarder, Perthshire. Instant online booking and receipt.',
            ],
            'tours' => [
                'title' => 'Private Highland & Whisky Tours in Scotland',
                'description' => 'Private day and multi-day chauffeur tours across Loch Ness, Glen Coe, Speyside distilleries, and St Andrews with flexible itineraries.',
            ],
            'loch-ness-and-inverness' => [
                'title' => 'Loch Ness & Highlands Private Chauffeur Tour',
                'description' => 'Explore Loch Ness, Glen Coe, and the Scottish Highlands at your own pace in a private executive vehicle with a dedicated driver from your hotel.',
            ],
            'speyside-whisky-trail' => [
                'title' => 'Speyside Whisky Trail Private Chauffeur Tour',
                'description' => 'Private chauffeur transport across Speyside\'s single malt distilleries so everyone in your group can sample safely with door-to-door pickup.',
            ],
            'golf-st-andrews' => [
                'title' => 'St Andrews & East Neuk Golf Chauffeur Travel',
                'description' => 'Private chauffeur transfers for golf groups visiting St Andrews, Kingsbarns, and Carnoustie, with spacious V-Class MPV and minibus vehicle options.',
            ],
            'services' => [
                'title' => 'Chauffeur Services, Weddings & Corporate Travel',
                'description' => 'Executive point-to-point transfers, hourly chauffeur hire, corporate roadshow transport, and wedding travel across Edinburgh, Glasgow, and Scotland.',
            ],
            'weddings-and-events' => [
                'title' => 'Wedding Cars & Event Chauffeur Transport',
                'description' => 'Private chauffeur cars and multi-passenger shuttles for Scottish weddings and events, coordinated around your ceremony and reception timings.',
            ],
            'corporate-travel' => [
                'title' => 'Corporate Chauffeur Hire & Business Travel',
                'description' => 'Discreet business and executive chauffeur travel across Edinburgh, Glasgow, and Aberdeen for airport runs, meetings, and corporate events.',
            ],
            'point-to-point' => [
                'title' => 'Point-to-Point Intercity Chauffeur Transfers',
                'description' => 'Door-to-door fixed-fare private transfers linking Edinburgh, Glasgow, St Andrews, Gleneagles, Aberdeen, and Inverness without surge multipliers.',
            ],
            'chauffeur-hire' => [
                'title' => 'Hourly As-Directed Chauffeur Hire Scotland',
                'description' => 'Book a dedicated vehicle and driver by the hour or full day across Edinburgh, Glasgow, and Scotland for multi-stop meetings, dining, or bespoke travel.',
            ],
            'partners' => [
                'title' => 'Hotel & Concierge Partner Programme',
                'description' => 'Partner with Scotland Tours for reliable guest transfers, dedicated hotel booking links, custom pricing, and consolidated statements.',
            ],
            'about' => [
                'title' => 'About Scotland Tours & Our Chauffeur Service',
                'description' => 'Learn about Scotland Tours\' licensed executive vehicles, vetted drivers, fixed-price booking, and airport transfer standards across Scotland.',
            ],
            'contact' => [
                'title' => 'Contact Us & Chauffeur Enquiry Desk',
                'description' => 'Contact Scotland Tours by phone, email, WhatsApp, or online enquiry form for airport transfers, private tours, weddings, and corporate bookings.',
            ],
            'legal' => [
                'robots' => 'noindex, follow',
            ],
            default => [],
        };

        if ($seoDefaults !== []) {
            $seo = $page->seo()->firstOrCreate();
            $updates = [];
            foreach (['title', 'description', 'robots'] as $field) {
                if (filled($seoDefaults[$field] ?? null) && blank($seo->getAttributes()[$field] ?? null)) {
                    $updates[$field] = $seoDefaults[$field];
                }
            }
            if ($updates !== []) {
                $seo->update($updates);
            }
        }

        return $page;
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    private function block(string $type, array $data): array
    {
        return ['type' => $type, 'data' => $data];
    }

    /** @param list<array{0: string, 1: string}> $items @return array<string, mixed> */
    private function faq(string $heading, array $items): array
    {
        return $this->block('faq', [
            'heading' => $heading,
            'eyebrow' => 'Frequently Asked Questions',
            'items' => array_map(fn (array $i): array => ['question' => $i[0], 'answer' => $i[1]], $items),
        ]);
    }

    /** @return array<string, mixed> */
    private function cta(string $heading, string $text, string $label, string $url, string $eyebrow = 'Direct Dispatch'): array
    {
        return $this->block('cta', [
            'heading' => $heading,
            'eyebrow' => $eyebrow,
            'text' => $text,
            'button_label' => $label,
            'button_url' => $url,
            'show_phone' => true,
        ]);
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return array<string, mixed>
     */
    private function gallery(string $heading, string $eyebrow, string $subtitle, array $items = []): array
    {
        return $this->block('gallery', ['heading' => $heading, 'eyebrow' => $eyebrow, 'subtitle' => $subtitle, 'items' => $items]);
    }

    /**
     * @param  list<array<string, mixed>>  $hubs
     * @return array<string, mixed>
     */
    private function map(string $heading, string $eyebrow, string $subtitle, array $hubs = []): array
    {
        return $this->block('map', ['heading' => $heading, 'eyebrow' => $eyebrow, 'subtitle' => $subtitle, 'hubs' => $hubs]);
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return array<string, mixed>
     */
    private function testimonials(string $heading, string $eyebrow, string $subtitle, array $items = []): array
    {
        return $this->block('testimonials', ['heading' => $heading, 'eyebrow' => $eyebrow, 'subtitle' => $subtitle, 'items' => $items]);
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return array<string, mixed>
     */
    private function partners(string $heading, string $eyebrow, string $subtitle, array $items = []): array
    {
        return $this->block('partners', ['heading' => $heading, 'eyebrow' => $eyebrow, 'subtitle' => $subtitle, 'items' => $items]);
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return array<string, mixed>
     */
    private function comparison(string $heading, string $eyebrow, string $subtitle, array $rows = []): array
    {
        return $this->block('comparison', ['heading' => $heading, 'eyebrow' => $eyebrow, 'subtitle' => $subtitle, 'rows' => $rows]);
    }

    /**
     * @param  list<array<string, mixed>>  $steps
     * @return array<string, mixed>
     */
    private function timeline(string $heading, string $eyebrow, string $subtitle, array $steps = []): array
    {
        return $this->block('timeline', ['heading' => $heading, 'eyebrow' => $eyebrow, 'subtitle' => $subtitle, 'steps' => $steps]);
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return array<string, mixed>
     */
    private function amenities(string $heading, string $eyebrow, string $subtitle, array $items = []): array
    {
        return $this->block('amenities', ['heading' => $heading, 'eyebrow' => $eyebrow, 'subtitle' => $subtitle, 'items' => $items]);
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return array<string, mixed>
     */
    private function aviation(string $heading, string $eyebrow, string $subtitle, array $items = []): array
    {
        return $this->block('aviation', ['heading' => $heading, 'eyebrow' => $eyebrow, 'subtitle' => $subtitle, 'items' => $items]);
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return array<string, mixed>
     */
    private function credentials(string $heading, string $eyebrow, array $items = []): array
    {
        return $this->block('credentials', ['heading' => $heading, 'eyebrow' => $eyebrow, 'items' => $items]);
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return array<string, mixed>
     */
    private function airportHubs(string $heading, string $eyebrow, string $subtitle, array $items = []): array
    {
        return $this->block('airport_hubs', ['heading' => $heading, 'eyebrow' => $eyebrow, 'subtitle' => $subtitle, 'items' => $items]);
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return array<string, mixed>
     */
    private function citiesHub(string $heading, string $eyebrow, string $subtitle, array $items = []): array
    {
        return $this->block('cities_hub', ['heading' => $heading, 'eyebrow' => $eyebrow, 'subtitle' => $subtitle, 'items' => $items]);
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return array<string, mixed>
     */
    private function journal(string $heading, string $eyebrow, string $subtitle, array $items = []): array
    {
        return $this->block('journal', ['heading' => $heading, 'eyebrow' => $eyebrow, 'subtitle' => $subtitle, 'items' => $items]);
    }

    /**
     * @param  list<array<string, mixed>>  $cards
     * @return array<string, mixed>
     */
    private function contactCards(string $heading, string $eyebrow, string $subtitle, array $cards = []): array
    {
        return $this->block('contact_cards', ['heading' => $heading, 'eyebrow' => $eyebrow, 'subtitle' => $subtitle, 'cards' => $cards]);
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return array<string, mixed>
     */
    private function serviceDisciplines(string $heading, string $eyebrow, string $subtitle, array $items = []): array
    {
        return $this->block('service_disciplines', ['heading' => $heading, 'eyebrow' => $eyebrow, 'subtitle' => $subtitle, 'items' => $items]);
    }

    /** @param array<string, Page> $legal */
    private function menus(Page $airports, Page $tours, Page $services, Page $about, array $legal, Page $edi): void
    {
        if (Menu::query()->exists()) {
            return;
        }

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

        $make('Main menu', 'header', [
            ['Airports', $airports],
            ['Services', $services],
            ['Tours', $tours],
            ['Partners', '/partners'],
            ['Manage booking', 'site.manage'],
        ]);
        $make('Services', 'footer_services', [
            ['Airport & FBO transfers', $airports],
            ['Point-to-point transfers', '/services/point-to-point'],
            ['Hourly chauffeur hire', '/services/chauffeur-hire'],
            ['Private Highland tours', $tours],
            ['Weddings & events', '/services/weddings-and-events'],
            ['Corporate travel', '/services/corporate-travel'],
        ]);
        $make('Company', 'footer_company', [
            ['About us', $about],
            ['Contact & Concierge', '/contact'],
            ['Request a quote', 'site.enquiry'],
        ]);
        $make('Legal', 'footer_legal', array_map(fn (Page $p): array => [$p->title, $p], array_values($legal)));
    }
}
