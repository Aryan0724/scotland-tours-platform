<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Vehicles, drivers, availability and compliance documents (admin guide sections 6 and 7). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('vehicle_type_id')->constrained()->restrictOnDelete();
            $table->string('make');
            $table->string('model');
            $table->string('colour', 32)->nullable();
            $table->string('registration', 16)->unique();
            $table->unsignedSmallInteger('year')->nullable();
            $table->unsignedTinyInteger('passengers');
            $table->unsignedTinyInteger('luggage');
            $table->string('status', 16)->default('active')->index(); // active | in_service | off_road
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('drivers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('email')->nullable()->index();
            $table->string('phone', 32);
            $table->string('address')->nullable();
            $table->string('phv_badge_number', 32)->nullable();
            $table->string('licensing_authority')->nullable();
            $table->foreignId('vehicle_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 16)->default('inactive')->index(); // active | inactive | suspended
            $table->date('joined_on')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('driver_shifts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('driver_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week'); // 1 = Monday ... 7 = Sunday
            $table->time('starts_at');
            $table->time('ends_at');
            $table->timestamps();

            $table->index(['driver_id', 'day_of_week']);
        });

        Schema::create('driver_unavailabilities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('driver_id')->constrained()->cascadeOnDelete();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->string('reason')->nullable();
            $table->timestamps();

            $table->index(['driver_id', 'starts_at', 'ends_at']);
        });

        Schema::create('documents', function (Blueprint $table): void {
            $table->id();
            $table->morphs('documentable');
            $table->string('type', 48)->index();
            $table->string('reference_number')->nullable();
            $table->date('issued_on')->nullable();
            $table->date('expires_on')->nullable()->index();
            $table->timestamp('reminder_30_sent_at')->nullable();
            $table->timestamp('reminder_7_sent_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
        Schema::dropIfExists('driver_unavailabilities');
        Schema::dropIfExists('driver_shifts');
        Schema::dropIfExists('drivers');
        Schema::dropIfExists('vehicles');
    }
};
