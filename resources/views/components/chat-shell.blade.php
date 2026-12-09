{{--
    Shell chat dua kolom ala Mamikos.
    Desktop (lg+): daftar kiri (330px) + panel kanan selalu berdampingan.
    Mobile: satu kolom sesuai prop `mobile` ('list' = tampilkan daftar,
    'panel' = tampilkan panel + tombol kembali ditangani view).

    Slots:
    - list  : daftar percakapan (kolom kiri)
    - panel : isi chat aktif ATAU placeholder sambutan (kolom kanan)

    Props:
    - panelHeight : class tinggi panel (dipakai bersama oleh kolom list & panel)
--}}
@props([
    'listTitle' => 'Percakapan',
    'listCount' => null,
    'mobile' => 'list', // list|panel
    'panelHeight' => 'lg:max-h-[36rem]',
])

<div class="overflow-hidden rounded-3xl border border-slate-200/60 bg-white shadow-xl shadow-slate-900/[0.04] dark:border-white/10 dark:bg-surface-elevated dark:shadow-black/20 lg:grid lg:grid-cols-[330px_minmax(0,1fr)]">
    {{-- Kolom kiri: daftar --}}
    <aside class="{{ $mobile === 'list' ? '' : 'hidden' }} {{ $panelHeight }} chat-scroll border-b border-slate-100 bg-gradient-to-b from-white to-orange-50/20 dark:border-white/10 dark:from-surface-elevated dark:to-surface-elevated lg:block lg:overflow-y-auto lg:border-b-0 lg:border-r" aria-label="Daftar percakapan">
        <div class="flex items-center justify-between border-b border-slate-100/80 bg-white/60 px-5 py-3.5 dark:border-white/10 dark:bg-white/[0.02]">
            <h2 class="text-sm font-bold text-slate-900 dark:text-slate-50">{{ $listTitle }}</h2>
            @if(!is_null($listCount))
                <span class="inline-flex min-h-6 min-w-6 items-center justify-center rounded-full border border-slate-200 bg-white px-1.5 text-xs font-bold text-slate-700 dark:border-white/[0.08] dark:bg-surface-elevated dark:text-slate-200">{{ $listCount }}</span>
            @endif
        </div>
        {{ $list }}
    </aside>

    {{-- Kolom kanan: panel --}}
    <section class="{{ $mobile === 'panel' ? 'flex' : 'hidden' }} {{ $panelHeight }} min-w-0 flex-col overflow-hidden lg:flex" aria-label="Panel chat">
        {{ $panel }}
    </section>
</div>
