<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('documents.logo_path', null);
        $this->migrator->add('documents.accent_colour', '#1F4E46');
        $this->migrator->add('documents.receipt_intro', 'Thank you for travelling with us. This receipt confirms the payment below.');
        $this->migrator->add('documents.receipt_footer', 'Keep this receipt for your records. Questions about your trip? Reply to your confirmation email or call us.');
        $this->migrator->add('documents.confirmation_intro', 'Your booking is confirmed. Please check the details below and let us know straight away if anything is wrong.');
        $this->migrator->add('documents.confirmation_footer', 'Your driver will meet you at the pick-up point at the time shown. You can change or cancel your booking from the link in your email.');
        $this->migrator->add('documents.quotation_intro', 'Thank you for your enquiry. We are pleased to quote as follows.');
        $this->migrator->add('documents.quotation_terms', 'Prices are per vehicle and include fuel, parking and driver waiting time as stated. Free cancellation up to 24 hours before pick-up.');
        $this->migrator->add('documents.quotation_footer', 'To book, reply to this email or call us. We will confirm your booking in writing.');
        $this->migrator->add('documents.payment_details', null);
    }
};
