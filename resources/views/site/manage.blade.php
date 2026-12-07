<x-site.shell title="Manage your booking" description="View, change, amend or cancel your Scotland Tours executive booking with live dispatch assistance." noindex>
<x-site.page-head 
    title="Manage Your Booking" 
    intro="Find your booking with its reference and email to view journey details, request flight tracking amendments, or manage cancellation with 24/7 live Edinburgh dispatch support." 
    image="images/editorial/heritage-hq.png"
    badge="Executive Self-Service Portal"
    :crumbs="[['Home', url('/')], ['Manage booking', route('site.manage')]]" 
/>

{{-- Booking Lookup Section --}}
<section class="band" style="padding-top:48px;padding-bottom:56px;background:#F9FAF8">
    <div class="wrap" data-manage data-reference="{{ $reference }}">
        <div style="max-width:38rem;margin:0 auto">
            <div class="card card-pad stack" style="background:#FFFFFF;border:1px solid rgba(22,33,42,0.1);border-top:3px solid #1E4A3B;border-radius:14px;box-shadow:0 12px 32px rgba(0,0,0,0.06);padding:28px 24px">
                <div style="margin-bottom:16px;text-align:center">
                    <span style="font-size:0.72rem;font-weight:700;letter-spacing:0.12em;text-transform:uppercase;color:#8A6D24;display:block;margin-bottom:4px">Portal Verification</span>
                    <h2 style="font-family:'Playfair Display',Georgia,serif;font-size:1.45rem;color:#16212A;margin:0 0 6px">Locate Reservation</h2>
                    <p style="font-size:0.84rem;color:#5A6860;margin:0">Enter your booking reference from your confirmation email.</p>
                </div>

                <form data-lookup novalidate>
                    <div class="grid2" style="display:grid;grid-template-columns:repeat(auto-fit, minmax(240px, 1fr));gap:14px;margin-bottom:16px">
                        <div class="field">
                            <label for="m-ref" style="font-size:0.80rem;font-weight:600;color:#16212A;margin-bottom:6px;display:block">Booking reference</label>
                            <input id="m-ref" name="reference" placeholder="e.g. ST-26-ABCDE" value="{{ $reference }}" autocomplete="off" style="text-transform:uppercase;height:46px;font-size:0.92rem;border-radius:8px;border:1px solid #DCE5DF;padding:0 12px;width:100%;box-sizing:border-box" required>
                        </div>
                        <div class="field">
                            <label for="m-email" style="font-size:0.80rem;font-weight:600;color:#16212A;margin-bottom:6px;display:block">Booking email address</label>
                            <input id="m-email" name="email" type="email" autocomplete="email" placeholder="name@example.com" style="height:46px;font-size:0.92rem;border-radius:8px;border:1px solid #DCE5DF;padding:0 12px;width:100%;box-sizing:border-box" required>
                        </div>
                    </div>
                    <p class="notice err" data-error hidden style="margin-bottom:14px;padding:10px 14px;background:#FDF2F2;border:1px solid #F8B4B4;border-radius:8px;color:#9B1C1C;font-size:0.84rem"></p>
                    <div class="btnrow" style="margin-top:6px">
                        <button class="btn lg btn-sovereign" type="submit" style="width:100%;justify-content:center;height:48px;font-size:0.95rem">
                            <span class="label">Find My Booking</span>
                            <svg class="arrow" aria-hidden="true" width="16" height="16"><use href="#i-arrow"/></svg>
                        </button>
                    </div>
                </form>
            </div>
        </div>
        <div data-booking hidden style="margin-top:32px"></div>
    </div>
</section>

