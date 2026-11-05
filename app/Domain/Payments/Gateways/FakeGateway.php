<?php

declare(strict_types=1);

namespace App\Domain\Payments\Gateways;

use App\Domain\Booking\Models\Booking;
use App\Domain\Payments\Contracts\PaymentGateway;
use App\Domain\Payments\Data\GatewayResult;
use Illuminate\Support\Str;

/**
 * Used in local development and tests when no Stripe keys are set.
 * Never used in production (AppServiceProvider refuses to bind it there).
 */
final class FakeGateway implements PaymentGateway
{
    /** @var list<array{type: string, booking: string, amount: int}> */
    public array $calls = [];

    public bool $failNext = false;

    public function createPaymentIntent(Booking $booking, int $amountPence): GatewayResult
    {
        return $this->record('intent', $booking, $amountPence, fn (): GatewayResult => new GatewayResult(true, 'pi_fake_'.Str::random(12), 'secret_fake'));
    }

    public function createPaymentLink(Booking $booking, int $amountPence, int $validHours): GatewayResult
    {
        return $this->record('link', $booking, $amountPence, fn (): GatewayResult => new GatewayResult(true, 'cs_fake_'.Str::random(12), url: 'https://pay.example.test/'.$booking->reference));
    }

    public function refund(Booking $booking, string $chargeReference, int $amountPence, string $reason): GatewayResult
    {
        return $this->record('refund', $booking, $amountPence, fn (): GatewayResult => new GatewayResult(true, 're_fake_'.Str::random(12)));
    }

    public function parseWebhook(string $payload, string $signature): ?array
    {
        $data = json_decode($payload, true);

        return is_array($data) && $signature === 'fake-signature' ? $data : null;
    }

    /** @param callable(): GatewayResult $ok */
    private function record(string $type, Booking $booking, int $amount, callable $ok): GatewayResult
    {
        $this->calls[] = ['type' => $type, 'booking' => $booking->reference, 'amount' => $amount];

        if ($this->failNext) {
            $this->failNext = false;

            return GatewayResult::failed('Card declined (fake gateway).');
        }

        return $ok();
    }
}
