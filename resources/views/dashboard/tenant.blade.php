<x-app-layout>
    <div class="mx-auto max-w-6xl space-y-7 pb-6">
        <x-alert />

        {{-- ============================================================
             HEADER — GREETING & RENTAL STATUS
             ============================================================ --}}
        @php
            $isActiveRent = $penghuni && ($stats['kontrak_status'] ?? '-') === 'active';
        @endphp
        <header class="flex items-start justify-between gap-4 pt-1" aria-label="Selamat datang">
            <div class="min-w-0">
                <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-white">
                    Halo, {{ $user->name }}
                </h1>
                @if($penghuni)
                    @if($isActiveRent)
                        <span class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 dark:bg-emerald-400"></span>
                            Sewa Aktif
                            @if(!empty($stats['kontrak_end']))
                                · Berakhir {{ $stats['kontrak_end']->translatedFormat('d M Y') }}
                            @endif
                        </span>
                    @else
                        <span class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                            <span class="h-1.5 w-1.5 rounded-full bg-slate-400 dark:bg-slate-500"></span>
                            Sewa Tidak Aktif
                        </span>
                    @endif
                @else
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Mau cari kos di mana hari ini? Temukan tempat tinggal yang paling cocok untukmu.</p>
                @endif
            </div>
            <a href="{{ route('notifications.index') }}"
               class="relative inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-slate-100 bg-white text-slate-500 shadow-sm transition hover:text-primary-500 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-500"
               aria-label="Notifikasi">
                <i class="ri-notification-3-line text-xl"></i>
                @if(($sidebarBadges['unreadNotif'] ?? 0) > 0)
                    <span class="absolute right-3 top-3 h-2 w-2 rounded-full bg-red-500 ring-2 ring-white dark:ring-slate-900"></span>
                @endif
            </a>
        </header>

        {{-- ============================================================
             HERO PENCARI KOS — fokus menemukan kos, bukan operasional
             ============================================================ --}}
        @if(!$penghuni)
            <section aria-label="Mulai cari kos"
                     class="relative overflow-hidden rounded-[1.75rem] bg-gradient-to-br from-primary-600 via-primary-600 to-orange-600 p-6 text-white shadow-xl shadow-primary-500/25 sm:p-8">
                <div class="pointer-events-none absolute -right-20 -top-24 h-64 w-64 rounded-full bg-white/15 blur-2xl"></div>
                <div class="pointer-events-none absolute -bottom-28 -left-16 h-64 w-64 rounded-full bg-amber-300/20 blur-3xl"></div>
                <div class="pointer-events-none absolute inset-0 opacity-[0.08]"
                     style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 22px 22px;"></div>

                <div class="relative grid items-center gap-7 lg:grid-cols-[minmax(0,1.15fr)_minmax(0,0.85fr)]">
                    <div>
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-white/25 bg-white/15 px-3 py-1 text-[11px] font-bold uppercase tracking-[0.16em] backdrop-blur">
                            <i class="ri-compass-3-line text-xs"></i> Pencari Kos
                        </span>
                        <h2 class="mt-3 max-w-xl text-2xl font-black leading-tight tracking-tight sm:text-[1.75rem]">
                            Temukan kos yang pas, tanpa ribet.
                        </h2>
                        <p class="mt-2 max-w-lg text-sm leading-relaxed text-white/85">
                            Cari berdasarkan nama, lokasi, atau fasilitas. Bandingkan harga dan kamar,
                            lalu booking atau tanya owner langsung dari halaman kos.
                        </p>

                        <form method="GET" action="{{ route('tenant.kos.index') }}" class="mt-5 rounded-2xl bg-white/95 p-2 shadow-xl shadow-primary-950/10 backdrop-blur dark:bg-surface-elevated/95"
                              role="search" aria-label="Cari kos dari beranda">
                            <div class="flex flex-col gap-2">
                                <div class="relative">
                                    <i class="ri-search-line pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                                    <label for="hero-search-kos" class="sr-only">Cari nama kos, lokasi, atau fasilitas</label>
                                    <input type="text" name="q" id="hero-search-kos" value="{{ request('q') }}"
                                           placeholder="Nama kos, lokasi, atau fasilitas..."
                                           autocomplete="off"
                                           class="h-12 w-full rounded-xl border-0 bg-slate-50 pl-10 pr-3 text-sm font-medium text-slate-900 placeholder-slate-400 outline-none transition focus:bg-white focus:ring-2 focus:ring-primary-500/30 dark:bg-white/[0.06] dark:text-slate-50 dark:focus:bg-white/[0.08]">
                                </div>
                                <div class="flex items-stretch gap-2">
                                    <div class="relative min-w-0 flex-1">
                                        <i class="ri-map-pin-2-line pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                                        <label for="hero-search-loc" class="sr-only">Lokasi kos</label>
                                        <input type="text" name="loc" id="hero-search-loc" value="{{ request('loc') }}"
                                               placeholder="Lokasi" list="hero-loc-suggestions" autocomplete="off"
                                               class="h-12 w-full rounded-xl border-0 bg-slate-50 pl-10 pr-3 text-sm font-medium text-slate-900 placeholder-slate-400 outline-none transition focus:bg-white focus:ring-2 focus:ring-primary-500/30 dark:bg-white/[0.06] dark:text-slate-50 dark:focus:bg-white/[0.08]">
                                        <datalist id="hero-loc-suggestions">
                                            @foreach($locations ?? collect() as $l)
                                                <option value="{{ $l->address }}">{{ $l->kos_count }} kos</option>
                                            @endforeach
                                        </datalist>
                                    </div>
                                    <button type="submit"
                                            class="inline-flex h-12 shrink-0 items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-primary-500 to-primary-600 px-5 text-sm font-bold text-white shadow-lg shadow-primary-500/25 transition hover:from-primary-600 hover:to-primary-700 active:scale-[0.98] sm:px-6">
                                        <i class="ri-search-line"></i> Cari Kos
                                    </button>
                                </div>
                            </div>
                        </form>

                        <div class="mt-4 flex flex-wrap items-center gap-2 text-[11px] font-semibold">
                            <span class="text-white/70">Atau cari cepat:</span>
                            <a href="{{ route('tenant.kos.index') }}"
                               class="inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-white/90 backdrop-blur transition hover:bg-white/20">
                                <i class="ri-building-2-line"></i> Semua Kos
                            </a>
                            <a href="{{ route('tenant.kos.index', ['tersedia_only' => 1]) }}"
                               class="inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-white/90 backdrop-blur transition hover:bg-white/20">
                                <i class="ri-door-open-line"></i> Tersedia
                            </a>
                            <a href="{{ route('tenant.kos.index', ['sort' => 'harga_terendah']) }}"
                               class="inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-white/90 backdrop-blur transition hover:bg-white/20">
                                <i class="ri-money-dollar-circle-line"></i> Harga Terjangkau
                            </a>
                            <a href="{{ route('tenant.favorites.index') }}"
                               class="inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-white/90 backdrop-blur transition hover:bg-white/20">
                                <i class="ri-heart-3-line"></i> Favorit
                                @if((int) ($favoriteCount ?? 0) > 0)
                                    <span class="rounded-full bg-white/20 px-1.5 text-[10px] font-black">{{ $favoriteCount }}</span>
                                @endif
                            </a>
                        </div>
                    </div>

                    <div class="hidden lg:block">
                        <div class="rounded-2xl border border-white/20 bg-white/10 p-5 backdrop-blur-md">
                            <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-white/70">Alur pencari kos</p>
                            <ol class="mt-4 space-y-4">
                                @foreach([
                                    ['icon' => 'ri-search-eye-line', 'title' => 'Cari & bandingkan', 'desc' => 'Filter lokasi, harga, dan fasilitas yang paling penting.'],
                                    ['icon' => 'ri-building-2-line', 'title' => 'Cek detail kos', 'desc' => 'Lihat foto, kamar tersedia, harga, dan aturan kos.'],
                                    ['icon' => 'ri-send-plane-2-line', 'title' => 'Booking atau tanya', 'desc' => 'Ajukan booking atau chat owner sebelum memutuskan.'],
                                ] as $step)
                                    <li class="flex gap-3">
                                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-white/15 text-base text-white">
                                            <i class="{{ $step['icon'] }}"></i>
                                        </span>
                                        <span class="min-w-0">
                                            <span class="block text-sm font-bold leading-tight">{{ $step['title'] }}</span>
                                            <span class="mt-0.5 block text-[11px] leading-relaxed text-white/70">{{ $step['desc'] }}</span>
                                        </span>
                                    </li>
                                @endforeach
                            </ol>
                            <div class="mt-5 flex items-center gap-2 rounded-xl bg-white/10 px-3 py-2 text-[11px] font-semibold text-white/80">
                                <i class="ri-shield-check-line text-base text-emerald-300"></i>
                                Data kamar dan harga berasal langsung dari pemilik kos.
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        @else
            {{-- Pencari yang sudah punya kos: tetap beri jalan cepat cari kos lain --}}
            <section aria-label="Cari kos lain" class="flex flex-col gap-3 rounded-2xl border border-primary-100 bg-gradient-to-r from-orange-50/80 via-white to-white p-4 shadow-sm dark:border-primary-500/20 dark:from-primary-500/[0.06] dark:via-surface-elevated dark:to-surface-elevated sm:flex-row sm:items-center">
                <div class="flex items-center gap-3">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-gradient-to-br from-primary-500 to-primary-600 text-white shadow-sm shadow-primary-500/25">
                        <i class="ri-search-eye-line text-lg"></i>
                    </span>
                    <div class="min-w-0">
                        <p class="text-sm font-bold text-slate-900 dark:text-slate-50">Lagi cari kos lain?</p>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Bandingkan kos lain tanpa mengganggu hunianmu saat ini.</p>
                    </div>
                </div>
                <form method="GET" action="{{ route('tenant.kos.index') }}" class="flex flex-1 gap-2 sm:justify-end" role="search">
                    <div class="relative min-w-0 flex-1 sm:max-w-xs">
                        <i class="ri-search-line pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
                        <label for="tenant-quick-search" class="sr-only">Cari kos lain</label>
                        <input type="text" name="q" id="tenant-quick-search" placeholder="Cari kos atau lokasi..."
                               class="h-11 w-full rounded-xl border border-slate-200/80 bg-white pl-9 pr-3 text-sm text-slate-900 placeholder-slate-400 outline-none transition focus:border-primary-300 focus:ring-4 focus:ring-primary-500/10 dark:border-white/[0.08] dark:bg-white/[0.04] dark:text-slate-50">
                    </div>
                    <button type="submit" class="btn-primary h-11 shrink-0 px-4 text-xs">
                        Cari
                    </button>
                </form>
            </section>
        @endif

        @if(!$penghuni)
            {{-- Aksi Cepat pencari kos — hanya yang relevan sebelum punya kamar --}}
            <section aria-label="Aksi cepat" class="space-y-3">
                <div class="flex items-end justify-between gap-3">
                    <div>
                        <h2 class="text-base font-black tracking-tight text-slate-900 dark:text-white">Aksi Cepat</h2>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Lanjutkan pencarian atau cek aktivitasmu.</p>
                    </div>
                    <a href="{{ route('tenant.kos.index') }}" class="flex shrink-0 items-center gap-0.5 text-xs font-semibold text-primary-500 transition hover:text-primary-600">
                        Cari Kos <i class="ri-arrow-right-s-line"></i>
                    </a>
                </div>

                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <a href="{{ route('tenant.favorites.index') }}"
                       class="group flex flex-col items-center justify-center gap-2 rounded-2xl border border-slate-100 bg-white p-4 text-center shadow-sm transition hover:border-rose-200 hover:shadow-md dark:border-slate-800 dark:bg-slate-900 dark:hover:border-rose-500/30"
                       aria-label="Favorit saya">
                        <span class="relative grid h-11 w-11 place-items-center rounded-xl bg-rose-50 text-xl text-rose-500 dark:bg-rose-500/10 dark:text-rose-400">
                            <i class="ri-heart-3-line"></i>
                            @if((int) ($favoriteCount ?? 0) > 0)
                                <span class="absolute -right-1.5 -top-1.5 min-w-[18px] rounded-full bg-rose-500 px-1 text-[10px] font-black leading-[18px] text-white">{{ $favoriteCount > 99 ? '99+' : $favoriteCount }}</span>
                            @endif
                        </span>
                        <span class="w-full">
                            <span class="block text-sm font-bold leading-tight text-slate-900 dark:text-white">Favorit</span>
                            <span class="mt-0.5 block text-[11px] text-slate-500 dark:text-slate-400">{{ (int) ($favoriteCount ?? 0) > 0 ? 'Kos yang kamu simpan' : 'Belum ada simpanan' }}</span>
                        </span>
                    </a>

                    <a href="{{ route('tenant.booking.index') }}"
                       class="group flex flex-col items-center justify-center gap-2 rounded-2xl border border-slate-100 bg-white p-4 text-center shadow-sm transition hover:border-primary-200 hover:shadow-md dark:border-slate-800 dark:bg-slate-900 dark:hover:border-primary-500/30"
                       aria-label="Booking saya">
                        <span class="relative grid h-11 w-11 place-items-center rounded-xl bg-primary-50 text-xl text-primary-600 dark:bg-primary-500/10 dark:text-primary-400">
                            <i class="ri-calendar-check-line"></i>
                            @if((int) ($sidebarBadges['activeBooking'] ?? 0) > 0)
                                <span class="absolute -right-1.5 -top-1.5 min-w-[18px] rounded-full bg-primary-500 px-1 text-[10px] font-black leading-[18px] text-white">{{ min(99, (int) $sidebarBadges['activeBooking']) }}</span>
                            @endif
                        </span>
                        <span class="w-full">
                            <span class="block text-sm font-bold leading-tight text-slate-900 dark:text-white">Booking Saya</span>
                            <span class="mt-0.5 block text-[11px] text-slate-500 dark:text-slate-400">{{ (int) ($sidebarBadges['activeBooking'] ?? 0) > 0 ? 'Booking aktif berjalan' : 'Belum ada booking' }}</span>
                        </span>
                    </a>

                    <a href="{{ route('tenant.messages.index') }}"
                       class="group flex flex-col items-center justify-center gap-2 rounded-2xl border border-slate-100 bg-white p-4 text-center shadow-sm transition hover:border-orange-200 hover:shadow-md dark:border-slate-800 dark:bg-slate-900 dark:hover:border-orange-500/30"
                       aria-label="Pesan">
                        <span class="relative grid h-11 w-11 place-items-center rounded-xl bg-orange-50 text-xl text-orange-500 dark:bg-orange-500/10 dark:text-orange-400">
                            <i class="ri-chat-3-line"></i>
                            @if((int) ($sidebarBadges['unreadMessages'] ?? 0) > 0)
                                <span class="absolute -right-1.5 -top-1.5 min-w-[18px] rounded-full bg-orange-500 px-1 text-[10px] font-black leading-[18px] text-white">{{ min(99, (int) $sidebarBadges['unreadMessages']) }}</span>
                            @endif
                        </span>
                        <span class="w-full">
                            <span class="block text-sm font-bold leading-tight text-slate-900 dark:text-white">Pesan</span>
                            <span class="mt-0.5 block text-[11px] text-slate-500 dark:text-slate-400">{{ (int) ($sidebarBadges['unreadMessages'] ?? 0) > 0 ? 'Pesan owner belum dibaca' : 'Chat dengan owner' }}</span>
                        </span>
                    </a>

                    <a href="{{ route('tenant.tagihan.index') }}"
                       class="group flex flex-col items-center justify-center gap-2 rounded-2xl border border-slate-100 bg-white p-4 text-center shadow-sm transition hover:border-amber-200 hover:shadow-md dark:border-slate-800 dark:bg-slate-900 dark:hover:border-amber-500/30"
                       aria-label="Lihat tagihan saya">
                        <span class="relative grid h-11 w-11 place-items-center rounded-xl bg-amber-50 text-xl text-amber-600 dark:bg-amber-500/10 dark:text-amber-400">
                            <i class="ri-bill-line"></i>
                            @if((int) ($sidebarBadges['tagihanBelum'] ?? 0) > 0)
                                <span class="absolute -right-1.5 -top-1.5 min-w-[18px] rounded-full bg-amber-500 px-1 text-[10px] font-black leading-[18px] text-white">{{ min(99, (int) $sidebarBadges['tagihanBelum']) }}</span>
                            @endif
                        </span>
                        <span class="w-full">
                            <span class="block text-sm font-bold leading-tight text-slate-900 dark:text-white">Tagihan</span>
                            <span class="mt-0.5 block text-[11px] text-slate-500 dark:text-slate-400">{{ (int) ($sidebarBadges['tagihanBelum'] ?? 0) > 0 ? 'Ada tagihan belum dibayar' : 'Tidak ada tagihan' }}</span>
                        </span>
                    </a>
                </div>
            </section>
        @endif

        {{-- ============================================================
             KOS SAYA — RESIDENCE (hanya untuk penghuni aktif)
             ============================================================ --}}
        @if($penghuni)
            @php
                $kos = $penghuni->kos;
                $mapsUrl = $kos?->googleMapsDirectionsUrl();
            @endphp
            <div class="flex items-center gap-2 pt-1">
                <span class="text-[11px] font-black uppercase tracking-[0.16em] text-slate-400 dark:text-slate-500">Hunian Saya</span>
                <span class="h-px flex-1 bg-slate-200 dark:bg-slate-800"></span>
            </div>
            <section aria-label="Kos saya" class="space-y-5">
                <div>
                    <h2 class="text-lg font-black tracking-tight text-slate-900 dark:text-white">Kos Saya</h2>
                    <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">Informasi kamar, sewa, dan tagihanmu saat ini.</p>
                </div>
                <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-900">
                    {{-- Full-width property photo --}}
                    <div class="relative h-44 w-full overflow-hidden bg-primary-50 sm:h-52 dark:bg-slate-800">
                        @if(!empty($kos->photo))
                            <img src="{{ asset('storage/'.$kos->photo) }}" alt="Foto {{ $stats['kos_name'] ?? 'Kos' }}" loading="lazy"
                                 class="absolute inset-0 h-full w-full object-cover">
                        @else
                            <div class="flex h-full w-full items-center justify-center">
                                <i class="ri-building-2-line text-5xl text-primary-300 dark:text-primary-500/40"></i>
                            </div>
                        @endif
                    </div>

                    <div class="p-5">
                        {{-- Kos name (ditampilkan sekali) + kamar badge --}}
                        <div class="flex items-center justify-between gap-3">
                            <h2 class="min-w-0 truncate text-xl font-black tracking-tight text-slate-900 dark:text-white">{{ $stats['kos_name'] ?? '-' }}</h2>
                            <span class="inline-flex shrink-0 items-center gap-1.5 rounded-lg bg-primary-50 px-2.5 py-1 text-xs font-bold text-primary-600 dark:bg-primary-500/10 dark:text-primary-300">
                                <i class="ri-door-open-line"></i> Kamar {{ $stats['kamar_number'] ?? '-' }}
                            </span>
                        </div>

                        {{-- Sewa aktif --}}
                        <div class="mt-4 flex items-center gap-3 border-t border-slate-100 pt-4 dark:border-slate-800">
                            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-lg text-emerald-500 dark:bg-emerald-500/10">
                                <i class="ri-calendar-check-line"></i>
                            </span>
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-slate-900 dark:text-white">
                                    @if($isActiveRent)
                                        Sewa Aktif
                                    @else
                                        {{ \StatusLabels::kontrakLabel($stats['kontrak_status'] ?? '-') }}
                                    @endif
                                </p>
                                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-500">
                                    @if(!empty($stats['kontrak_end']))
                                        Berakhir {{ $stats['kontrak_end']->translatedFormat('d M Y') }}
                                    @else
                                        Kontrak aktif berjalan
                                    @endif
                                </p>
                            </div>
                        </div>

