@props(['page', 'scene' => 'hero'])
<section class="hero inner" aria-label="{{ $page->title }}">
    <x-site.frame class="frame-inner" :image="$page->hero_image" :scene="$scene" :alt="$page->title" eager />
    <div class="hero-copy hero-copy-inner"><div class="wrap">
        <x-site.crumbs :page="$page" light />
        <h1>{{ $page->title }}</h1>
        @if ($page->excerpt)<p>{{ $page->excerpt }}</p>@endif
    </div></div>
</section>
