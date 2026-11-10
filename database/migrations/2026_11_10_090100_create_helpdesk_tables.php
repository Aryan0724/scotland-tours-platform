<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Chats and support tickets.
 *
 * helpdesk_threads wraps a musonza/chat conversation with what it is about (a trip, or a
 * customer or driver talking to the office) and how the office is handling it.
 * helpdesk_tickets and helpdesk_ticket_messages follow coderflex/laravel-ticket's columns,
 * plus links to the customer, driver, booking and chat the issue came from.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('helpdesk_threads', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('conversation_id')->unique()->constrained('chat_conversations')->cascadeOnDelete();
            $table->string('kind', 24); // trip | customer_support | driver_support
            $table->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 16)->default('open');
            $table->boolean('awaiting_reply')->default(false); // the office owes an answer
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('last_message_at')->nullable();
            $table->string('last_message_preview', 160)->nullable();
            $table->string('last_message_by', 16)->nullable(); // customer | driver | staff
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->index(['kind', 'booking_id']);
            $table->index(['status', 'awaiting_reply', 'last_message_at']);
        });

        Schema::create('helpdesk_ticket_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->boolean('is_visible')->default(true);
            $table->timestamps();
        });

        Schema::create('helpdesk_tickets', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->nullable()->unique();
            $table->string('reference', 16)->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // who raised it
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('thread_id')->nullable()->constrained('helpdesk_threads')->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('helpdesk_ticket_categories')->nullOnDelete();
            $table->string('source', 16); // customer | driver | staff
            $table->string('title');
            $table->text('message')->nullable();
            $table->string('priority')->default('normal');
            $table->string('status')->default('open');
            $table->boolean('is_resolved')->default(false);
            $table->boolean('is_locked')->default(false);
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('last_reply_at')->nullable();
            $table->boolean('awaiting_reply')->default(true); // the office owes an answer
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'awaiting_reply']);
        });

        Schema::create('helpdesk_ticket_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('ticket_id')->constrained('helpdesk_tickets')->cascadeOnDelete();
            $table->string('author_role', 16); // customer | driver | staff
            $table->boolean('is_internal')->default(false); // staff notes the customer never sees
            $table->text('message');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('helpdesk_ticket_messages');
        Schema::dropIfExists('helpdesk_tickets');
        Schema::dropIfExists('helpdesk_ticket_categories');
        Schema::dropIfExists('helpdesk_threads');
    }
};