{{-- 24/7 Dispatch Support Channels Matrix --}}
<section class="band" style="padding-block:64px;background:#FFFFFF">
    <div class="wrap">
        <div class="sovereign-section-head">
            <div class="sovereign-eyebrow">
                <span class="sovereign-eyebrow-line"></span>
                <span>Immediate Chauffeur Operations</span>
                <span class="sovereign-eyebrow-line"></span>
            </div>
            <h2 class="sovereign-title">24/7 Booking Amendment Channels</h2>
            <p class="sovereign-subtitle">Our Edinburgh operations desk coordinates live updates across our entire fleet with instant driver telemetry.</p>
        </div>

        <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(min(100%, 260px), 1fr));gap:20px;margin-top:36px">
            <div style="background:#F9FAF8;border:1px solid rgba(22,33,42,0.06);border-top:3px solid #1E4A3B;border-radius:12px;padding:22px 20px">
                <div style="width:40px;height:40px;border-radius:8px;background:rgba(30,74,59,0.1);color:#1E4A3B;display:flex;align-items:center;justify-content:center;margin-bottom:14px">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
                </div>
                <h3 style="font-family:'Plus Jakarta Sans',sans-serif;font-size:0.98rem;font-weight:700;color:#16212A;margin:0 0 8px">Pickup Time Adjustments</h3>
                <p style="font-size:0.82rem;line-height:1.5;color:#5A6860;margin:0">Adjust your collection time up to 2 hours before scheduled departure via portal or live telephone dispatch.</p>
            </div>

            <div style="background:#F9FAF8;border:1px solid rgba(22,33,42,0.06);border-top:3px solid #8A6D24;border-radius:12px;padding:22px 20px">
                <div style="width:40px;height:40px;border-radius:8px;background:rgba(138,109,36,0.1);color:#8A6D24;display:flex;align-items:center;justify-content:center;margin-bottom:14px">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><path d="M17.8 19.2L16 11l3.5-3.5C21 6 21.5 4 21 3c-1-.5-3 0-4.5 1.5L13 8 4.8 6.2c-.5-.1-.9.1-1.1.5l-.3.5c-.2.5-.1 1 .3 1.3L9 12l-2 3H4l-1 1 3 2 2 3 1-1v-3l3-2 3.5 5.3c.3.4.8.5 1.3.3l.5-.2c.4-.3.6-.7.5-1.2z"/></svg>
                </div>
                <h3 style="font-family:'Plus Jakarta Sans',sans-serif;font-size:0.98rem;font-weight:700;color:#16212A;margin:0 0 8px">Live Flight Radar Sync</h3>
                <p style="font-size:0.82rem;line-height:1.5;color:#5A6860;margin:0">Delayed or early commercial &amp; private FBO flights are automatically adjusted by our live radar tracking.</p>
            </div>

            <div style="background:#F9FAF8;border:1px solid rgba(22,33,42,0.06);border-top:3px solid #1E4A3B;border-radius:12px;padding:22px 20px">
                <div style="width:40px;height:40px;border-radius:8px;background:rgba(30,74,59,0.1);color:#1E4A3B;display:flex;align-items:center;justify-content:center;margin-bottom:14px">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                </div>
                <h3 style="font-family:'Plus Jakarta Sans',sans-serif;font-size:0.98rem;font-weight:700;color:#16212A;margin:0 0 8px">Vehicle Class Upgrades</h3>
                <p style="font-size:0.82rem;line-height:1.5;color:#5A6860;margin:0">Upgrade seamlessly from Executive Saloon to First Class Mercedes-Benz S-Class or V-Class 7-Seat MPV.</p>
            </div>

            <div style="background:#F9FAF8;border:1px solid rgba(22,33,42,0.06);border-top:3px solid #8A6D24;border-radius:12px;padding:22px 20px">
                <div style="width:40px;height:40px;border-radius:8px;background:rgba(138,109,36,0.1);color:#8A6D24;display:flex;align-items:center;justify-content:center;margin-bottom:14px">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                </div>
                <h3 style="font-family:'Plus Jakarta Sans',sans-serif;font-size:0.98rem;font-weight:700;color:#16212A;margin:0 0 8px">Complimentary Cancellation</h3>
                <p style="font-size:0.82rem;line-height:1.5;color:#5A6860;margin:0">100% full refund credited back to your original payment card when cancelled at least 24 hours prior to departure.</p>
            </div>
        </div>
    </div>
</section>

