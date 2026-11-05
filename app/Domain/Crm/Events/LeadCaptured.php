<?php

declare(strict_types=1);

namespace App\Domain\Crm\Events;

use App\Domain\Crm\Models\Lead;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class LeadCaptured
{
    use Dispatchable, SerializesModels;

    public function __construct(public Lead $lead)
    {
    }
}
