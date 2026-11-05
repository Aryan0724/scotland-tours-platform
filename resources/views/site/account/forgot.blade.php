<x-site.auth-card title="Reset your password" intro="Enter your email and we will send you a code.">
    <form method="POST" action="{{ route('site.forgot') }}" class="stack" novalidate>
        @csrf
        <x-site.field name="email" label="Email" type="email" autocomplete="email" required autofocus />
        <button class="btn lg" type="submit"><span class="label">Send code</span></button>
    </form>
</x-site.auth-card>
