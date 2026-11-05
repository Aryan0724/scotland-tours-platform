<?php

declare(strict_types=1);

namespace App\Support\Audit;

use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Records who changed what, with old and new values (admin guide section 15).
 * Applied to every model whose changes matter for prices, partners, staff and bookings.
 */
trait LogsChanges
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName($this->auditLogName())
            ->logFillable()
            ->logExcept($this->auditExcept())
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    protected function auditLogName(): string
    {
        $parts = explode('\\', static::class);

        // App\Domain\{Module}\Models\{Model} => module name, e.g. "pricing"
        return strtolower($parts[2] ?? 'app');
    }

    /** @return list<string> attributes never written to the log */
    protected function auditExcept(): array
    {
        return ['password', 'remember_token', 'app_authentication_secret', 'app_authentication_recovery_codes'];
    }
}
