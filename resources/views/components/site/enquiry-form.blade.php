@props(['heading' => null, 'intro' => null, 'service' => null, 'subject' => null])
<form class="card card-pad stack" data-enquiry novalidate>
    @if ($heading)<h2 class="h3">{{ $heading }}</h2>@endif
    @if ($intro)<p class="muted">{{ $intro }}</p>@endif
    <div class="grid2">
        <div class="field"><label for="eq-name">Your name <span class="req">*</span></label><input id="eq-name" name="name" autocomplete="name" required></div>
        <div class="field"><label for="eq-email">Email <span class="req">*</span></label><input id="eq-email" name="email" type="email" autocomplete="email" required></div>
        <div class="field"><label for="eq-phone">Phone</label><input id="eq-phone" name="phone" type="tel" autocomplete="tel"></div>
        <div class="field"><label for="eq-service">What is it for?</label>
            <select id="eq-service" name="service">
                <option value="">Choose</option>
                @foreach (\App\Domain\Crm\Enums\LeadService::cases() as $case)<option value="{{ $case->value }}" @selected($service === $case->value)>{{ $case->getLabel() }}</option>@endforeach
            </select></div>
        <div class="field"><label for="eq-date">Date</label><input id="eq-date" name="travel_date" type="date"></div>
        <div class="field"><label for="eq-pax">Number of people</label><input id="eq-pax" name="passengers" type="number" min="1" max="500"></div>
    </div>
    <div class="field"><label for="eq-msg">Tell us what you have in mind <span class="req">*</span></label><textarea id="eq-msg" name="message" rows="5" required>{{ $subject ? "I'm interested in: {$subject}\n\n" : '' }}</textarea></div>
    <div class="hp" aria-hidden="true"><label>Leave this empty<input name="website" tabindex="-1" autocomplete="off"></label></div>
    <p class="notice err" data-error hidden></p>
    <div class="btnrow"><button class="btn lg" type="submit"><span class="label">Send enquiry</span><svg class="arrow" aria-hidden="true"><use href="#i-arrow"/></svg></button><span class="small muted">We usually reply within an hour.</span></div>
    <div class="notice" data-done hidden><svg aria-hidden="true"><use href="#i-check"/></svg><span>Thank you. We have your enquiry and will be in touch shortly.</span></div>
</form>
