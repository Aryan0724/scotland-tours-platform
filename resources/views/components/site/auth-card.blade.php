@props(['title', 'intro' => null])
<x-site.shell :title="$title" noindex>
<section class="band" style="padding-top:48px"><div class="wrap auth">
    <div class="card card-pad">
        <h1 class="h3">{{ $title }}</h1>
        @if ($intro)<p class="muted">{{ $intro }}</p>@endif
        @if (session('status'))<p class="notice"><svg aria-hidden="true"><use href="#i-check"/></svg><span>{{ session('status') }}</span></p>@endif
        @foreach ((array) session('warnings', []) as $warning)<p class="notice warn">{{ $warning }}</p>@endforeach
        {{ $slot }}
    </div>
</div></section>
</x-site.shell>
