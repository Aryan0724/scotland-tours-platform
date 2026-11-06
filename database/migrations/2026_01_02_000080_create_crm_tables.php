<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Sales CRM: leads, activity and quotations (admin guide section 10). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->nullable()->index();
            $table->string('phone', 32)->nullable();
            $table->string('company')->nullable();
            $table->string('type', 24)->default('customer'); // customer | partner_enquiry
            $table->string('service', 24)->nullable(); // transfer | tour | wedding | corporate | event
            $table->string('source', 24)->index(); // website | whatsapp | phone | email | google_ads | meta_ads | referral | partner
            $table->string('campaign')->nullable();
            $table->json('tracking')->nullable();
            $table->string('stage', 24)->index(); // new | contacted | follow_up | quotation_sent | converted | lost
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('partner_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('converted_booking_id')->nullable()->constrained('bookings')->nullOnDelete();
            $table->date('travel_date')->nullable();
            $table->unsignedSmallInteger('passengers')->nullable();
            $table->unsignedInteger('estimated_value_pence')->nullable();
            $table->text('message')->nullable();
            $table->timestamp('next_follow_up_at')->nullable()->index();
            $table->string('lost_reason', 32)->nullable();
            $table->string('lost_note')->nullable();
            $table->timestamp('converted_at')->nullable();
            $table->timestamp('lost_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('lead_activities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 16); // call | email | whatsapp | meeting | note | stage_change
            $table->text('body');
            $table->timestamp('occurred_at');
            $table->timestamps();
        });

        Schema::create('quotations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $table->string('number', 24)->unique();
            $table->json('items'); // label, quantity, unit_pence, optional quote snapshot per journey
            $table->unsignedInteger('total_pence');
            $table->date('valid_until');
            $table->string('status', 16)->default('draft')->index(); // draft | sent | accepted | declined | expired
            $table->text('terms')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });

        Schema::table('bookings', function (Blueprint $table): void {
            $table->foreign('lead_id')->references('id')->on('leads')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropForeign(['lead_id']);
        });
        Schema::dropIfExists('quotations');
        Schema::dropIfExists('lead_activities');
        Schema::dropIfExists('leads');
    }
};
