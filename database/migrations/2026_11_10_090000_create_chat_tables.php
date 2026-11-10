<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * musonza/chat tables (its five published migrations in one): conversations, who takes part,
 * messages, per-participant read receipts and reactions. Table and column names must match
 * the package's models.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_conversations', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->nullable()->index();
            $table->boolean('private')->default(true);
            $table->boolean('direct_message')->default(false);
            $table->text('data')->nullable();
            $table->timestamps();
        });

        Schema::create('chat_participation', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('conversation_id')->constrained('chat_conversations')->cascadeOnDelete();
            $table->unsignedBigInteger('messageable_id');
            $table->string('messageable_type');
            $table->text('settings')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();

            $table->unique(['conversation_id', 'messageable_id', 'messageable_type'], 'participation_index');
            $table->index(['messageable_id', 'messageable_type', 'archived_at'], 'participation_archived_index');
        });

        Schema::create('chat_messages', function (Blueprint $table): void {
            $table->id();
            $table->text('body');
            $table->foreignId('conversation_id')->constrained('chat_conversations')->cascadeOnDelete();
            $table->foreignId('participation_id')->nullable()->constrained('chat_participation')->nullOnDelete();
            $table->string('type')->default('text');
            $table->text('data')->nullable();
            $table->boolean('is_encrypted')->default(false);
            $table->timestamps();
        });

        Schema::create('chat_message_notifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('message_id')->constrained('chat_messages')->cascadeOnDelete();
            $table->unsignedBigInteger('messageable_id');
            $table->string('messageable_type');
            $table->foreignId('conversation_id')->constrained('chat_conversations')->cascadeOnDelete();
            $table->foreignId('participation_id')->constrained('chat_participation')->cascadeOnDelete();
            $table->boolean('is_seen')->default(false);
            $table->boolean('is_sender')->default(false);
            $table->boolean('flagged')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['participation_id', 'message_id'], 'participation_message_index');
        });

        Schema::create('chat_message_reactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('message_id')->constrained('chat_messages')->cascadeOnDelete();
            $table->unsignedBigInteger('messageable_id');
            $table->string('messageable_type');
            $table->string('reaction', 50);
            $table->timestamps();

            $table->unique(['message_id', 'messageable_id', 'messageable_type', 'reaction'], 'unique_reaction_per_user');
            $table->index(['messageable_id', 'messageable_type'], 'reactions_messageable_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_message_reactions');
        Schema::dropIfExists('chat_message_notifications');
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('chat_participation');
        Schema::dropIfExists('chat_conversations');
    }
};