{{-- Manage Booking FAQs --}}
<section class="band" style="padding-block:64px;background:#F9FAF8">
    <div class="wrap" style="max-width:54rem">
        <div class="sovereign-section-head" style="margin-bottom:36px">
            <div class="sovereign-eyebrow">
                <span class="sovereign-eyebrow-line"></span>
                <span>Self-Service Help</span>
                <span class="sovereign-eyebrow-line"></span>
            </div>
            <h2 class="sovereign-title">Frequently Asked Questions</h2>
        </div>

        <div style="display:flex;flex-direction:column;gap:12px">
            <details style="background:#FFFFFF;border:1px solid rgba(22,33,42,0.08);border-radius:10px;padding:16px 20px">
                <summary style="font-weight:700;font-size:0.95rem;color:#16212A;cursor:pointer">Can I reschedule or change my pickup time?</summary>
                <p style="margin:12px 0 0;font-size:0.85rem;line-height:1.55;color:#5A6860">Yes. You can reschedule your pickup date or time up to 2 hours before the journey. If you need an immediate amendment within 2 hours, please call our dispatch desk directly{{ !empty($site['phone']) ? ' at '.$site['phone'] : '' }}.</p>
            </details>

            <details style="background:#FFFFFF;border:1px solid rgba(22,33,42,0.08);border-radius:10px;padding:16px 20px">
                <summary style="font-weight:700;font-size:0.95rem;color:#16212A;cursor:pointer">What happens if my flight to Edinburgh or Glasgow is delayed?</summary>
                <p style="margin:12px 0 0;font-size:0.85rem;line-height:1.55;color:#5A6860">Our dispatch system tracks all flight numbers in real time. We automatically adjust chauffeur arrival to match your updated landing time with complimentary waiting time included.</p>
            </details>

            <details style="background:#FFFFFF;border:1px solid rgba(22,33,42,0.08);border-radius:10px;padding:16px 20px">
                <summary style="font-weight:700;font-size:0.95rem;color:#16212A;cursor:pointer">How do cancellations and refunds work?</summary>
                <p style="margin:12px 0 0;font-size:0.85rem;line-height:1.55;color:#5A6860">Cancellations made 24 hours or more before pickup receive a 100% full refund with zero cancellation fees. Refunds are processed automatically to your original payment card.</p>
            </details>

            <details style="background:#FFFFFF;border:1px solid rgba(22,33,42,0.08);border-radius:10px;padding:16px 20px">
                <summary style="font-weight:700;font-size:0.95rem;color:#16212A;cursor:pointer">Can I request a child safety seat or extra luggage vehicle?</summary>
                <p style="margin:12px 0 0;font-size:0.85rem;line-height:1.55;color:#5A6860">Yes. We supply ISOFIX infant, child, and booster seats at no extra charge upon request. For oversized golf tour baggage, our Mercedes-Benz V-Class MPVs accommodate up to 7 large cases and 7 tour golf bags.</p>
            </details>
        </div>
    </div>
</section>

{{-- Direct Contact & Special Request Form on Manage Page --}}
<section class="band" style="padding-block:64px;background:#FFFFFF">
    <div class="wrap" style="max-width:54rem">
        <x-site.enquiry-form 
            heading="Request Booking Amendment or Special Request" 
            intro="Need to modify your destination, add additional passenger stops, or update child seat arrangements? Send our Edinburgh dispatch team a direct note." 
            service="manage" 
        />
    </div>
</section>

{{-- 24/7 Live Dispatch Emergency CTA Band --}}
<section class="cta-band" style="background:#0C1E16;color:#FFFFFF;padding-block:54px 48px;border-top:1px solid rgba(212,175,55,0.3)">
    <div class="wrap" style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:24px">
        <div style="max-width:34rem">
            <span style="font-size:0.72rem;font-weight:700;letter-spacing:0.12em;text-transform:uppercase;color:#D4AF37;display:block;margin-bottom:6px">Urgent Chauffeur Assistance</span>
            <h2 style="font-family:'Playfair Display',Georgia,serif;font-size:clamp(1.6rem, 3.5vw, 2.2rem);color:#FFFFFF;margin:0 0 8px">Need Immediate Dispatch Help?</h2>
            <p style="font-size:0.88rem;color:#C0D0C6;line-height:1.5;margin:0">Our operations supervisors are on duty 24 hours a day, 7 days a week across Edinburgh, Glasgow, and all Scottish FBO terminals.</p>
        </div>
        <div style="display:flex;flex-wrap:wrap;align-items:center;gap:12px">
            @if (!empty($site['phone']))
                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $site['phone']) }}" class="btn btn-sovereign" style="padding:12px 24px;font-size:0.92rem;height:48px">
                    <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" style="margin-right:8px;flex-shrink:0"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                    <span>Call {{ $site['phone'] }}</span>
                </a>
            @endif
            @if (!empty($site['whatsapp_clean']))
                <a href="https://wa.me/{{ $site['whatsapp_clean'] }}?text=Hello%20Scotland%20Tours%20Concierge" target="_blank" rel="noopener noreferrer" class="btn ghost lg" style="border:1px solid #25D366;color:#25D366;padding:12px 22px;height:48px;display:inline-flex;align-items:center;gap:8px">
                    <svg width="18" height="18" aria-hidden="true" fill="currentColor"><use href="#i-whatsapp"/></svg>
                    <span>WhatsApp Concierge</span>
                </a>
            @endif
        </div>
    </div>
</section>
</x-site.shell>
