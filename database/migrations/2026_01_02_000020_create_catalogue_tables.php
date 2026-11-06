<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Where the business works: vehicle types, zones, locations, fixed-fare routes,
 * and per-vehicle distance and hourly rates (admin guide sections 3, 4 and 7).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicle_types', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name');
            $table->string('example_models')->nullable();
            $table->text('description')->nullable();
            $table->unsignedTinyInteger('passengers');
            $table->unsignedTinyInteger('luggage');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_bookable')->default(true);
            $table->timestamps();
        });

        Schema::create('zones', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedInteger('radius_metres')->nullable();
            $table->json('postcode_prefixes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('locations', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 32)->index();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('code', 8)->nullable()->index();
            $table->string('address')->nullable();
            $table->string('postcode', 16)->nullable();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->foreignId('zone_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('free_waiting_minutes')->nullable();
            $table->text('meeting_point')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('show_on_website')->default(true);
            $table->timestamps();
        });

        Schema::create('routes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pickup_location_id')->nullable()->constrained('locations')->cascadeOnDelete();
            $table->foreignId('pickup_zone_id')->nullable()->constrained('zones')->cascadeOnDelete();
            $table->foreignId('dropoff_location_id')->nullable()->constrained('locations')->cascadeOnDelete();
            $table->foreignId('dropoff_zone_id')->nullable()->constrained('zones')->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->decimal('miles', 6, 1)->nullable();
            $table->unsignedSmallInteger('minutes')->nullable();
            $table->boolean('bidirectional')->default(true);
            $table->boolean('is_active')->default(true)->index();
            $table->boolean('show_on_website')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['pickup_location_id', 'dropoff_location_id']);
            $table->index(['pickup_zone_id', 'dropoff_zone_id']);
        });

        Schema::create('route_fares', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('route_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_type_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('one_way_pence');
            $table->unsignedInteger('return_pence')->nullable();
            $table->timestamps();

            $table->unique(['route_id', 'vehicle_type_id']);
        });

        Schema::create('vehicle_rates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('vehicle_type_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('per_mile_pence');
            $table->unsignedInteger('minimum_fare_pence');
            $table->unsignedInteger('starting_fee_pence')->default(0);
            $table->unsignedInteger('per_hour_pence')->nullable();
            $table->unsignedTinyInteger('minimum_hours')->default(3);
            $table->unsignedInteger('full_day_pence')->nullable();
            $table->unsignedTinyInteger('full_day_hours')->default(8);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_rates');
        Schema::dropIfExists('route_fares');
        Schema::dropIfExists('routes');
        Schema::dropIfExists('locations');
        Schema::dropIfExists('zones');
        Schema::dropIfExists('vehicle_types');
    }
};
