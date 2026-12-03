<x-site.shell title="Page Not Found" description="The page you requested could not be found." noindex>
<x-site.page-head
    title="Page not found"
    intro="The page you are looking for may have been moved or is no longer available."
    badge="404 · Not Found"
    :crumbs="[['Home', url('/')], ['Not found', url()->current()]]"
/>

<section class="band" style="padding-block:56px">
    <div class="wrap" style="max-width:48rem">
        <div class="card card-pad stack">
            <h2 class="h3">Where would you like to go?</h2>
            <p class="muted">You can return to the home page, get an instant fare quote, or browse our main services.</p>
            <div class="btnrow">
                <a class="btn btn-sovereign" href="{{ route('site.book') }}">
                    <span class="label">Book a journey</span>
                    <svg class="arrow" aria-hidden="true"><use href="#i-arrow"/></svg>
                </a>
                <a class="btn ghost" href="{{ url('/') }}"><span class="label">Home</span></a>
                <a class="btn ghost" href="{{ url('/airports') }}"><span class="label">Airport transfers</span></a>
                <a class="btn ghost" href="{{ url('/routes') }}"><span class="label">Popular routes</span></a>
                <a class="btn ghost" href="{{ url('/tours') }}"><span class="label">Private tours</span></a>
                <a class="btn ghost" href="{{ route('site.enquiry') }}"><span class="label">Request a quote</span></a>
            </div>
        </div>
    </div>
</section>
</x-site.shell>
