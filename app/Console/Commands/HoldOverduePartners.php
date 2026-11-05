<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Messaging\Notifications\StaffAlert;
use App\Domain\Partner\Enums\PaymentTerms;
use App\Domain\Partner\Enums\StatementStatus;
use App\Domain\Partner\Models\Partner;
use App\Models\User;
use App\Settings\PartnerSettings;
use App\Support\Auth\Permission;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

/**
 * Daily: flags invoiced partners whose statements are overdue and holds their new
 * bookings until payment is sorted (admin guide section 9, "Keeping an eye on things").
 */
final class HoldOverduePartners extends Command
{
    protected $signature = 'partners:hold-overdue';

    protected $description = 'Hold new bookings for partners with overdue invoices';

    public function handle(PartnerSettings $settings): int
    {
        $staff = User::permission(Permission::PartnersManage)->where('is_active', true)->get();
        $held = 0;

        Partner::query()
            ->where('payment_terms', PaymentTerms::MonthlyInvoice)
            ->where('bookings_on_hold', false)
            ->whereHas('statements', fn ($q) => $q
                ->whereIn('status', [StatementStatus::Approved, StatementStatus::Sent])
                ->where('invoice_total_pence', '>', 0)
                ->whereRaw('period_end < ?', [now()->subDays($settings->overdue_hold_after_days + $settings->default_payment_terms_days)->toDateString()]))
            ->each(function (Partner $partner) use ($staff, &$held): void {
                $partner->update(['bookings_on_hold' => true]);
                Notification::send($staff, new StaffAlert(
                    "Bookings on hold: {$partner->company_name}",
                    'An invoice is overdue. New bookings for this partner are held until it is paid.',
                    url('/admin/partners/'.$partner->id),
                    'warning',
                ));
                $held++;
            });

        $this->info("Held {$held} partners.");

        return self::SUCCESS;
    }
}
