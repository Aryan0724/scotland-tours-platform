<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class RaiseTicketRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'category' => ['required', 'string', Rule::exists('helpdesk_ticket_categories', 'slug')->where('is_visible', true)],
            'title' => ['required', 'string', 'max:180'],
            'description' => ['required', 'string', 'max:5000'],
            'booking_reference' => ['nullable', 'string', 'max:20'],
            'chat_id' => ['nullable', 'integer'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'category.required' => 'Please choose what this is about.',
            'category.exists' => 'Please choose what this is about.',
            'title.required' => 'Please give it a short title.',
            'description.required' => 'Please tell us what happened.',
        ];
    }
}
