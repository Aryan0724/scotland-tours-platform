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

        $route = fn(string $slug): ?int => TransferRoute::query()->where('slug', $slug)->value('id');
        $location = fn(string $slug): ?int => Location::query()->where('slug', $slug)->value('id');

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
                        ['title' => 'Mercedes-Benz E-Class Saloon', 'image' => 'images/landing/fleet-eclass.jpg', 'scene' => 'car1', 'tag' => 'Executive Saloon', 'rate' => 'from £45/hr', 'text' => 'Refined business transit across Edinburgh, Glasgow and airport links.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz S-Class LWB', 'image' => 'images/landing/fleet-sclass.jpg', 'scene' => 'car1', 'tag' => 'First Class Saloon', 'rate' => 'from £85/hr', 'text' => 'Flagship executive saloon with reclining Nappa leather seats and acoustic glass.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz V-Class Extra-Long', 'image' => 'images/landing/fleet-vclass.jpg', 'scene' => 'car2', 'tag' => 'Executive MPV', 'rate' => 'from £90/hr', 'text' => 'Conference lounge seating holding 7 passengers and 7 tour golf bags.', 'specs' => ['7 passengers', '7 large cases']],
                        ['title' => 'Range Rover Autobiography LWB', 'image' => 'images/landing/fleet-rangerover.jpg', 'scene' => 'car2', 'tag' => 'Luxury Highland SUV', 'rate' => 'from £110/hr', 'text' => 'All-wheel drive sovereign elevation tailored for Glen Coe and Highland tracks.', 'specs' => ['4 passengers', '4 large cases']],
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
                    ], fn($i) => $i['route_id'] !== null)),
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
                        ['title' => 'Mercedes-Benz E-Class Saloon', 'image' => 'images/landing/fleet-eclass.jpg', 'scene' => 'car1', 'tag' => 'Executive Saloon', 'rate' => 'from £45/hr', 'text' => 'Refined business transit across Edinburgh, Glasgow and airport links.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz S-Class LWB', 'image' => 'images/landing/fleet-sclass.jpg', 'scene' => 'car1', 'tag' => 'First Class Saloon', 'rate' => 'from £85/hr', 'text' => 'Flagship executive saloon with reclining Nappa leather seats and acoustic glass.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz V-Class Extra-Long', 'image' => 'images/landing/fleet-vclass.jpg', 'scene' => 'car2', 'tag' => 'Executive MPV', 'rate' => 'from £90/hr', 'text' => 'Conference lounge seating holding 7 passengers and 7 tour golf bags.', 'specs' => ['7 passengers', '7 large cases']],
                        ['title' => 'Range Rover Autobiography LWB', 'image' => 'images/landing/fleet-rangerover.jpg', 'scene' => 'car2', 'tag' => 'Luxury Highland SUV', 'rate' => 'from £110/hr', 'text' => 'All-wheel drive sovereign elevation tailored for Glen Coe and Highland tracks.', 'specs' => ['4 passengers', '4 large cases']],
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
                        ['title' => 'Mercedes-Benz E-Class Saloon', 'image' => 'images/landing/fleet-eclass.jpg', 'scene' => 'car1', 'tag' => 'Executive Saloon', 'rate' => 'from £45/hr', 'text' => 'Refined business transit across Edinburgh, Glasgow and airport links.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz S-Class LWB', 'image' => 'images/landing/fleet-sclass.jpg', 'scene' => 'car1', 'tag' => 'First Class Saloon', 'rate' => 'from £85/hr', 'text' => 'Flagship executive saloon with reclining Nappa leather seats and acoustic glass.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz V-Class Extra-Long', 'image' => 'images/landing/fleet-vclass.jpg', 'scene' => 'car2', 'tag' => 'Executive MPV', 'rate' => 'from £90/hr', 'text' => 'Conference lounge seating holding 7 passengers and 7 tour golf bags.', 'specs' => ['7 passengers', '7 large cases']],
                        ['title' => 'Range Rover Autobiography LWB', 'image' => 'images/landing/fleet-rangerover.jpg', 'scene' => 'car2', 'tag' => 'Luxury Highland SUV', 'rate' => 'from £110/hr', 'text' => 'All-wheel drive sovereign elevation tailored for Glen Coe and Highland tracks.', 'specs' => ['4 passengers', '4 large cases']],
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
                    'intro' => 'Locked per-car fares including VAT, tolls and airport pick-up charges. Exact vehicle rates are calculated live for your travel time.',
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
                        ['title' => 'Mercedes-Benz E-Class Saloon', 'image' => 'images/landing/fleet-eclass.jpg', 'scene' => 'car1', 'tag' => 'Executive Saloon', 'rate' => 'from £45/hr', 'text' => 'Refined business transit across Edinburgh, Glasgow and airport links.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz S-Class LWB', 'image' => 'images/landing/fleet-sclass.jpg', 'scene' => 'car1', 'tag' => 'First Class Saloon', 'rate' => 'from £85/hr', 'text' => 'Flagship executive saloon with reclining Nappa leather seats and acoustic glass.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz V-Class Extra-Long', 'image' => 'images/landing/fleet-vclass.jpg', 'scene' => 'car2', 'tag' => 'Executive MPV', 'rate' => 'from £90/hr', 'text' => 'Conference lounge seating holding 7 passengers and 7 tour golf bags.', 'specs' => ['7 passengers', '7 large cases']],
                        ['title' => 'Range Rover Autobiography LWB', 'image' => 'images/landing/fleet-rangerover.jpg', 'scene' => 'car2', 'tag' => 'Luxury Highland SUV', 'rate' => 'from £110/hr', 'text' => 'All-wheel drive sovereign elevation tailored for Glen Coe and Highland tracks.', 'specs' => ['4 passengers', '4 large cases']],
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
                        ['title' => 'Mercedes-Benz E-Class Saloon', 'image' => 'images/landing/fleet-eclass.jpg', 'scene' => 'car1', 'tag' => 'Executive Saloon', 'rate' => 'from £45/hr', 'text' => 'Refined business transit across Edinburgh, Glasgow and airport links.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz S-Class LWB', 'image' => 'images/landing/fleet-sclass.jpg', 'scene' => 'car1', 'tag' => 'First Class Saloon', 'rate' => 'from £85/hr', 'text' => 'Flagship executive saloon with reclining Nappa leather seats and acoustic glass.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz V-Class Extra-Long', 'image' => 'images/landing/fleet-vclass.jpg', 'scene' => 'car2', 'tag' => 'Executive MPV', 'rate' => 'from £90/hr', 'text' => 'Conference lounge seating holding 7 passengers and 7 tour golf bags.', 'specs' => ['7 passengers', '7 large cases']],
                        ['title' => 'Range Rover Autobiography LWB', 'image' => 'images/landing/fleet-rangerover.jpg', 'scene' => 'car2', 'tag' => 'Luxury Highland SUV', 'rate' => 'from £110/hr', 'text' => 'All-wheel drive sovereign elevation tailored for Glen Coe and Highland tracks.', 'specs' => ['4 passengers', '4 large cases']],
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

        $this->page(
            'Dundee Airport transfers',
            'dundee-airport',
            PageType::Airport,
            $airports,
            'Direct fixed-fare chauffeur transfers from Dundee Airport (DND) to St Andrews, Carnoustie, Gleneagles and Perthshire.',
            ['location_id' => $location('dundee-airport')],
            [
                $this->block('booking_panel', ['booking_mode' => 'transfer']),
                $this->block('fares_table', [
                    'heading' => 'Fixed fares from Dundee Airport',
                    'intro' => 'Locked per-car fares from DND across the Tay Road Bridge to St Andrews, Carnoustie and Fife golf resorts.',
                ]),
                $this->block('image_text', [
                    'heading' => 'Where Your Chauffeur Meets You at Dundee Airport',
                    'eyebrow' => 'Dundee Arrivals',
                    'badge' => 'DND Terminal Meet',
                    'scene' => 'hero',
                    'image' => 'images/editorial/chauffeur-pickup.png',
                    'image_side' => 'right',
                    'body' => '<p>Dundee Airport sits moments from the Tay Road Bridge and only 25 minutes from St Andrews. Your chauffeur waits inside the terminal arrivals concourse holding a digital nameboard and assists directly with luggage and golf travel cases.</p><p>Whether arriving on scheduled flights or private charter aircraft, we monitor your arrival continuously and include 60 minutes complimentary waiting time.</p>',
                ]),
                $this->block('steps', [
                    'heading' => 'Dundee Airport Arrival Checklist',
                    'eyebrow' => 'Effortless Arrival',
                    'items' => [
                        ['title' => 'Share Flight or Charter Details', 'text' => 'We track scheduled flights and private tail numbers into DND automatically.'],
                        ['title' => '60 Minutes Free Waiting', 'text' => 'Clear arrivals at your own pace with zero late-arrival surcharges.'],
                        ['title' => 'Meet Inside the Concourse', 'text' => 'Your suited driver greets you with a nameboard and helps with golf bags.'],
                        ['title' => '25 Minutes to St Andrews', 'text' => 'Cross the Tay straight to the Old Course, Kingsbarns or Carnoustie.'],
                    ],
                ]),
                $this->block('fleet', [
                    'heading' => 'Available Fleet at Dundee Airport',
                    'eyebrow' => 'Sovereign Fleet',
                    'intro' => 'Golf-ready Mercedes V-Class MPVs and executive saloons staged for Fife and Angus arrivals.',
                    'items' => [
                        ['title' => 'Mercedes-Benz E-Class Saloon', 'image' => 'images/landing/fleet-eclass.jpg', 'scene' => 'car1', 'tag' => 'Executive Saloon', 'rate' => 'from £45/hr', 'text' => 'Discreet executive saloon for couples and solo corporate travellers.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz S-Class LWB', 'image' => 'images/landing/fleet-sclass.jpg', 'scene' => 'car1', 'tag' => 'First Class Saloon', 'rate' => 'from £85/hr', 'text' => 'Flagship executive saloon with reclining Nappa leather seats and acoustic glass.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz V-Class Extra-Long', 'image' => 'images/landing/fleet-vclass.jpg', 'scene' => 'car2', 'tag' => 'Golf Group MPV', 'rate' => 'from £90/hr', 'text' => 'Conference lounge seating holding 7 passengers and 7 tour golf bags.', 'specs' => ['7 passengers', '7 large cases']],
                        ['title' => 'Range Rover Autobiography LWB', 'image' => 'images/landing/fleet-rangerover.jpg', 'scene' => 'car2', 'tag' => 'Luxury Highland SUV', 'rate' => 'from £110/hr', 'text' => 'Commanding SUV tailored for Perthshire estates and coastal links.', 'specs' => ['4 passengers', '4 large cases']],
                    ],
                ]),
                $this->map(
                    'Dundee, St Andrews & Angus Routes',
                    'Transfer Hub',
                    'Connecting DND to St Andrews (25 mins), Carnoustie (25 mins), Gleneagles (45 mins) and Edinburgh (75 mins).'
                ),
                $this->amenities(
                    'Comfort on the East Coast',
                    'Cabin Comforts',
                    'Deeside spring water, fast 5G Wi-Fi and generous luggage room for hard golf cases.'
                ),
                $this->faq('Dundee Airport Transfer Questions', [
                    ['How far is Dundee Airport from St Andrews?', 'Approximately 15 miles across the Tay Road Bridge, taking around 25 minutes door-to-door.'],
                    ['Can your vehicles hold multiple golf travel bags?', 'Yes. Our extra-long Mercedes V-Class comfortably carries up to 7 golfers with full tour bags and suitcases.'],
                    ['Do you handle private charter landings at DND?', 'Yes. Share your tail number and FBO arrival time for direct terminal or ramp coordination.'],
                ]),
                $this->block('enquiry_form', [
                    'heading' => 'Enquire About Dundee Airport Transfers',
                    'intro' => 'Share your flight or charter details and golf bag count for a tailored quotation.',
                    'service' => 'airport',
                ]),
                $this->cta('Arriving at Dundee Airport Soon?', 'Book your fixed-fare transfer to St Andrews, Carnoustie or Gleneagles online in two minutes.', 'Book your DND transfer', '/book?from=Dundee%20Airport'),
            ]
        );

        $this->page(
            'Aberdeen Airport transfers',
            'aberdeen-airport',
            PageType::Airport,
            $airports,
            'Executive fixed-fare transfers from Aberdeen Airport (ABZ) and Dyce Heliports to Aberdeen city, Royal Deeside, and Balmoral.',
            ['location_id' => $location('aberdeen-airport')],
            [
                $this->block('booking_panel', ['booking_mode' => 'transfer']),
                $this->block('fares_table', [
                    'heading' => 'Fixed fares from Aberdeen Airport',
                    'intro' => 'Guaranteed per-car tariffs from Dyce (ABZ) to Aberdeen city centre, Royal Deeside and North East estates.',
                ]),
                $this->block('image_text', [
                    'heading' => 'Where Your Chauffeur Meets You Inside ABZ',
                    'eyebrow' => 'Aberdeen Arrivals',
                    'badge' => 'ABZ Dyce Meet',
                    'scene' => 'hero',
                    'image' => 'images/editorial/edinburgh-fbo.png',
                    'image_side' => 'right',
                    'body' => '<p>Serving both commercial arrivals at Aberdeen International Airport and offshore/corporate heliport terminals at Dyce, your chauffeur waits inside arrivals with a digital nameboard and assists directly to your vehicle.</p><p>Whether heading to energy sector offices in Aberdeen, Royal Deeside castles, or Speyside distilleries, every journey includes 60 minutes free waiting time and live flight monitoring.</p>',
                ]),
                $this->block('steps', [
                    'heading' => 'Aberdeen Airport Arrival Checklist',
                    'eyebrow' => 'Effortless Arrival',
                    'items' => [
                        ['title' => 'Flight & Heliport Tracking', 'text' => 'Live monitoring for commercial flights and offshore Dyce heliport schedules.'],
                        ['title' => '60 Minutes Free Waiting', 'text' => 'Complimentary waiting time included if baggage or crew check-out takes longer.'],
                        ['title' => 'Terminal Concourse Meet', 'text' => 'Your suited chauffeur meets you inside arrivals holding your nameboard.'],
                        ['title' => 'Direct City & Deeside Links', 'text' => 'Smooth transfers to Aberdeen city, Stonehaven, Braemar and Speyside.'],
                    ],
                ]),
                $this->block('fleet', [
                    'heading' => 'Executive Fleet at Aberdeen Airport',
                    'eyebrow' => 'Sovereign Fleet',
                    'intro' => 'Discreet saloons, all-weather SUVs and crew MPVs serving ABZ and North East Scotland.',
                    'items' => [
                        ['title' => 'Mercedes-Benz E-Class Saloon', 'image' => 'images/landing/fleet-eclass.jpg', 'scene' => 'car1', 'tag' => 'Executive Saloon', 'rate' => 'from £45/hr', 'text' => 'Ideal for corporate arrivals into Aberdeen city and energy campuses.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz S-Class LWB', 'image' => 'images/landing/fleet-sclass.jpg', 'scene' => 'car1', 'tag' => 'First Class Saloon', 'rate' => 'from £85/hr', 'text' => 'Flagship executive saloon with reclining Nappa leather seats and acoustic glass.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz V-Class Extra-Long', 'image' => 'images/landing/fleet-vclass.jpg', 'scene' => 'car2', 'tag' => 'Executive MPV', 'rate' => 'from £90/hr', 'text' => 'Spacious cabin for teams, crew rotations and sporting luggage.', 'specs' => ['7 passengers', '7 large cases']],
                        ['title' => 'Range Rover Autobiography LWB', 'image' => 'images/landing/fleet-rangerover.jpg', 'scene' => 'car2', 'tag' => 'Highland Estate SUV', 'rate' => 'from £110/hr', 'text' => 'All-weather 4x4 tailored for Royal Deeside, Braemar and Speyside.', 'specs' => ['4 passengers', '4 large cases']],
                    ],
                ]),
                $this->map(
                    'Aberdeen, Royal Deeside & North East Routes',
                    'Transfer Hub',
                    'Connecting ABZ to Aberdeen City Centre (20 mins), Banchory (35 mins), Braemar (75 mins) and Speyside (75 mins).'
                ),
                $this->amenities(
                    'Executive Onboard Standards',
                    'Cabin Comforts',
                    'High-speed 5G Wi-Fi, USB-C laptop power and Deeside Scottish spring water.'
                ),
                $this->faq('Aberdeen Airport Transfer Questions', [
                    ['How long is the drive from ABZ to Aberdeen city centre?', 'Typically 20 minutes via the A96, depending on peak commuter traffic.'],
                    ['Do you pick up from Dyce private FBO and heliport terminals?', 'Yes. We coordinate directly with Dyce private aviation and heliport operators.'],
                    ['Can we book directly from Aberdeen Airport to Royal Deeside or Speyside?', 'Yes. Fixed-fare transfers and full-day chauffeur hire are available across Aberdeenshire and Moray.'],
                ]),
                $this->block('enquiry_form', [
                    'heading' => 'Enquire About Aberdeen Airport Transfers',
                    'intro' => 'Request a corporate account transfer, heliport pickup or Royal Deeside itinerary.',
                    'service' => 'airport',
                ]),
                $this->cta('Landing at Aberdeen Airport Soon?', 'Book your fixed-fare chauffeur transfer online with live flight tracking included.', 'Book your ABZ transfer', '/book?from=Aberdeen%20Airport'),
            ]
        );

        $this->page(
            'Inverness Airport transfers',
            'inverness-airport',
            PageType::Airport,
            $airports,
            'Fixed-fare Highland transfers from Inverness Airport (INV) to Inverness, Loch Ness, Skye, Dornoch and Speyside.',
            ['location_id' => $location('inverness-airport')],
            [
                $this->block('booking_panel', ['booking_mode' => 'transfer']),
                $this->block('fares_table', [
                    'heading' => 'Fixed fares from Inverness Airport',
                    'intro' => 'Locked per-car fares from Dalcross (INV) to Inverness city, Loch Ness, Royal Dornoch and Highland estates.',
                ]),
                $this->block('image_text', [
                    'heading' => 'Where Your Chauffeur Meets You Inside INV',
                    'eyebrow' => 'Highland Arrivals',
                    'badge' => 'INV Dalcross Meet',
                    'scene' => 'hero',
                    'image' => 'images/editorial/glencoe-tour.png',
                    'image_side' => 'right',
                    'body' => '<p>Touch down in the Highland capital and step straight into an awaiting luxury 4x4 or executive MPV. Your chauffeur waits inside the Inverness Airport arrivals hall holding a personalised nameboard.</p><p>From Royal Dornoch golf trips and Speyside whisky tours to Isle of Skye lodge transfers, every journey includes flight tracking and 60 minutes free arrivals wait.</p>',
                ]),
                $this->block('steps', [
                    'heading' => 'Inverness Airport Arrival Checklist',
                    'eyebrow' => 'Effortless Arrival',
                    'items' => [
                        ['title' => 'Live Flight Radar Monitoring', 'text' => 'We track every flight into INV so early or delayed landings are covered automatically.'],
                        ['title' => '60 Minutes Free Waiting', 'text' => 'Relax through baggage reclaim with complimentary terminal waiting.'],
                        ['title' => 'Meet Inside Arrivals Hall', 'text' => 'Your local Highland chauffeur welcomes you with a nameboard and luggage assistance.'],
                        ['title' => 'Straight to the Highlands', 'text' => 'Scenic transfers to Inverness, Loch Ness, Dornoch, Speyside and Skye.'],
                    ],
                ]),
                $this->block('fleet', [
                    'heading' => 'Highland Fleet at Inverness Airport',
                    'eyebrow' => 'Sovereign Fleet',
                    'intro' => 'All-terrain Range Rovers and long-wheelbase Mercedes MPVs built for Highland distances.',
                    'items' => [
                        ['title' => 'Mercedes-Benz E-Class Saloon', 'image' => 'images/landing/fleet-eclass.jpg', 'scene' => 'car1', 'tag' => 'Executive Saloon', 'rate' => 'from £45/hr', 'text' => 'Comfortable executive saloon for Inverness city and business transfers.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz S-Class LWB', 'image' => 'images/landing/fleet-sclass.jpg', 'scene' => 'car1', 'tag' => 'First Class Saloon', 'rate' => 'from £85/hr', 'text' => 'Flagship executive saloon with reclining Nappa leather seats and acoustic glass.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz V-Class Extra-Long', 'image' => 'images/landing/fleet-vclass.jpg', 'scene' => 'car2', 'tag' => 'Highland Group MPV', 'rate' => 'from £90/hr', 'text' => 'Ideal for Royal Dornoch & Nairn golf groups with full tour bag capacity.', 'specs' => ['7 passengers', '7 large cases']],
                        ['title' => 'Range Rover Autobiography LWB', 'image' => 'images/landing/fleet-rangerover.jpg', 'scene' => 'car2', 'tag' => 'Highland Estate SUV', 'rate' => 'from £110/hr', 'text' => 'Commanding all-wheel-drive luxury for Skye, Torridon and remote sporting lodges.', 'specs' => ['4 passengers', '4 large cases']],
                    ],
                ]),
                $this->map(
                    'Inverness, Loch Ness & Highland Routes',
                    'Transfer Hub',
                    'Connecting INV to Inverness City (15 mins), Nairn (15 mins), Loch Ness (30 mins), Dornoch (60 mins) and Skye (2.5 hrs).'
                ),
                $this->amenities(
                    'Prepared for Highland Miles',
                    'Cabin Comforts',
                    'Warm wool travel throws, dual-SIM 5G Wi-Fi and chilled Deeside spring water.'
                ),
                $this->faq('Inverness Airport Transfer Questions', [
                    ['How long does it take from INV to Inverness city centre?', 'About 15 to 20 minutes along the A96 directly to your hotel or railway station.'],
                    ['Do you transfer to Royal Dornoch, Castle Stuart and Nairn golf courses?', 'Yes. Cabot Highlands (Castle Stuart) is just 10 minutes away, Nairn 15 minutes, and Royal Dornoch around 60 minutes north.'],
                    ['Can we start a multi-day Isle of Skye or NC500 tour straight from Inverness Airport?', 'Yes. Your chauffeur can meet your flight and begin a tailored Highland itinerary immediately.'],
                ]),
                $this->block('enquiry_form', [
                    'heading' => 'Enquire About Inverness Airport Transfers',
                    'intro' => 'Tell us your landing time, golf or estate destination, and passenger count.',
                    'service' => 'airport',
                ]),
                $this->cta('Flying into Inverness Airport Soon?', 'Reserve your fixed-fare Highland chauffeur online with 60 minutes free arrivals waiting.', 'Book your INV transfer', '/book?from=Inverness%20Airport'),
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
                        ['title' => 'Mercedes-Benz V-Class Extra-Long', 'image' => 'images/landing/fleet-vclass.jpg', 'scene' => 'car2', 'tag' => 'Executive MPV', 'rate' => 'from £90/hr', 'text' => 'Conference lounge seating holding 7 passengers and 7 tour golf bags.', 'specs' => ['7 passengers', '7 large cases']],
                        ['title' => 'Mercedes-Benz S-Class LWB', 'image' => 'images/landing/fleet-sclass.jpg', 'scene' => 'car1', 'tag' => 'First Class Saloon', 'rate' => 'from £85/hr', 'text' => 'Flagship executive saloon with reclining Nappa leather seats and acoustic glass.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Range Rover Autobiography LWB', 'image' => 'images/landing/fleet-rangerover.jpg', 'scene' => 'car2', 'tag' => 'Luxury Highland SUV', 'rate' => 'from £110/hr', 'text' => 'All-wheel drive sovereign elevation tailored for Glen Coe and Highland tracks.', 'specs' => ['4 passengers', '4 large cases']],
                        ['title' => 'Mercedes-Benz E-Class Saloon', 'image' => 'images/landing/fleet-eclass.jpg', 'scene' => 'car1', 'tag' => 'Executive Saloon', 'rate' => 'from £45/hr', 'text' => 'Refined business transit across Edinburgh, Glasgow and airport links.', 'specs' => ['3 passengers', '2 large cases']],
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
                $this->cta('Heading to St Andrews for Golf?', 'Reserve your fixed-fare chauffeur transfer now with guaranteed vehicle space for all your clubs.', 'Book this route now', '/book?route=' . $route('edinburgh-airport-to-st-andrews')),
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
                        ['title' => 'Mercedes-Benz E-Class Saloon', 'image' => 'images/landing/fleet-eclass.jpg', 'scene' => 'car1', 'tag' => 'Executive Saloon', 'rate' => 'from £45/hr', 'text' => 'Refined executive transit for up to 3 passengers and 2 large suitcases.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz S-Class LWB', 'image' => 'images/landing/fleet-sclass.jpg', 'scene' => 'car1', 'tag' => 'First Class Saloon', 'rate' => 'from £85/hr', 'text' => 'Flagship saloon with reclining Nappa leather seating, privacy blinds, and acoustic glass.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz V-Class Extra-Long', 'image' => 'images/landing/fleet-vclass.jpg', 'scene' => 'car2', 'tag' => 'Executive MPV', 'rate' => 'from £90/hr', 'text' => 'Conference lounge seating holding up to 7 passengers and 7 golf bags.', 'specs' => ['7 passengers', '7 large cases']],
                        ['title' => 'Range Rover Autobiography LWB', 'image' => 'images/landing/fleet-rangerover.jpg', 'scene' => 'car2', 'tag' => 'Luxury Highland SUV', 'rate' => 'from £110/hr', 'text' => 'All-wheel drive luxury tailored for Perthshire country estates and sporting retreats.', 'specs' => ['4 passengers', '4 large cases']],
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
                $this->cta('Travelling to Gleneagles Soon?', 'Book your fixed-fare chauffeur transfer now with guaranteed vehicle space and flight tracking.', 'Book this route now', '/book?route=' . $route('edinburgh-airport-to-gleneagles')),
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
                'summary' => 'Journey north through Glen Coe and the Great Glen to Urquhart Castle and Loch Ness, with unhurried viewpoint and lunch stops shaped around the weather and light. Admissions booked separately.',
                'image' => 'images/landing/tour-loch-ness.jpg',
                'badge' => 'Highland Classic',
            ],
            [
                'title' => 'Speyside whisky trail',
                'slug' => 'speyside-whisky-trail',
                'scene' => 'glen',
                'duration' => 'Full day, bespoke',
                'area' => 'Speyside distilleries',
                'price' => 'from £450',
                'summary' => 'Visit single malt distilleries along the River Spey—from Dufftown and Craigellachie to family-run cooperages—while your dedicated chauffeur handles every mile. Tastings booked separately.',
                'image' => 'images/landing/tour-speyside.jpg',
                'badge' => 'Whisky Specialist',
            ],
            [
                'title' => 'Golf in St Andrews and the East Neuk',
                'slug' => 'golf-st-andrews',
                'scene' => 'coast',
                'duration' => 'Single or multi-day',
                'area' => 'St Andrews, Kingsbarns, Carnoustie',
                'price' => 'from £380',
                'summary' => 'Punctual links transfers for fourballs visiting the Old Course, Kingsbarns and Carnoustie, with our Mercedes-Benz V-Class holding up to 7 golfers and 7 full-size travel bags. Green fees booked separately.',
                'image' => 'images/landing/tour-golf-st-andrews.jpg',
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
                        'price_label' => $spec['price'] . ' (Vehicle & chauffeur)',
                        'highlights' => ['Dedicated executive vehicle & chauffeur', 'Flexible itinerary & pacing', 'Door-to-door hotel collection', 'Admissions & tastings booked separately'],
                    ]),
                    $this->block('image_text', [
                        'heading' => 'A Private Day Planned Around Your Party',
                        'eyebrow' => 'Bespoke Itinerary',
                        'badge' => $spec['badge'],
                        'image' => $spec['image'],
                        'scene' => $spec['scene'],
                        'image_side' => 'right',
                        'body' => '<p>' . $spec['summary'] . '</p><p>Skip rigid tour buses and enjoy total freedom. Your dedicated Scottish driver will suggest picturesque stops, hidden heritage sites, and authentic local dining while navigating scenic mountain passes.</p>',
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
                            ['title' => 'Mercedes-Benz E-Class Saloon', 'image' => 'images/landing/fleet-eclass.jpg', 'scene' => 'car1', 'tag' => 'Executive Saloon', 'rate' => 'from £45/hr', 'text' => 'Direct golf transfer for duos with standard luggage and club sets.', 'specs' => ['3 passengers', '2 large cases']],
                            ['title' => 'Mercedes-Benz S-Class LWB', 'image' => 'images/landing/fleet-sclass.jpg', 'scene' => 'car1', 'tag' => 'First Class Saloon', 'rate' => 'from £85/hr', 'text' => 'Flagship executive saloon with reclining Nappa leather seats and acoustic glass.', 'specs' => ['3 passengers', '2 large cases']],
                            ['title' => 'Mercedes-Benz V-Class Extra-Long', 'image' => 'images/landing/fleet-vclass.jpg', 'scene' => 'car2', 'tag' => 'Executive MPV', 'rate' => 'from £90/hr', 'text' => 'Conference lounge seating holding 7 passengers and 7 tour golf bags.', 'specs' => ['7 passengers', '7 large cases']],
                            ['title' => 'Range Rover Autobiography LWB', 'image' => 'images/landing/fleet-rangerover.jpg', 'scene' => 'car2', 'tag' => 'Luxury Highland SUV', 'rate' => 'from £110/hr', 'text' => 'All-wheel drive sovereign elevation tailored for Glen Coe and Highland tracks.', 'specs' => ['4 passengers', '4 large cases']],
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
                        ['title' => 'Mercedes-Benz E-Class Saloon', 'image' => 'images/landing/fleet-eclass.jpg', 'scene' => 'car1', 'tag' => 'Groom & Parents', 'rate' => 'from £45/hr', 'text' => 'Understated executive saloon for parents of the bride and close party members.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz S-Class LWB', 'image' => 'images/landing/fleet-sclass.jpg', 'scene' => 'car1', 'tag' => 'Bridal Car', 'rate' => 'from £85/hr', 'text' => 'Flagship executive saloon with reclining Nappa leather seats and acoustic glass.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz V-Class Extra-Long', 'image' => 'images/landing/fleet-vclass.jpg', 'scene' => 'car2', 'tag' => 'Guest Shuttles', 'rate' => 'from £90/hr', 'text' => 'Conference lounge seating holding 7 passengers and 7 tour golf bags.', 'specs' => ['7 passengers', '7 large cases']],
                        ['title' => 'Range Rover Autobiography LWB', 'image' => 'images/landing/fleet-rangerover.jpg', 'scene' => 'car2', 'tag' => 'Castle Estate SUV', 'rate' => 'from £110/hr', 'text' => 'Highland baronial estate vehicle designed for grand gravel driveways and castle grounds.', 'specs' => ['4 passengers', '4 large cases']],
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
                    'badge' => 'Corporate Service',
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
                        ['title' => 'Mercedes-Benz E-Class Saloon', 'image' => 'images/landing/fleet-eclass.jpg', 'scene' => 'car1', 'tag' => 'Executive Saloon', 'rate' => 'from £45/hr', 'text' => 'Refined business transit across Edinburgh, Glasgow and airport links.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz S-Class LWB', 'image' => 'images/landing/fleet-sclass.jpg', 'scene' => 'car1', 'tag' => 'First Class Saloon', 'rate' => 'from £85/hr', 'text' => 'Flagship executive saloon with reclining Nappa leather seats and acoustic glass.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz V-Class Extra-Long', 'image' => 'images/landing/fleet-vclass.jpg', 'scene' => 'car2', 'tag' => 'Executive MPV', 'rate' => 'from £90/hr', 'text' => 'Conference lounge seating holding 7 passengers and 7 tour golf bags.', 'specs' => ['7 passengers', '7 large cases']],
                        ['title' => 'Range Rover Autobiography LWB', 'image' => 'images/landing/fleet-rangerover.jpg', 'scene' => 'car2', 'tag' => 'VIP Board SUV', 'rate' => 'from £110/hr', 'text' => 'Highland board retreat transportation with all-wheel drive stability and commanding presence.', 'specs' => ['4 passengers', '4 large cases']],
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
                        ['title' => 'Mercedes-Benz E-Class Saloon', 'image' => 'images/landing/fleet-eclass.jpg', 'scene' => 'car1', 'tag' => 'Executive Saloon', 'rate' => 'from £45/hr', 'text' => 'Refined business transit across Edinburgh, Glasgow and airport links.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz S-Class LWB', 'image' => 'images/landing/fleet-sclass.jpg', 'scene' => 'car1', 'tag' => 'First Class Saloon', 'rate' => 'from £85/hr', 'text' => 'Flagship executive saloon with reclining Nappa leather seats and acoustic glass.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz V-Class Extra-Long', 'image' => 'images/landing/fleet-vclass.jpg', 'scene' => 'car2', 'tag' => 'Executive MPV', 'rate' => 'from £90/hr', 'text' => 'Conference lounge seating holding 7 passengers and 7 tour golf bags.', 'specs' => ['7 passengers', '7 large cases']],
                        ['title' => 'Range Rover Autobiography LWB', 'image' => 'images/landing/fleet-rangerover.jpg', 'scene' => 'car2', 'tag' => 'Luxury Highland SUV', 'rate' => 'from £110/hr', 'text' => 'All-wheel drive sovereign elevation tailored for Glen Coe and Highland tracks.', 'specs' => ['4 passengers', '4 large cases']],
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
                        ['title' => 'Mercedes-Benz E-Class Saloon', 'image' => 'images/landing/fleet-eclass.jpg', 'scene' => 'car1', 'tag' => 'Executive Saloon', 'rate' => 'from £45/hr', 'text' => 'Refined business transit across Edinburgh, Glasgow and airport links.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz S-Class LWB', 'image' => 'images/landing/fleet-sclass.jpg', 'scene' => 'car1', 'tag' => 'First Class Saloon', 'rate' => 'from £85/hr', 'text' => 'Flagship executive saloon with reclining Nappa leather seats and acoustic glass.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz V-Class Extra-Long', 'image' => 'images/landing/fleet-vclass.jpg', 'scene' => 'car2', 'tag' => 'Executive MPV', 'rate' => 'from £90/hr', 'text' => 'Conference lounge seating holding 7 passengers and 7 tour golf bags.', 'specs' => ['7 passengers', '7 large cases']],
                        ['title' => 'Range Rover Autobiography LWB', 'image' => 'images/landing/fleet-rangerover.jpg', 'scene' => 'car2', 'tag' => 'Luxury Highland SUV', 'rate' => 'from £110/hr', 'text' => 'All-wheel drive sovereign elevation tailored for Glen Coe and Highland tracks.', 'specs' => ['4 passengers', '4 large cases']],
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
                    'image' => 'images/landing/journal-gleneagles.jpg',
                    'scene' => 'estate',
                    'image_side' => 'right',
                    'body' => '<p>When a guest steps off a flight at Edinburgh or Glasgow, their five-star hotel experience begins at baggage reclaim. Our chauffeurs greet them with formal dignity, handle their luggage, and provide a quiet, restorative journey straight to your porte-cochère.</p><p>We provide your front desk with a dedicated reservation portal, ensuring instant fixed pricing and zero administrative burden.</p>',
                ]),
                $this->block('fleet', [
                    'heading' => 'Vehicles Allocated for Hotel Guests',
                    'eyebrow' => 'Sovereign Fleet',
                    'intro' => 'Maintained in immaculate showroom condition with bottled spring water and guest Wi-Fi.',
                    'items' => [
                        ['title' => 'Mercedes-Benz E-Class Saloon', 'image' => 'images/landing/fleet-eclass.jpg', 'scene' => 'car1', 'tag' => 'Executive Saloon', 'rate' => 'from £45/hr', 'text' => 'Understated executive saloon for private hotel transfers and dinner departures.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz S-Class LWB', 'image' => 'images/landing/fleet-sclass.jpg', 'scene' => 'car1', 'tag' => 'First Class Saloon', 'rate' => 'from £85/hr', 'text' => 'Flagship executive saloon with reclining Nappa leather seats and acoustic glass.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz V-Class Extra-Long', 'image' => 'images/landing/fleet-vclass.jpg', 'scene' => 'car2', 'tag' => 'Executive MPV', 'rate' => 'from £90/hr', 'text' => 'Conference lounge seating holding 7 passengers and 7 tour golf bags.', 'specs' => ['7 passengers', '7 large cases']],
                        ['title' => 'Range Rover Autobiography LWB', 'image' => 'images/landing/fleet-rangerover.jpg', 'scene' => 'car2', 'tag' => 'Highland Estate SUV', 'rate' => 'from £110/hr', 'text' => 'Chauffeured estate vehicle suited for Perthshire, Fife, and Highland sporting estates.', 'specs' => ['4 passengers', '4 large cases']],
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
                    'image' => 'images/landing/editorial-charlotte-sq.jpg',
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
                    'intro' => 'Every vehicle is regularly serviced, council-inspected, and hand-valeted before dispatch.',
                    'items' => [
                        ['title' => 'Mercedes-Benz E-Class Saloon', 'image' => 'images/landing/fleet-eclass.jpg', 'scene' => 'car1', 'tag' => 'Executive Saloon', 'rate' => 'from £45/hr', 'text' => 'Refined business transit across Edinburgh, Glasgow and airport links.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz S-Class LWB', 'image' => 'images/landing/fleet-sclass.jpg', 'scene' => 'car1', 'tag' => 'First Class Saloon', 'rate' => 'from £85/hr', 'text' => 'Flagship executive saloon with reclining Nappa leather seats and acoustic glass.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz V-Class Extra-Long', 'image' => 'images/landing/fleet-vclass.jpg', 'scene' => 'car2', 'tag' => 'Executive MPV', 'rate' => 'from £90/hr', 'text' => 'Conference lounge seating holding 7 passengers and 7 tour golf bags.', 'specs' => ['7 passengers', '7 large cases']],
                        ['title' => 'Range Rover Autobiography LWB', 'image' => 'images/landing/fleet-rangerover.jpg', 'scene' => 'car2', 'tag' => 'Luxury Highland SUV', 'rate' => 'from £110/hr', 'text' => 'All-wheel drive sovereign elevation tailored for Glen Coe and Highland tracks.', 'specs' => ['4 passengers', '4 large cases']],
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
                    'Dispatch & Customer Support Standards',
                    'Service Reliability',
                    [
                        ['icon' => 'phone', 'label' => 'Direct Edinburgh Controllers', 'desc' => 'Calls and booking changes are handled by our operations team, never automated menus.'],
                        ['icon' => 'clock', 'label' => 'Live Flight Monitoring', 'desc' => 'Confirmed airline and FBO arrivals are tracked continuously so pick-up times adjust with your flight.'],
                        ['icon' => 'shield', 'label' => 'Licensed Booking Office', 'desc' => 'Operating under City of Edinburgh private hire booking office and operator licensing rules.'],
                        ['icon' => 'fare', 'label' => 'Instant VAT Receipts', 'desc' => 'Card bookings receive automatic confirmation PDFs and itemised VAT receipts by email.'],
                    ]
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
                $this->block('rich_text', [
                    'body' => '<p>These terms and conditions govern your booking and use of private chauffeur, airport transfer, and Highland tour services provided by <strong>Scotland Tours</strong> ("we", "us", "our"). We operate as a licensed Scottish private hire operator under City Council regulations with commercial hire-and-reward passenger cover.</p>

<h3>1. Contract Formation &amp; Bookings</h3>
<p>A binding contract between you and Scotland Tours is formed when we issue a booking reference and written confirmation upon completed reservation or accepted quotation. All bookings are subject to vehicle and chauffeur availability.</p>

<h3>2. Fixed-Fare Pricing &amp; Surcharges</h3>
<p>Every online and quoted transfer is priced as a fixed fare per vehicle before you confirm your booking. Quoted fares cover VAT (where applicable), standard route navigation, motorway tolls, Queensferry Crossing tolls, and scheduled airport pick-up barrier fees.</p>
<p>Any time-of-day, seasonal, or event surcharges active for your travel window—along with any requested child seats or additional en-route stops—are calculated transparently and itemised in your quote before payment.</p>

<h3>3. Complimentary Waiting Time &amp; Flight Tracking</h3>
<p>Commercial airport collections include <strong>60 minutes of complimentary waiting time</strong> from your flight\'s confirmed landing time. We monitor flight arrivals and adjust pick-up staging automatically if your flight lands early or is delayed.</p>
<p>For non-airport collections (hotels, railway stations, offices, or private addresses), complimentary waiting time is included as stated on your booking (15 minutes for standard city pick-ups, 20 minutes at major rail stations, and 45 minutes at cruise piers). Additional waiting time beyond the complimentary allowance is charged at our published waiting-time rate.</p>

<h3>4. Booking Amendments &amp; Price Adjustments</h3>
<p>You may request time, passenger, luggage, flight number, or note updates through <strong>Manage booking</strong>. Dispatch reviews every request and confirms acceptance by email. Where an approved change increases the fare (such as upgrading to a larger vehicle), we send a secure Stripe payment link for the extra balance only; where an approved change reduces the fare below what you have already paid, we refund the difference to your original card.</p>

<h3>5. Cancellation &amp; Refund Policy</h3>
<ul>
    <li><strong>24 hours or more before scheduled pick-up:</strong> Cancelled online for a <strong>100% full refund</strong> to your original payment method.</li>
    <li><strong>Less than 24 hours before scheduled pick-up:</strong> Non-refundable once vehicle allocation and chauffeur staging are underway.</li>
</ul>

<h3>6. Vehicle Classes &amp; Luggage Capacity</h3>
<p>Please select a vehicle category that comfortably fits your party size and luggage:</p>
<ul>
    <li><strong>Standard &amp; Executive Saloons:</strong> Up to 3 passengers and 2 large suitcases.</li>
    <li><strong>Executive MPVs:</strong> Up to 7 passengers and 7 large suitcases (or golf travel bags).</li>
    <li><strong>Minibus:</strong> Up to 16 passengers and 16 suitcases.</li>
</ul>
<p>For road safety under UK transport rules, luggage must be safely stowed in the boot and not obstruct driver visibility or passenger seating.</p>

<h3>7. Passenger Conduct &amp; Governing Law</h3>
<p>Smoking, vaping, and open alcohol are prohibited inside all licensed vehicles under Scottish private hire law. Passengers are responsible for any damage or specialist valeting required due to passenger soiling. While we build generous routing buffers, we cannot accept liability for flights or appointments missed due to severe weather, road closures, or external traffic incidents outside our control. These terms are governed by the laws of Scotland.</p>'
                ]),
                $this->credentials('Contract & Licensing Standards', 'Regulatory Compliance', [
                    ['icon' => 'shield', 'label' => 'Council Private Hire Licensed', 'desc' => 'Vehicles and drivers operate under Scottish local authority private hire licensing conditions.'],
                    ['icon' => 'fare', 'label' => 'Locked Upfront Fares', 'desc' => 'All tolls, VAT and terminal entry charges are itemised cleanly prior to payment.'],
                    ['icon' => 'cal', 'label' => '24-Hour Free Cancellation', 'desc' => 'Cancel at least 24 hours before scheduled pick-up for a full automatic refund.'],
                    ['icon' => 'check', 'label' => 'Scots Law Jurisdiction', 'desc' => 'Written booking confirmations, itemised VAT receipts and transparent amendment terms.'],
                ]),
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
                $this->block('rich_text', [
                    'body' => '<p><strong>Scotland Tours</strong> ("we", "us", "our") is committed to protecting the privacy and security of every passenger, account holder, and corporate partner. This notice explains how we collect, use, and safeguard personal data in compliance with the <strong>UK General Data Protection Regulation (UK GDPR)</strong> and the <strong>Data Protection Act 2018</strong>.</p>

<h3>1. Data Controller &amp; Contact</h3>
<p>The data controller responsible for your personal information is Scotland Tours. For privacy questions, subject access requests, or erasure requests, please reach our compliance desk using the official email and Edinburgh office details listed at the foot of this page.</p>

<h3>2. Personal Data We Collect</h3>
<ul>
    <li><strong>Contact Details:</strong> Full name, email address, and mobile telephone number.</li>
    <li><strong>Journey Records:</strong> Pick-up and drop-off addresses, postcodes, flight numbers, pick-up timestamps, passenger and luggage counts, and driver instructions.</li>
    <li><strong>Payment Metadata:</strong> Cardholder confirmation references and transaction statuses processed via Stripe (PCI-DSS Level 1). We never see or store full card numbers or CVV security codes.</li>
    <li><strong>Technical Logs:</strong> IP address, browser session identifiers, and optional analytics consent choices.</li>
</ul>

<h3>3. Lawful Bases for Processing</h3>
<ul>
    <li><strong>Contract Performance:</strong> To calculate quotes, confirm reservations, dispatch licensed chauffeurs, and track landing flights.</li>
    <li><strong>Legitimate Interests:</strong> To deliver live trip updates, driver arrival alerts, and dispatch customer support.</li>
    <li><strong>Legal Obligation:</strong> To keep statutory journey logs and financial records required by Scottish council licensing and HMRC tax rules.</li>
</ul>

<h3>4. Who We Share Data With</h3>
<p><strong>We never sell or rent personal data.</strong> Details are shared strictly where required to complete your journey: with your assigned licensed chauffeur (name, phone, and itinerary only), Stripe for encrypted payment and refund processing, and configured email/SMS notification providers.</p>

<h3>5. Retention &amp; Your Statutory Rights</h3>
<p>Statutory booking and invoice records are retained for up to six years to satisfy HMRC and private hire licensing rules, after which personal data is deleted or anonymised. Under UK GDPR you have the right to request a copy of your data, ask us to correct inaccuracies, or request erasure where statutory retention no longer applies.</p>'
                ]),
                $this->credentials('Data Protection & GDPR', 'Information Commissioner Standards', [
                    ['icon' => 'shield', 'label' => 'UK GDPR & DPA 2018', 'desc' => 'All passenger records are handled under UK data protection law with strict purpose limitation.'],
                    ['icon' => 'lock', 'label' => 'Stripe PCI-DSS Level 1', 'desc' => 'Card details go directly to Stripe over TLS; full PAN and CVV numbers never touch our servers.'],
                    ['icon' => 'card', 'label' => 'Zero Data Resale', 'desc' => 'Client contact details and itineraries are never sold, rented, or shared with marketing brokers.'],
                    ['icon' => 'check', 'label' => 'Access & Erasure Rights', 'desc' => 'Request a copy, correction, or deletion of your customer record directly through our compliance desk.'],
                ]),
                $this->contactCards('Data Protection Desk', 'Edinburgh Office', 'Contact our compliance desk for UK GDPR access or erasure requests.'),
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
                $this->block('rich_text', [
                    'body' => '<p>This policy explains how <strong>Scotland Tours</strong> uses browser cookies and browser storage to keep sign-in sessions secure and preserve your booking details across steps.</p>

<h3>1. Strictly Necessary Cookies &amp; Session Storage</h3>
<p>These essential items are required for security, multi-step booking, and guest booking management, and cannot be disabled:</p>
<ul>
    <li><strong>Session &amp; XSRF-TOKEN cookies:</strong> Maintain your authenticated session and protect every form submission against Cross-Site Request Forgery.</li>
    <li><strong>st:draft (Session Storage):</strong> Keeps your chosen pick-up, destination, date, and passenger count while you move between quote and checkout.</li>
    <li><strong>st:catalogue (Session Storage):</strong> Caches public vehicle classes and terminal lists briefly (5 minutes) so address and airport selectors respond rapidly.</li>
    <li><strong>st:manage:* (Session Storage):</strong> Stores temporary manage-booking tokens after reference lookup so you can view or amend your reservation.</li>
    <li><strong>st:tracking (Session Storage):</strong> Captures referral UTM parameters during your visit if you submit a booking or enquiry.</li>
    <li><strong>st:consent (Local Storage):</strong> Remembers your analytics consent choice so the cookie notice is not shown on every page load.</li>
</ul>

<h3>2. Optional Analytics</h3>
<p>Only when you choose <strong>Accept</strong> on our cookie banner do we load optional analytics scripts to understand general route demand and site performance. No card details or personal itineraries are shared with analytics tools.</p>

<h3>3. Managing Your Preferences</h3>
<p>You can update or withdraw optional consent at any time using the <strong>Cookie settings</strong> control in the website footer, or clear site cookies through your browser settings.</p>'
                ]),
                $this->credentials('Privacy Transparency', 'Consent Framework', [
                    ['icon' => 'lock', 'label' => 'Essential Security First', 'desc' => 'Core session and CSRF cookies protect every sign-in, quote lookup, and checkout request.'],
                    ['icon' => 'sliders', 'label' => 'Opt-In Analytics Only', 'desc' => 'Optional analytics scripts stay inactive unless you explicitly accept them in the banner.'],
                    ['icon' => 'shield', 'label' => 'No Third-Party Ad Brokers', 'desc' => 'Browser storage is never used to sell passenger profiles or cross-site ad audiences.'],
                    ['icon' => 'check', 'label' => 'Instant Footer Controls', 'desc' => 'Change or withdraw your analytics consent at any moment from the website footer.'],
                ]),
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
            'Fixed-fare airport transfers, executive chauffeur hire and private Highland tours across Edinburgh, Glasgow, St Andrews and Scotland.',
            ['hero_image' => 'images/landing/hero-glencoe.jpg'],
            [
                // 1. Hero with Live Booking Console
                $this->block('hero', [
                    'heading' => 'Private chauffeurs and bespoke tours across Scotland',
                    'text' => 'Door-to-door airport transfers, executive travel and private Highland journeys across Edinburgh, Glasgow, St Andrews, Gleneagles and the North. Fixed fares, vetted local drivers and live flight tracking.',
                    'image' => 'images/landing/hero-glencoe.jpg',
                    'scene' => 'hero',
                    'show_booking' => true,
                    'booking_mode' => 'transfer',
                ]),

                // 2. Service Standards (6 Pillars)
                $this->block('promises', [
                    'heading' => 'Thoughtful service on every mile',
                    'eyebrow' => 'The Scotland Tours Standard',
                    'subtitle' => 'From flight touchdown in Edinburgh to single-track passes in the Highlands, every journey runs to a calm, predictable standard.',
                    'items' => [
                        ['icon' => 'shield', 'title' => 'Council-Licensed & Insured', 'text' => 'Every vehicle holds a Scottish local authority private hire plate, driven by PVG-vetted chauffeurs with £10M commercial passenger cover.'],
                        ['icon' => 'plane', 'title' => 'Live Flight Tracking', 'text' => 'We follow commercial arrivals and private FBO tail numbers from departure. Delays adjust your pickup automatically with zero waiting surcharges.'],
                        ['icon' => 'fare', 'title' => 'All-Inclusive Fixed Fares', 'text' => 'The fare confirmed at booking covers VAT, airport barrier charges, bridge crossings and motorway tolls—never metered surge pricing.'],
                        ['icon' => 'phone', 'title' => '24/7 Edinburgh Dispatch', 'text' => 'Speak directly with our Charlotte Square operations desk day or night whenever your flight or schedule changes.'],
                        ['icon' => 'greet', 'title' => 'Arrivals Hall Meet & Greet', 'text' => 'Your chauffeur waits inside the terminal with a clear nameboard, assists with suitcases and golf bags, and walks you to the car.'],
                        ['icon' => 'cal', 'title' => 'Free 24-Hour Cancellation', 'text' => 'Plans shift. Cancel up to 24 hours before your scheduled pickup for a full, automatic refund to your original card.'],
                    ],
                ]),

                // 3. Three-Step Reservation Workflow
                $this->block('steps', [
                    'heading' => 'Booked and confirmed in minutes',
                    'eyebrow' => 'Simple Reservation',
                    'items' => [
                        ['title' => 'Enter Route & Schedule', 'text' => 'Choose Airport Transfer, Point-to-Point, Hourly Hire or Day Tour, then set your passenger and luggage count.'],
                        ['title' => 'Pick Your Vehicle', 'text' => 'Compare locked per-car fares across our Mercedes-Benz saloon, MPV and Highland touring fleet and add any child seats.'],
                        ['title' => 'Meet Your Chauffeur', 'text' => 'Receive instant booking confirmation, a VAT receipt, and your driver\'s name and direct mobile number before you travel.'],
                    ],
                ]),

                // 4. Fleet Showcase
                $this->block('fleet', [
                    'heading' => 'Modern Mercedes-Benz and Highland touring vehicles',
                    'eyebrow' => 'Our Fleet',
                    'intro' => 'Every car is hand-valeted before dispatch and stocked with chilled Scottish spring water, USB-C fast charging and cabin Wi-Fi.',
                    'items' => [
                        ['title' => 'Mercedes-Benz E-Class', 'image' => 'images/landing/fleet-eclass.jpg', 'scene' => 'car1', 'tag' => 'Executive Saloon', 'rate' => 'from £45/hr', 'text' => 'Refined saloon comfort for Edinburgh and Glasgow airport runs, city transfers and day-to-day business travel.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz S-Class LWB', 'image' => 'images/landing/fleet-sclass.jpg', 'scene' => 'car1', 'tag' => 'First Class Saloon', 'rate' => 'from £85/hr', 'text' => 'Long-wheelbase flagship with reclining leather seating, acoustic glass and generous rear legroom for intercity routes.', 'specs' => ['3 passengers', '2 large cases']],
                        ['title' => 'Mercedes-Benz V-Class', 'image' => 'images/landing/fleet-vclass.jpg', 'scene' => 'car2', 'tag' => 'Executive MPV', 'rate' => 'from £90/hr', 'text' => 'Spacious conference-style cabin built for families, St Andrews golf foursomes and delegations with full luggage.', 'specs' => ['7 passengers', '7 large cases']],
                        ['title' => 'Range Rover Autobiography', 'image' => 'images/landing/fleet-rangerover.jpg', 'scene' => 'car2', 'tag' => 'Highland 4×4', 'rate' => 'from £110/hr', 'text' => 'Elevated all-wheel-drive touring across Glen Coe, Rannoch Moor and the Highlands in effortless composure.', 'specs' => ['4 passengers', '4 large cases']],
                    ],
                ]),

                // 5. Popular Fixed-Price Routes Matrix
                $this->block('routes_list', [
                    'heading' => 'Most requested Scottish routes',
                    'eyebrow' => 'Fixed Fare Matrix',
                    'intro' => 'Locked per-car fares between Scotland\'s main airports, city centres and championship golf resorts.',
                    'items' => array_values(array_filter([
                        ['route_id' => $route('edinburgh-airport-to-edinburgh-city-centre'), 'text' => 'Direct door-to-door transfers to New Town townhouses, the Old Town and Princes Street hotels.'],
                        ['route_id' => $route('edinburgh-airport-to-glasgow-city-centre'), 'text' => 'Smooth M8 motorway transfers straight to George Square, Finnieston, the SEC and city hotels.'],
                        ['route_id' => $route('edinburgh-airport-to-st-andrews'), 'text' => 'Across the Forth and into Fife with space for golf travel covers, caddies and weekend luggage.'],
                        ['route_id' => $route('edinburgh-airport-to-gleneagles'), 'text' => 'A relaxed drive north into Strathearn for spa retreats, championship golf and country breaks.'],
                    ], fn($i) => $i['route_id'] !== null)),
                    'note' => 'Journey times depend on live traffic. Fares shown are starting saloon prices; exact per-vehicle prices are calculated when you book.',
                ]),

                // 6. Services Portfolio (Disciplines)
                $this->serviceDisciplines(
                    'Every Scottish journey arranged',
                    'How We Travel',
                    'Book fixed-fare airport and intercity transfers online, or plan bespoke multi-day tours, weddings and corporate schedules with our dispatch desk.'
                ),

                // 7. Interactive Scotland Network Map & Hubs
                $this->map(
                    'Live chauffeur network and route hubs',
                    'Coverage Across Scotland',
                    'Explore key pickup corridors across Edinburgh, Glasgow, St Andrews, Gleneagles, Aberdeen and the Highlands.'
                ),

                // 8. Scottish Airport Gateways
                $this->airportHubs(
                    'Commercial terminals and private FBOs',
                    'Airports & Aviation',
                    'Choose your arrival airport for terminal meeting points, flight tracking details and fixed-fare tables.'
                ),

                // 9. Private Aviation FBO Protocol
                $this->aviation(
                    'Tail-number tracking and FBO apron transfers',
                    'Private Charter Handling',
                    'Coordinating directly with ground handlers at Edinburgh Signature FBO, Glasgow Jet Centre and Aberdeen Dyce for seamless ramp-to-estate arrivals.'
                ),

                // 10. Scottish Cities & Destinations Hub
                $this->citiesHub(
                    'Explore Scotland\'s capitals, coast and Highlands',
                    'Cities & Estates',
                    'Local route knowledge and fixed-fare transfers across Scotland\'s signature cities, links courses and sporting estates.'
                ),

                // 11. Heritage Editorial Split
                $this->block('image_text', [
                    'heading' => 'Edinburgh craftsmanship, modern reliability',
                    'eyebrow' => 'Our Approach',
                    'badge' => '24 Charlotte Square, Edinburgh',
                    'image' => 'images/landing/editorial-charlotte-sq.jpg',
                    'scene' => 'city',
                    'image_side' => 'right',
                    'button_label' => 'About Scotland Tours',
                    'button_url' => '/about',
                    'body' => '<p>Operating from Edinburgh\'s New Town, Scotland Tours pairs unhurried Scottish hospitality with clear, fixed pricing and real-time flight monitoring.</p><p>Unlike app-based ride marketplaces, every journey is handled by vetted, council-licensed chauffeurs who know our cities, country estates and mountain passes personally.</p>',
                ]),

                // 12. Bespoke Highland Tours Spotlight
                $this->block('tours_list', [
                    'heading' => 'Highland, castle and whisky tours',
                    'eyebrow' => 'Curated Day & Multi-Day Tours',
                    'intro' => 'Travel in a private car with a local driver who knows the quiet viewpoints, hidden lochs and best lunch stops.',
                    'source' => 'pages',
                    'page_ids' => array_map(fn(Page $p) => (string) $p->id, $tourPages),
                ]),

                // 13. Highland Expeditions Spotlight
                $this->block('image_text', [
                    'heading' => 'Glen Coe, Eilean Donan & Skye at your own pace',
                    'eyebrow' => 'Bespoke Touring',
                    'badge' => 'Multi-Day Highland Routes',
                    'image' => 'images/landing/editorial-eilean-donan.jpg',
                    'scene' => 'loch',
                    'image_side' => 'left',
                    'button_label' => 'Explore Private Tours',
                    'button_url' => '/tours',
                    'body' => '<p>Leave fixed coach timetables behind. Pause above Rannoch Moor when the mist clears, linger at Eilean Donan Castle at low tide, or detour for fresh Loch Fyne seafood along the way.</p><p>Whether you want a crisp one-day Highland loop from Edinburgh or a five-day Skye and NC500 itinerary, your driver adapts the day around you.</p>',
                ]),

                // 14. Occasions (Weddings & Corporate)
                $this->block('occasions', [
                    'heading' => 'Weddings, events and corporate travel',
                    'eyebrow' => 'Special Occasions & Business',
                    'subtitle' => 'Carefully timed vehicle movements for castle celebrations, diplomatic visits and multi-stop business days.',
                    'items' => [
                        [
                            'title' => 'Weddings and private events',
                            'image' => 'images/landing/occasion-wedding.jpg',
                            'scene' => 'estate',
                            'text' => 'Coordinated arrivals for couples, families and guests at historic castles, country houses and city venues.',
                            'points' => ['Bridal and family cars dressed in ivory or silver ribbon', 'Timed guest shuttles between hotels and ceremony venues', 'Dedicated dispatch coordinator on call throughout the day'],
                            'button_label' => 'Ask about your date',
                            'button_url' => '/services/weddings-and-events',
                        ],
                        [
                            'title' => 'Corporate & executive travel',
                            'image' => 'images/landing/occasion-corporate.jpg',
                            'scene' => 'city',
                            'text' => 'Discreet business travel across Edinburgh, Glasgow and Aberdeen with consolidated monthly invoicing and one point of contact.',
                            'points' => ['Multi-stop investor roadshows and board schedules', 'Airport VIP arrivals and hospitality transfers', 'Strict driver confidentiality and quiet cabin workspace'],
                            'button_label' => 'Open a business account',
                            'button_url' => '/services/corporate-travel',
                        ],
                    ],
                ]),

                // 15. In-Cabin Hospitality Amenities Grid
                $this->amenities(
                    'Thoughtful details inside every cabin',
                    'Onboard Comfort',
                    'Every vehicle is prepared before pickup so you can work, rest or simply enjoy the Scottish landscape.'
                ),

                // 16. Dispatch Protocol Timeline
                $this->timeline(
                    'How your journey is prepared',
                    'Behind Every Pickup',
                    'Our dispatch desk begins preparing each transfer hours before your chauffeur arrives at your door or terminal.'
                ),

                // 17. Service Benchmark Comparison
                $this->comparison(
                    'Scotland Tours vs standard taxis and ride apps',
                    'Why Travellers Switch',
                    'A clear look at why hotel concierges, golf groups and corporate assistants pre-book with us.'
                ),

                // 18. Partner Hotels & Five-Star Estates
                $this->partners(
                    'Daily transfers to Scotland\'s landmark hotels',
                    'Trusted by Concierges',
                    'Seamless door-to-concierge pickups and drop-offs at five-star city hotels, championship resorts and Highland retreats.'
                ),

                // 19. Photographic Dossier Gallery
                $this->gallery(
                    'From city flagstones to Highland passes',
                    'Across Scotland',
                    'Real landscapes and gateways across our daily routes—from Edinburgh\'s Old Town and the Forth to Skye and the Aberdeenshire coast.',
                    [
                        ['title' => 'Buachaille Etive Mòr & Rannoch Moor', 'caption' => 'Gateway to Glen Coe in clear Highland light', 'image_url' => 'images/landing/gallery-rannoch.jpg', 'link_url' => '/tours'],
                        ['title' => 'Private Aviation FBO Handling', 'caption' => 'Direct tarmac coordination for charter arrivals', 'image_url' => 'images/landing/gallery-aviation.jpg', 'link_url' => '/airports/edinburgh-airport'],
                        ['title' => 'The Quiraing, Isle of Skye', 'caption' => 'Multi-day Hebridean itineraries at your own pace', 'image_url' => 'images/landing/gallery-skye.jpg', 'link_url' => '/tours'],
                        ['title' => 'Dunnottar Castle & Aberdeenshire Coast', 'caption' => 'Clifftop fortress excursions from Aberdeen & Edinburgh', 'image_url' => 'images/landing/gallery-dunnottar.jpg', 'link_url' => '/tours'],
                        ['title' => 'Victoria Street, Edinburgh Old Town', 'caption' => 'Door-to-door city pickups across the capital', 'image_url' => 'images/landing/gallery-edinburgh-castle.jpg', 'link_url' => '/services/point-to-point'],
                        ['title' => 'Queensferry Crossing Over the Forth', 'caption' => 'The scenic gateway north to Fife, St Andrews and Perthshire', 'image_url' => 'images/landing/gallery-queensferry.jpg', 'link_url' => '/routes/edinburgh-airport-to-st-andrews'],
                    ]
                ),

                // 20. Travel Notes / Journal
                $this->journal(
                    'Seasonal guides and route briefings',
                    'Travel Notes',
                    'Practical insights from our senior drivers on airport arrivals, golf luggage, distillery trails and castle events.'
                ),

                // 21. Guest Impressions / Testimonials
                $this->testimonials(
                    'Trusted by travellers from around the world',
                    'Guest Impressions',
                    'Consistent punctuality, immaculate vehicles and local drivers across airport arrivals, golf trips and Highland tours.',
                    [
                        [
                            'name' => 'Charlotte Mercer',
                            'location' => 'London · Heathrow to Edinburgh',
                            'rating' => 5,
                            'text' => 'Our evening flight into EDI was delayed by nearly two hours, yet our driver was waiting inside arrivals with a warm welcome and chilled water. Effortless from start to finish.',
                            'service' => 'EDI Airport Transfer',
                        ],
                        [
                            'name' => 'Graham & David Reid',
                            'location' => 'Chicago · Golf Fourball',
                            'rating' => 5,
                            'text' => 'Four sets of hard golf travel cases and luggage fit into the V-Class with room to spare. Punctual every morning between Edinburgh, St Andrews and Kingsbarns.',
                            'service' => 'St Andrews Golf',
                        ],
                        [
                            'name' => 'Dr. Alistair & Priya Nair',
                            'location' => 'Singapore · 3-Day Highland Tour',
                            'rating' => 5,
                            'text' => 'Having a local driver who knew the quiet viewpoints above Glen Coe and booked our Speyside lunch stop transformed our trip. Nothing ever felt rushed.',
                            'service' => 'Private Highland Tour',
                        ],
                    ]
                ),

                // 22. Frequently Asked Questions
                $this->faq('Good to know before you book', [
                    ['How far in advance should I reserve my Scottish chauffeur?', 'We recommend booking airport transfers at least 12–24 hours ahead. For August Festival dates, castle weddings, or multi-day Highland tours, reserving 2–4 weeks early secures your preferred vehicle class.'],
                    ['Do you track commercial and private flights automatically?', 'Yes. Whether you provide an airline flight code such as BA1442 or a private charter tail number, we monitor live flight telemetry and adjust your pickup automatically with zero delay fees.'],
                    ['What is your cancellation policy?', 'Cancel more than 24 hours before your scheduled pickup for a full, automatic refund. Inside 24 hours, our Edinburgh dispatch desk always does its best to accommodate schedule changes.'],
                    ['Are airport barrier fees, tolls and UK VAT included?', 'Yes. Every fixed fare quoted online includes UK VAT, airport pickup and drop-off charges, and all bridge or motorway tolls.'],
                    ['Can your Mercedes V-Class fit golf foursomes with travel bags?', 'Yes. Our extra-long Mercedes-Benz V-Class carries up to 7 passengers and 7 full-size hard golf travel cases comfortably.'],
                    ['Where will my driver meet me at the airport?', 'Inside the arrivals hall holding a clear nameboard. You will also receive your driver\'s name and direct mobile number by text and email before you land.'],
                ]),

                // 23. Governance, Credentials & Compliance
                $this->credentials(
                    'Vetted drivers, licensed vehicles and full cover',
                    'Licensing & Safety'
                ),

                $this->block('enquiry_form', [
                    'heading' => 'Plan a bespoke tour, wedding or corporate schedule',
                    'intro' => 'Share your dates, passenger numbers and route ideas. Our Edinburgh desk replies with a clear, itemised quote within the hour.',
                    'service' => 'transfer',
                ]),
                // 24. Direct Dispatch Final Conversion CTA
                $this->cta(
                    'Ready to confirm your Scottish journey?',
                    'Calculate a fixed fare online in under two minutes, with instant VAT receipts and 24/7 dispatch support from Charlotte Square.',
                    'Calculate Quote & Book',
                    '/book',
                    'Direct Dispatch · 24/7'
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
            'airports', 'edinburgh-airport' => 'images/landing/service-airport.jpg',
            'glasgow-airport' => 'images/landing/city-glasgow.jpg',
            'dundee-airport' => 'images/landing/tour-golf-st-andrews.jpg',
            'aberdeen-airport' => 'images/editorial/edinburgh-fbo.png',
            'inverness-airport' => 'images/editorial/glencoe-tour.png',
            'tours', 'edinburgh-airport-to-st-andrews' => 'images/landing/editorial-eilean-donan.jpg',
            'services', 'weddings-and-events' => 'images/landing/occasion-wedding.jpg',
            'point-to-point' => 'images/landing/service-intercity.jpg',
            'corporate-travel', 'chauffeur-hire', 'partners', 'about', 'legal' => 'images/landing/editorial-charlotte-sq.jpg',
            'contact' => 'images/landing/city-edinburgh.jpg',
            default => 'images/landing/hero-glencoe.jpg',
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
            'dundee-airport' => [
                'title' => 'Dundee Airport Chauffeur Transfers (DND)',
                'description' => 'Direct fixed-fare private transfers from Dundee Airport (DND) to St Andrews, Carnoustie, Gleneagles, and Perthshire with flight tracking and golf bag space.',
            ],
            'aberdeen-airport' => [
                'title' => 'Aberdeen Airport Chauffeur Transfers (ABZ)',
                'description' => 'Executive fixed-fare transfers from Aberdeen Airport (ABZ) and Dyce Heliports to Aberdeen city centre, Royal Deeside, and Speyside.',
            ],
            'inverness-airport' => [
                'title' => 'Inverness Airport Chauffeur Transfers (INV)',
                'description' => 'Fixed-fare Highland chauffeur transfers from Inverness Airport (INV) to Inverness, Loch Ness, Royal Dornoch, Speyside, and the Isle of Skye.',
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
            'items' => array_map(fn(array $i): array => ['question' => $i[0], 'answer' => $i[1]], $items),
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
        $make('Legal', 'footer_legal', array_map(fn(Page $p): array => [$p->title, $p], array_values($legal)));
    }
}
