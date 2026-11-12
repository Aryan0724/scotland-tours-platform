<x-site.auth-card title="Welcome back" intro="Sign in to access your journeys, executive bookings, or operations console.">
    <form method="POST" action="{{ route('site.login') }}" class="auth-form-stack" novalidate>
        @csrf

        <div class="auth-group">
            <label for="f-email" class="auth-label">Email address</label>
            <input id="f-email" name="email" type="email" autocomplete="email" required autofocus
                value="{{ old('email') }}"
                placeholder="admin@caledoniansovereign.co.uk"
                class="auth-input @error('email') is-invalid @enderror">
            @error('email')<span class="auth-err-msg">{{ $message }}</span>@enderror
        </div>

        <div class="auth-group">
            <div class="auth-label-row">
                <label for="f-password" class="auth-label">Password</label>
                <a href="{{ route('site.forgot') }}" class="auth-link-forgot" tabindex="5">Forgot password?</a>
            </div>
            <input id="f-password" name="password" type="password" autocomplete="current-password" required
                placeholder="Enter your password"
                class="auth-input @error('password') is-invalid @enderror">
            @error('password')<span class="auth-err-msg">{{ $message }}</span>@enderror
        </div>

        <div class="auth-remember-row">
            <label class="auth-checkbox-label">
                <input type="checkbox" name="remember" value="1" class="auth-checkbox" @checked(old('remember')) tabindex="3">
                <span>Keep me signed in on this workstation</span>
            </label>
        </div>

        <button class="btn btn-sovereign lg auth-submit-btn" type="submit" tabindex="4">
            <svg class="auth-lock-icon" width="16" height="16" aria-hidden="true"><use href="#i-lock"/></svg>
            <span class="label">Sign in to portal</span>
        </button>

        <div class="auth-footer-divider">
            <p class="auth-footer-line">
                New passenger or corporate client?
                <a href="{{ route('site.register') }}" class="auth-action-link" tabindex="6">Create an account</a>
            </p>
            <p class="auth-footer-sub">
                Booked without an account?
                <a href="{{ route('site.manage') }}" class="auth-action-link">Find your booking</a> with its reference.
            </p>
        </div>
    </form>
</x-site.auth-card>
