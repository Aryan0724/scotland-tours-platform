<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('vehicle_types') && ! Schema::hasColumn('vehicle_types', 'image_path')) {
            Schema::table('vehicle_types', function (Blueprint $table): void {
                $table->string('image_path')->nullable()->after('description');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('vehicle_types') && Schema::hasColumn('vehicle_types', 'image_path')) {
            Schema::table('vehicle_types', function (Blueprint $table): void {
                $table->dropColumn('image_path');
            });
        }
    }
};
