<x-site.shell title="Booking confirmed" noindex>
<x-site.page-head title="Thank you" :crumbs="[['Home', url('/')], ['Booking', route('site.book')]]" />
<section class="band"><div class="wrap">
    <div class="card card-pad stack" data-confirm-poll data-reference="{{ $reference }}">
        <p data-state>We are confirming your payment. This usually takes a few seconds…</p>
        <div class="btnrow"><a class="btn" href="{{ route('site.manage', ['ref' => $reference]) }}"><span class="label">View your booking</span><svg class="arrow" aria-hidden="true"><use href="#i-arrow"/></svg></a></div>
    </div>
</div></section>
</x-site.shell>
