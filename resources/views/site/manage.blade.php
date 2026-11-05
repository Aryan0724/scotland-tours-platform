<x-site.shell title="Manage your booking" description="View, change or cancel your Scotland Tours booking." noindex>
<x-site.page-head title="Manage your booking" intro="Find your booking with its reference and the email you booked with." :crumbs="[['Home', url('/')], ['Manage booking', route('site.manage')]]" />
<section class="band" style="padding-top:36px">
    <div class="wrap" data-manage data-reference="{{ $reference }}">
        <form class="card card-pad stack" data-lookup novalidate style="max-width:36rem">
            <div class="grid2">
                <div class="field"><label for="m-ref">Booking reference</label><input id="m-ref" name="reference" placeholder="ST-26-ABCDE" value="{{ $reference }}" autocomplete="off" style="text-transform:uppercase" required></div>
                <div class="field"><label for="m-email">Email</label><input id="m-email" name="email" type="email" autocomplete="email" required></div>
            </div>
            <p class="notice err" data-error hidden></p>
            <div class="btnrow"><button class="btn lg" type="submit"><span class="label">Find my booking</span><svg class="arrow" aria-hidden="true"><use href="#i-arrow"/></svg></button></div>
        </form>
        <div data-booking hidden></div>
    </div>
</section>
</x-site.shell>
