<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Partner\Actions\GeneratePartnerStatement;
use App\Domain\Partner\Enums\PartnerStatus;
use App\Domain\Partner\Models\Partner;
use App\Settings\PartnerSettings;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

/**
 * Monthly (on the statement day in Settings): builds each partner's draft statement for
 * the previous month, ready for the Super Admin to review and approve.
 */
final class GeneratePartnerStatements extends Command
{
    protected $signature = 'partners:statements {--month= : Month to build, as YYYY-MM (default: last month)} {--force : Run even if today is not the statement day}';

    protected $description = 'Build draft monthly statements for every active partner';

    public function handle(GeneratePartnerStatement $generator, PartnerSettings $settings): int
    {
        // Scheduled daily; only does the work on the statement day chosen in Settings.
        if (! $this->option('month') && ! $this->option('force') && (int) now()->format('j') !== $settings->statement_day_of_month) {
            return self::SUCCESS;
        }

        $month = $this->option('month')
            ? CarbonImmutable::createFromFormat('Y-m', (string) $this->option('month'))->startOfMonth()
            : CarbonImmutable::now()->subMonthNoOverflow()->startOfMonth();

        $count = 0;
        Partner::query()->whereIn('status', [PartnerStatus::Active, PartnerStatus::Paused])->each(function (Partner $partner) use ($generator, $month, &$count): void {
            $generator->handle($partner, $month);
            $count++;
        });

        $this->info("Built {$count} statements for {$month->format('F Y')}.");

        return self::SUCCESS;
    }
}
