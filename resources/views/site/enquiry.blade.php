<x-site.shell title="Request a Bespoke Chauffeur Quote" description="Request a bespoke fixed quotation for private Highland tours, golf transfers to St Andrews, weddings, and corporate chauffeur travel across Scotland.">
<x-site.page-head 
    title="Request a Bespoke Quotation" 
    intro="Private Highland tours, golf transfers to St Andrews, ceremonial wedding fleets, and VIP corporate travel across Scotland. Receive an itemised, fixed-tariff quotation during dispatch hours." 
    image="images/editorial/glencoe-tour.png"
    badge="Bespoke Chauffeur Planning"
    :crumbs="[['Home', url('/')], ['Request a quote', route('site.enquiry')]]" 
/>

{{-- Interactive Quotation Form --}}
<section id="quote-form" class="band" style="padding-block:48px 56px;background:#F9FAF8;border-bottom:1px solid #ECEEEA">
    <div class="wrap" style="max-width:56rem">
        <x-site.enquiry-form 
            :service="$service" 
            :subject="$subject" 
            heading="Submit Your Journey Specification" 
            intro="Provide your travel dates, vehicle preference, and custom itinerary. Our Edinburgh dispatch team reviews vehicle staging and provides tailored itemised quotations promptly." 
        />
    </div>
</section>

{{-- 4-Card Quotation Guarantees --}}
<section class="band" style="padding-block:54px;background:#FFFFFF;border-bottom:1px solid #ECEEEA">
    <div class="wrap">
        <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(min(100%, 250px), 1fr));gap:20px">
            <div style="background:#F9FAF8;border:1px solid rgba(22,33,42,0.06);border-top:3px solid #1E4A3B;border-radius:12px;padding:22px 18px">
                <div style="width:38px;height:38px;border-radius:8px;background:rgba(30,74,59,0.1);color:#1E4A3B;display:flex;align-items:center;justify-content:center;margin-bottom:12px">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                </div>
                <h3 style="font-family:'Plus Jakarta Sans',sans-serif;font-size:0.95rem;font-weight:700;color:#16212A;margin:0 0 6px">Guaranteed Fixed Tariffs</h3>
                <p style="font-size:0.80rem;line-height:1.5;color:#5A6860;margin:0">Transparent quotes inclusive of VAT, road tolls, and flight radar tracking with zero surprise surcharges.</p>
            </div>

            <div style="background:#F9FAF8;border:1px solid rgba(22,33,42,0.06);border-top:3px solid #8A6D24;border-radius:12px;padding:22px 18px">
                <div style="width:38px;height:38px;border-radius:8px;background:rgba(138,109,36,0.1);color:#8A6D24;display:flex;align-items:center;justify-content:center;margin-bottom:12px">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                </div>
                <h3 style="font-family:'Plus Jakarta Sans',sans-serif;font-size:0.95rem;font-weight:700;color:#16212A;margin:0 0 6px">Guaranteed Vehicle Model</h3>
                <p style="font-size:0.80rem;line-height:1.5;color:#5A6860;margin:0">Brand-new Mercedes-Benz S-Class, E-Class, V-Class, and Range Rover Autobiography fleet.</p>
            </div>

            <div style="background:#F9FAF8;border:1px solid rgba(22,33,42,0.06);border-top:3px solid #1E4A3B;border-radius:12px;padding:22px 18px">
                <div style="width:38px;height:38px;border-radius:8px;background:rgba(30,74,59,0.1);color:#1E4A3B;display:flex;align-items:center;justify-content:center;margin-bottom:12px">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
                </div>
                <h3 style="font-family:'Plus Jakarta Sans',sans-serif;font-size:0.95rem;font-weight:700;color:#16212A;margin:0 0 6px">60 Mins Airport Waiting</h3>
                <p style="font-size:0.80rem;line-height:1.5;color:#5A6860;margin:0">Complimentary 60 minutes waiting time on all commercial &amp; private FBO airport flight arrivals.</p>
            </div>

            <div style="background:#F9FAF8;border:1px solid rgba(22,33,42,0.06);border-top:3px solid #8A6D24;border-radius:12px;padding:22px 18px">
                <div style="width:38px;height:38px;border-radius:8px;background:rgba(138,109,36,0.1);color:#8A6D24;display:flex;align-items:center;justify-content:center;margin-bottom:12px">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                </div>
                <h3 style="font-family:'Plus Jakarta Sans',sans-serif;font-size:0.95rem;font-weight:700;color:#16212A;margin:0 0 6px">RoSPA Gold Chauffeurs</h3>
                <p style="font-size:0.80rem;line-height:1.5;color:#5A6860;margin:0">Council-licensed, PVG-checked, uniformed drivers signed to strict client confidentiality NDAs.</p>
            </div>
        </div>
    </div>
