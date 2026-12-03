<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Domain\Auth\Actions\ConfirmContact;
use App\Domain\Auth\Actions\RegisterCustomer;
use App\Domain\Auth\Actions\ResetPasswordWithCode;
use App\Domain\Auth\Actions\SendVerificationCode;
use App\Domain\Auth\Enums\VerificationChannel;
use App\Domain\Auth\Enums\VerificationPurpose;
use App\Domain\Auth\Exceptions\VerificationFailed;
use App\Domain\Auth\Support\Phone;
use App\Domain\Booking\Models\Booking;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\RegisterRequest;
use App\Settings\IntegrationSettings;
use App\Support\Auth\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Propaganistas\LaravelPhone\Rules\Phone as PhoneRule;

/**
 * Customer accounts on the website, using the same actions as the app API. Customers sign
 * in with a session; staff use the admin panel and drivers use the driver app.
 */
final class AccountController extends Controller
{
    public function showRegister(): View
    {
        return view('site.account.register', ['countries' => Phone::countries()]);
    }

    public function register(RegisterRequest $request, RegisterCustomer $register): RedirectResponse
    {
        try {
            $result = $register->handle((string) $request->validated('name'), (string) $request->validated('email'), (string) $request->validated('password'),
                $request->phoneE164(), $request->validated('phone_country'), $request->ip());
        } catch (VerificationFailed $e) {
            throw ValidationException::withMessages(['email' => $e->getMessage()]);
        }

        Auth::login($result['user']);
        $request->session()->regenerate();

        return redirect()->route('site.verify')->with('warnings', $result['warnings']);
    }

    public function showVerify(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if ($user->email_verified_at && (! $user->phone || $user->phone_verified_at)) {
            return redirect()->route('site.account');
        }

        return view('site.account.verify', ['user' => $user, 'requirePhone' => app(IntegrationSettings::class)->require_phone_verification]);
    }

    public function verify(Request $request, ConfirmContact $confirm): RedirectResponse
    {
        $data = $request->validate(['channel' => ['required', Rule::in(['email', 'phone'])], 'code' => ['required', 'string', 'max:10']]);
        $channel = $data['channel'] === 'phone' ? VerificationChannel::Sms : VerificationChannel::Mail;

        try {
            $confirm->handle($request->user(), $channel, (string) $data['code']);
        } catch (VerificationFailed $e) {
            throw ValidationException::withMessages(["code_{$data['channel']}" => $e->getMessage()]);
        }

        $user = $request->user()->refresh();
        $done = $user->email_verified_at && (! $user->phone || $user->phone_verified_at);

        return redirect()->route($done ? 'site.account' : 'site.verify')
            ->with('status', $channel === VerificationChannel::Mail ? 'Email confirmed. Thank you.' : 'Mobile number confirmed. Thank you.');
    }

    public function resend(Request $request, SendVerificationCode $codes): RedirectResponse
    {
        $data = $request->validate(['channel' => ['required', Rule::in(['email', 'phone'])]]);
        $user = $request->user();

        try {
            if ($data['channel'] === 'phone' && $user->phone) {
                $codes->handle(VerificationChannel::Sms, $user->phone, VerificationPurpose::Verify, $user, $request->ip());
            } else {
                $codes->handle(VerificationChannel::Mail, $user->email, VerificationPurpose::Verify, $user, $request->ip());
            }
        } catch (VerificationFailed $e) {
            throw ValidationException::withMessages(["code_{$data['channel']}" => $e->getMessage()]);
        }

        return back()->with('status', 'We have sent a new code.');
    }

    public function showLogin(): View
    {
        return view('site.account.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);

        if (! Auth::attempt(['email' => strtolower($data['email']), 'password' => $data['password'], 'is_active' => true], $request->boolean('remember'))) {
            activity('security')->withProperties(['email' => $data['email'], 'ip' => $request->ip(), 'channel' => 'website'])->log('Failed sign-in');

            throw ValidationException::withMessages(['email' => 'These details do not match our records.']);
        }

        if (! $request->user()->hasRole(Role::Customer->value)) {
            Auth::logout();

            throw ValidationException::withMessages(['email' => 'This is a staff or driver account. Please use the admin panel or the driver app.']);
        }

        $request->session()->regenerate();
        $request->user()->forceFill(['last_login_at' => now(), 'last_login_ip' => $request->ip()])->save();

        return redirect()->intended(route($request->user()->email_verified_at ? 'site.account' : 'site.verify'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    public function showForgot(): View
    {
        return view('site.account.forgot');
    }

    public function forgot(Request $request, ResetPasswordWithCode $reset): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email']]);
        try {
            $reset->request((string) $data['email'], $request->ip());
        } catch (VerificationFailed) {
            // same response either way
        }

        return redirect()->route('site.reset', ['email' => $data['email']])
            ->with('status', 'If there is an account for this email, we have sent a code.');
    }

    public function showReset(Request $request): View
    {
        return view('site.account.reset', ['email' => $request->string('email')->limit(190)->toString()]);
    }

    public function reset(Request $request, ResetPasswordWithCode $reset): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'code' => ['required', 'string', 'max:10'],
            'password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()->uncompromised()],
        ]);

        try {
            $reset->reset((string) $data['email'], (string) $data['code'], (string) $data['password']);
        } catch (VerificationFailed $e) {
            throw ValidationException::withMessages(['code' => $e->getMessage()]);
        }

        return redirect()->route('site.login')->with('status', 'Password changed. Please sign in.');
    }

    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if (! $user->hasRole(Role::Customer->value)) {
            return redirect('/admin');
        }

        $customer = $user->email_verified_at ? $user->customer : null;
        $bookings = $customer
            ? Booking::query()->where('customer_id', $customer->id)->whereNull('return_of_id')->with('vehicleType')->latest('pickup_at')->limit(50)->get()
            : collect();

        return view('site.account.show', [
            'user' => $user,
            'upcoming' => $bookings->filter(fn (Booking $b) => $b->pickup_at->isFuture())->sortBy('pickup_at')->values(),
            'past' => $bookings->filter(fn (Booking $b) => $b->pickup_at->isPast())->values(),
            'countries' => Phone::countries(),
        ]);
    }

    public function updateProfile(Request $request, SendVerificationCode $codes): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone_country' => ['nullable', 'required_with:phone', 'string', 'size:2'],
            'phone' => ['nullable', 'string', 'max:32', (new PhoneRule)->countryField('phone_country')->mobile()],
        ]);

        $user->name = $data['name'];
        $e164 = Phone::toE164($data['phone'] ?? null, $data['phone_country'] ?? null);
        $needsCode = false;
        if ($e164 !== $user->phone) {
            $user->forceFill(['phone' => $e164, 'phone_country' => $e164 ? strtoupper((string) $data['phone_country']) : null, 'phone_verified_at' => null]);
            $needsCode = $e164 !== null;
        }
        $user->save();

        if ($needsCode) {
            try {
                $codes->handle(VerificationChannel::Sms, (string) $e164, VerificationPurpose::Verify, $user, $request->ip());
            } catch (VerificationFailed $e) {
                return back()->with('status', 'Details saved. '.$e->getMessage());
            }

            return redirect()->route('site.verify')->with('status', 'We have texted a code to your new number.');
        }

        return back()->with('status', 'Details saved.');
    }
}
