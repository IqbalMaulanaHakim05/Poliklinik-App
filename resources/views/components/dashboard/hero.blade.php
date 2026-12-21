@props(['role', 'description', 'date'])

<section class="dashboard-hero">
    <div class="relative z-10">
        <div class="mb-4 flex flex-wrap items-center gap-3 text-xs font-medium text-indigo-100">
            <span class="rounded-full border border-white/20 bg-white/10 px-3 py-1 uppercase tracking-widest">Dashboard {{ $role }}</span>
            <span><i class="fas fa-calendar-day mr-1.5" aria-hidden="true"></i>{{ $date->locale('id')->translatedFormat('l, d F Y') }}</span>
        </div>
        <h1 class="max-w-2xl text-2xl font-bold leading-tight text-white sm:text-3xl">Selamat datang, {{ auth()->user()->nama }}.</h1>
        <p class="mt-3 max-w-xl text-sm leading-relaxed text-indigo-100">{{ $description }}</p>
        @if ($slot->isNotEmpty())
            <div class="mt-6 flex flex-wrap items-center gap-3">{{ $slot }}</div>
        @endif
    </div>
    <div class="dashboard-hero-mark" aria-hidden="true"><i class="fas fa-heart-pulse"></i></div>
</section>