</section>

{{-- Fleet Showcase Preview on Quote Page --}}
<section class="band" style="padding-block:64px;background:#FFFFFF">
    <div class="wrap">
        <div class="sovereign-section-head">
            <div class="sovereign-eyebrow">
                <span class="sovereign-eyebrow-line"></span>
                <span>Executive Vehicles</span>
                <span class="sovereign-eyebrow-line"></span>
            </div>
            <h2 class="sovereign-title">Vehicles Available for Your Quote</h2>
            <p class="sovereign-subtitle">Showroom-maintained, Wi-Fi equipped luxury saloons, SUVs and passenger lounges.</p>
        </div>

        <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(min(100%, 250px), 1fr));gap:20px;margin-top:36px">
            <div style="background:#F9FAF8;border:1px solid #ECEEEA;border-radius:12px;overflow:hidden">
                <div style="height:170px;overflow:hidden;position:relative">
                    <x-site.frame :image="\App\Support\Site\SiteData::fleetImageUrl('images/landing/fleet-eclass.jpg', 'Mercedes-Benz E-Class', 'Executive Saloon')" scene="car1" alt="Mercedes-Benz E-Class" eager style="width:100%;height:100%;object-fit:cover" />
                    <span style="position:absolute;top:10px;right:10px;background:#16212A;color:#FFFFFF;font-size:0.62rem;font-weight:700;padding:3px 7px;border-radius:4px;text-transform:uppercase">Executive Saloon</span>
                </div>
                <div style="padding:16px">
                    <h3 style="font-size:0.95rem;font-weight:700;color:#16212A;margin:0 0 4px">Mercedes-Benz E-Class</h3>
                    <p style="font-size:0.78rem;color:#5A6860;margin:0 0 8px">Discreet executive saloon for corporate transfers &amp; airport arrivals.</p>
                    <span style="font-size:0.72rem;font-weight:600;color:#1E4A3B">3 Passengers · 2 Large Cases</span>
                </div>
            </div>

            <div style="background:#F9FAF8;border:1px solid #ECEEEA;border-radius:12px;overflow:hidden">
                <div style="height:170px;overflow:hidden;position:relative">
                    <x-site.frame :image="\App\Support\Site\SiteData::fleetImageUrl('images/landing/fleet-sclass.jpg', 'Mercedes-Benz S-Class LWB', 'First Class Saloon')" scene="car1" alt="Mercedes-Benz S-Class" eager style="width:100%;height:100%;object-fit:cover" />
                    <span style="position:absolute;top:10px;right:10px;background:#8A6D24;color:#FFFFFF;font-size:0.62rem;font-weight:700;padding:3px 7px;border-radius:4px;text-transform:uppercase">First Class Saloon</span>
                </div>
                <div style="padding:16px">
                    <h3 style="font-size:0.95rem;font-weight:700;color:#16212A;margin:0 0 4px">Mercedes-Benz S-Class LWB</h3>
                    <p style="font-size:0.78rem;color:#5A6860;margin:0 0 8px">Flagship First Class saloon with executive reclining leather &amp; Burmester sound.</p>
                    <span style="font-size:0.72rem;font-weight:600;color:#1E4A3B">3 Passengers · 2 Large Cases</span>
                </div>
            </div>

            <div style="background:#F9FAF8;border:1px solid #ECEEEA;border-radius:12px;overflow:hidden">
                <div style="height:170px;overflow:hidden;position:relative">
                    <x-site.frame :image="\App\Support\Site\SiteData::fleetImageUrl('images/landing/fleet-vclass.jpg', 'Mercedes-Benz V-Class', 'Executive MPV')" scene="car2" alt="Mercedes-Benz V-Class" eager style="width:100%;height:100%;object-fit:cover" />
                    <span style="position:absolute;top:10px;right:10px;background:#1E4A3B;color:#FFFFFF;font-size:0.62rem;font-weight:700;padding:3px 7px;border-radius:4px;text-transform:uppercase">Executive MPV</span>
                </div>
                <div style="padding:16px">
                    <h3 style="font-size:0.95rem;font-weight:700;color:#16212A;margin:0 0 4px">Mercedes-Benz V-Class</h3>
                    <p style="font-size:0.78rem;color:#5A6860;margin:0 0 8px">Conference lounge holding up to 7 passengers with massive golf bag luggage space.</p>
                    <span style="font-size:0.72rem;font-weight:600;color:#1E4A3B">7 Passengers · 7 Tour Bags</span>
                </div>
            </div>

            <div style="background:#F9FAF8;border:1px solid #ECEEEA;border-radius:12px;overflow:hidden">
                <div style="height:170px;overflow:hidden;position:relative">
                    <x-site.frame :image="\App\Support\Site\SiteData::fleetImageUrl('images/landing/fleet-rangerover.jpg', 'Range Rover Autobiography', 'Highland Estate SUV')" scene="car2" alt="Range Rover Autobiography" eager style="width:100%;height:100%;object-fit:cover" />
                    <span style="position:absolute;top:10px;right:10px;background:#16212A;color:#FFFFFF;font-size:0.62rem;font-weight:700;padding:3px 7px;border-radius:4px;text-transform:uppercase">Highland Estate SUV</span>
                </div>
                <div style="padding:16px">
                    <h3 style="font-size:0.95rem;font-weight:700;color:#16212A;margin:0 0 4px">Range Rover Autobiography</h3>
                    <p style="font-size:0.78rem;color:#5A6860;margin:0 0 8px">All-terrain luxury 4x4 suited for Glen Coe, Skye, and remote Highland sporting lodges.</p>
                    <span style="font-size:0.72rem;font-weight:600;color:#1E4A3B">4 Passengers · 4 Large Cases</span>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- Quotation FAQs --}}
