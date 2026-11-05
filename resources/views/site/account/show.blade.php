<x-site.shell title="My trips" noindex>
<x-site.page-head title="My trips" :intro="'Signed in as '.$user->email" :crumbs="[['Home', url('/')], ['My account', route('site.account')]]">
    <form method="POST" action="{{ route('site.logout') }}">@csrf<button class="btn ghost sm" type="submit"><span class="label">Sign out</span></button></form>
</x-site.page-head>
<section class="band" style="padding-top:36px">
    <div class="wrap split">
        <div class="stack-lg">
            @if (session('status'))<p class="notice"><svg aria-hidden="true"><use href="#i-check"/></svg><span>{{ session('status') }}</span></p>@endif
            @unless ($user->email_verified_at)
                <p class="notice warn">Confirm your email to see your trips here. <a href="{{ route('site.verify') }}">Enter your code</a></p>
            @endunless
            <div class="btnrow"><x-site.button size="lg" label="Book a new trip" :url="route('site.book')" /></div>

            <h2 class="h3">Coming up</h2>
            @forelse ($upcoming as $b)
                @include('site.account.trip', ['b' => $b])
            @empty
                <p class="muted">No trips booked yet.</p>
            @endforelse

            @if ($past->isNotEmpty())
                <h2 class="h3">Past trips</h2>
                @foreach ($past as $b) @include('site.account.trip', ['b' => $b]) @endforeach
            @endif
        </div>
        <aside class="card card-pad stack">
            <h2 class="h3">Your details</h2>
            <form method="POST" action="{{ route('site.profile') }}" class="stack" novalidate>
                @csrf
                <x-site.field name="name" label="Name" :value="$user->name" required />
                <x-site.phone-field :countries="$countries" :country="$user->phone_country ?? 'GB'" :number="$user->phone ? (new \Propaganistas\LaravelPhone\PhoneNumber($user->phone))->formatNational() : null"
                    :help="$user->phone ? ($user->phone_verified_at ? 'Confirmed.' : 'Not confirmed yet.') : 'Optional, for trip updates by text.'" />
                <button class="btn" type="submit"><span class="label">Save</span></button>
            </form>
        </aside>
    </div>
</section>
</x-site.shell>
