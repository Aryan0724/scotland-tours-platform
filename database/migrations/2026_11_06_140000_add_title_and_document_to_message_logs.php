<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('message_logs', function (Blueprint $table): void {
            $table->string('title')->nullable()->after('recipient'); // email subject line
            $table->string('document', 64)->nullable()->after('title'); // receipt or booking number attached
        });
    }

    public function down(): void
    {
        Schema::table('message_logs', function (Blueprint $table): void {
            $table->dropColumn(['title', 'document']);
        });
    }
};
