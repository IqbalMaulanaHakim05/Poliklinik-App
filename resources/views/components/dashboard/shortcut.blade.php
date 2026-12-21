@props(['href', 'icon', 'title', 'description'])
<a href="{{ $href }}" class="dashboard-shortcut">
    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-700"><i class="fas {{ $icon }}" aria-hidden="true"></i></span>
    <span class="min-w-0 flex-1"><span class="block text-sm font-semibold text-slate-800">{{ $title }}</span><span class="mt-1 block text-xs leading-relaxed text-slate-500">{{ $description }}</span></span>
    <i class="fas fa-arrow-right text-xs text-slate-400" aria-hidden="true"></i>
</a>
