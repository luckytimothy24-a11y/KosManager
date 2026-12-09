{{--
    Satu item daftar percakapan ala Mamikos: avatar inisial, nama,
    konteks kos, snippet pesan terakhir, jam, badge unread.
--}}
@props([
    'href',
    'name' => '-',
    'context' => null,   // mis. nama kos
    'snippet' => '',
    'time' => null,
    'unread' => 0,
    'badge' => null,     // label kecil mis. "Calon Penghuni"
    'badgeTone' => 'sky', // sky|emerald|amber
    'active' => false,
])

@php
    $badgeToneClass = [
        'sky' => 'bg-sky-100 text-sky-700 dark:bg-sky-500/10 dark:text-sky-300',
        'emerald' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300',
        'amber' => 'bg-amber-100 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300',
    ][$badgeTone] ?? 'bg-sky-100 text-sky-700 dark:bg-sky-500/10 dark:text-sky-300';
@endphp

<a href="{{ $href }}"
   @if($active) aria-current="true" @endif
   class="group relative flex items-center gap-3 px-5 py-3.5 transition {{ $active ? 'bg-gradient-to-r from-primary-50/90 via-orange-50/40 to-transparent dark:from-primary-500/10 dark:via-primary-500/[0.04] dark:to-transparent' : 'hover:bg-slate-50/80 dark:hover:bg-slate-800/40' }}">
    @if($active)
        <span class="pointer-events-none absolute inset-y-3 left-0 w-1 rounded-r-full bg-gradient-to-b from-primary-400 to-primary-600"></span>
    @endif
    <span class="relative grid h-11 w-11 shrink-0 place-items-center rounded-2xl text-sm font-bold text-white shadow-sm ring-1 ring-black/5 {{ $active ? 'bg-gradient-to-br from-primary-500 to-primary-600' : 'bg-gradient-to-br from-slate-800 to-slate-950 dark:from-white dark:to-slate-200 dark:text-slate-900' }}">
        {{ mb_substr($name, 0, 1) }}
        @if($unread > 0)
            <span class="absolute -top-1 -right-1 flex h-5 min-w-[20px] items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-bold text-white ring-2 ring-white dark:ring-surface-elevated">{{ $unread }}</span>
        @endif
    </span>
    <span class="min-w-0 flex-1">
        <span class="flex items-center gap-2">
            <span class="truncate text-sm font-bold text-slate-900 dark:text-slate-50">{{ $name }}</span>
            @if($badge)
                <span class="inline-flex shrink-0 items-center rounded-full px-2 py-0.5 text-[10px] font-bold {{ $badgeToneClass }}">{{ $badge }}</span>
            @endif
        </span>
        @if($context)
            <span class="mt-0.5 block truncate text-xs text-slate-500 dark:text-slate-500">{{ $context }}</span>
        @endif
        <span class="mt-0.5 block truncate text-[13px] {{ $unread > 0 ? 'font-semibold text-slate-800 dark:text-slate-200' : 'text-slate-500 dark:text-slate-400' }}">{{ $snippet }}</span>
    </span>
    @if($time)
        <span class="shrink-0 self-start pt-0.5 text-[10px] font-medium {{ $unread > 0 ? 'font-bold text-primary-600 dark:text-primary-300' : 'text-slate-400 dark:text-slate-500' }}">{{ $time }}</span>
    @endif
</a>
