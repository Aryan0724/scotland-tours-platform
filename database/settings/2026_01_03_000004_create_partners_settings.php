<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('partners.default_commission_bps', 800);
        $this->migrator->add('partners.default_payment_terms_days', 30);
        $this->migrator->add('partners.statement_day_of_month', 1);
        $this->migrator->add('partners.overdue_hold_after_days', 14);
    }
};
