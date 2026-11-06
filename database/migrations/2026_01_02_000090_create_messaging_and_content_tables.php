<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Editable email/SMS templates and the website content the admin manages (admin guide sections 12 and 13). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('message_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 64); // booking_confirmed, trip_reminder, driver_assigned, ...
            $table->string('channel', 16); // mail | sms | whatsapp
            $table->string('name');
            $table->string('subject')->nullable();
            $table->text('body');
            $table->boolean('is_enabled')->default(true);
            $table->integer('send_offset_minutes')->nullable(); // reminders: minutes before pickup
            $table->timestamps();

            $table->unique(['key', 'channel']);
        });

        Schema::create('message_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('template_key', 64)->index();
            $table->string('channel', 16);
            $table->string('recipient');
            $table->nullableMorphs('subject');
            $table->string('status', 16); // sent | failed | skipped
            $table->string('provider_reference')->nullable();
            $table->string('error')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        // Website pages, edited with the Filament Fabricator page builder. The layout is the
        // page type (home, airport, route, tour...); blocks hold the content sections; a page's
        // parent decides its section and URL (e.g. /airports/edinburgh-airport).
        Schema::create('pages', function (Blueprint $table): void {
            $table->id();
            $table->string('title')->index();
            $table->string('slug');
            $table->string('layout', 32)->index();
            $table->json('blocks');
            $table->foreignId('parent_id')->nullable()->constrained('pages')->cascadeOnDelete()->cascadeOnUpdate();
            $table->string('excerpt', 300)->nullable(); // used on section listings and cards
            $table->string('hero_image')->nullable();
            $table->foreignId('route_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('location_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('partner_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_published')->default(false)->index();
            $table->timestamp('published_at')->nullable();
            $table->boolean('show_in_listings')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['parent_id', 'slug']);
        });

        Schema::create('reviews', function (Blueprint $table): void {
            $table->id();
            $table->string('author_name');
            $table->string('author_location')->nullable();
            $table->unsignedTinyInteger('rating');
            $table->text('body');
            $table->string('source', 16)->default('website'); // website | google | tripadvisor | trustpilot
            $table->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_published')->default(false)->index();
            $table->date('reviewed_on')->nullable();
            $table->timestamps();
        });

        Schema::create('banners', function (Blueprint $table): void {
            $table->id();
            $table->string('message');
            $table->string('link_url')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('banners');
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('pages');
        Schema::dropIfExists('message_logs');
        Schema::dropIfExists('message_templates');
    }
};
