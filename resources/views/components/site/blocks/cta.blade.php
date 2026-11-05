@props(['heading' => '', 'text' => null, 'button_label' => 'Request a quote', 'button_url' => null, 'show_phone' => true])
<section class="close">
    <div class="wrap">
        <h2>{{ $heading }}</h2>
        @if ($text)<p>{{ $text }}</p>@endif
        <div class="acts">
            <x-site.button variant="light" size="lg" :label="$button_label" :url="$button_url ?: route('site.enquiry')" />
            @if ($show_phone && ($site['phone'] ?? null))
                <a class="btn outline-light lg" href="tel:{{ preg_replace('/[^0-9+]/', '', $site['phone']) }}"><svg aria-hidden="true"><use href="#i-phone"/></svg><span class="label">{{ $site['phone'] }}</span></a>
            @endif
        </div>
    </div>
</section>
