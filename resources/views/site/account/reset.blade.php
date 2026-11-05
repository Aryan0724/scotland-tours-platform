<x-site.auth-card title="Choose a new password">
    <form method="POST" action="{{ route('site.reset') }}" class="stack" novalidate>
        @csrf
        <x-site.field name="email" label="Email" type="email" :value="$email" required />
        <div class="field"><label for="f-code">Code from the email</label><input id="f-code" name="code" class="code-input" inputmode="numeric" autocomplete="one-time-code" maxlength="8" required autofocus>
            @error('code')<span class="msg err">{{ $message }}</span>@enderror</div>
        <x-site.field name="password" label="New password" type="password" autocomplete="new-password" required help="At least 10 characters, with letters and numbers." />
        <x-site.field name="password_confirmation" label="New password again" type="password" autocomplete="new-password" required />
        <button class="btn lg" type="submit"><span class="label">Change password</span></button>
    </form>
</x-site.auth-card>
