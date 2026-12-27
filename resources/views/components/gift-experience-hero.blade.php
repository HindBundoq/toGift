@props(['heading', 'description', 'icon' => 'gift'])
<header class="rounded-4 p-4 p-md-5 mb-4" style="background:var(--wl-gradient-soft);border:1px solid var(--wl-border)">
    <div class="d-flex align-items-center gap-3">
        <i class="bi bi-{{ $icon }} fs-1" style="color:var(--wl-cherry)" aria-hidden="true"></i>
        <div>
            <h1 class="mb-2">{{ $heading }}</h1>
            <p class="mb-0">{{ $description }}</p>
        </div>
    </div>
    {{ $slot }}
</header>
