<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Surcharges, extras and promo codes (admin guide sections 4 and 11). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surcharges', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('kind', 16); // percent | fixed
            $table->unsignedInteger('value'); // basis points or pence
            $table->boolean('stackable')->default(false);
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->json('days_of_week')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->json('dates')->nullable();
            $table->json('vehicle_type_ids')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('extras', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 48)->unique();
            $table->string('name');
            $table->string('description')->nullable();
            $table->unsignedInteger('price_pence');
            $table->boolean('per_leg')->default(true);
            $table->boolean('airport_pickup_only')->default(false);
            $table->boolean('free_on_airport_pickup')->default(false);
            $table->unsignedTinyInteger('max_quantity')->default(3);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('promo_codes', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 48)->unique();
            $table->string('description')->nullable();
            $table->string('kind', 16); // percent | fixed
            $table->unsignedInteger('value');
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->unsignedInteger('usage_limit')->nullable();
            $table->unsignedInteger('times_used')->default(0);
            $table->unsignedInteger('minimum_fare_pence')->default(0);
            $table->json('vehicle_type_ids')->nullable();
            $table->json('route_ids')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promo_codes');
        Schema::dropIfExists('extras');
        Schema::dropIfExists('surcharges');
    }
};
