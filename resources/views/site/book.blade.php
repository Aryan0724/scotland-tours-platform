<x-site.shell title="Book a car" description="Book an airport transfer or chauffeur car in Scotland with a fixed price.">
<section class="pagehead">
    <div class="wrap">
        <x-site.crumbs :items="[['Home', url('/')], ['Book a journey', route('site.book')]]" />
        <h1>Book your journey</h1>
        @if ($partner)<p>Booking with <b>{{ $partner['name'] }}</b>.</p>@endif
        <ol class="steps" id="steps">
            @foreach (['Journey', 'Car', 'Extras', 'Your details', 'Payment'] as $i => $label)
                <li data-s="{{ $i }}"><button type="button"><b>{{ $i + 1 }}</b>{{ $label }}</button></li>
            @endforeach
        </ol>
    </div>
</section>

<section class="band" style="padding-top:36px">
    <div class="wrap split">
        <form id="flow" class="stack-lg" novalidate
              data-prefill='@json($prefill)' data-partner="{{ $partner['slug'] ?? '' }}" data-max-pax="{{ $maxPassengers }}" data-customer='@json($customer)'>

            <fieldset class="card card-pad stack" data-step="0">
                <legend class="h3">Where and when</legend>
                <div class="chips" role="radiogroup" aria-label="Journey type">
                    <button type="button" class="chip" data-mode="transfer" aria-pressed="true">Airport or one-way transfer</button>
                    <button type="button" class="chip" data-mode="hourly" aria-pressed="false">By the hour</button>
                </div>
                <div class="grid2">
                    <div class="field"><label for="b-from">Pick up</label><input id="b-from" data-place="pickup" list="b-places" autocomplete="off" placeholder="Airport, hotel, address or postcode"><span class="help" data-place-help="pickup"></span></div>
                    <div class="field" id="b-toF"><label for="b-to">Drop off</label><input id="b-to" data-place="dropoff" list="b-places" autocomplete="off" placeholder="Hotel, address or postcode"><span class="help" data-place-help="dropoff"></span></div>
                    <datalist id="b-places"></datalist>
                    <div class="field"><label for="b-when">Pick-up date and time (UK time)</label><input id="b-when" type="datetime-local"></div>
                    <div class="field" id="b-flightF"><label for="b-flight">Flight number</label><input id="b-flight" placeholder="e.g. BA1442" autocomplete="off"><span class="help">We track it and adjust if you land early or late.</span></div>
                    <div class="field" id="b-hoursF" hidden><label for="b-hours">Hours</label><select id="b-hours"><option>3</option><option selected>4</option><option>5</option><option>6</option><option>7</option><option value="8">Full day (8 hours)</option></select></div>
                </div>
                <div class="row2" style="padding:0">
                    <div class="step"><span class="lbl">Passengers</span><span class="ctl"><button type="button" data-n="pax" data-d="-1" aria-label="Fewer passengers">−</button><output id="b-pax">2</output><button type="button" data-n="pax" data-d="1" aria-label="More passengers">+</button></span></div>
                    <div class="step"><span class="lbl">Large cases</span><span class="ctl"><button type="button" data-n="bags" data-d="-1" aria-label="Fewer cases">−</button><output id="b-bags">2</output><button type="button" data-n="bags" data-d="1" aria-label="More cases">+</button></span></div>
                    <label class="check" for="b-ret" id="b-retL"><input type="checkbox" id="b-ret"> Add a return journey</label>
                </div>
                <div class="grid2" id="b-retF" hidden>
                    <div class="field"><label for="b-retWhen">Return pick-up (UK time)</label><input id="b-retWhen" type="datetime-local"></div>
                    <div class="field"><label for="b-retFlight">Return flight number</label><input id="b-retFlight" placeholder="Optional"></div>
                </div>
                <p class="notice warn" data-msg="0" hidden></p>
                <div class="btnrow"><button class="btn lg" type="button" data-next><span class="label">Choose your car</span><svg class="arrow" aria-hidden="true"><use href="#i-arrow"/></svg></button></div>
            </fieldset>

            <fieldset class="stack" data-step="1" hidden style="border:0;padding:0;margin:0">
                <legend class="h3">Choose your car</legend>
                <div class="choices" id="cars" aria-live="polite"></div>
                <p class="notice warn" data-msg="1" hidden></p>
                <div class="btnrow"><button class="btn ghost" type="button" data-back><svg aria-hidden="true"><use href="#i-back"/></svg><span class="label">Back</span></button><button class="btn lg" type="button" data-next><span class="label">Continue to extras</span><svg class="arrow" aria-hidden="true"><use href="#i-arrow"/></svg></button></div>
            </fieldset>

            <fieldset class="card card-pad stack" data-step="2" hidden>
                <legend class="h3">Add extras</legend>
                <div class="extras" id="extras"></div>
                <div class="btnrow"><button class="btn ghost" type="button" data-back><svg aria-hidden="true"><use href="#i-back"/></svg><span class="label">Back</span></button><button class="btn lg" type="button" data-next><span class="label">Continue to your details</span><svg class="arrow" aria-hidden="true"><use href="#i-arrow"/></svg></button></div>
            </fieldset>

            <fieldset class="card card-pad stack" data-step="3" hidden>
                <legend class="h3">Your details</legend>
                @guest<p class="small muted">Have an account? <a href="{{ route('site.login') }}">Sign in</a> to see this trip under My trips.</p>@endguest
                <div class="grid2">
                    <div class="field"><label for="d-name">Full name <span class="req">*</span></label><input id="d-name" autocomplete="name"></div>
                    <div class="field"><label for="d-email">Email <span class="req">*</span></label><input id="d-email" type="email" autocomplete="email"><span class="help">Your confirmation and receipt go here.</span></div>
                    <div class="field"><label for="d-phone">Mobile number <span class="req">*</span></label><input id="d-phone" type="tel" autocomplete="tel" placeholder="+44 7400 123456"><span class="help">For updates and your driver's call on arrival.</span></div>
                    <div class="field"><label for="d-lead">Lead passenger, if someone else</label><input id="d-lead" placeholder="Name on the name board"></div>
                </div>
                <div class="field"><label for="d-notes">Notes for your driver</label><textarea id="d-notes" placeholder="Accessibility needs, a quiet ride, golf clubs"></textarea></div>
                <p class="notice warn" data-msg="3" hidden></p>
                <div class="btnrow"><button class="btn ghost" type="button" data-back><svg aria-hidden="true"><use href="#i-back"/></svg><span class="label">Back</span></button><button class="btn lg" type="button" data-next><span class="label">Continue to payment</span><svg class="arrow" aria-hidden="true"><use href="#i-arrow"/></svg></button></div>
            </fieldset>

            <fieldset class="card card-pad stack" data-step="4" hidden>
                <legend class="h3">Payment</legend>
                <div class="field"><label for="p-promo">Promo code</label>
                    <div style="display:flex;gap:8px"><input id="p-promo" placeholder="e.g. WELCOME10" autocomplete="off" style="text-transform:uppercase"><button class="btn ghost" type="button" id="p-apply"><span class="label">Apply</span></button></div>
                    <span class="msg" id="p-msg" aria-live="polite"></span></div>
                <div class="choices" id="pay"></div>
                <div id="stripe-element" hidden></div>
                <label class="check"><input type="checkbox" id="p-terms"> I agree to the <a href="{{ url('/legal/terms') }}" target="_blank" rel="noopener">booking terms</a> and cancellation policy</label>
                <p class="notice err" data-msg="4" hidden></p>
                <div class="btnrow"><button class="btn ghost" type="button" data-back><svg aria-hidden="true"><use href="#i-back"/></svg><span class="label">Back</span></button><button class="btn lg" type="button" id="payBtn"><span class="label">Confirm booking</span><svg class="arrow" aria-hidden="true"><use href="#i-arrow"/></svg></button></div>
            </fieldset>
        </form>

        <section id="done" class="card card-pad stack-lg" hidden aria-live="polite"></section>

        <aside class="card card-pad sum sticky" id="summary" aria-label="Booking summary">
            <h2>Your booking</h2>
            <dl id="sumDl"></dl>
            <ul class="lines" id="sumLines"></ul>
            <div class="total"><span>Total</span><b id="sumTotal">–</b></div>
            <div class="vatline" id="sumVat"></div>
            <p class="small muted" style="margin-top:14px">Fixed price. The fare you see is the fare you pay.</p>
        </aside>
    </div>
</section>
@push('scripts')
    @if (config('scotland.payments.gateway') === 'stripe')<script src="https://js.stripe.com/v3/" defer></script>@endif
@endpush
</x-site.shell>
