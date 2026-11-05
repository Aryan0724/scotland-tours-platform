<x-site.auth-card title="Enter your code" intro="We sent a code to confirm your details. It works for a few minutes.">
    @unless ($user->email_verified_at)
        <form method="POST" action="{{ route('site.verify') }}" class="stack" novalidate>
            @csrf <input type="hidden" name="channel" value="email">
            <div class="field">
                <label for="code-email">Code sent to {{ $user->email }}</label>
                <input id="code-email" name="code" class="code-input" inputmode="numeric" autocomplete="one-time-code" maxlength="8" required autofocus>
                @error('code_email')<span class="msg err">{{ $message }}</span>@enderror
            </div>
            <button class="btn" type="submit"><span class="label">Confirm email</span></button>
        </form>
        <form method="POST" action="{{ route('site.verify.resend') }}">@csrf<input type="hidden" name="channel" value="email"><button class="linklike small" type="submit">Send a new email code</button></form>
    @endunless

    @if ($user->phone && ! $user->phone_verified_at)
        <form method="POST" action="{{ route('site.verify') }}" class="stack" novalidate style="margin-top:12px">
            @csrf <input type="hidden" name="channel" value="phone">
            <div class="field">
                <label for="code-phone">Code sent by text to {{ $user->phone }}</label>
                <input id="code-phone" name="code" class="code-input" inputmode="numeric" autocomplete="one-time-code" maxlength="8" required @if ($user->email_verified_at) autofocus @endif>
                @error('code_phone')<span class="msg err">{{ $message }}</span>@enderror
            </div>
            <button class="btn" type="submit"><span class="label">Confirm mobile</span></button>
        </form>
        <form method="POST" action="{{ route('site.verify.resend') }}">@csrf<input type="hidden" name="channel" value="phone"><button class="linklike small" type="submit">Send a new text code</button></form>
        @if ($user->email_verified_at && ! $requirePhone)<p class="small"><a href="{{ route('site.account') }}">Skip for now</a></p>@endif
    @endif
</x-site.auth-card>
