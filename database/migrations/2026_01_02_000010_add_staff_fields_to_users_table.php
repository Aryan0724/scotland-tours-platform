<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('phone', 32)->nullable()->after('email'); // E.164, e.g. +447700900201
            $table->string('phone_country', 2)->nullable()->after('phone'); // ISO code the number was entered with
            $table->timestamp('phone_verified_at')->nullable()->after('phone_country');
            $table->boolean('is_active')->default(true)->after('password')->index();
            $table->timestamp('deactivated_at')->nullable()->after('is_active');
            $table->timestamp('last_login_at')->nullable()->after('deactivated_at');
            $table->string('last_login_ip', 45)->nullable()->after('last_login_at');
            $table->text('app_authentication_secret')->nullable();
            $table->text('app_authentication_recovery_codes')->nullable();
            $table->boolean('receives_alerts')->default(false);
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'phone', 'phone_country', 'phone_verified_at', 'is_active', 'deactivated_at', 'last_login_at', 'last_login_ip',
                'app_authentication_secret', 'app_authentication_recovery_codes', 'receives_alerts', 'deleted_at',
            ]);
        });
    }
};