{{-- Quick actions --}}
            <div class="mt-4 grid grid-cols-3 gap-2.5">
                @if($mapsUrl)
                    <a href="{{ $mapsUrl }}" target="_blank" rel="noopener noreferrer"
                       class="flex flex-col items-center justify-center gap-1.5 rounded-xl bg-primary-50 px-2 py-3 text-[11px] font-semibold text-primary-600 transition active:scale-95 dark:bg-primary-500/10 dark:text-primary-300"
                       aria-label="Buka petunjuk arah menuju {{ $kos->name }} di Google Maps">
                        <i class="ri-navigation-line text-xl"></i>
                        Arah ke Kos
                    </a>
                @endif
                <a href="{{ route('tenant.kontrak.index') }}"
                   class="flex flex-col items-center justify-center gap-1.5 rounded-xl bg-slate-50 px-2 py-3 text-[11px] font-semibold text-slate-600 transition active:scale-95 dark:bg-slate-800/80 dark:text-slate-300"
                   aria-label="Lihat kontrak sewa">
                    <i class="ri-file-text-line text-xl text-slate-500 dark:text-slate-400"></i>
                    Kontrak Sewa
                </a>
            </div>
                    </div>
                </div>

                {{-- Ringkasan pembayaran (data dari $stats) --}}
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    <div class="card-surface rounded-xl p-3.5">
                        <p class="flex items-start gap-1.5 text-[11px] font-medium leading-tight text-slate-500 dark:text-slate-400"><i class="ri-file-list-3-line mt-0.5 text-amber-500"></i> Tagihan Belum Bayar</p>
                        <p class="mt-1.5 text-xl font-black text-slate-900 dark:text-white">{{ $stats['tagihan_pending'] ?? 0 }}</p>
                    </div>
                    <div class="card-surface rounded-xl p-3.5">
                        <p class="flex items-start gap-1.5 text-[11px] font-medium leading-tight text-slate-500 dark:text-slate-400"><i class="ri-time-line mt-0.5 text-yellow-500"></i> Menunggu Verifikasi</p>
                        <p class="mt-1.5 text-xl font-black text-slate-900 dark:text-white">{{ $stats['tagihan_pending_verification'] ?? 0 }}</p>
                    </div>
                    <div class="card-surface col-span-2 rounded-xl p-3.5 sm:col-span-1">
                        <p class="flex items-start gap-1.5 text-[11px] font-medium leading-tight text-slate-500 dark:text-slate-400"><i class="ri-money-dollar-circle-line mt-0.5 text-green-500"></i> Total Belum Dibayar</p>
                        <p class="mt-1.5 text-sm font-black leading-tight text-slate-900 dark:text-white">
                            @if(($stats['total_belum_dibayar'] ?? 0) > 0)
                                Rp {{ number_format((float) $stats['total_belum_dibayar'], 0, ',', '.') }}
                            @else
                                Rp 0
                            @endif
                        </p>
                    </div>
                </div>
            </section>
            {{-- ============================================================
             PROGRES SEWA (Booking ? Bayar ? Konfirmasi ? Check-In ? Check-Out)
             ============================================================ --}}
        @if($penghuni)
            @php
                $progressSteps = [
                    ['key' => 'booking', 'label' => 'Booking', 'icon' => 'ri-calendar-check-line', 'done' => true],
                    ['key' => 'payment', 'label' => 'Bayar DP', 'icon' => 'ri-wallet-3-line', 'done' => ($stats['tagihan_pending_verification'] ?? 0) > 0 || ($stats['total_belum_dibayar'] ?? 0) == 0],
                    ['key' => 'confirmed', 'label' => 'Dikonfirmasi', 'icon' => 'ri-shield-check-line', 'done' => $isActiveRent || ($stats['kontrak_status'] ?? '-') === 'active'],
                    ['key' => 'checkin', 'label' => 'Check-In', 'icon' => 'ri-login-box-line', 'done' => $isActiveRent],
                    ['key' => 'checkout', 'label' => 'Check-Out', 'icon' => 'ri-logout-box-line', 'done' => $pendingCheckout],
                ];
            @endphp
            <section aria-label="Progres sewa" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-900">
                <h2 class="flex items-center gap-2 text-base font-black tracking-tight text-slate-900 dark:text-white mb-4">
                    <span class="grid h-8 w-8 place-items-center rounded-xl bg-primary-50 text-primary-500 dark:bg-primary-500/10 dark:text-primary-300">
                        <i class="ri-road-map-line"></i>
                    </span>
                    Progres Sewa
                </h2>
                <div class="flex items-center gap-0">
                    @foreach($progressSteps as $i => $step)
                        @php
                            $isDone = $step['done'];
                            $color = $isDone ? 'bg-green-500' : 'bg-slate-300 dark:bg-slate-600';
                            $textColor = $isDone ? 'text-green-600 dark:text-green-400' : 'text-slate-500 dark:text-slate-500';
                            $nextDone = $i < count($progressSteps) - 1 && $progressSteps[$i + 1]['done'];
                            $lineColor = $isDone && $nextDone ? 'bg-green-500' : 'bg-slate-200 dark:bg-slate-700';
                        @endphp
                        <div class="flex min-w-0 flex-1 flex-col items-center">
                            <div class="w-7 h-7 rounded-full {{ $color }} flex items-center justify-center shrink-0">
                                @if($isDone)
                                    <i class="ri-check-line text-white text-xs"></i>
                                @else
                                    <i class="{{ $step['icon'] }} text-white text-xs"></i>
                                @endif
                            </div>
                            <p class="mt-2 text-[9px] font-semibold {{ $textColor }} text-center leading-tight sm:text-[11px]">
                                {{ $step['label'] }}
                            </p>
                        </div>
                        @if($i < count($progressSteps) - 1)
                            <div class="mt-[13px] h-0.5 w-2 shrink-0 {{ $lineColor }} sm:mx-1 sm:w-auto sm:flex-1"></div>
                        @endif
                    @endforeach
                </div>
            </section>
        @endif


            {{-- ============================================================
                 TAGIHAN BERIKUTNYA — BILLING CARD
                 ============================================================ --}}
            <section aria-label="Tagihan berikutnya">
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-900">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-base font-black tracking-tight text-slate-900 dark:text-white">Tagihan Berikutnya</h2>
                        @if(($stats['total_belum_dibayar'] ?? 0) > 0)
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1 text-[11px] font-bold text-amber-600 dark:bg-amber-500/10 dark:text-amber-400">
                                <i class="ri-error-warning-line"></i> Belum Dibayar
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-bold text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                                <i class="ri-check-double-line"></i> Lunas
                            </span>
                        @endif
                    </div>

                    @if(($stats['total_belum_dibayar'] ?? 0) > 0)
                        <p class="mt-4 text-xs font-semibold text-slate-500 dark:text-slate-500">
                            {{ $stats['tagihan_pending'] ?? 0 }} tagihan belum dibayar
                        </p>
                        <p class="mt-1 text-3xl font-black tracking-tight text-slate-900 dark:text-white">
                            Rp {{ number_format((float) $stats['total_belum_dibayar'], 0, ',', '.') }}
                        </p>
                        <p class="mt-2 flex items-center gap-1.5 text-xs text-slate-500 dark:text-slate-500">
                            <i class="ri-calendar-line"></i>
                            @if(!empty($stats['nearest_due']))
                                Jatuh tempo {{ $stats['nearest_due']->translatedFormat('d M Y') }}
                            @else
                                Jadwal tagihan segera tersedia
                            @endif
                        </p>

                        <a href="{{ route('tenant.tagihan.pay') }}"
                           class="mt-4 flex w-full items-center justify-center gap-2 rounded-xl bg-primary-500 px-5 py-3.5 text-sm font-bold text-white shadow-sm shadow-primary-500/30 transition hover:bg-primary-700 active:scale-[0.98]">
                            <i class="ri-wallet-3-line text-lg"></i> Bayar Tagihan
                        </a>

                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-1 text-[11px] font-medium text-slate-500 dark:text-slate-500">
                                <i class="ri-secure-payment-line"></i> Metode pembayaran
                            </span>
                            <span class="rounded-full border border-slate-100 bg-slate-50 px-2.5 py-1 text-[11px] font-semibold text-slate-500 dark:border-slate-800 dark:bg-slate-800 dark:text-slate-300">QRIS / Transfer Bank</span>
                            <span class="rounded-full border border-slate-100 bg-slate-50 px-2.5 py-1 text-[11px] font-semibold text-slate-500 dark:border-slate-800 dark:bg-slate-800 dark:text-slate-300">Diverifikasi Pengelola</span>
                        </div>
                    @else
                        <div class="mt-4 flex items-center gap-3 rounded-xl bg-emerald-50/70 px-4 py-3.5 dark:bg-emerald-500/[0.08]">
                            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-100 text-xl text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                                <i class="ri-shield-check-line"></i>
                            </span>
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-emerald-700 dark:text-emerald-300">Semua tagihanmu lunas</p>
                                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Tidak ada tagihan yang perlu dibayar saat ini.</p>
                            </div>
                        </div>
                    @endif
                </div>
            </section>

        @endif

        {{-- ============================================================
             PERLU PERHATIAN (data existing, no dummy data)
             ============================================================ --}}
        @php
            $attention = [];
            if ($penghuni) {
                if (($stats['tagihan_pending_verification'] ?? 0) > 0) {
                    $attention[] = [
                        'icon' => 'ri-time-line',
                        'iconClass' => 'bg-yellow-50 dark:bg-yellow-500/10 text-yellow-600 dark:text-yellow-400',
                        'title' => 'Pembayaran menunggu verifikasi',
                        'desc' => 'Bukti pembayaranmu sedang diverifikasi pengelola.',
                        'route' => route('tenant.pembayaran.index'),
                        'cta' => 'Lihat Status',
                    ];
                }
                if ($pendingCheckout) {
                    $attention[] = [
                        'icon' => 'ri-logout-box-line',
                        'iconClass' => 'bg-amber-50 dark:bg-amber-500/10 text-amber-600 dark:text-amber-400',
                        'title' => 'Check-out sedang diproses',
                        'desc' => 'Pengajuan check-out kamu menunggu persetujuan pemilik kos.',
                        'route' => route('tenant.kontrak.index'),
                        'cta' => 'Lihat Status',
                    ];
                }
            }
            // Pending bookings (menunggu pembayaran) — tampil meski belum punya kamar
            foreach (($pendingBookings ?? collect()) as $pb) {
                $attention[] = [
                    'icon' => 'ri-wallet-3-line',
                    'iconClass' => 'bg-red-50 dark:bg-red-500/10 text-red-600 dark:text-red-400',
                    'title' => 'Booking menunggu pembayaran',
                    'desc' => "Booking {$pb->booking_code} — selesaikan pembayaran sebelum kedaluwarsa.",
                    'route' => route('tenant.booking.show', $pb),
                    'cta' => 'Bayar Sekarang',
                ];
            }
        @endphp

        @if((!empty($attention)) && ($penghuni || ($pendingBookings ?? collect())->isNotEmpty()))
            <section aria-label="Perlu Perhatian" class="space-y-4">
                <h2 class="flex items-center gap-2 text-base font-black tracking-tight text-slate-900 dark:text-white">
                    <span class="grid h-8 w-8 place-items-center rounded-xl bg-primary-50 text-primary-500 dark:bg-primary-500/10 dark:text-primary-300">
                        <i class="ri-notification-3-line"></i>
                    </span>
                    Perlu Perhatian
                </h2>

                @if(!empty($attention))
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        @foreach($attention as $item)
                            <a href="{{ $item['route'] }}"
                               class="group flex items-start gap-3 rounded-xl border border-slate-100 bg-white p-4 shadow-sm transition hover:border-primary-200 hover:shadow-md dark:border-slate-800 dark:bg-slate-900 dark:hover:border-primary-500/30">
                                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl {{ $item['iconClass'] }}">
                                    <i class="{{ $item['icon'] }} text-lg"></i>
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block text-sm font-bold leading-snug text-slate-900 dark:text-white">{{ $item['title'] }}</span>
                                    <span class="mt-0.5 block text-xs leading-relaxed text-slate-500 dark:text-slate-400">{{ $item['desc'] }}</span>
                                </span>
                                <span class="inline-flex shrink-0 items-center gap-0.5 text-xs font-semibold text-primary-500 transition group-hover:text-primary-600">
                                    {{ $item['cta'] }} <i class="ri-arrow-right-s-line"></i>
                                </span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif

        @if($penghuni)
        {{-- ============================================================
             AKSI CEPAT PENGHUNI
             ============================================================ --}}
        <section aria-label="Aksi cepat" class="space-y-4">
            <h2 class="flex items-center gap-2 text-base font-black tracking-tight text-slate-900 dark:text-white">
                <span class="grid h-8 w-8 place-items-center rounded-xl bg-primary-50 text-primary-500 dark:bg-primary-500/10 dark:text-primary-300">
                    <i class="ri-thunderstorms-line"></i>
                </span>
                Aksi Cepat
            </h2>

            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                <a href="{{ route('tenant.kos.index') }}"
                   class="group flex flex-col items-center justify-center gap-2 rounded-xl border border-slate-100 bg-white p-4 text-center shadow-sm transition hover:border-primary-200 hover:shadow-md dark:border-slate-800 dark:bg-slate-900 dark:hover:border-primary-500/30"
                   aria-label="Cari kos">
                    <span class="grid h-11 w-11 place-items-center rounded-xl bg-primary-50 text-xl text-primary-600 dark:bg-primary-500/10 dark:text-primary-400"><i class="ri-search-eye-line"></i></span>
                    <span class="w-full">
                        <span class="block text-sm font-bold leading-tight text-slate-900 dark:text-white">Cari Kos</span>
                        <span class="mt-0.5 block text-[11px] text-slate-500 dark:text-slate-500">Temukan kos baru</span>
                    </span>
                </a>
                <a href="{{ route('tenant.tagihan.index') }}"
                   class="group flex flex-col items-center justify-center gap-2 rounded-xl border border-slate-100 bg-white p-4 text-center shadow-sm transition hover:border-amber-200 hover:shadow-md dark:border-slate-800 dark:bg-slate-900 dark:hover:border-amber-500/30"
                   aria-label="Lihat tagihan saya">
                    <span class="grid h-11 w-11 place-items-center rounded-xl bg-amber-50 text-xl text-amber-600 dark:bg-amber-500/10 dark:text-amber-400"><i class="ri-bill-line"></i></span>
                    <span class="w-full">
                        <span class="block text-sm font-bold leading-tight text-slate-900 dark:text-white">Tagihan Saya</span>
                        <span class="mt-0.5 block text-[11px] text-slate-500 dark:text-slate-500">Status &amp; riwayat tagihan</span>
                    </span>
                </a>
                <a href="{{ route('tenant.kontrak.index') }}"
                   class="group flex flex-col items-center justify-center gap-2 rounded-xl border border-slate-100 bg-white p-4 text-center shadow-sm transition hover:border-indigo-200 hover:shadow-md dark:border-slate-800 dark:bg-slate-900 dark:hover:border-indigo-500/30"
                   aria-label="Lihat kontrak sewa">
                    <span class="grid h-11 w-11 place-items-center rounded-xl bg-indigo-50 text-xl text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-400"><i class="ri-file-text-line"></i></span>
                    <span class="w-full">
                        <span class="block text-sm font-bold leading-tight text-slate-900 dark:text-white">Kontrak</span>
                        <span class="mt-0.5 block text-[11px] text-slate-500 dark:text-slate-500">Lihat kontrak sewa</span>
                    </span>
                </a>
            </div>

            @if($penghuni)
                @if($pendingCheckout)
                    <a href="{{ route('tenant.kontrak.index') }}"
                       class="inline-flex items-center gap-2.5 rounded-xl border border-amber-200 bg-amber-50/70 px-4 py-3 text-sm font-semibold text-amber-700 transition hover:bg-amber-100 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300 dark:hover:bg-amber-500/20">
                        <i class="ri-time-line text-lg"></i> Check-Out Diproses
                        <span class="text-xs font-medium text-amber-600/80 dark:text-amber-400/80">Menunggu persetujuan</span>
                    </a>
                @else
                    <div class="inline-flex">
                        <x-confirm-dialog title="Ajukan Check-Out?" description="Ajukan check-out dari kamar {{ $stats['kamar_number'] ?? '' }}? Tindakan ini akan mengirim permintaan ke pemilik kos."
                                           confirmText="Ya, Ajukan" confirmClass="bg-red-600 hover:bg-red-700 text-white"
                                           triggerClass="contents" aria-label="Ajukan check-out">
                            <x-slot name="slot">
                                <div class="flex w-full items-center gap-3 rounded-xl border border-red-100 bg-white p-4 text-left shadow-sm transition hover:border-red-200 hover:shadow-md dark:border-red-500/20 dark:bg-slate-900 group">
                                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-red-50 text-lg text-red-600 transition dark:bg-red-500/10 dark:text-red-400 group-hover:bg-red-100 dark:group-hover:bg-red-500/20"><i class="ri-logout-box-r-line"></i></span>
                                    <span class="min-w-0">
                                        <span class="block text-sm font-bold text-slate-900 dark:text-white">Ajukan Check-Out</span>
                                        <span class="block truncate text-[11px] text-slate-500 dark:text-slate-500">Keluar dari kamar saat ini</span>
                                    </span>
                                </div>
                            </x-slot>
                            <x-slot name="actions">
                                <form method="POST" action="{{ route('tenant.checkout.request', $penghuni) }}" class="space-y-3" x-data="{ submitting: false }" x-on:submit="submitting = true">
                                    @csrf
                                    <div>
                                        <label for="checkout-condition" class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1">Kondisi kamar (opsional)</label>
                                        <textarea id="checkout-condition" name="condition" rows="2" maxlength="500"
                                                  class="w-full rounded-xl border border-slate-200 dark:border-white/[0.08] bg-white dark:bg-surface-elevated text-sm px-3 py-2 focus:border-primary-500 focus:ring-1 focus:ring-primary-500/20"
                                                  placeholder="Contoh: bersih, tidak ada kerusakan..."></textarea>
                                    </div>
                                    <div>
                                        <label for="checkout-notes" class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1">Catatan (opsional)</label>
                                        <textarea id="checkout-notes" name="notes" rows="2" maxlength="1000"
                                                  class="w-full rounded-xl border border-slate-200 dark:border-white/[0.08] bg-white dark:bg-surface-elevated text-sm px-3 py-2 focus:border-primary-500 focus:ring-1 focus:ring-primary-500/20"
                                                  placeholder="Catatan tambahan..."></textarea>
                                    </div>
                                    <button type="submit" :disabled="submitting"
                                            class="w-full px-4 py-2 rounded-xl text-sm font-bold text-white bg-red-600 hover:bg-red-700 transition shadow-sm shadow-red-600/30 disabled:opacity-50 disabled:cursor-not-allowed">
                                        <span x-show="!submitting">Ya, Ajukan</span>
                                        <span x-show="submitting" x-cloak>Mengirim...</span>
                                    </button>
                                </form>
                            </x-slot>
                        </x-confirm-dialog>
                    </div>
                @endif
            @endif
        </section>
        @endif

        {{-- ============================================================
             BELUM MEMILIKI KAMAR (status untuk pencari baru)
             ============================================================ --}}
        @if(!$penghuni)
            <section aria-label="Belum memiliki kamar" class="flex flex-col items-start gap-4 rounded-xl border border-primary-100 bg-primary-50/60 px-5 py-4 sm:flex-row sm:items-center dark:border-primary-500/20 dark:bg-primary-500/[0.06]">
                <div class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-primary-100 text-xl text-primary-600 dark:bg-primary-500/10 dark:text-primary-300">
                    <i class="ri-door-open-line"></i>
                </div>
                <div class="flex-1">
                    <p class="text-sm font-bold text-slate-900 dark:text-white">Belum Memiliki Kamar</p>
                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Belum punya kamar? Temukan kos yang sesuai kebutuhanmu.</p>
                </div>
                <a href="{{ route('tenant.kos.index') }}"
                   class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-primary-500 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-primary-500/30 transition hover:bg-primary-700 active:scale-95">
                    <i class="ri-search-eye-line"></i> Cari Kos Sekarang
                </a>
            </section>
        @endif

        {{-- ============================================================
             JELAJAHI BERDASARKAN LOKASI / ALAMAT
             ============================================================ --}}
        @php $locations = $locations ?? collect(); @endphp
        @if($locations->isNotEmpty())
            <section aria-label="Jelajahi berdasarkan lokasi">
                <div class="mb-3 flex items-end justify-between">
                    <div>
                        <h2 class="text-base font-bold tracking-tight text-slate-900 dark:text-white">Jelajahi berdasarkan lokasi</h2>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-500">Temukan kos di alamat-alamat yang tersedia.</p>
                    </div>
                    @if($locations->count() > 6)
                        <a href="{{ route('tenant.kos.index') }}" class="flex shrink-0 items-center gap-0.5 text-xs font-semibold text-primary-500 transition hover:text-primary-600">
                            Lihat semua <i class="ri-arrow-right-s-line"></i>
                        </a>
                    @endif
                </div>
                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($locations->take(6) as $loc)
                        <a href="{{ route('tenant.kos.index', ['loc' => $loc->address]) }}"
                           class="group flex items-center gap-3 rounded-xl border border-slate-200 bg-white p-3.5 shadow-sm transition hover:border-primary-300 hover:shadow-md dark:border-slate-700 dark:bg-slate-900 dark:hover:border-primary-500/40">
                            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-primary-50 text-base text-primary-500 dark:bg-primary-500/10">
                                <i class="ri-map-pin-2-fill"></i>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-semibold leading-snug text-slate-900 line-clamp-2 dark:text-white" title="{{ $loc->address }}">{{ $loc->address }}</span>
                                <span class="mt-0.5 block text-xs text-slate-500 dark:text-slate-500">{{ $loc->kos_count }} kos</span>
                            </span>
                            <i class="shrink-0 text-slate-300 transition group-hover:text-primary-500 ri-arrow-right-s-line"></i>
                        </a>
                    @endforeach
                </div>
            </section>
        @else
            <section aria-label="Jelajahi berdasarkan lokasi">
                <div class="rounded-xl border border-dashed border-slate-200 p-6 text-center dark:border-slate-700">
                    <div class="mx-auto grid h-10 w-10 place-items-center rounded-xl bg-slate-100 dark:bg-slate-800">
                        <i class="text-lg text-slate-500 dark:text-slate-500 ri-map-pin-line"></i>
                    </div>
                    <p class="mt-2 text-sm font-semibold text-slate-700 dark:text-slate-200">Belum ada lokasi kos untuk dijelajahi.</p>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-500">Segera hadir kos di berbagai alamat.</p>
                </div>
            </section>
        @endif

        {{-- ============================================================
             REKOMENDASI UNTUKMU
             ============================================================ --}}
        @if($recommendations->isNotEmpty())
            <section aria-label="Rekomendasi untukmu">
                <div class="mb-4 flex items-end justify-between">
                    <div>
                        <h2 class="text-lg font-black tracking-tight text-slate-900 dark:text-white">Rekomendasi untukmu</h2>
                        <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-500">Pilihan kos yang mungkin cocok untuk kebutuhanmu.</p>
                    </div>
                    <a href="{{ route('tenant.kos.index') }}" class="flex shrink-0 items-center gap-0.5 text-xs font-semibold text-primary-500 transition hover:text-primary-600">
                        Lihat Semua <i class="ri-arrow-right-s-line"></i>
                    </a>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($recommendations as $rk)
                        @include('tenant.partials.kos-card', ['kos' => $rk, 'favoritedIds' => $favoritedIds])
                    @endforeach
                </div>
            </section>
        @endif

        {{-- ============================================================
             DISCOVERY BERDASARKAN BUDGET
             ============================================================ --}}
        @foreach($budgetDiscovery ?? [] as $bSection)
            <section aria-label="{{ $bSection['title'] }}">
                <div class="mb-4 flex items-end justify-between">
                    <div>
                        <h2 class="text-lg font-black tracking-tight text-slate-900 dark:text-white">{{ $bSection['title'] }}</h2>
                        <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-500">{{ $bSection['subtitle'] }}</p>
                    </div>
                    <a href="{{ route('tenant.kos.index', ['sort' => 'harga_terendah']) }}"
                       class="flex shrink-0 items-center gap-0.5 text-xs font-semibold text-primary-500 transition hover:text-primary-600">
                        Lihat Semua <i class="ri-arrow-right-s-line"></i>
                    </a>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach($bSection['kos'] as $k)
                        @include('tenant.partials.kos-card', ['kos' => $k, 'favoritedIds' => $favoritedIds])
                    @endforeach
                </div>
            </section>
        @endforeach

        {{-- ============================================================
             DISCOVERY BERDASARKAN FASILITAS NYATA
             ============================================================ --}}
        @foreach($facilityDiscovery ?? [] as $fSection)
            <section aria-label="{{ $fSection['title'] }}">
                <div class="mb-4 flex items-end justify-between">
                    <div>
                        <h2 class="text-lg font-black tracking-tight text-slate-900 dark:text-white">{{ $fSection['title'] }}</h2>
                        <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-500">{{ $fSection['subtitle'] }}</p>
                    </div>
                    <a href="{{ route('tenant.kos.index', ['facilities' => [$fSection['id']]]) }}"
                       class="flex shrink-0 items-center gap-0.5 text-xs font-semibold text-primary-500 transition hover:text-primary-600">
                        Lihat Semua <i class="ri-arrow-right-s-line"></i>
                    </a>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach($fSection['kos'] as $k)
                        @include('tenant.partials.kos-card', ['kos' => $k, 'favoritedIds' => $favoritedIds])
                    @endforeach
                </div>
            </section>
        @endforeach

        {{-- ============================================================
             KOS TERBARU
             ============================================================ --}}
        @if($latestKos->isNotEmpty())
            <section aria-label="Kos terbaru">
                <div class="mb-4 flex items-end justify-between">
                    <div>
                        <h2 class="text-lg font-black tracking-tight text-slate-900 dark:text-white">Kos Terbaru</h2>
                        <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-500">Temukan pilihan kos yang baru ditambahkan.</p>
                    </div>
                    <a href="{{ route('tenant.kos.index') }}" class="flex shrink-0 items-center gap-0.5 text-xs font-semibold text-primary-500 transition hover:text-primary-600">
                        Lihat Semua <i class="ri-arrow-right-s-line"></i>
                    </a>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($latestKos as $lk)
                        @include('tenant.partials.kos-card', ['kos' => $lk, 'favoritedIds' => $favoritedIds])
                    @endforeach
                </div>
            </section>
        @endif

        {{-- ============================================================
             PROMO & PARTNER — setelah konten organik, jelas bersponsor
             ============================================================ --}}
        <x-ads-carousel :ads="$partnerAds ?? collect()" heading="Promo & Partner Pilihan" description="Temukan penawaran menarik untuk menemani kebutuhan harianmu." />

        @if(($kosPromosHome ?? collect())->isNotEmpty())
            <section aria-label="Promosi kos di beranda" class="space-y-3">
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center gap-1 rounded-lg border border-amber-200 bg-amber-500/10 px-2.5 py-1 text-[11px] font-black uppercase tracking-wider text-amber-700 dark:border-amber-500/30 dark:text-amber-400">
                        <i class="ri-star-fill text-[11px]"></i> Promosi Kos
                    </span>
                    <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-slate-600 dark:bg-slate-800 dark:text-slate-300"
                          aria-label="Konten iklan berbayar">
                        <i class="ri-megaphone-line text-[10px]" aria-hidden="true"></i> Sponsor
                    </span>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @foreach($kosPromosHome as $promo)
                        @include('tenant.partials.promoted-kos', ['campaign' => $promo, 'placement' => 'homepage'])
                    @endforeach
                </div>
            </section>
        @endif

        {{-- ============================================================
             BANTUAN — Hubungi Owner, Customer Service, Undangan
             ============================================================ --}}
        <section aria-label="Bantuan dan pesan" class="space-y-3">
            <div>
                <h2 class="text-base font-black tracking-tight text-slate-900 dark:text-white">Butuh bantuan?</h2>
                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Chat owner atau tim Customer Service kapan saja.</p>
            </div>
            <div class="grid grid-cols-1 {{ $penghuni ? 'sm:grid-cols-3' : 'sm:grid-cols-2' }} gap-3">
                <a href="{{ route('tenant.messages.index') }}"
                   class="group relative overflow-hidden flex items-center gap-3 rounded-2xl border border-orange-100 dark:border-orange-500/20 bg-white dark:bg-slate-900 p-4 hover:shadow-md transition-all">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-orange-500 text-white dark:bg-orange-500/20 dark:text-orange-300">
                        <i class="ri-customer-service-2-line text-xl"></i>
                    </span>
                    <span class="min-w-0 flex-1 text-left">
                        <span class="block text-sm font-black text-slate-900 dark:text-white flex items-center gap-2">Hubungi Owner @if(($sidebarBadges['unreadMessages'] ?? 0) > 0)<span class="inline-flex items-center rounded-full bg-orange-500 text-white px-2 py-0.5 text-[10px] font-black">{{ $sidebarBadges['unreadMessages'] }}</span>@endif</span>
                        <span class="block text-xs text-slate-500 dark:text-slate-400">Chat langsung — kamar, tagihan, fasilitas</span>
                    </span>
                    <span class="grid h-8 w-8 place-items-center rounded-xl bg-white dark:bg-slate-700 border border-slate-100 dark:border-slate-600 text-slate-500 group-hover:bg-orange-500 group-hover:text-white transition"><i class="ri-arrow-right-line"></i></span>
                </a>
                <a href="{{ route('tenant.cs.index') }}"
                   class="group relative overflow-hidden flex items-center gap-3 rounded-2xl border border-sky-100 dark:border-sky-500/20 bg-white dark:bg-slate-900 p-4 hover:shadow-md transition-all">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-sky-500 text-white dark:bg-sky-500/20 dark:text-sky-300">
                        <i class="ri-question-answer-line text-xl"></i>
                    </span>
                    <span class="min-w-0 flex-1 text-left">
                        <span class="block text-sm font-black text-slate-900 dark:text-white flex items-center gap-2">Customer Service @if(($sidebarBadges['unreadCsMessages'] ?? 0) > 0)<span class="inline-flex items-center rounded-full bg-sky-500 text-white px-2 py-0.5 text-[10px] font-black">{{ $sidebarBadges['unreadCsMessages'] }}</span>@endif</span>
                        <span class="block text-xs text-slate-500 dark:text-slate-400">Bantuan akun, pembayaran & aplikasi</span>
                    </span>
                    <span class="grid h-8 w-8 place-items-center rounded-xl bg-white dark:bg-slate-700 border border-slate-100 dark:border-slate-600 text-slate-500 group-hover:bg-sky-500 group-hover:text-white transition"><i class="ri-arrow-right-line"></i></span>
                </a>
                @if($penghuni)
                    <a href="{{ route('tenant.invitations.index') }}"
                       class="group flex items-center gap-3 rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-4 hover:border-amber-200 dark:hover:border-amber-500/30 hover:shadow-md transition-all">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-slate-900 dark:bg-white text-white dark:text-slate-900">
                            <i class="ri-mail-send-line text-xl"></i>
                        </span>
                        <span class="min-w-0 flex-1 text-left">
                            <span class="block text-sm font-black text-slate-900 dark:text-white flex items-center gap-2">Undangan Kos @if(($sidebarBadges['invitationPending'] ?? 0) > 0)<span class="inline-flex items-center rounded-full bg-amber-500 text-white px-2 py-0.5 text-[10px] font-black">{{ $sidebarBadges['invitationPending'] }} Menunggu</span>@else<span class="text-[11px] font-medium text-slate-500">Belum ada undangan</span>@endif</span>
                            <span class="block text-xs text-slate-500 dark:text-slate-400">Ajakan tinggal bersama dari teman</span>
                        </span>
                        <span class="grid h-8 w-8 place-items-center rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-500 group-hover:bg-slate-900 dark:group-hover:bg-white group-hover:text-white dark:group-hover:text-slate-900 transition"><i class="ri-arrow-right-line"></i></span>
                    </a>
                @else
                    <a href="{{ route('tenant.invitations.index') }}"
                       class="group flex items-center gap-3 rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-4 hover:border-amber-200 dark:hover:border-amber-500/30 hover:shadow-md transition-all sm:col-span-2">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-slate-900 dark:bg-white text-white dark:text-slate-900">
                            <i class="ri-mail-send-line text-xl"></i>
                        </span>
                        <span class="min-w-0 flex-1 text-left">
                            <span class="block text-sm font-black text-slate-900 dark:text-white flex items-center gap-2">Undangan Kos @if(($sidebarBadges['invitationPending'] ?? 0) > 0)<span class="inline-flex items-center rounded-full bg-amber-500 text-white px-2 py-0.5 text-[10px] font-black">{{ $sidebarBadges['invitationPending'] }} Menunggu</span>@else<span class="text-[11px] font-medium text-slate-500">Belum ada undangan</span>@endif</span>
                            <span class="block text-xs text-slate-500 dark:text-slate-400">Jika teman mengajakmu, undangan muncul di sini.</span>
                        </span>
                        <span class="inline-flex items-center gap-0.5 text-xs font-bold text-orange-600 dark:text-orange-400">Lihat <i class="ri-arrow-right-s-line"></i></span>
                    </a>
                @endif
            </div>
        </section>

        {{-- ============================================================
             IKLAN DASHBOARD TENANT (placement tenant_dashboard) — partner
             B2B (mis. DANA, Shopee, GoPay). JELAS terpisah dari kos organik.
             ============================================================ --}}
        @if(($tenantDashboardAds ?? collect())->isNotEmpty())
            <section aria-label="Penawaran partner untuk penghuni kos" class="space-y-4">
                <div class="flex items-center gap-3">
                    <div class="flex items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-lg bg-primary-50 px-3 py-1.5 text-[11px] font-bold uppercase tracking-wider text-primary-600 dark:bg-primary-500/10 dark:text-primary-300">
                            <i class="ri-gift-line text-[11px]"></i> Penawaran Partner
                        </span>
                        <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-semibold uppercase tracking-wide text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                            <i class="ri-megaphone-line text-[10px]" aria-hidden="true"></i> Sponsor
                        </span>
                    </div>
                    <div class="flex-1 h-px bg-slate-200 dark:bg-slate-700"></div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach($tenantDashboardAds as $ad)
                        @include('tenant.partials.partner-ad', [
                            'ad' => $ad,
                            'placement' => 'tenant_dashboard',
                            'variant' => 'card',
                        ])
                    @endforeach
                </div>
            </section>
        @endif

        {{-- ============================================================
             FAVORIT
             ============================================================ --}}
        <section aria-label="Kos yang kamu simpan">
            <div class="mb-4 flex items-end justify-between">
                <div>
                    <h2 class="text-lg font-black tracking-tight text-slate-900 dark:text-white">Kos yang Kamu Simpan ❤️ @if($favoriteKos->isNotEmpty())<span class="align-middle text-sm font-bold text-slate-400 dark:text-slate-500">({{ $favoriteKos->count() }})</span>@endif</h2>
                    <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-500">Kembali lagi ke kos favoritmu kapan saja.</p>
                </div>
                @if($favoriteKos->isNotEmpty())
                    <a href="{{ route('tenant.favorites.index') }}" class="flex shrink-0 items-center gap-0.5 text-xs font-semibold text-primary-500 transition hover:text-primary-600">
                        Lihat Semua Favorit <i class="ri-arrow-right-s-line"></i>
                    </a>
                @endif
            </div>

            @if($favoriteKos->isEmpty())
                <div class="card-surface p-6">
                    <x-empty-state
                        icon="ri-heart-line"
                        title="Belum ada kos yang disimpan."
                        description="Temukan kos yang kamu suka lalu simpan di sini."
                        compact>
                        <a href="{{ route('tenant.kos.index') }}" class="btn-primary">
                            <i class="ri-search-eye-line"></i> Cari Kos
                        </a>
                    </x-empty-state>
                </div>
            @else
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach($favoriteKos as $fk)
                        @include('tenant.partials.kos-card', ['kos' => $fk, 'favoritedIds' => $favoritedIds])
                    @endforeach
                </div>
            @endif
        </section>

        {{-- ============================================================
             BARU KAMU LIHAT (localStorage)
             ============================================================ --}}
        <section aria-label="Baru kamu lihat" x-data="recentlyViewed()"
                 x-show="!loading && recent.length > 0" x-cloak>
            <div class="mb-4 flex items-end justify-between">
                <div>
                    <h2 class="text-lg font-black tracking-tight text-slate-900 dark:text-white">Baru Kamu Lihat</h2>
                    <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-500">Lanjutkan dari kos yang baru kamu kunjungi.</p>
                </div>
            </div>

            <div class="-mx-1 flex gap-4 overflow-x-auto px-1 pb-2 snap-x snap-mandatory">
                <template x-for="item in recent" :key="item.id">
                    <a :href="item.url"
                       class="group relative block w-56 shrink-0 snap-start overflow-hidden rounded-xl border border-slate-100 bg-white shadow-sm transition hover:border-primary-200 hover:shadow-md dark:border-slate-800 dark:bg-slate-900 dark:hover:border-primary-500/30">
                        <span class="block truncate px-4 pt-4 text-sm font-bold text-slate-900 dark:text-white" x-text="item.name"></span>
                        <span class="mt-1 block truncate px-4 text-xs text-slate-500 dark:text-slate-500" x-text="item.address"></span>
                        <span class="block px-4 pb-4 pt-2.5 text-sm font-black text-primary-600 dark:text-primary-300" x-text="item.price"></span>
                    </a>
                </template>
            </div>

            <div class="mt-3">
                <button type="button" @click="clearRecent()"
                        class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 transition hover:text-red-500 dark:text-slate-500">
                    <i class="ri-delete-bin-line"></i> Hapus riwayat
                </button>
            </div>
        </section>

        {{-- ============================================================
             TRUST
             ============================================================ --}}
        <section class="rounded-xl border border-slate-100 bg-white p-6 dark:border-slate-800 dark:bg-slate-900" aria-label="Kenapa mencari kos di KosManager">
            <h2 class="text-center text-lg font-black tracking-tight text-slate-900 dark:text-white">Kenapa mencari kos di KosManager?</h2>
            <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                <div class="flex items-center gap-2.5">
                    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-green-50 text-green-600 dark:bg-green-500/10 dark:text-green-400"><i class="ri-flashlight-line"></i></span>
                    <p class="text-[11px] font-semibold leading-tight text-slate-700 dark:text-slate-200">Booking langsung terkonfirmasi</p>
                </div>
                <div class="flex items-center gap-2.5">
                    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-400"><i class="ri-price-tag-3-line"></i></span>
                    <p class="text-[11px] font-semibold leading-tight text-slate-700 dark:text-slate-200">Informasi kamar jelas</p>
                </div>
                <div class="flex items-center gap-2.5">
                    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400"><i class="ri-wallet-3-line"></i></span>
                    <p class="text-[11px] font-semibold leading-tight text-slate-700 dark:text-slate-200">Pembayaran tercatat</p>
                </div>
                <div class="flex items-center gap-2.5">
                    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-400"><i class="ri-map-pin-2-line"></i></span>
                    <p class="text-[11px] font-semibold leading-tight text-slate-700 dark:text-slate-200">Lokasi kos tersedia</p>
                </div>
                <div class="flex items-center gap-2.5">
                    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-400"><i class="ri-shield-check-line"></i></span>
                    <p class="text-[11px] font-semibold leading-tight text-slate-700 dark:text-slate-200">Data booking aman</p>
                </div>
            </div>
        </section>

        {{-- ============================================================
             BANTUAN (accordion) — id dipakai target menu/aksi "Lapor Kerusakan"
             ============================================================ --}}
        <section id="bantuan" aria-label="Bantuan" x-data="{ open: null }" class="scroll-mt-24">
            <div class="mb-4 flex items-end justify-between">
                <div>
                    <h2 class="text-lg font-black tracking-tight text-slate-900 dark:text-white">Masih bingung?</h2>
                    <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">Temukan jawaban seputar layanan, kendala, dan pelaporan kerusakan.</p>
                </div>
            </div>
            <div class="mx-auto max-w-3xl space-y-3">
                @php
                    $faqs = [
                        ['q' => 'Bagaimana cara booking?', 'a' => 'Cari kos yang kamu suka, buka halaman detailnya, pilih kamar yang tersedia, lalu klik "Booking Sekarang". Lengkapi periode sewa dan konfirmasi. Booking langsung terkonfirmasi.'],
                        ['q' => 'Bagaimana cara membayar?', 'a' => 'Setelah booking, kamu akan memiliki tagihan. Buka menu Tagihan, lalu kirim konfirmasi pembayaran tunai langsung kepada pengelola kos. Pengelola akan memverifikasi pembayaranmu. Kamu bisa melampirkan bukti pembayaran (opsional) jika diperlukan.'],
                        ['q' => 'Bagaimana cara check-in?', 'a' => 'Setelah kamu datang dan bertemu pengelola, pengelola akan memproses check-in kamarmu. Setelah check-in, kamar akan tampil di bagian "Kos Saya" pada beranda.'],
                        ['q' => 'Bagaimana jika ingin membatalkan booking?', 'a' => 'Buka menu Booking Saya, pilih booking yang ingin dibatalkan, lalu klik "Batalkan Booking". Kamar akan tersedia kembali untuk disewa orang lain.'],
                        ['q' => 'Ada kerusakan di kamar, bagaimana cara melaporkannya?', 'a' => 'Pilih menu "Lapor Kerusakan" di halaman beranda atau menu sewa. Jelaskan kerusakan yang terjadi dan lampirkan foto sebagai bukti. Pengelola kos akan segera meninjau dan menindaklanjuti laporanmu.' ],
                    ];
                @endphp
                @foreach($faqs as $i => $faq)
                    <div class="overflow-hidden rounded-xl border border-slate-100 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <button type="button"
                                class="flex w-full items-center justify-between gap-3 px-6 py-4 text-left focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500/40"
                                @click="open = open === {{ $i }} ? null : {{ $i }}"
                                :aria-expanded="(open === {{ $i }}).toString()">
                            <span class="text-sm font-semibold text-slate-800 dark:text-slate-100">{{ $faq['q'] }}</span>
                            <i class="ri-arrow-down-s-line text-slate-500 transition-transform"
                               :class="open === {{ $i }} ? 'rotate-180' : ''"></i>
                        </button>
                        <div x-show="open === {{ $i }}" x-cloak x-transition
                             class="px-5 pb-4 text-sm leading-relaxed text-slate-500 dark:text-slate-400">
                            {{ $faq['a'] }}
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- ============================================================
             FINAL CTA
             ============================================================ --}}
        <section class="relative overflow-hidden rounded-[1.75rem] bg-gradient-to-br from-primary-700 via-primary-700 to-primary-600 p-8 text-center text-white shadow-lg shadow-primary-500/20" aria-label="Promosi KosManager">
            <div class="pointer-events-none absolute inset-0 opacity-10">
                <div class="absolute -right-1/4 -top-1/4 h-56 w-56 rounded-full bg-white"></div>
                <div class="absolute -bottom-1/4 -left-1/4 h-48 w-48 rounded-full bg-white"></div>
            </div>
            <div class="relative mx-auto max-w-xl">
                <h2 class="text-xl font-black">Sudah menemukan kos yang cocok?</h2>
                <p class="mt-2 text-sm text-primary-100/80">Pesan kamar pilihanmu sekarang.</p>
                <a href="{{ route('tenant.kos.index') }}"
                   class="mt-6 inline-flex items-center gap-2 rounded-xl bg-white px-7 py-3.5 text-sm font-bold text-primary-700 shadow-xl shadow-black/10 transition hover:bg-primary-50 active:scale-95">
                    <i class="ri-search-eye-line"></i> Cari Kos
                </a>
            </div>
        </section>
    </div>

    {{-- Recently Viewed — localStorage widget --}}
    <script>
        (function () {
            var STORAGE_KEY = 'kosmanager:recently_viewed';
            var MAX_ITEMS = 6;

            window.recentlyViewed = function () {
                return {
                    recent: [],
                    loading: true,
                    init() {
                        try {
                            var raw = JSON.parse(localStorage.getItem(STORAGE_KEY) || '[]');
                            this.recent = Array.isArray(raw) ? raw.filter(function (i) { return i && i.url; }).slice(0, MAX_ITEMS) : [];
                        } catch (e) {
                            this.recent = [];
                        }
                        this.loading = false;
                    },
                    clearRecent() {
                        try { localStorage.removeItem(STORAGE_KEY); } catch (e) {}
                        this.recent = [];
                    }
                };
            };

            // Record the viewed kos on the detail page
            var record = document.getElementById('record-view');
            if (record) {
                try {
                    var item = JSON.parse(record.textContent);
                    var list = JSON.parse(localStorage.getItem(STORAGE_KEY) || '[]');
                    list = Array.isArray(list) ? list.filter(function (i) { return i.id !== item.id; }) : [];
                    list.unshift(item);
                    list = list.slice(0, MAX_ITEMS);
                    localStorage.setItem(STORAGE_KEY, JSON.stringify(list));
                } catch (e) {}
            }
        })();
    </script>
</x-app-layout>
