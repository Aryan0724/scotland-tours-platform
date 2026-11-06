<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Hotels and partners: agreed rates, commission and monthly statements (admin guide section 9). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partners', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 32)->index(); // hotel | travel_agent | venue | corporate
            $table->string('company_name');
            $table->string('contact_name')->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 32)->nullable();
            $table->string('address')->nullable();
            $table->string('vat_number', 32)->nullable();
            $table->foreignId('pickup_location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->string('rate_type', 16)->default('none'); // none | discount | fixed_fares
            $table->unsignedSmallInteger('discount_bps')->default(0);
            $table->string('payment_terms', 32)->default('card_per_booking'); // card_per_booking | monthly_invoice
            $table->unsignedSmallInteger('payment_terms_days')->default(30);
            $table->string('booking_slug', 64)->unique();
            $table->string('status', 16)->default('active')->index(); // active | paused | ended
            $table->boolean('bookings_on_hold')->default(false);
            $table->foreignId('account_manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('partner_route_fares', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('partner_id')->constrained()->cascadeOnDelete();
            $table->foreignId('route_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_type_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('fare_pence');
            $table->timestamps();

            $table->unique(['partner_id', 'route_id', 'vehicle_type_id']);
        });

        Schema::create('partner_commission_rules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('partner_id')->constrained()->cascadeOnDelete();
            $table->foreignId('route_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('service_type', 16)->nullable();
            $table->string('kind', 16); // percent | fixed
            $table->unsignedInteger('value'); // basis points or pence
            $table->timestamps();
        });

        Schema::create('partner_statements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('partner_id')->constrained()->cascadeOnDelete();
            $table->string('number', 32)->unique();
            $table->date('period_start');
            $table->date('period_end');
            $table->unsignedInteger('bookings_count')->default(0);
            $table->unsignedBigInteger('bookings_value_pence')->default(0);
            $table->unsignedBigInteger('commission_pence')->default(0);
            $table->unsignedBigInteger('invoice_total_pence')->default(0);
            $table->string('status', 16)->default('draft')->index(); // draft | approved | sent | paid
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->unique(['partner_id', 'period_start']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_statements');
        Schema::dropIfExists('partner_commission_rules');
        Schema::dropIfExists('partner_route_fares');
        Schema::dropIfExists('partners');
    }
};
