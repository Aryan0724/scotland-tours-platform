@props(['heading' => 'Acoustic Serenity in Every Cabin Class', 'intro' => 'Inspect our live fleet categories—each maintained below 36 months of age and valeted before dispatch.', 'eyebrow' => 'Sovereign Fleet', 'items' => []])
<section class="band fleet-section" id="cars" aria-label="Our fleet">
    <div class="wrap">
        <div class="section-header-center">
            @if ($eyebrow)<span class="section-eyebrow">{{ $eyebrow }}</span>@endif
            @if ($heading)<h2 class="section-headline">{{ $heading }}</h2>@endif
            @if ($intro)<p class="section-subtitle">{{ $intro }}</p>@endif
        </div>

        <div class="fleet-grid">
            @foreach ($items as $item)
                @php
                    $fleetImage = \App\Support\Site\SiteData::fleetImageUrl($item['image'] ?? null, $item['title'] ?? null, $item['tag'] ?? null);
                @endphp
                <article class="fleet-card">
                    <div class="fleet-img-wrap">
                        <x-site.frame :image="$fleetImage" :scene="$item['scene'] ?? 'car1'" :caption="$item['caption'] ?? null" :alt="$item['title'] ?? ''" class="fleet-frame" />
                        @if (filled($item['tag'] ?? null))
                            <span class="fleet-category-badge">{{ $item['tag'] }}</span>
                        @endif
                    </div>
                    <div class="fleet-card-body">
                        <div class="fleet-title-row">
                            <h3 class="fleet-title">{{ $item['title'] ?? '' }}</h3>
                            @if (filled($item['rate'] ?? null))
                                <span class="fleet-rate">{{ $item['rate'] }}</span>
                            @endif
                        </div>
                        @if (filled($item['text'] ?? null))
                            <p class="fleet-desc">{{ $item['text'] }}</p>
                        @endif
                        @if (filled($item['specs'] ?? null))
                            <div class="fleet-specs-row">
                                @foreach ($item['specs'] as $spec)
                                    <span class="fleet-spec-item">
                                        @if (str_contains(strtolower($spec), 'passenger') || str_contains(strtolower($spec), 'pax') || str_contains(strtolower($spec), 'seat'))
                                            <svg width="14" height="14" aria-hidden="true"><use href="#i-people"/></svg>
                                        @else
                                            <svg width="14" height="14" aria-hidden="true"><use href="#i-bag"/></svg>
                                        @endif
                                        {{ $spec }}
                                    </span>
                                @endforeach
                            </div>
                        @endif
                        <div class="fleet-card-foot">
                            <a class="btn ghost sm fleet-book-btn" href="{{ route('site.book') }}">
                                <span class="label">Book This Class</span>
                                <svg class="arrow" aria-hidden="true"><use href="#i-arrow"/></svg>
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
