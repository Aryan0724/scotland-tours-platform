<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('business.name', 'Scotland Tours');
        $this->migrator->add('business.legal_name', null);
        $this->migrator->add('business.address', '');
        $this->migrator->add('business.phone', '+44 131 555 0199');
        $this->migrator->add('business.email', 'bookings@example.com');
        $this->migrator->add('business.vat_number', null);
        $this->migrator->add('business.vat_registered', true);
        $this->migrator->add('business.prices_include_vat', true);
        $this->migrator->add('business.vat_rate_bps', 2000);
        $this->migrator->add('business.website_url', 'https://example.com');
        $this->migrator->add('business.phv_operator_licence', null);
        $this->migrator->add('business.licensing_authority', null);
        $this->migrator->add('business.support_hours', '08:00-22:00');
    }
};
