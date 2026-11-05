@props(['mode' => 'transfer', 'partner' => null, 'location' => null])
{{-- Quick booking form. site.js fills places and cars from the API and prices the journey live. --}}
<section class="book" id="book" aria-label="Book a journey">
    <div class="wrap">
        <form class="panel" data-quick-book data-mode="{{ $mode }}" @if ($partner) data-partner="{{ $partner }}" @endif @if ($location) data-location="{{ $location }}" @endif action="{{ route('site.book') }}" novalidate>
            <div class="tabs" role="tablist" aria-label="Journey type">
                @foreach (\App\Filament\Fabricator\PageBlocks\HeroBlock::MODES as $value => $label)
                    <button type="button" role="tab" aria-selected="{{ $value === $mode ? 'true' : 'false' }}" data-mode="{{ $value }}">{{ $label }}</button>
                @endforeach
            </div>
            <div class="fields">
                <div class="field"><label data-label-from>Pick up</label><input name="from" list="qb-places" autocomplete="off" placeholder="Airport, hotel, address or postcode" required></div>
                <div class="field" data-to-field><label>Destination</label><input name="to" list="qb-places" autocomplete="off" placeholder="Hotel, address or postcode"></div>
                <datalist id="qb-places"></datalist>
                <div class="field"><label>Pick-up date and time (UK time)</label><input name="when" type="datetime-local" required></div>
                <div class="field" data-hours-field hidden><label>Hours</label><select name="hours"><option>3</option><option selected>4</option><option>5</option><option>6</option><option value="8">Full day (8 hours)</option></select></div>
                <div class="field" data-flight-field><label>Flight number</label><input name="flight" placeholder="e.g. BA1442" autocomplete="off"></div>
                <div class="field go"><button class="btn lg" type="submit"><span class="label">Choose your car</span><svg class="arrow" aria-hidden="true"><use href="#i-arrow"/></svg></button></div>
            </div>
            <div class="row2">
                <div class="step"><span class="lbl">Passengers</span><span class="ctl"><button type="button" data-step="pax" data-d="-1" aria-label="Fewer passengers">−</button><output data-out="pax">2</output><button type="button" data-step="pax" data-d="1" aria-label="More passengers">+</button></span></div>
                <div class="step"><span class="lbl">Luggage</span><span class="ctl"><button type="button" data-step="bags" data-d="-1" aria-label="Fewer bags">−</button><output data-out="bags">2</output><button type="button" data-step="bags" data-d="1" aria-label="More bags">+</button></span></div>
                <label class="check"><input type="checkbox" name="return"> Add return journey</label>
                <div class="estimate" aria-live="polite"><span>From</span><b data-estimate>–</b></div>
            </div>
            <div class="hint">
                <span><svg aria-hidden="true"><use href="#i-fare"/></svg>Fixed price, agreed when you book</span>
                <span><svg aria-hidden="true"><use href="#i-plane"/></svg>Free waiting at the airport</span>
            </div>
            <p class="notice err" data-error hidden></p>
        </form>
    </div>
</section>
