@props(['heading' => null, 'intro' => null, 'service' => null, 'subject' => null])
<div class="sovereign-enquiry-card">
    <div class="enquiry-card-header">
        <div class="sovereign-eyebrow">
            <span>Round-the-Clock Chauffeur Dispatch</span>
        </div>
        <h2 class="sovereign-title">{{ $heading ?? 'Ask About Your Date' }}</h2>
        <p class="sovereign-subtitle">{{ $intro ?? 'Share your journey requirements below. Our Edinburgh coordinators review vehicle staging and provide a guaranteed fixed quotation within an hour.' }}</p>
    </div>

    <div class="enquiry-layout-grid">
        <form class="enquiry-form-body stack" data-enquiry novalidate>
            <div class="grid2 enquiry-fields-grid">
                <div class="field enquiry-field">
                    <label for="eq-name">Full name <span class="req">*</span></label>
                    <div class="input-wrap">
                        <svg class="field-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        <input id="eq-name" name="name" autocomplete="name" placeholder="e.g. Alistair Campbell" required>
                    </div>
                </div>

                <div class="field enquiry-field">
                    <label for="eq-email">Email address <span class="req">*</span></label>
                    <div class="input-wrap">
                        <svg class="field-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                        <input id="eq-email" name="email" type="email" autocomplete="email" placeholder="e.g. alistair@example.co.uk" required>
                    </div>
                </div>

                <div class="field enquiry-field">
                    <label for="eq-phone">Phone number</label>
                    <div class="input-wrap">
                        <svg class="field-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                        <input id="eq-phone" name="phone" type="tel" autocomplete="tel" placeholder="+44 7700 900077">
                    </div>
                </div>

                <div class="field enquiry-field">
                    <label for="eq-service">Service category</label>
                    <div class="input-wrap select-wrap">
                        <svg class="field-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                        <select id="eq-service" name="service">
                            <option value="">Select journey category</option>
                            @foreach (\App\Domain\Crm\Enums\LeadService::cases() as $case)
                                <option value="{{ $case->value }}" @selected($service === $case->value)>{{ $case->getLabel() }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="field enquiry-field">
                    <label for="eq-date">Travel date</label>
                    <div class="input-wrap">
                        <svg class="field-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                        <input id="eq-date" name="travel_date" type="date">
                    </div>
                </div>

                <div class="field enquiry-field">
                    <label for="eq-pax">Party size (passengers)</label>
                    <div class="input-wrap">
                        <svg class="field-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        <input id="eq-pax" name="passengers" type="number" min="1" max="500" placeholder="e.g. 4 passengers">
                    </div>
                </div>
            </div>

            <div class="field enquiry-field full-width">
                <label for="eq-msg">Itinerary, vehicle preferences &amp; timings <span class="req">*</span></label>
                <textarea id="eq-msg" name="message" rows="4" placeholder="Detail your ceremony venue, flight times, multi-day stops, or luggage requirements..." required>{{ $subject ? "I'm interested in: {$subject}\n\n" : '' }}</textarea>
            </div>

            <div class="hp" aria-hidden="true">
                <label>Leave this empty<input name="website" tabindex="-1" autocomplete="off"></label>
            </div>

            <p class="notice err" data-error hidden></p>

            <div class="btnrow enquiry-action-bar">
                <button class="btn btn-sovereign-submit" type="submit">
                    <span class="label">Send Concierge Request</span>
                    <svg class="arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                </button>
                <div class="enquiry-sla-badge">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    <span>Guaranteed reply under <strong>60 minutes</strong></span>
                </div>
            </div>

            <div class="enquiry-success-notice" data-done hidden>
                <div class="success-icon-box">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                </div>
                <div>
                    <h4>Enquiry Received with Priority</h4>
                    <p>Thank you. Your request is with our Edinburgh dispatch desk. A controller will review vehicle staging and email your quotation shortly.</p>
                </div>
            </div>
        </form>

        <aside class="enquiry-sidebar">
            <div class="concierge-trust-card">
                <div class="concierge-card-header">
                    <span class="concierge-badge">Priority Desk</span>
                    <h3 class="concierge-title">Direct Concierge Channels</h3>
                    <p class="concierge-subtitle">Need an immediate answer or late-night airport pickup? Speak directly with an Edinburgh route controller.</p>
                </div>

                <div class="concierge-channels">
                    <a href="tel:+441315550199" class="concierge-channel-item">
                        <div class="channel-icon-box phone">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                        </div>
                        <div class="channel-info">
                            <span class="channel-label">24/7 Telephone Hotline</span>
                            <span class="channel-value">+44 131 555 0199</span>
                            <span class="channel-note">Live controller, zero automated menus</span>
                        </div>
                    </a>

                    <a href="https://wa.me/441315550199" target="_blank" rel="noopener noreferrer" class="concierge-channel-item">
                        <div class="channel-icon-box whatsapp">
                            <svg viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.301-.15-1.78-.878-2.056-.979-.276-.1-.476-.15-.677.15-.2.301-.777.979-.953 1.18-.175.201-.351.226-.652.075-.301-.15-1.27-.468-2.42-1.493-.895-.798-1.5-1.783-1.676-2.084-.175-.301-.019-.464.132-.614.136-.135.301-.351.452-.527.15-.175.201-.301.301-.501.101-.2.05-.376-.025-.526-.075-.15-.677-1.63-.928-2.232-.244-.588-.493-.508-.677-.518-.175-.008-.376-.01-.577-.01-.2 0-.527.075-.803.376-.276.301-1.053 1.028-1.053 2.508 0 1.48 1.079 2.909 1.229 3.109.15.2 2.123 3.242 5.143 4.547.719.311 1.28.497 1.718.636.722.23 1.378.197 1.898.12.579-.087 1.78-.727 2.03-1.43.251-.702.251-1.304.176-1.43-.076-.126-.277-.201-.578-.351z"/></svg>
                        </div>
                        <div class="channel-info">
                            <span class="channel-label">WhatsApp Concierge</span>
                            <span class="channel-value">Instant Chat Dispatch</span>
                            <span class="channel-note">Average response &lt; 5 minutes</span>
                        </div>
                    </a>

                    <div class="concierge-channel-item static">
                        <div class="channel-icon-box pin">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                        </div>
                        <div class="channel-info">
                            <span class="channel-label">Executive Headquarters</span>
                            <span class="channel-value">24 Charlotte Square</span>
                            <span class="channel-note">Edinburgh New Town, EH2 4ET</span>
                        </div>
                    </div>
                </div>

                <div class="concierge-guarantees-list">
                    <div class="guarantee-row">
                        <span class="check-bullet">★</span>
                        <span>Guaranteed fixed tariff inclusive of VAT &amp; Scottish tolls</span>
                    </div>
                    <div class="guarantee-row">
                        <span class="check-bullet">★</span>
                        <span>Licensed Scottish Private Hire Vehicles &amp; RoSPA drivers</span>
                    </div>
                    <div class="guarantee-row">
                        <span class="check-bullet">★</span>
                        <span>Complimentary cancellation up to 24 hours before travel</span>
                    </div>
                </div>
            </div>
        </aside>
    </div>
</div>
