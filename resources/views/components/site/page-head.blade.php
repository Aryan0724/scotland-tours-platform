@props(['page' => null, 'title' => null, 'intro' => null, 'crumbs' => null, 'date' => null])
<section class="pagehead">
    <div class="wrap">
        <x-site.crumbs :page="$page" :items="$crumbs" />
        <h1>{{ $title ?? $page?->title }}</h1>
        @if ($date)<p class="small muted"><time datetime="{{ $date->toDateString() }}">{{ $date->format('j F Y') }}</time></p>@endif
        @if ($intro ?? $page?->excerpt)<p>{{ $intro ?? $page?->excerpt }}</p>@endif
        {{ $slot }}
    </div>
</section>
