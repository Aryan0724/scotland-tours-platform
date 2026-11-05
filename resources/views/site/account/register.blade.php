<x-site.auth-card title="Create your account" intro="See all your trips in one place and book faster next time.">
    <form method="POST" action="{{ route('site.register') }}" class="stack" novalidate>
        @csrf
        <x-site.field name="name" label="Full name" autocomplete="name" required />
        <x-site.field name="email" label="Email" type="email" autocomplete="email" required help="We send a code to confirm it." />
        <x-site.phone-field :countries="$countries" />
        <x-site.field name="password" label="Password" type="password" autocomplete="new-password" required help="At least 10 characters, with letters and numbers." />
        <x-site.field name="password_confirmation" label="Password again" type="password" autocomplete="new-password" required />
        <div class="hp" aria-hidden="true"><label>Leave this empty<input name="website" tabindex="-1" autocomplete="off"></label></div>
        <label class="check"><input type="checkbox" name="accept_terms" value="1" @checked(old('accept_terms'))> I agree to the <a href="{{ url('/legal/terms') }}" target="_blank" rel="noopener">terms</a> and <a href="{{ url('/legal/privacy') }}" target="_blank" rel="noopener">privacy policy</a></label>
        @error('accept_terms')<span class="msg err">Please agree to the terms to continue.</span>@enderror
        <button class="btn lg" type="submit"><span class="label">Create account</span><svg class="arrow" aria-hidden="true"><use href="#i-arrow"/></svg></button>
        <p class="small muted">Already have an account? <a href="{{ route('site.login') }}">Sign in</a></p>
    </form>
</x-site.auth-card>
