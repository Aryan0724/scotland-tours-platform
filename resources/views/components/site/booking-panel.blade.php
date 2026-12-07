@props(['mode' => 'transfer', 'partner' => null, 'location' => null])
{{-- Quick booking form. site.js fills places and cars from the API and prices the journey live. --}}
<section class="book" id="book" aria-label="Book a journey">
    <div class="wrap">
        <form class="panel" data-quick-book data-mode="{{ $mode }}" @if ($partner) data-partner="{{ $partner }}" @endif @if ($location) data-location="{{ $location }}" @endif method="GET" action="{{ route('site.book') }}" novalidate>
            <div class="tabs" role="tablist" aria-label="Journey type">
                @foreach (\App\Filament\Fabricator\PageBlocks\HeroBlock::MODES as $value => $label)
                    <button type="button" role="tab" aria-selected="{{ $value === $mode ? 'true' : 'false' }}" data-mode="{{ $value }}">{{ $label }}</button>
                @endforeach
            </div>
            <div class="fields">
                {{-- Custom searchable place combobox – Pick up --}}
                <div class="field qb-place-wrap" data-place-wrap>
                    <label for="qb-from" data-label-from>Pick up</label>
                    <div class="qb-combo" role="combobox" aria-expanded="false" aria-haspopup="listbox">
                        <input id="qb-from" name="from" autocomplete="off"
                               placeholder="Airport, hotel, address or postcode"
                               required aria-required="true"
                               aria-autocomplete="list" aria-controls="qb-from-list">
                        <ul id="qb-from-list" class="qb-dropdown" role="listbox" aria-label="Pickup suggestions" hidden></ul>
                    </div>
                </div>

                {{-- Custom searchable place combobox – Destination --}}
                <div class="field qb-place-wrap" data-to-field>
                    <label for="qb-to">Destination</label>
                    <div class="qb-combo" role="combobox" aria-expanded="false" aria-haspopup="listbox">
                        <input id="qb-to" name="to" autocomplete="off"
                               placeholder="Hotel, address or postcode"
                               aria-autocomplete="list" aria-controls="qb-to-list">
                        <ul id="qb-to-list" class="qb-dropdown" role="listbox" aria-label="Destination suggestions" hidden></ul>
                    </div>
                </div>

                {{-- Hidden datalist kept for JS compatibility --}}
                <datalist id="qb-places"></datalist>

                <div class="field"><label for="qb-when">Date &amp; time</label><input id="qb-when" name="when" type="datetime-local" required aria-required="true"></div>
                <div class="field" data-hours-field hidden><label for="qb-hours">Hours</label>
                    <div class="qb-sel-wrap">
                        <select id="qb-hours" name="hours"><option>3</option><option selected>4</option><option>5</option><option>6</option><option value="8">Full day (8 hrs)</option></select>
                    </div>
                </div>
                <div class="field" data-flight-field><label for="qb-flight">Flight number</label><input id="qb-flight" name="flight" placeholder="e.g. BA1442" autocomplete="off"></div>
                <div class="field go"><button class="btn lg" type="submit" aria-label="Choose your car and view live fixed fares"><span class="label">Choose your car</span><svg class="arrow" aria-hidden="true"><use href="#i-arrow"/></svg></button></div>
            </div>
            <div class="row2">
                <div class="step"><span class="lbl">Passengers</span><span class="ctl"><button type="button" data-step="pax" data-d="-1" aria-label="Fewer passengers">−</button><output data-out="pax" aria-live="polite">1</output><button type="button" data-step="pax" data-d="1" aria-label="More passengers">+</button></span></div>
                <div class="step"><span class="lbl">Luggage</span><span class="ctl"><button type="button" data-step="bags" data-d="-1" aria-label="Fewer bags">−</button><output data-out="bags" aria-live="polite">1</output><button type="button" data-step="bags" data-d="1" aria-label="More bags">+</button></span></div>
                <label class="check"><input type="checkbox" name="return"> Add return journey</label>
                <div class="estimate" aria-live="polite" hidden><span class="small muted">Est. from</span> <b data-estimate></b></div>
            </div>
            <div class="hint">
                <span><svg aria-hidden="true"><use href="#i-fare"/></svg>Guaranteed fixed price</span>
                <span><svg aria-hidden="true"><use href="#i-plane"/></svg>60 mins free waiting at airport</span>
                <span><svg aria-hidden="true"><use href="#i-greet"/></svg>Free cancellation up to 24h prior</span>
            </div>
            <p class="notice err" data-error hidden></p>
        </form>
    </div>
</section>
