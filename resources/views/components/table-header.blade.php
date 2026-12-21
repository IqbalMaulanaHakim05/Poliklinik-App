@props(['title', 'description'])

<div class="table-page-header">
    <div>
        <h1 class="text-2xl font-bold text-slate-800">{{ $title }}</h1>
        <p class="mt-1 text-sm text-slate-500">{{ $description }}</p>
    </div>
    @if ($slot->isNotEmpty())
        <div class="table-toolbar">{{ $slot }}</div>
    @endif
</div>
