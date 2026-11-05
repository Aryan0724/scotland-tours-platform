<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Pricing\Engine\Rules\AdjustmentKind;
use App\Domain\Pricing\Models\Extra;
use App\Domain\Pricing\Models\PromoCode;
use App\Domain\Pricing\Models\Surcharge;
use Illuminate\Database\Seeder;

/** Extras, the night and Hogmanay surcharges and a welcome promo code. */
final class PricingSeeder extends Seeder
{
    public function run(): void
    {
        $extras = [
            ['child_seat', 'Child seat', 'For children aged 9 months to 4 years', 500, true, false, false, 3],
            ['booster_seat', 'Booster seat', 'For children aged 4 to 12', 500, true, false, false, 3],
            ['meet_greet', 'Meet and greet', 'Driver waits inside the terminal with a name board', 1000, false, true, true, 1],
            ['wait_30', 'Extra waiting, 30 minutes', 'Reserve 30 minutes of extra waiting time', 2000, false, false, false, 1],
            ['bottled_water', 'Bottled water', 'Chilled still water for each passenger', 0, true, false, false, 1],
        ];
        foreach ($extras as $i => [$code, $name, $description, $price, $perLeg, $airportOnly, $freeAtAirport, $max]) {
            Extra::query()->updateOrCreate(['code' => $code], [
                'name' => $name, 'description' => $description, 'price_pence' => $price, 'per_leg' => $perLeg,
                'airport_pickup_only' => $airportOnly, 'free_on_airport_pickup' => $freeAtAirport, 'max_quantity' => $max,
                'is_active' => true, 'sort_order' => $i * 10,
            ]);
        }

        Surcharge::query()->firstOrCreate(['name' => 'Night (11pm to 6am)'], [
            'kind' => AdjustmentKind::Percent, 'value' => 2000, 'stackable' => false, 'start_time' => '23:00', 'end_time' => '06:00', 'is_active' => true,
        ]);

        $year = (int) now()->format('Y');
        Surcharge::query()->firstOrCreate(['name' => "Hogmanay {$year}"], [
            'kind' => AdjustmentKind::Percent, 'value' => 2500, 'stackable' => false,
            'start_date' => "{$year}-12-30", 'end_date' => ($year + 1).'-01-02', 'is_active' => true,
        ]);

        PromoCode::query()->firstOrCreate(['code' => 'WELCOME10'], [
            'description' => '10% off a first booking over £30',
            'kind' => AdjustmentKind::Percent, 'value' => 1000, 'minimum_fare_pence' => 3000, 'is_active' => true,
        ]);
    }
}
