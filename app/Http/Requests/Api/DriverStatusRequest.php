<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use App\Domain\Booking\Enums\BookingStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class DriverStatusRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(BookingStatus::class)->only([BookingStatus::OnTheWay, BookingStatus::Arrived, BookingStatus::InProgress, BookingStatus::Completed])],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }
}
