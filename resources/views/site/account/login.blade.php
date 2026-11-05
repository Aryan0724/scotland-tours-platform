<x-site.auth-card title="Sign in">
    <form method="POST" action="{{ route('site.login') }}" class="stack" novalidate>
        @csrf
        <x-site.field name="email" label="Email" type="email" autocomplete="email" required autofocus />
        <x-site.field name="password" label="Password" type="password" autocomplete="current-password" required />
        <label class="check"><input type="checkbox" name="remember" value="1"> Keep me signed in</label>
        <button class="btn lg" type="submit"><span class="label">Sign in</span><svg class="arrow" aria-hidden="true"><use href="#i-arrow"/></svg></button>
        <p class="small muted"><a href="{{ route('site.forgot') }}">Forgotten your password?</a> · <a href="{{ route('site.register') }}">Create an account</a></p>
        <p class="small muted">Booked without an account? <a href="{{ route('site.manage') }}">Find your booking</a> with its reference.</p>
    </form>
</x-site.auth-card>
