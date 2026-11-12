<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Fleet\Enums\DriverStatus;
use App\Domain\Fleet\Models\Driver;
use App\Domain\Fleet\Support\DriverLedger;
use App\Domain\Operations\Support\DriverPresence;
use App\Http\Controllers\Api\BaseApiController;
use Bavix\Wallet\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * The driver app's own account: live position and availability for the operations
 * centre, and the driver's pay ledger (earnings, collected fares, payouts).
 */
final class DriverAccountController extends BaseApiController
{
    /** Sent every few seconds while the app is open. */
    public function location(Request $request, DriverPresence $presence): JsonResponse
    {
        $data = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'heading' => ['nullable', 'numeric', 'between:0,360'],
            'speed' => ['nullable', 'numeric', 'min:0', 'max:100'], // metres per second
            'accuracy' => ['nullable', 'numeric', 'min:0'], // metres
            'availability' => ['nullable', Rule::in(DriverPresence::AVAILABILITY)],
        ]);

        $snapshot = $presence->update($this->driver($request), $data);

        return response()->json(['state' => $snapshot['state'], 'availability' => $snapshot['availability'], 'job' => $snapshot['job']]);
    }

    public function earnings(Request $request, DriverLedger $ledger): JsonResponse
    {
        $driver = $this->driver($request);
        $summary = $ledger->summary($driver);

        $entries = $ledger->entries($driver)->latest('id')->limit(100)->get()->map(fn (Transaction $t): array => [
            'id' => $t->uuid,
            'date' => $t->created_at->toIso8601String(),
            'type' => DriverLedger::kind($t)?->value,
            'type_label' => DriverLedger::kind($t)?->getLabel(),
            'description' => $t->meta['description'] ?? null,
            'booking_reference' => $t->meta['reference'] ?? null,
            'amount_pence' => $t->amountInt,
            'status' => $t->confirmed ? 'approved' : 'awaiting_approval',
        ]);

        return response()->json([
            'balance_pence' => $summary['balance_pence'],
            'awaiting_approval_pence' => $summary['pending_pence'],
            'entries' => $entries,
        ]);
    }

    private function driver(Request $request): Driver
    {
        $driver = $request->user()?->driver;
        abort_if($driver === null || $driver->status !== DriverStatus::Active, 403, 'Your driver account is not active.');

        return $driver;
    }
}
