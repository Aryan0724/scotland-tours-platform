<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use App\Domain\Auth\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;
use Propaganistas\LaravelPhone\Rules\Phone as PhoneRule;

/** Customer sign-up: name, email, password and an optional mobile number with its country. */
final class RegisterRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:190', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()->uncompromised()],
            'phone_country' => ['nullable', 'required_with:phone', 'string', 'size:2'],
            'phone' => ['nullable', 'string', 'max:32', (new PhoneRule)->countryField('phone_country')->mobile()],
            'accept_terms' => ['accepted'],
            'website' => ['prohibited'], // honeypot
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'email.unique' => 'There is already an account with this email. Sign in, or reset your password.',
            'phone' => 'Enter a valid mobile number for the country you picked.',
        ];
    }

    public function phoneE164(): ?string
    {
        return Phone::toE164($this->validated('phone'), $this->validated('phone_country'));
    }
}
