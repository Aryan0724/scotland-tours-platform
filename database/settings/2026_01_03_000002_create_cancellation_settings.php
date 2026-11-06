<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('cancellation.rules', [['hours_before' => 24, 'refund_bps' => 10000]]);
        $this->migrator->add('cancellation.refunds_need_approval', true);
    }
};
