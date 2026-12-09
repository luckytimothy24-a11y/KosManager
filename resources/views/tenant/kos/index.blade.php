<x-app-layout>
    <div x-data="{
            filterOpen: false,
            init() {
                @if(request()->hasAny(['facilities', 'q', 'loc', 'tersedia_only', 'price_min', 'price_max']))
                    this.$nextTick(() => {
                        const el = document.getElementById('hasil');
                        if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    });
                @endif
            }
        }" class="space-y-6">

        {{-- Hero Search --}}
        <section aria-label="Cari kos" class="relative overflow-hidden rounded-[1.75rem] bg-gradient-to-br from-primary-600 via-primary-600 to-orange-600 p-5 text-white shadow-xl shadow-primary-500/20 sm:p-8">
            <div class="pointer-events-none absolute -right-20 -top-24 h-64 w-64 rounded-full bg-white/15 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-28 -left-16 h-64 w-64 rounded-full bg-amber-300/20 blur-3xl"></div>
            <div class="pointer-events-none absolute inset-0 opacity-[0.08]"
                 style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 22px 22px;"></div>

            <div class="relative">
                <span class="inline-flex items-center gap-1.5 rounded-full border border-white/25 bg-white/15 px-3 py-1 text-[11px] font-bold uppercase tracking-[0.16em] backdrop-blur">
                    <i class="ri-compass-3-line text-xs"></i> Jelajahi Kos
                </span>
                <h1 class="mt-3 text-2xl font-black leading-tight tracking-tight sm:text-3xl">Cari Kos Impianmu</h1>
                <p class="mt-1.5 hidden max-w-xl text-sm leading-relaxed text-white/85 sm:block">Temukan kos yang cocok untuk kebutuhanmu. Bandingkan harga, fasilitas, dan kamar tersedia dari data pemilik.</p>

                <form method="GET" action="{{ route('tenant.kos.index') }}" role="search" aria-label="Cari kos" class="mt-4 rounded-2xl bg-white/95 p-2 shadow-xl shadow-primary-950/10 backdrop-blur sm:mt-5 dark:bg-surface-elevated/95">
                    <div class="flex flex-col gap-2 sm:flex-row">
                        <div class="relative flex-1">
                            <i class="ri-search-line pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                            <label for="search-kos" class="sr-only">Cari kos atau fasilitas</label>
                            <input type="text" name="q" id="search-kos" value="{{ request('q') }}" placeholder="Cari kos atau fasilitas..." autocomplete="off"
                                   class="h-11 w-full rounded-xl border-0 bg-slate-50 pl-10 pr-4 text-sm font-medium text-slate-900 placeholder-slate-400 outline-none transition focus:bg-white focus:ring-2 focus:ring-primary-500/30 sm:h-12 dark:bg-white/[0.06] dark:text-slate-50 dark:focus:bg-white/[0.08]">
                        </div>
                        <div class="flex items-stretch gap-2">
                            <div class="relative min-w-0 flex-1 sm:w-60 sm:flex-none">
                                <i class="ri-map-pin-2-line pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                                <label for="search-loc" class="sr-only">Lokasi</label>
                                <input type="text" name="loc" id="search-loc" value="{{ request('loc') }}"
                                       placeholder="Pilih lokasi..." list="loc-suggestions" autocomplete="off"
                                       class="h-11 w-full rounded-xl border-0 bg-slate-50 pl-10 pr-4 text-sm font-medium text-slate-900 placeholder-slate-400 outline-none transition focus:bg-white focus:ring-2 focus:ring-primary-500/30 sm:h-12 dark:bg-white/[0.06] dark:text-slate-50 dark:focus:bg-white/[0.08]">
                                <datalist id="loc-suggestions">
                                    @foreach(($locations ?? collect()) as $l)
                                        <option value="{{ $l->address }}">{{ $l->kos_count }} kos</option>
                                    @endforeach
                                </datalist>
                            </div>
                            <button type="button" x-on:click="filterOpen = !filterOpen"
                                    class="inline-flex h-11 w-12 shrink-0 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white text-sm font-semibold text-slate-700 transition hover:border-primary-300 hover:text-primary-600 active:scale-[0.98] sm:h-12 sm:w-auto sm:px-4 dark:border-white/[0.08] dark:bg-white/[0.06] dark:text-slate-200"
                                    aria-label="Buka filter dan urutkan" :aria-expanded="filterOpen.toString()">
                                <i class="ri-filter-3-line"></i><span class="hidden sm:inline">Filter</span>
                                @if(request()->hasAny(['q', 'loc', 'price_min', 'price_max', 'facilities', 'tersedia_only']) || request('sort', 'terbaru') !== 'terbaru')
                                    <span class="h-2 w-2 rounded-full bg-primary-500"></span>
                                @endif
                            </button>
                            <button type="submit"
                                    class="inline-flex h-11 w-12 shrink-0 items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-primary-500 to-primary-600 text-sm font-bold text-white shadow-lg shadow-primary-500/25 transition hover:from-primary-600 hover:to-primary-700 active:scale-[0.98] sm:h-12 sm:w-auto sm:px-6"
                                    aria-label="Cari kos">
                                <i class="ri-search-line"></i><span class="hidden sm:inline">Cari</span>
                            </button>
                        </div>
                        @if(request('sort'))
                            <input type="hidden" name="sort" value="{{ request('sort') }}">
                        @endif
                        @if(request('price_min'))
                            <input type="hidden" name="price_min" value="{{ request('price_min') }}">
                        @endif
                        @if(request('price_max'))
                            <input type="hidden" name="price_max" value="{{ request('price_max') }}">
                        @endif
                        @if(request('tersedia_only'))
                            <input type="hidden" name="tersedia_only" value="1">
                        @endif
                        @foreach(request('facilities', []) as $fid)
                            <input type="hidden" name="facilities[]" value="{{ $fid }}">
                        @endforeach
                    </div>
                </form>

                <div class="mt-4 hidden flex-wrap items-center gap-x-5 gap-y-2 text-[11px] font-semibold text-white/80 sm:flex">
                    <span class="inline-flex items-center gap-1.5"><i class="ri-shield-check-line text-emerald-300"></i> Data kamar dari pemilik</span>
                    <span class="inline-flex items-center gap-1.5"><i class="ri-money-dollar-circle-line text-amber-200"></i> Harga transparan</span>
                    <span class="inline-flex items-center gap-1.5"><i class="ri-chat-3-line text-sky-200"></i> Tanya owner langsung</span>
                </div>
            </div>
        </section>

        {{-- Quick Filter Chips (populer dulu: WiFi, CCTV, Parkir, dst.) --}}
        @if($fasilitasList->isNotEmpty())
            <div class="-mx-1 flex items-center gap-2 overflow-x-auto px-1 pb-1 sm:mx-0 sm:flex-wrap sm:overflow-visible sm:px-0 sm:pb-0" aria-label="Filter cepat">
                <span class="shrink-0 text-xs font-medium tracking-wide text-slate-500 dark:text-slate-400">Cari cepat:</span>
                <div class="flex shrink-0 gap-2 sm:w-full sm:flex-wrap sm:shrink">
                    @foreach($fasilitasList->take(8) as $f)
                        @php
                            $activeFids = request('facilities', []);
                            $isActive = in_array($f->id, $activeFids);
                            $nextFids = $isActive
                                ? array_values(array_diff($activeFids, [$f->id]))
                                : array_values(array_merge($activeFids, [$f->id]));
                        @endphp
                        <a href="{{ request()->fullUrlWithQuery(['facilities' => $nextFids ?: null, 'page' => null]) }}"
                           class="inline-flex shrink-0 items-center gap-1.5 text-xs font-semibold px-3.5 py-2 rounded-full border transition {{ $isActive ? 'bg-primary-500 text-white border-primary-500 shadow-sm shadow-primary-500/30' : 'bg-white dark:bg-surface-elevated text-slate-600 dark:text-slate-300 border-slate-200 dark:border-white/[0.08] hover:border-primary-300 dark:hover:border-primary-500/50' }}">
                            @if($f->icon)
                                <i class="{{ $f->icon }} text-[11px]"></i>
                            @endif
                            {{ $f->name }}
                            @if(($f->kos_match_count ?? 0) > 0)
                                <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-full {{ $isActive ? 'bg-white/20 text-white' : 'bg-slate-100 dark:bg-white/[0.08] text-slate-500 dark:text-slate-400' }}">{{ $f->kos_match_count }}</span>
                            @endif
                            @if($isActive)
                                <i class="ri-check-line text-[11px]"></i>
                            @endif
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Location / Address Discovery Chips --}}
        @if(($locations ?? collect())->isNotEmpty())
            <section aria-label="Jelajahi berdasarkan lokasi" class="space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-sm font-bold text-slate-900 dark:text-slate-50">Jelajahi berdasarkan lokasi</h2>
                    @if(($locations ?? collect())->count() > 6)
                        <a href="#semua-area" class="hidden shrink-0 items-center gap-0.5 text-xs font-semibold text-primary-600 hover:underline sm:inline-flex dark:text-primary-400">
                            Lihat semua area <i class="ri-arrow-right-s-line"></i>
                        </a>
                    @endif
                </div>
                <div class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1 sm:mx-0 sm:flex-wrap sm:overflow-visible sm:px-0 sm:pb-0">
                    @foreach($locations->take(6) as $loc)
                        @php
                            $locActive = $selectedLocation === $loc->address;
                            // Extract area name: take part after first comma, or full address if no comma
                            $areaName = trim(explode(',', (string) $loc->address)[1] ?? $loc->address);
                            if (empty($areaName)) {
                                $areaName = $loc->address;
                            }
                        @endphp
                        <a href="{{ $locActive ? request()->fullUrlWithQuery(['loc' => null]) : request()->fullUrlWithQuery(['loc' => $loc->address, 'page' => null]) }}"
                           class="inline-flex shrink-0 items-center gap-1.5 text-xs font-semibold px-3 py-2 rounded-full border transition {{ $locActive ? 'bg-primary-500 text-white border-primary-500 shadow-sm shadow-primary-500/30' : 'bg-white dark:bg-surface-elevated text-slate-600 dark:text-slate-300 border-slate-200 dark:border-white/[0.08] hover:border-primary-300 dark:hover:border-primary-500/50' }}"
                           title="{{ $loc->address }}">
                            <i class="ri-map-pin-2-line text-[11px]"></i>
                            <span class="max-w-[10rem] truncate">{{ $areaName }}</span>
                            <span class="opacity-70">{{ $loc->kos_count }}</span>
                            @if($locActive)
                                <i class="ri-close-line text-[11px]"></i>
                            @endif
                        </a>
                    @endforeach
                    @if($selectedLocation && !$locations->contains('address', $selectedLocation))
                        <a href="{{ request()->fullUrlWithQuery(['loc' => null, 'page' => null]) }}"
                           class="inline-flex shrink-0 items-center gap-1.5 text-xs font-semibold px-3 py-2 rounded-full border bg-primary-500 text-white border-primary-500 shadow-sm shadow-primary-500/30 hover:bg-primary-700 transition"
                           title="{{ $selectedLocation }}">
                            <i class="ri-map-pin-2-line text-[11px]"></i>
                            <span class="max-w-[10rem] truncate">{{ $selectedLocation }}</span>
                            <i class="ri-close-line text-[11px]"></i>
                        </a>
                    @endif
                </div>
                @if(($locations ?? collect())->count() > 6)
                    <div id="semua-area" class="-mx-1 hidden gap-2 overflow-x-auto border-t border-slate-100 px-1 pb-1 pt-3 sm:mx-0 sm:flex sm:flex-wrap sm:overflow-visible sm:px-0 sm:pb-0 dark:border-white/[0.08]">
                        @foreach($locations->skip(6) as $loc)
                            @php
                                $locActive = $selectedLocation === $loc->address;
                                $areaName = trim(explode(',', (string) $loc->address)[1] ?? $loc->address);
                                if (empty($areaName)) {
                                    $areaName = $loc->address;
                                }
                            @endphp
                            <a href="{{ $locActive ? request()->fullUrlWithQuery(['loc' => null]) : request()->fullUrlWithQuery(['loc' => $loc->address, 'page' => null]) }}"
                               class="inline-flex shrink-0 items-center gap-1.5 text-xs font-semibold px-3 py-2 rounded-full border transition {{ $locActive ? 'bg-primary-500 text-white border-primary-500 shadow-sm shadow-primary-500/30' : 'bg-white dark:bg-surface-elevated text-slate-600 dark:text-slate-300 border-slate-200 dark:border-white/[0.08] hover:border-primary-300 dark:hover:border-primary-500/50' }}"
                               title="{{ $loc->address }}">
                                <i class="ri-map-pin-2-line text-[11px]"></i>
                                <span class="max-w-[10rem] truncate">{{ $areaName }}</span>
                                <span class="opacity-70">{{ $loc->kos_count }}</span>
                                @if($locActive)
                                    <i class="ri-close-line text-[11px]"></i>
                                @endif
                            </a>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif

        {{-- Filter Drawer (slide-in) --}}
        <div x-show="filterOpen" x-cloak
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 z-50">
            <div class="absolute inset-0 bg-black/50 backdrop-blur-sm lg:bg-black/30" x-on:click="filterOpen = false"></div>
            <div class="absolute inset-y-0 right-0 w-full max-w-sm bg-white dark:bg-surface-elevated shadow-2xl overflow-y-auto"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="translate-x-full"
                 x-transition:enter-end="translate-x-0"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="translate-x-0"
                 x-transition:leave-end="translate-x-full">
                <form method="GET" action="{{ route('tenant.kos.index') }}" class="flex flex-col h-full">
                    <div class="sticky top-0 bg-white dark:bg-surface-elevated border-b border-slate-100 dark:border-white/[0.08] px-6 py-4 flex items-center justify-between z-10">
                        <h3 class="text-sm font-bold text-slate-900 dark:text-slate-50">Filter & Urutkan</h3>
                        <button type="button" x-on:click="filterOpen = false"
                                class="w-8 h-8 rounded-full flex items-center justify-center text-slate-500 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition"
                                aria-label="Tutup filter">
                            <i class="ri-close-line text-lg"></i>
                        </button>
                    </div>

                    <div class="flex-1 overflow-y-auto p-6 space-y-6">
                        @if(request('q'))
                            <input type="hidden" name="q" value="{{ request('q') }}">
                        @endif

                        {{-- Sort --}}
                        <div>
                            <label class="field-label">Urutkan</label>
                            <div class="mt-2 space-y-2">
                                @foreach([
                                    'terbaru' => 'Terbaru',
                                    'harga_terendah' => 'Harga Terendah',
                                    'harga_tertinggi' => 'Harga Tertinggi',
                                    'terbanyak_disewa' => 'Terbanyak Disewa',
                                    'paling_banyak_favorit' => 'Paling Banyak Favorit',
                                ] as $val => $label)
                                    <label class="flex items-center gap-3 px-3 py-2.5 rounded-xl cursor-pointer transition border {{ request('sort', 'terbaru') === $val ? 'bg-primary-50 dark:bg-primary-500/10 border-primary-300 dark:border-primary-500/40' : 'bg-white dark:bg-surface-elevated border-slate-100 dark:border-white/[0.08] hover:border-primary-200 dark:hover:border-primary-500/30' }}">
                                        <input type="radio" name="sort" value="{{ $val }}" {{ request('sort', 'terbaru') === $val ? 'checked' : '' }}
                                               class="w-4 h-4 border-slate-300 dark:border-white/[0.08] text-primary-500 focus:ring-primary-500/20">
                                        <span class="text-sm text-slate-700 dark:text-slate-300">{{ $label }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        {{-- Price --}}
                        <div>
                            <label class="field-label">Harga per Bulan</label>
                            <div class="mt-2 flex items-center gap-3">
                                <div class="relative flex-1">
                                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-500">Rp</span>
                                    <input type="number" name="price_min" value="{{ request('price_min') }}" placeholder="Minimal" min="0"
                                           class="pl-10 pr-3 py-2.5 w-full rounded-xl border border-slate-200 dark:border-white/[0.08] bg-white dark:bg-surface-elevated text-sm text-slate-900 dark:text-slate-50 placeholder-slate-400 focus:border-primary-500 focus:ring-1 focus:ring-primary-500/10 transition">
                                </div>
                                <span class="text-slate-500">—</span>
                                <div class="relative flex-1">
                                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-500">Rp</span>
                                    <input type="number" name="price_max" value="{{ request('price_max') }}" placeholder="Maksimal" min="0"
                                           class="pl-10 pr-3 py-2.5 w-full rounded-xl border border-slate-200 dark:border-white/[0.08] bg-white dark:bg-surface-elevated text-sm text-slate-900 dark:text-slate-50 placeholder-slate-400 focus:border-primary-500 focus:ring-1 focus:ring-primary-500/10 transition">
                                </div>
                            </div>
                        </div>

                        {{-- Availability --}}
                        <div>
                            <label class="field-label">Ketersediaan</label>
                            <div class="mt-2">
                                <label class="flex items-center gap-3 px-3 py-2.5 rounded-xl cursor-pointer transition border {{ request('tersedia_only') ? 'bg-green-50 dark:bg-green-500/10 border-green-300 dark:border-green-500/40' : 'bg-white dark:bg-surface-elevated border-slate-100 dark:border-white/[0.08] hover:border-primary-200 dark:hover:border-primary-500/30' }}">
                                    <input type="checkbox" name="tersedia_only" value="1" {{ request('tersedia_only') ? 'checked' : '' }}
                                           class="w-4 h-4 rounded border-slate-300 dark:border-white/[0.08] text-primary-500 focus:ring-primary-500/20">
                                    <div class="flex items-center gap-2">
                                        <i class="ri-door-open-line text-green-500"></i>
                                        <span class="text-sm text-slate-700 dark:text-slate-300">Hanya yang tersedia</span>
                                    </div>
                                </label>
                            </div>
                        </div>

                        {{-- Location --}}
                        @if(($locations ?? collect())->isNotEmpty() || request('loc'))
                            <div>
                                <label class="field-label" for="filter-loc">Lokasi</label>
                                <select name="loc" id="filter-loc" class="field-input mt-2">
                                    <option value="">Semua lokasi</option>
                                    @foreach(($locations ?? collect()) as $l)
                                        <option value="{{ $l->address }}" {{ request('loc') === $l->address ? 'selected' : '' }}>
                                            {{ $l->address }} ({{ $l->kos_count }} kos)
                                        </option>
                                    @endforeach
                                    @if(request('loc') && !($locations ?? collect())->contains('address', request('loc')))
                                        <option value="{{ request('loc') }}" selected>{{ request('loc') }}</option>
                                    @endif
                                </select>
                                <p class="mt-1.5 text-[11px] text-slate-500 dark:text-slate-500">Kosongkan untuk melihat semua lokasi.</p>
                            </div>
                        @endif

                        {{-- Facilities (categorized accordion) --}}
                        @if($fasilitasList->isNotEmpty())
                            @php
                                $catLabels = [
                                    'room' => 'Fasilitas Kamar',
                                    'bathroom' => 'Kamar Mandi',
                                    'common' => 'Fasilitas Bersama',
                                    'parking' => 'Parkir',
                                    'security' => 'Keamanan',
                                    'service' => 'Layanan',
                                    'lainnya' => 'Fasilitas Lainnya',
                                ];
                            @endphp
                            <div x-data="{ openFacility: {{ array_key_first($facilityCategories) ? "'".array_key_first($facilityCategories)."'" : 'null' }} }">
                                <label class="field-label">Fasilitas</label>
                                <div class="mt-2 space-y-2">
                                    @foreach($facilityCategories as $catKey => $facilities)
                                        @php
                                            $label = $catLabels[$catKey] ?? 'Fasilitas';
                                            $activeInGroup = collect(request('facilities', []))->intersect($facilities->pluck('id'))->isNotEmpty();
                                        @endphp
                                        <div class="rounded-xl border border-slate-100 dark:border-white/[0.08] overflow-hidden">
                                            <button type="button"
                                                     class="w-full flex items-center justify-between gap-2 px-3.5 py-2.5 text-left bg-slate-50/60 dark:bg-surface-elevated/40 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500/40"
                                                     @click="openFacility = openFacility === '{{ $catKey }}' ? null : '{{ $catKey }}'"
                                                     :aria-expanded="(openFacility === '{{ $catKey }}').toString()"
                                                     aria-controls="facility-panel-{{ $catKey }}">
                                                <span class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 dark:text-slate-200">
                                                    <i class="ri-checkbox-blank-circle-line text-[11px] text-primary-400"></i> {{ $label }}
                                                    @if($activeInGroup)
                                                        <span class="w-1.5 h-1.5 rounded-full bg-primary-500"></span>
                                                    @endif
                                                </span>
                                                <i class="ri-arrow-down-s-line text-slate-500 transition-transform" :class="openFacility === '{{ $catKey }}' ? 'rotate-180' : ''"></i>
                                            </button>
                                            <div id="facility-panel-{{ $catKey }}" x-show="openFacility === '{{ $catKey }}'" x-cloak x-transition
                                                 class="px-3.5 py-3 flex flex-wrap gap-2" role="region">
                                                @foreach($facilities as $f)
                                                    @php $checked = in_array($f->id, request('facilities', [])); @endphp
                                                    <label class="inline-flex items-center gap-1.5 text-xs font-medium px-3 py-1.5 rounded-lg cursor-pointer transition border {{ $checked ? 'bg-primary-50 dark:bg-primary-500/10 border-primary-300 dark:border-primary-500/40 text-primary-700 dark:text-primary-300' : 'bg-white dark:bg-surface-elevated border-slate-100 dark:border-white/[0.08] text-slate-600 dark:text-slate-300 hover:border-primary-300 dark:hover:border-primary-500/50' }}">
                                                        <input type="checkbox" name="facilities[]" value="{{ $f->id }}" {{ $checked ? 'checked' : '' }}
                                                               class="sr-only">
                                                        @if($f->icon)
                                                            <i class="{{ $f->icon }} text-sm"></i>
                                                        @endif
                                                        {{ $f->name }}
                                                    </label>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="sticky bottom-0 bg-white dark:bg-surface-elevated border-t border-slate-100 dark:border-white/[0.08] px-6 py-4 flex items-center gap-3">
                        <a href="{{ route('tenant.kos.index') }}" class="flex-1 text-center text-sm font-semibold py-2.5 rounded-xl border border-slate-200 dark:border-white/[0.08] text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                            Atur Ulang
                        </a>
                        <button type="submit" x-on:click="filterOpen = false"
                                class="flex-1 text-center text-sm font-semibold py-2.5 rounded-xl bg-primary-700 hover:bg-primary-700 text-white transition shadow-sm shadow-primary-500/30">
                            Terapkan Filter
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Active Filter Pills --}}
        @if(request()->hasAny(['q', 'loc', 'price_min', 'price_max', 'facilities', 'tersedia_only']) || request('sort', 'terbaru') !== 'terbaru')
            <div class="flex flex-wrap items-center gap-2">
                @if(request('loc'))
                    <span class="inline-flex items-center gap-1 text-xs font-medium bg-slate-100 dark:bg-surface-elevated text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-white/[0.08] px-2.5 py-1 rounded-full">
                        <i class="ri-map-pin-2-line text-[10px]"></i>
                        <span class="max-w-[14rem] truncate">{{ request('loc') }}</span>
                        <a href="{{ request()->fullUrlWithQuery(['loc' => null]) }}" class="ml-0.5 hover:text-slate-900 dark:hover:text-white" aria-label="Hapus lokasi">&times;</a>
                    </span>
                @endif
                @if(request('q'))
                    <span class="inline-flex items-center gap-1 text-xs font-medium bg-primary-50 dark:bg-primary-500/10 text-primary-700 dark:text-primary-300 border border-primary-200 dark:border-primary-500/30 px-2.5 py-1 rounded-full">
                        {{ request('q') }}
                        <a href="{{ request()->fullUrlWithQuery(['q' => null]) }}" class="ml-0.5 hover:text-primary-900 dark:hover:text-primary-100" aria-label="Hapus pencarian">&times;</a>
                    </span>
                @endif
                @if(request('price_min') || request('price_max'))
                    <span class="inline-flex items-center gap-1 text-xs font-medium bg-slate-100 dark:bg-surface-elevated text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-white/[0.08] px-2.5 py-1 rounded-full">
                        @if(request('price_min') && request('price_max'))
                            Rp {{ number_format(request('price_min'), 0, ',', '.') }} - {{ number_format(request('price_max'), 0, ',', '.') }}
                        @elseif(request('price_min'))
                            &ge; Rp {{ number_format(request('price_min'), 0, ',', '.') }}
                        @else
                            &le; Rp {{ number_format(request('price_max'), 0, ',', '.') }}
                        @endif
                        <a href="{{ request()->fullUrlWithQuery(['price_min' => null, 'price_max' => null]) }}" class="ml-0.5 hover:text-slate-900 dark:hover:text-white" aria-label="Hapus harga">&times;</a>
                    </span>
                @endif
                @foreach(request('facilities', []) as $fid)
                    @php $fac = $fasilitasList->firstWhere('id', $fid); @endphp
                    @if($fac)
                        <span class="inline-flex items-center gap-1 text-xs font-medium bg-slate-100 dark:bg-surface-elevated text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-white/[0.08] px-2.5 py-1 rounded-full">
                            {{ $fac->name }}
                            <a href="{{ request()->fullUrlWithQuery(['facilities' => collect(request('facilities', []))->filter(fn ($v) => $v != $fid)->values()->all() ?: null]) }}" class="ml-0.5 hover:text-slate-900 dark:hover:text-white" aria-label="Hapus {{ $fac->name }}">&times;</a>
                        </span>
                    @endif
                @endforeach
                @if(request('tersedia_only'))
                    <span class="inline-flex items-center gap-1 text-xs font-medium bg-green-50 dark:bg-green-500/10 text-green-700 dark:text-green-300 border border-green-200 dark:border-green-500/30 px-2.5 py-1 rounded-full">
                        <i class="ri-door-open-line text-[10px]"></i> Tersedia
                        <a href="{{ request()->fullUrlWithQuery(['tersedia_only' => null]) }}" class="ml-0.5 hover:text-green-900 dark:hover:text-green-100" aria-label="Hapus filter tersedia">&times;</a>
                    </span>
                @endif
                @if(request('sort', 'terbaru') !== 'terbaru')
                    <span class="inline-flex items-center gap-1 text-xs font-medium bg-slate-100 dark:bg-surface-elevated text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-white/[0.08] px-2.5 py-1 rounded-full">
                        @switch(request('sort'))
                            @case('harga_terendah') Harga Terendah @break
                            @case('harga_tertinggi') Harga Tertinggi @break
                            @case('terbanyak_disewa') Terbanyak Disewa @break
                            @case('paling_banyak_favorit') Paling Banyak Favorit @break
                        @endswitch
                        <a href="{{ request()->fullUrlWithQuery(['sort' => null]) }}" class="ml-0.5 hover:text-slate-900 dark:hover:text-white" aria-label="Hapus urutan">&times;</a>
                    </span>
                @endif
                <a href="{{ route('tenant.kos.index') }}" class="text-xs font-semibold text-slate-500 dark:text-slate-400 hover:text-primary-500 transition">
                    <i class="ri-close-circle-line"></i> Reset
                </a>
            </div>
        @endif

        {{-- Result Count --}}
        @if(!$kosList->isEmpty())
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p role="status" class="text-sm font-medium text-slate-600 dark:text-slate-300">
                    {{ $kosList->total() }} kos ditemukan
                    @if(request('q'))
                        — hasil pencarian untuk "<span class="font-semibold text-primary-600 dark:text-primary-300">{{ request('q') }}</span>"
                    @endif
                    @if(request()->filled('facilities'))
                        @php
                            $activeFacNames = collect(request('facilities', []))
                                ->map(fn ($fid) => $fasilitasList->firstWhere('id', $fid)?->name)
                                ->filter()
                                ->values();
                        @endphp
                        @if($activeFacNames->isNotEmpty())
                            — dengan fasilitas <span class="font-semibold text-primary-600 dark:text-primary-300">{{ $activeFacNames->implode(', ') }}</span>
                        @endif
                    @endif
                </p>

                {{-- Sort dropdown --}}
                <form method="GET" action="{{ route('tenant.kos.index') }}" class="hidden sm:flex items-center gap-2">
                    @foreach(['q', 'loc', 'price_min', 'price_max', 'tersedia_only'] as $param)
                        @if(request($param))
                            <input type="hidden" name="{{ $param }}" value="{{ request($param) }}">
                        @endif
                    @endforeach
                    @foreach(request('facilities', []) as $fid)
                        <input type="hidden" name="facilities[]" value="{{ $fid }}">
                    @endforeach
                    <label for="sort-top" class="text-xs font-medium text-slate-500 dark:text-slate-400">Urutkan</label>
                    <select id="sort-top" name="sort" onchange="this.form.submit()"
                            class="field-input py-2 pl-3 pr-8 w-auto">
                        @foreach([
                            'terbaru' => 'Terbaru',
                            'harga_terendah' => 'Harga Terendah',
                            'harga_tertinggi' => 'Harga Tertinggi',
                            'terbanyak_disewa' => 'Terbanyak Disewa',
                            'paling_banyak_favorit' => 'Paling Banyak Favorit',
                        ] as $val => $label)
                            <option value="{{ $val }}" {{ request('sort', 'terbaru') === $val ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
        @endif

        @if($kosList->isEmpty())
            {{-- Empty State --}}
            @php
                $emptyTitle = request('q')
                    ? 'Kos tidak ditemukan'
                    : (request('facilities') ? 'Kos dengan fasilitas ini tidak ditemukan'
                        : (request('loc') ? 'Kos tidak ditemukan di lokasi ini' : 'Kos belum tersedia'));
                if (request('q')) {
                    $emptyDesc = 'Pencarian untuk "' . request('q') . '" tidak menemukan kos yang sesuai.';
                } elseif (request('facilities')) {
                    $emptyDesc = 'Belum ada kos aktif yang memiliki fasilitas yang dipilih. Coba fasilitas lain atau reset filter.';
                } elseif (request('loc')) {
                    $emptyDesc = 'Tidak ada kos yang tersedia di alamat "' . request('loc') . '". Coba lokasi lain atau hapus filter lokasi.';
                } else {
                    $emptyDesc = 'Belum ada kos yang terdaftar di sistem saat ini.';
                }
            @endphp
            <div class="card-surface">
                <x-empty-state
                    :icon="request('q') ? 'ri-search-line' : (request('facilities') ? 'ri-function-line' : 'ri-home-search-line')"
                    :title="$emptyTitle"
                    :description="$emptyDesc"
                >
                    <div class="flex flex-wrap items-center justify-center gap-3">
                        @if(request('q'))
                            <a href="{{ request()->fullUrlWithQuery(['q' => null, 'page' => null]) }}" class="btn-secondary">
                                <i class="ri-close-circle-line"></i> Hapus Pencarian
                            </a>
                        @endif
                        @if(request('facilities'))
                            <a href="{{ request()->fullUrlWithQuery(['facilities' => null, 'page' => null]) }}" class="btn-secondary">
                                <i class="ri-function-line"></i> Hapus Filter Fasilitas
                            </a>
                        @endif
                        @if(request('loc') && !request()->hasAny(['q', 'price_min', 'price_max', 'facilities', 'tersedia_only']))
                            <a href="{{ request()->fullUrlWithQuery(['loc' => null]) }}" class="btn-secondary">
                                <i class="ri-close-circle-line"></i> Hapus Lokasi
                            </a>
                        @endif
                        <a href="{{ route('tenant.kos.index') }}" class="btn-secondary">
                            <i class="ri-eye-line"></i> Lihat Semua Kos
                        </a>
                    </div>
                </x-empty-state>
            </div>
        @else
            {{-- Kos Cards --}}
            <div id="hasil" class="scroll-mt-24 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach($kosList as $kos)
                    @include('tenant.partials.kos-card', [
                        'kos' => $kos,
                        'favoritedIds' => $favoritedIds,
                        'filterHighlight' => request()->filled('facilities'),
                    ])
                @endforeach
            </div>

            <div class="flex justify-center">{{ $kosList->links() }}</div>
        @endif

        {{-- Promosi & partner — ditempatkan setelah hasil organik agar tidak
             mengganggu pencarian. --}}
        @if(($promotedKos ?? collect())->isNotEmpty() || ($marketplaceAds ?? collect())->isNotEmpty())
            <div class="border-t border-slate-100 dark:border-white/[0.08]"></div>
        @endif

        {{-- SECTION A — KOS TERPILIH (promosi kos owner) --}}
        @if(($promotedKos ?? collect())->isNotEmpty())
            <section aria-label="Kos terpilih" class="space-y-3">
                <div class="flex items-center gap-2 flex-wrap">
                    <h2 class="text-sm font-bold text-slate-900 dark:text-slate-50">Kos Terpilih</h2>
                    <span class="inline-flex items-center gap-1 rounded-full text-[11px] font-semibold px-2.5 py-1 bg-amber-500/10 text-amber-700 dark:text-amber-400 border border-amber-200 dark:border-amber-500/30">
                        <i class="ri-star-fill text-[11px]"></i> Kos Unggulan
                    </span>
                    <span class="text-meta">Promosi Kos</span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                    @foreach($promotedKos as $promo)
                        @include('tenant.partials.promoted-kos', ['campaign' => $promo, 'placement' => 'marketplace'])
                    @endforeach
                </div>
            </section>
        @endif

        {{-- SECTION B — DARI PARTNER (iklan pihak ketiga) --}}
        @if(($marketplaceAds ?? collect())->isNotEmpty())
            <section aria-label="Dari partner" class="space-y-3">
                <div class="flex items-center gap-2 flex-wrap">
                    <h2 class="text-sm font-bold text-slate-900 dark:text-slate-50">Dari Partner</h2>
                    <span class="text-meta">Iklan Partner</span>
                </div>
                <div class="section-tint rounded-xl p-3 sm:p-4 space-y-2.5">
                    @foreach($marketplaceAds as $ad)
                        @include('tenant.partials.partner-ad', [
                            'ad' => $ad,
                            'placement' => 'marketplace',
                            'variant' => 'compact',
                        ])
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</x-app-layout>
