<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Bookings, their history, change requests, payments, promo use and partner commission (admin guide section 5). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table): void {
            $table->id();
            $table->string('reference', 16)->unique();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('partner_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('lead_id')->nullable()->index();
            $table->string('source', 24)->index(); // website | app | phone | email | walk_in | partner_link | partner_staff | quotation
            $table->string('service_type', 16); // transfer | hourly | tour
            $table->string('status', 24)->index();
            $table->string('payment_status', 24)->index();
            $table->string('payment_method', 24)->nullable(); // card | payment_link | pay_driver | invoice

            // Journey
            $table->foreignId('pickup_location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->string('pickup_address');
            $table->decimal('pickup_latitude', 10, 7)->nullable();
            $table->decimal('pickup_longitude', 10, 7)->nullable();
            $table->foreignId('dropoff_location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->string('dropoff_address')->nullable();
            $table->decimal('dropoff_latitude', 10, 7)->nullable();
            $table->decimal('dropoff_longitude', 10, 7)->nullable();
            $table->json('stops')->nullable();
            $table->timestamp('pickup_at')->index();
            $table->unsignedSmallInteger('estimated_minutes')->nullable();
            $table->decimal('estimated_miles', 6, 1)->nullable();
            $table->unsignedTinyInteger('hours')->nullable();
            $table->string('flight_number', 12)->nullable();
            $table->timestamp('flight_eta_at')->nullable();
            $table->unsignedTinyInteger('passengers');
            $table->unsignedTinyInteger('luggage')->default(0);
            $table->string('lead_passenger_name')->nullable();
            $table->string('lead_passenger_phone', 32)->nullable();

            // Return journeys are stored as a linked second booking
            $table->foreignId('return_of_id')->nullable()->constrained('bookings')->nullOnDelete();

            // Vehicle and dispatch
            $table->foreignId('vehicle_type_id')->constrained()->restrictOnDelete();
            $table->foreignId('vehicle_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('assigned_at')->nullable();

            // Price (frozen at booking time)
            $table->json('quote_snapshot');
            $table->json('extras')->nullable();
            $table->unsignedInteger('quoted_total_pence');
            $table->unsignedInteger('total_pence');
            $table->unsignedInteger('tax_pence')->default(0);
            $table->unsignedInteger('paid_pence')->default(0);
            $table->unsignedInteger('refunded_pence')->default(0);
            $table->string('currency', 3)->default('GBP');
            $table->string('fare_override_reason')->nullable();
            $table->foreignId('fare_overridden_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('promo_code_id')->nullable()->constrained()->nullOnDelete();

            // Notes and flags
            $table->text('customer_notes')->nullable();
            $table->text('internal_notes')->nullable();
            $table->json('flags')->nullable(); // vip, wheelchair, delayed_flight, ...

            // Cancellation
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancelled_by_type', 16)->nullable(); // customer | staff | partner
            $table->string('cancellation_reason')->nullable();

            $table->timestamp('completed_at')->nullable();
            $table->timestamp('reminder_sent_at')->nullable();
            $table->timestamp('unassigned_alert_sent_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('tracking')->nullable(); // utm and ad click ids for marketing reports
            $table->timestamps();
            $table->softDeletes();

            $table->index(['driver_id', 'pickup_at']);
            $table->index(['status', 'pickup_at']);
            $table->index(['partner_id', 'pickup_at']);
        });

        Schema::create('booking_status_changes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 24)->nullable();
            $table->string('to_status', 24);
            $table->nullableMorphs('actor'); // staff user, driver or customer
            $table->string('note')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('booking_change_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('requested_by', 16); // customer | partner | staff
            $table->json('changes');
            $table->unsignedInteger('new_total_pence')->nullable();
            $table->json('new_quote_snapshot')->nullable();
            $table->string('status', 16)->default('pending')->index(); // pending | approved | rejected
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('review_note')->nullable();
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 16); // charge | refund
            $table->string('provider', 16); // stripe | manual
            $table->string('provider_reference')->nullable()->index();
            $table->string('method', 24)->nullable();
            $table->unsignedInteger('amount_pence');
            $table->string('status', 16)->index(); // pending | succeeded | failed
            $table->string('reason')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->unique(['provider', 'provider_reference']);
        });

        Schema::create('promo_redemptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('promo_code_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('discount_pence');
            $table->timestamps();
        });

        Schema::create('partner_commissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('partner_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('partner_statement_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('booking_value_pence');
            $table->unsignedInteger('amount_pence');
            $table->string('status', 16)->default('pending')->index(); // pending | approved | paid | void
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_commissions');
        Schema::dropIfExists('promo_redemptions');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('booking_change_requests');
        Schema::dropIfExists('booking_status_changes');
        Schema::dropIfExists('bookings');
    }
};
