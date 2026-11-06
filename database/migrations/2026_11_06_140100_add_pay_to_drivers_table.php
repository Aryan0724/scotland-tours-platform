<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('drivers', function (Blueprint $table): void {
            $table->string('pay_model', 16)->default('percentage')->after('status');
            // Basis points for a share of the fare (7000 = 70%); pence for per-trip and hourly.
            $table->unsignedInteger('pay_rate')->default(0)->after('pay_model');
        });
    }

    public function down(): void
    {
        Schema::table('drivers', function (Blueprint $table): void {
            $table->dropColumn(['pay_model', 'pay_rate']);
        });
    }
};
