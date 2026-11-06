<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('payments.gateway', 'stripe');
        $this->migrator->add('payments.accepted_methods', ['card', 'apple_pay', 'google_pay']);
        $this->migrator->add('payments.require_full_payment', true);
        $this->migrator->add('payments.deposit_bps', 0);
        $this->migrator->add('payments.payment_link_valid_hours', 48);
    }
};
