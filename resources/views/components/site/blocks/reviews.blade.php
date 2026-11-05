@props(['heading' => null, 'count' => 3, 'minimum_rating' => 4])
@php $reviews = \App\Support\Site\SiteData::reviews((int) $count, (int) $minimum_rating); @endphp
@if ($reviews->isNotEmpty())
<section class="band reviews" id="reviews">
    <div class="wrap">
        <div class="head">@if ($heading)<h2>{{ $heading }}</h2>@endif</div>
        <div class="grid">
            @foreach ($reviews as $review)
                <figure class="rv">
                    <blockquote>{{ $review->body }}</blockquote>
                    <cite><b>{{ $review->author_name }}</b>{{ $review->author_location }}@if ($review->source !== 'website') · {{ ucfirst($review->source) }}@endif</cite>
                </figure>
            @endforeach
        </div>
    </div>
</section>
@endif