<section class="band" style="padding-block:64px;background:#F9FAF8">
    <div class="wrap" style="max-width:54rem">
        <div class="sovereign-section-head" style="margin-bottom:36px">
            <div class="sovereign-eyebrow">
                <span class="sovereign-eyebrow-line"></span>
                <span>Quotation Guidance</span>
                <span class="sovereign-eyebrow-line"></span>
            </div>
            <h2 class="sovereign-title">Quotation &amp; Booking FAQ</h2>
        </div>

        <div style="display:flex;flex-direction:column;gap:12px">
            <details style="background:#FFFFFF;border:1px solid rgba(22,33,42,0.08);border-radius:10px;padding:16px 20px">
                <summary style="font-weight:700;font-size:0.95rem;color:#16212A;cursor:pointer">How quickly will I receive my quotation?</summary>
                <p style="margin:12px 0 0;font-size:0.85rem;line-height:1.55;color:#5A6860">During UK business hours (07:00 – 22:00), we typically reply with an itemised quote within 30 to 60 minutes. Overnight enquiries are answered first thing in the morning.</p>
            </details>

            <details style="background:#FFFFFF;border:1px solid rgba(22,33,42,0.08);border-radius:10px;padding:16px 20px">
                <summary style="font-weight:700;font-size:0.95rem;color:#16212A;cursor:pointer">Are quotes fixed or subject to change?</summary>
                <p style="margin:12px 0 0;font-size:0.85rem;line-height:1.55;color:#5A6860">All quotes issued are 100% fixed and valid for 14 days. Once booked, your agreed tariff will never change regardless of traffic delays or airport flight delays.</p>
            </details>

            <details style="background:#FFFFFF;border:1px solid rgba(22,33,42,0.08);border-radius:10px;padding:16px 20px">
                <summary style="font-weight:700;font-size:0.95rem;color:#16212A;cursor:pointer">Can you arrange custom multi-day Highland tours?</summary>
                <p style="margin:12px 0 0;font-size:0.85rem;line-height:1.55;color:#5A6860">Yes. We specialize in private multi-day itineraries covering Glen Coe, the Isle of Skye, NC500, Speyside distilleries, and Royal Deeside with dedicated chauffeur and vehicle standby throughout.</p>
            </details>

            <details style="background:#FFFFFF;border:1px solid rgba(22,33,42,0.08);border-radius:10px;padding:16px 20px">
                <summary style="font-weight:700;font-size:0.95rem;color:#16212A;cursor:pointer">What payment methods do you accept?</summary>
                <p style="margin:12px 0 0;font-size:0.85rem;line-height:1.55;color:#5A6860">We accept all major credit and debit cards (Visa, MasterCard, American Express) via secure Stripe payment links, as well as BACS bank transfers for corporate accounts.</p>
            </details>
        </div>
    </div>
</section>

{{-- 24/7 Concierge Emergency CTA Band --}}
<section class="cta-band" style="background:#0C1E16;color:#FFFFFF;padding-block:54px 48px;border-top:1px solid rgba(212,175,55,0.3)">
    <div class="wrap" style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:24px">
        <div style="max-width:34rem">
            <span style="font-size:0.72rem;font-weight:700;letter-spacing:0.12em;text-transform:uppercase;color:#D4AF37;display:block;margin-bottom:6px">Direct Chauffeur Concierge</span>
            <h2 style="font-family:'Playfair Display',Georgia,serif;font-size:clamp(1.6rem, 3.5vw, 2.2rem);color:#FFFFFF;margin:0 0 8px">Prefer to Speak to Our Concierge?</h2>
            <p style="font-size:0.88rem;color:#C0D0C6;line-height:1.5;margin:0">For complex multi-vehicle itineraries, VIP roadshows, or castle wedding fleets, call our senior Edinburgh dispatch supervisors directly.</p>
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
