<x-app-layout>
    <div class="space-y-6">
        <x-breadcrumb :items="[
            ['label' => 'Cari Kos', 'url' => route('tenant.kos.index')],
            ['label' => $kos->name],
        ]" />

        {{-- Mobile sticky CTA — selalu terlihat, booking dinonaktifkan bila penuh.
             Ditempatkan di awal DOM karena posisinya fixed; ini juga menjaga
             tautan kos saat ini tetap di luar area rekomendasi "Kos Lain". --}}
        <div class="fixed inset-x-0 bottom-[var(--bottom-nav-total)] z-40 border-t border-slate-200 bg-white/95 px-3 py-2.5 backdrop-blur-xl shadow-[0_-4px_20px_rgba(0,0,0,0.06)] sm:px-4 sm:py-3 lg:hidden dark:border-white/[0.08] dark:bg-surface-elevated/95">
            <div class="flex items-center gap-2.5">
                <div class="min-w-0 flex-1">
                    @if($kamarTersedia->count() > 0)
                        @if(!is_null($hargaMulai))
                            <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Mulai dari</p>
                            <p class="text-[15px] font-bold leading-tight text-slate-900 sm:text-lg dark:text-slate-50">Rp {{ number_format($hargaMulai, 0, ',', '.') }}<span class="text-[11px] font-medium text-slate-500 dark:text-slate-400">/bln</span></p>
                        @else
                            <p class="text-sm font-bold leading-tight text-slate-900 dark:text-slate-50">Tersedia untuk disewa</p>
                        @endif
                        <p class="mt-0.5 text-[10px] font-medium text-emerald-600 dark:text-emerald-400">{{ $kamarTersedia->count() }} kamar tersedia</p>
                    @else
                        <p class="text-sm font-bold leading-tight text-slate-900 dark:text-slate-50">Kamar sedang penuh</p>
                        <p class="mt-0.5 text-[10px] font-medium text-slate-500 dark:text-slate-400">Tanya owner untuk ketersediaan berikutnya.</p>
                    @endif
                </div>
                <a href="{{ route('tenant.kos.ask', $kos) }}"
                   class="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-2.5 py-2.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 active:scale-[0.98] dark:border-white/[0.08] dark:bg-white/[0.06] dark:text-slate-200">
                    <i class="ri-question-answer-line"></i> Tanya Owner
                </a>
                @if($kamarTersedia->count() > 0)
                    <a href="{{ route('tenant.booking.create', ['kos_id' => $kos->id]) }}"
                       class="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-xl bg-primary-600 px-2.5 py-2.5 text-xs font-bold text-white shadow-sm shadow-primary-500/25 transition hover:bg-primary-700 active:scale-[0.98]"
                       aria-label="Ajukan Booking">
                        <i class="ri-calendar-check-line"></i> Booking
                    </a>
                @else
                    <button type="button" disabled title="Semua kamar sedang terisi"
                            class="inline-flex shrink-0 cursor-not-allowed items-center justify-center gap-1.5 rounded-xl bg-slate-200 px-2.5 py-2.5 text-xs font-bold text-slate-500 opacity-70 dark:bg-slate-700 dark:text-slate-400"
                            aria-label="Ajukan Booking tidak tersedia karena semua kamar terisi">
                        <i class="ri-calendar-check-line"></i> Booking
                    </button>
                @endif
            </div>
        </div>

        {{-- Hero Section --}}
        <div class="bg-white dark:bg-surface-elevated rounded-xl border border-slate-200 dark:border-slate-700 overflow-hidden">
            @php
                $galleryPaths = $kos->galleryPhotoPaths();
                $galleryCount = count($galleryPaths);
                $galleryUrls = array_map(fn($p) => asset('storage/'.$p), $galleryPaths);
                $galleryUrlsJson = json_encode($galleryUrls, JSON_UNESCAPED_SLASHES);
            @endphp
            <!-- x-data="{ viewerOpen: false }" -->
            <div class="relative h-56 sm:h-72 overflow-hidden bg-gradient-to-br from-slate-100 via-primary-50 to-primary-100 dark:from-surface-elevated dark:via-surface-elevated dark:to-surface-elevated"
                 x-data="{ viewerOpen: false, idx: 0, photos: {{ $galleryUrlsJson }} }"
                 data-hero-gallery>
                <div class="absolute -right-10 -top-10 w-44 h-44 rounded-full bg-slate-100/70 dark:bg-slate-800/60"></div>
                <div class="absolute -left-12 bottom-[-3rem] w-48 h-48 rounded-full bg-slate-100/60 dark:bg-slate-800/40"></div>
                @if($galleryCount > 0)
                    <button type="button"
                            @click="viewerOpen = true; $nextTick(() => $refs.viewerClose?.focus())"
                            class="absolute inset-0 w-full h-full p-0 border-0 bg-transparent cursor-zoom-in group focus:outline-none focus-visible:ring-4 focus-visible:ring-white/40"
                            aria-label="Perbesar foto {{ $kos->name }}"
                            :aria-label="'Perbesar foto ' + (idx+1) + ' dari ' + photos.length"
                            aria-haspopup="dialog">
                        <template x-for="(ph, i) in photos" :key="i">
                            <img x-show="idx === i" :src="ph" alt="Foto {{ $kos->name }}" :alt="'Foto ' + (i+1)" class="absolute inset-0 w-full h-full object-cover transition-transform duration-300 group-hover:scale-[1.02]" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                        </template>
                        <div class="absolute inset-0 hidden items-center justify-center bg-gradient-to-br from-primary-100 via-primary-50 to-primary-50/60 dark:from-surface-elevated dark:via-surface-elevated dark:to-surface-elevated">
                            <span class="text-5xl font-bold text-primary-300/70 dark:text-primary-400/30 select-none">{{ strtoupper(mb_substr($kos->name, 0, 2)) }}</span>
                        </div>
                    </button>
                    <span role="status" class="absolute bottom-4 right-4 inline-flex items-center gap-1.5 bg-black/40 backdrop-blur text-white text-[11px] font-semibold px-2.5 py-1 rounded-lg shadow-sm">
                        <i class="ri-image-2-line text-xs"></i>
                        <span>{{ $galleryCount }} foto</span>
                    </span>
                    <template x-if="photos.length > 1">
                        <div>
                            <button type="button" @click.stop="idx = (idx - 1 + photos.length) % photos.length" class="absolute left-2 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-black/40 hover:bg-black/60 text-white flex items-center justify-center z-10" aria-label="Foto sebelumnya"><i class="ri-arrow-left-s-line"></i></button>
                            <button type="button" @click.stop="idx = (idx + 1) % photos.length" class="absolute right-2 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-black/40 hover:bg-black/60 text-white flex items-center justify-center z-10" aria-label="Foto selanjutnya"><i class="ri-arrow-right-s-line"></i></button>
                            <div class="absolute bottom-2 left-1/2 -translate-x-1/2 flex gap-1.5 z-10">
                                <template x-for="(ph, i) in photos" :key="i">
                                    <button type="button" @click.stop="idx = i" :class="idx === i ? 'bg-white' : 'bg-white/40'" class="w-2 h-2 rounded-full transition" :aria-label="'Foto ' + (i+1)"></button>
                                </template>
                            </div>
                        </div>
                    </template>
                @else
                    <div class="absolute inset-0 flex items-center justify-center">
                        <div class="flex flex-col items-center gap-2">
                            <span class="text-5xl font-bold text-primary-300/70 dark:text-primary-400/30 select-none">{{ mb_substr($kos->name, 0, 1) }}</span>
                            <span class="text-xs font-medium text-primary-300/50 dark:text-primary-400/30">Foto belum tersedia</span>
                        </div>
                    </div>
                @endif
                <span class="absolute top-4 left-4 inline-flex items-center gap-1 bg-white/95 dark:bg-surface-elevated/95 backdrop-blur text-xs font-bold {{ $kamarTersedia->count() > 0 ? 'text-green-700 dark:text-green-300' : 'text-slate-600 dark:text-slate-300' }} px-3 py-1.5 rounded-lg shadow-sm z-10">
                    <i class="{{ $kamarTersedia->count() > 0 ? 'ri-door-open-line' : 'ri-door-closed-line' }}"></i>
                    {{ $kamarTersedia->count() }} kamar tersedia
                </span>
                @auth
                    <form method="POST" action="{{ route('tenant.favorites.toggle') }}" class="absolute top-4 right-4 z-20"
                          x-data="{ submitting: false }" x-on:submit="submitting = true">
                        @csrf
                        <input type="hidden" name="kos_id" value="{{ $kos->id }}">
                        <button type="submit" :disabled="submitting"
                                class="w-10 h-10 rounded-full flex items-center justify-center bg-black/20 hover:bg-white/30 dark:hover:bg-white/20 backdrop-blur-sm transition disabled:opacity-60 disabled:cursor-wait {{ $isFavorited ? 'text-red-500' : 'text-white/80 hover:text-white' }}"
                                aria-label="{{ $isFavorited ? 'Hapus dari favorit' : 'Tambah ke favorit' }}">
                            <i class="{{ $isFavorited ? 'ri-heart-3-fill' : 'ri-heart-3-line' }} text-lg"></i>
                        </button>
                    </form>
                @endauth

                {{-- Gallery lightbox --}}
                <template x-if="viewerOpen && photos.length > 0">
                    <div class="fixed inset-0 z-[60] flex items-center justify-center p-4" role="dialog" aria-modal="true" :aria-label="'Foto ' + (idx+1) + ' dari ' + photos.length"
                         @keydown.escape.window="viewerOpen = false" @keydown.arrow-left.window="if(viewerOpen && photos.length>1) idx=(idx-1+photos.length)%photos.length" @keydown.arrow-right.window="if(viewerOpen && photos.length>1) idx=(idx+1)%photos.length">
                        <div class="absolute inset-0 bg-black/80 backdrop-blur-sm" @click="viewerOpen = false"></div>
                        <div class="relative max-w-4xl w-full rounded-2xl overflow-hidden bg-slate-900 shadow-2xl">
                            <img :src="photos[idx]" :alt="'Foto ' + (idx+1)" class="w-full max-h-[80vh] object-contain bg-slate-900">
                            <button x-show="photos.length > 1" @click="idx=(idx-1+photos.length)%photos.length" class="absolute left-3 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-black/50 hover:bg-black/70 text-white flex items-center justify-center" aria-label="Sebelumnya"><i class="ri-arrow-left-s-line text-xl"></i></button>
                            <button x-show="photos.length > 1" @click="idx=(idx+1)%photos.length" class="absolute right-3 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-black/50 hover:bg-black/70 text-white flex items-center justify-center" aria-label="Selanjutnya"><i class="ri-arrow-right-s-line text-xl"></i></button>
                            <div class="absolute top-3 right-3 z-10">
                                <button type="button" x-ref="viewerClose" @click="viewerOpen = false"
                                        class="w-10 h-10 rounded-full flex items-center justify-center bg-black/50 hover:bg-black/70 text-white transition focus:outline-none focus-visible:ring-4 focus-visible:ring-white/60"
                                        aria-label="Tutup foto">
                                    <i class="ri-close-line text-xl"></i>
                                </button>
                            </div>
                            <p role="status" class="absolute bottom-3 left-1/2 -translate-x-1/2 text-xs font-semibold text-white/90 bg-black/40 px-2.5 py-1 rounded-lg" x-text="(idx+1) + '/' + photos.length"></p>
                        </div>
                    </div>
                </template>
                {{-- Thumbnails removed: navigasi foto sudah tersedia di lightbox
                     agar strip kecil tidak menutupi foto utama. --}}
            </div>

            <div class="p-6 grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 space-y-5">
                    {{-- Name & Address --}}
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-slate-50">{{ $kos->name }}</h1>
                        </div>
                        <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-2 text-sm text-slate-500 dark:text-slate-400">
                            <span class="inline-flex items-center gap-1.5"><i class="ri-map-pin-2-fill text-primary-500"></i> {{ $kos->address }}</span>
                            @if($kos->phone)
                                <span class="inline-flex items-center gap-1.5"><i class="ri-phone-line text-primary-500"></i> {{ $kos->phone }}</span>
                            @endif
                            <span class="inline-flex items-center gap-1.5"><i class="ri-heart-3-fill text-red-400"></i> {{ $favoriteCount }} favorit</span>
                        </div>
                    </div>

                    {{-- Quick Stats --}}
                    <div class="grid grid-cols-2 gap-3 {{ is_null($hargaMulai) ? '' : 'sm:grid-cols-3' }}">
                        <div class="metric-card text-center">
                            <p class="text-label">Total Kamar</p>
                            <p class="mt-0.5 text-lg font-bold text-slate-900 dark:text-slate-50">{{ $allKamar->count() }}</p>
                        </div>
                        <div class="metric-card text-center border-green-200/60 dark:border-green-500/20">
                            <p class="text-label text-green-600/70 dark:text-green-400/60">Tersedia</p>
                            <p class="mt-0.5 text-lg font-bold text-green-700 dark:text-green-300">{{ $kamarTersedia->count() }}</p>
                        </div>
                        @if(!is_null($hargaMulai))
                            <div class="metric-card col-span-2 text-center px-2 sm:col-span-1">
                                <p class="text-label text-primary-500/70 dark:text-primary-400/60">Mulai dari</p>
                                <p class="mt-0.5 whitespace-nowrap text-sm font-semibold leading-tight text-primary-700 dark:text-primary-300">Rp {{ number_format($hargaMulai, 0, ',', '.') }}<span class="text-meta">/bln</span></p>
                            </div>
                        @endif
                    </div>

                    {{-- Description --}}
                    @if($kos->description)
                        <div>
                            <h2 class="text-label">Tentang Kos</h2>
                            <p class="mt-1.5 text-sm text-slate-600 dark:text-slate-300 leading-relaxed">{{ $kos->description }}</p>
                        </div>
                    @else
                        <div>
                            <h2 class="text-label">Tentang Kos</h2>
                            <p class="mt-1.5 text-sm text-slate-500 dark:text-slate-500 italic">Belum ada deskripsi dari pengelola.</p>
                        </div>
                    @endif

                    {{-- Facilities (categorized) --}}
                    @php
                        $groupLabels = [
                            'kamar' => 'Fasilitas Kamar',
                            'kamar_mandi' => 'Kamar Mandi',
                            'bersama' => 'Fasilitas Bersama',
                            'parkir_keamanan' => 'Parkir & Keamanan',
                            'layanan' => 'Layanan',
                            'lainnya' => 'Fasilitas Lainnya',
                        ];
                        $groupIcons = [
                            'kamar' => 'ri-hotel-bed-line',
                            'kamar_mandi' => 'ri-drop-line',
                            'bersama' => 'ri-restaurant-2-line',
                            'parkir_keamanan' => 'ri-parking-line',
                            'layanan' => 'ri-tools-line',
                            'lainnya' => 'ri-apps-2-line',
                        ];
                    @endphp
                    <div x-data="{ open: null }">
                        <h2 class="text-label">Fasilitas Kos</h2>
                        @if(count($facilityGroups))
                            <p class="mt-1 text-xs text-slate-500 dark:text-slate-500">Fasilitas yang tersedia pada kos ini.</p>
                            <div class="mt-3 space-y-2.5">
                                @foreach($facilityGroups as $key => $group)
                                    @php $label = $groupLabels[$key] ?? 'Fasilitas'; $gicon = $groupIcons[$key] ?? 'ri-check-line'; @endphp
                                    <div class="rounded-xl border border-slate-100 dark:border-white/[0.08] overflow-hidden">
                                        <button type="button"
                                                 class="w-full flex items-center justify-between gap-2 px-4 py-3 text-left bg-slate-50/60 dark:bg-surface-elevated/40 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500/40"
                                                 @click="open = open === '{{ $key }}' ? null : '{{ $key }}'"
                                                 :aria-expanded="(open === '{{ $key }}').toString()"
                                                 aria-controls="facility-group-{{ $key }}">
                                            <span class="inline-flex items-center gap-2 text-sm font-semibold text-slate-800 dark:text-slate-200">
                                                <i class="{{ $gicon }} text-primary-500"></i> {{ $label }}
                                            </span>
                                            <span class="inline-flex items-center gap-2">
                                                <span class="text-[11px] font-bold text-slate-500">{{ $group->count() }}</span>
                                                <i class="ri-arrow-down-s-line text-slate-500 transition-transform" :class="open === '{{ $key }}' ? 'rotate-180' : ''"></i>
                                            </span>
                                        </button>
                                        <ul id="facility-group-{{ $key }}" x-show="open === '{{ $key }}'" x-cloak x-transition
                                            class="px-4 pb-3 pt-1 grid grid-cols-2 gap-1.5" role="region">
                                            @foreach($group as $f)
                                                <li class="flex items-center gap-1.5 text-xs font-medium text-slate-600 dark:text-slate-300">
                                                    <i class="ri-check-line text-green-500 text-[11px]"></i>
                                                    @if(!empty($f['icon']))
                                                        <i class="{{ str_starts_with($f['icon'], 'ri-') ? $f['icon'] : 'ri-'.$f['icon'].'-line' }} text-primary-500 text-[11px]"></i>
                                                    @endif
                                                    {{ $f['name'] }}
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="mt-1.5 text-sm text-slate-500 dark:text-slate-500">Informasi fasilitas belum tersedia. Hubungi pemilik untuk detail lengkap.</p>
                        @endif
                    </div>

                    {{-- Rules --}}
                    @if($kos->rules)
                        <div>
                            <h2 class="text-label">Peraturan</h2>
                            <p class="mt-1.5 text-sm text-slate-600 dark:text-slate-300 leading-relaxed">{{ $kos->rules }}</p>
                        </div>
                    @endif
                </div>

                {{-- Sidebar --}}
                <aside class="space-y-4">
                    <div class="relative overflow-hidden rounded-2xl border border-primary-100 bg-gradient-to-br from-orange-50 via-white to-white p-5 shadow-sm dark:border-primary-500/20 dark:from-primary-500/[0.08] dark:via-surface-elevated dark:to-surface-elevated">
                        <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-primary-600/80 dark:text-primary-300/80">Mulai dari</p>
                        @if(!is_null($hargaMulai))
                            <p class="mt-1 text-2xl font-black tracking-tight text-slate-900 dark:text-slate-50">Rp {{ number_format($hargaMulai, 0, ',', '.') }}<span class="text-xs font-medium text-slate-500 dark:text-slate-400">/bln</span></p>
                        @else
                            <p class="mt-1 text-lg font-bold text-slate-900 dark:text-slate-50">Hubungi pemilik</p>
                        @endif
                        <p class="mt-1 inline-flex items-center gap-1.5 text-xs font-semibold {{ $kamarTersedia->count() > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ $kamarTersedia->count() > 0 ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                            {{ $kamarTersedia->count() > 0 ? $kamarTersedia->count().' kamar tersedia' : 'Semua kamar sedang terisi' }}
                        </p>

                        @if($kamarTersedia->count() > 0)
                            <a href="{{ route('tenant.booking.create', ['kos_id' => $kos->id]) }}" class="btn-primary mt-4 w-full">
                                <i class="ri-calendar-check-line"></i> Ajukan Booking
                            </a>
                        @else
                            <button type="button" disabled title="Semua kamar sedang terisi"
                                    class="btn-primary mt-4 w-full">
                                <i class="ri-calendar-check-line"></i> Ajukan Booking
                            </button>
                            <p class="mt-2 text-center text-[11px] font-medium text-slate-500 dark:text-slate-400">Booking dibuka saat ada kamar kosong.</p>
                        @endif
                        <a href="{{ route('tenant.kos.ask', $kos) }}" class="btn-secondary mt-2 w-full">
                            <i class="ri-question-answer-line"></i> Tanya Owner
                        </a>

                        <div class="mt-4 space-y-2 border-t border-primary-100/70 pt-3 text-[11px] font-medium text-slate-500 dark:border-white/[0.08] dark:text-slate-400">
                            <p class="flex items-center gap-2"><i class="ri-shield-check-line text-emerald-500"></i> Booking dikonfirmasi pengelola</p>
                            <p class="flex items-center gap-2"><i class="ri-price-tag-3-line text-primary-500"></i> Harga jelas sebelum booking</p>
                            <p class="flex items-center gap-2"><i class="ri-map-pin-2-line text-rose-500"></i> Lokasi tersedia di Google Maps</p>
                        </div>
                    </div>

                    <div class="rounded-xl border border-slate-100 dark:border-white/[0.08] bg-slate-50/60 dark:bg-surface-elevated/40 p-5">
                        <h2 class="text-label">Informasi Pemilik</h2>
                        <div class="mt-3 flex items-center gap-3">
                            <span class="w-11 h-11 rounded-full bg-primary-100 dark:bg-primary-500/15 text-primary-600 dark:text-primary-300 flex items-center justify-center text-base font-bold uppercase shrink-0">{{ mb_substr($kos->owner?->name ?? '?', 0, 1) }}</span>
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-slate-900 dark:text-slate-50 truncate">{{ $kos->owner?->name ?? 'Pemilik Kos' }}</p>
                                <p class="text-xs text-slate-500 dark:text-slate-500">Pemilik KosManager</p>
                            </div>
                        </div>
                        @if($kos->phone)
                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $kos->phone) }}" class="mt-4 w-full inline-flex justify-center items-center gap-2 text-sm font-semibold text-primary-600 dark:text-primary-300 border border-primary-200 dark:border-primary-500/30 hover:bg-primary-50 dark:hover:bg-primary-500/10 px-4 py-2.5 rounded-xl transition">
                                <i class="ri-phone-line"></i> Hubungi Pemilik
                            </a>
                        @endif
                        <a href="{{ route('tenant.kos.ask', $kos) }}" class="btn-primary mt-2.5 w-full">
                            <i class="ri-question-answer-line"></i> Tanya Owner
                        </a>
                    </div>
                    <div class="rounded-xl border border-slate-100 dark:border-white/[0.08] p-5">
                        <h2 class="text-label">Cara Booking</h2>
                        <ol class="mt-3 space-y-2.5 text-xs text-slate-500 dark:text-slate-400">
                            <li class="flex gap-2"><span class="shrink-0 w-5 h-5 rounded-full bg-primary-100 dark:bg-primary-500/15 text-primary-600 dark:text-primary-300 font-bold flex items-center justify-center text-[10px]">1</span> Pilih kamar yang tersedia di bawah.</li>
                            <li class="flex gap-2"><span class="shrink-0 w-5 h-5 rounded-full bg-primary-100 dark:bg-primary-500/15 text-primary-600 dark:text-primary-300 font-bold flex items-center justify-center text-[10px]">2</span> Tentukan periode sewa lalu konfirmasi booking.</li>
                            <li class="flex gap-2"><span class="shrink-0 w-5 h-5 rounded-full bg-primary-100 dark:bg-primary-500/15 text-primary-600 dark:text-primary-300 font-bold flex items-center justify-center text-[10px]">3</span> Booking diajukan, lalu dikonfirmasi pemilik kos sebelum check-in.</li>
                        </ol>
                    </div>

                    <div class="rounded-xl border border-slate-100 dark:border-white/[0.08] p-5">
                        <h2 class="text-label">Kenapa Booking di KosManager?</h2>
                        <ul class="mt-3 space-y-2.5 text-xs text-slate-500 dark:text-slate-400">
                            <li class="flex gap-2"><span class="shrink-0 text-emerald-500"><i class="ri-check-line"></i></span> Booking menunggu konfirmasi pengelola</li>
                            <li class="flex gap-2"><span class="shrink-0 text-emerald-500"><i class="ri-check-line"></i></span> Harga ditampilkan sebelum booking</li>
                            <li class="flex gap-2"><span class="shrink-0 text-emerald-500"><i class="ri-check-line"></i></span> Data pembayaran aman</li>
                            <li class="flex gap-2"><span class="shrink-0 text-emerald-500"><i class="ri-check-line"></i></span> Pembayaran diverifikasi pengelola</li>
                            <li class="flex gap-2"><span class="shrink-0 text-emerald-500"><i class="ri-check-line"></i></span> Lokasi kos di Google Maps</li>
                        </ul>
                    </div>

                    @if($kos->owner?->bankAccount || $kos->payment_info)
                        <div class="rounded-xl border border-slate-100 dark:border-white/[0.08] p-5">
                            <h2 class="text-label">Cara Pembayaran</h2>
                            <div class="mt-3">
                                @include('tenant.partials.owner-bank-account', [
                                    'bankAccount' => $kos->owner?->bankAccount,
                                    'paymentInfo' => $kos->payment_info,
                                    'title' => 'Rekening Tujuan Pembayaran',
                                ])
                            </div>
                        </div>
                    @endif

                    @auth
                        <form method="POST" action="{{ route('tenant.favorites.toggle') }}">
                            @csrf
                            <input type="hidden" name="kos_id" value="{{ $kos->id }}">
                            <button type="submit" class="w-full inline-flex justify-center items-center gap-2 text-sm font-semibold {{ $isFavorited ? 'text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-white/[0.08] hover:bg-slate-50 dark:hover:bg-slate-800' : 'text-red-600 dark:text-red-400 border border-red-200 dark:border-red-500/30 hover:bg-red-50 dark:hover:bg-red-500/10' }} px-4 py-2.5 rounded-xl transition">
                                <i class="{{ $isFavorited ? 'ri-heart-3-fill text-red-500' : 'ri-heart-3-line' }}"></i>
                                {{ $isFavorited ? 'Hapus dari Favorit' : 'Tambahkan ke Favorit' }}
                            </button>
                        </form>
                    @endauth
                </aside>
            </div>
        </div>

        {{-- All Rooms --}}
        <div id="kamar" x-data="{ detailKamar: null }">
            <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="text-lg font-bold tracking-tight text-slate-900 dark:text-slate-50">Pilihan Kamar</h2>
                    <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-500">Temukan kamar yang sesuai kebutuhan dan budgetmu.</p>
                </div>
                <span class="text-meta">{{ $allKamar->count() }} kamar total · {{ $kamarTersedia->count() }} tersedia</span>
            </div>

            @if($allKamar->isEmpty())
                <x-empty-state
                    icon="ri-door-closed-line"
                    title="Belum ada kamar di kos ini"
                    description="Silakan cek kembali lain waktu atau hubungi pemilik.">
                </x-empty-state>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach($allKamar as $kamar)
                        @php
                            $isAvailable = $kamar->isAvailableForBooking();
                            $slotInfo = $kamar->capacity > 1 ? ($kamar->occupancy().'/'.$kamar->capacity.' terisi') : null;
                            $statusLabel = \StatusLabels::kamarLabel($kamar->status);
                            $statusBadgeLabel = strtoupper($statusLabel);
                            $fasilitasCount = $kamar->fasilitas->count();
                            $showFasilitas = $kamar->fasilitas->take(3);
                            $extraCount = max(0, $fasilitasCount - 3);
                        @endphp
                        <div class="card-property flex flex-col">
                                 <div class="relative h-28 overflow-hidden bg-gradient-to-br from-primary-100/60 via-primary-50 to-primary-50/40 dark:from-surface-elevated dark:via-surface-elevated dark:to-surface-elevated">
                                @if($kamar->photo)
                                    <img src="{{ asset('storage/' . $kamar->photo) }}" alt="Foto Kamar {{ $kamar->room_number }}"
                                         class="absolute inset-0 w-full h-full object-cover"
                                         loading="lazy" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                    <div class="absolute inset-0 hidden items-center justify-center bg-gradient-to-br from-primary-100/60 via-primary-50 to-primary-50/40 dark:from-surface-elevated dark:via-surface-elevated dark:to-surface-elevated">
                                        <span class="text-2xl font-bold text-primary-300/70 dark:text-primary-400/30 select-none">{{ strtoupper(mb_substr($kamar->room_number, 0, 2)) }}</span>
                                    </div>
                                @else
                                    <div class="absolute inset-0 flex items-center justify-center">
                                        <span class="text-2xl font-bold text-primary-300/70 dark:text-primary-400/30 select-none">{{ strtoupper(mb_substr($kamar->room_number, 0, 2)) }}</span>
                                    </div>
                                @endif
                                <span class="absolute top-2.5 right-2.5">
                                    <x-status-badge :status="$kamar->status" context="kamar" :label="$statusBadgeLabel" class="bg-white/95 dark:bg-surface-elevated/95 backdrop-blur shadow-sm" />
                                </span>
                            </div>
                            <div class="p-5 flex flex-col flex-1">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="font-bold text-slate-900 dark:text-slate-50">Kamar {{ $kamar->room_number }}</p>
                                        <p class="text-meta mt-0.5 truncate">{{ $kamar->room_name }} · Lantai {{ $kamar->floor }} · {{ $kamar->area }}</p>
                                    </div>
                                    <span class="shrink-0 text-[11px] font-semibold px-2 py-1 rounded-lg bg-primary-50 dark:bg-primary-500/10 text-primary-600 dark:text-primary-300">{{ $kamar->room_type }}</span>
                                </div>

                                {{-- Room Facilities Preview --}}
                                @if($fasilitasCount > 0)
                                    <div class="mt-3 flex flex-wrap gap-1.5">
                                        @foreach($showFasilitas as $f)
                                            <span class="inline-flex items-center gap-1 text-[10px] font-medium text-slate-600 dark:text-slate-300 bg-slate-50 dark:bg-surface-elevated border border-slate-100 dark:border-white/[0.08] px-2 py-0.5 rounded-md">
                                                @if($f->icon)
                                                    <i class="{{ $f->icon }} text-[10px]"></i>
                                                @endif
                                                {{ $f->name }}
                                            </span>
                                        @endforeach
                                        @if($extraCount > 0)
                                            <span class="inline-flex items-center text-[10px] font-semibold text-primary-500">+{{ $extraCount }}</span>
                                        @endif
                                    </div>
                                @endif

                                <div class="mt-4 space-y-1.5 text-xs text-slate-500 dark:text-slate-400">
                                    @if($kamar->daily_price)
                                        <p class="flex items-center justify-between"><span><i class="ri-calendar-line mr-1.5 text-primary-500"></i>Harian</span><span class="font-semibold text-slate-800 dark:text-slate-200">Rp {{ number_format($kamar->daily_price, 0, ',', '.') }}</span></p>
                                    @endif
                                    @if($kamar->monthly_price)
                                        <p class="flex items-center justify-between"><span><i class="ri-calendar-2-line mr-1.5 text-primary-500"></i>Bulanan</span><span class="font-semibold text-slate-800 dark:text-slate-200">Rp {{ number_format($kamar->monthly_price, 0, ',', '.') }}</span></p>
                                    @endif
                                    <p class="text-meta">Satu kamar untuk satu penghuni.</p>
                                </div>

                                <div class="mt-auto pt-4 flex gap-2">
                                    <button type="button" x-on:click="detailKamar = {{ json_encode([
                                        'id' => $kamar->id,
                                        'room_number' => $kamar->room_number,
                                        'room_name' => $kamar->room_name,
                                        'room_type' => $kamar->room_type,
                                        'floor' => $kamar->floor,
                                        'area' => $kamar->area,
                                        'description' => $kamar->description,
                                        'daily_price' => (int) $kamar->daily_price,
                                        'monthly_price' => (int) $kamar->monthly_price,
                                        'status' => $kamar->status,
                                        'status_label' => $statusLabel,
                                        'photo' => $kamar->photo ? asset('storage/' . $kamar->photo) : null,
                                        'fasilitas' => $kamar->fasilitas->map(fn ($f) => ['name' => $f->name, 'icon' => $f->icon])->toArray(),
                                    ]) }}"
                                    class="btn-secondary flex-1 px-3 py-2.5 text-xs">
                                        Lihat Detail
                                    </button>
                                    @auth('web')
                                        @if(auth()->user()->isTenant() && $isAvailable)
                                            <a href="{{ route('tenant.booking.create', ['kos_id' => $kos->id, 'kamar_id' => $kamar->id]) }}"
                                               class="btn-primary flex-1 px-3 py-2.5 text-xs">
                                                Ajukan Booking
                                            </a>
                                        @endif
                                    @endauth
                                    @guest
                                        @if($isAvailable)
                                            <a href="{{ route('login') }}"
                                               class="btn-primary flex-1 px-3 py-2.5 text-xs">
                                                Ajukan Booking
                                            </a>
                                        @endif
                                    @endguest
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- Room Detail Modal --}}
            <template x-if="detailKamar">
                <div class="fixed inset-0 z-50 flex items-center justify-center p-4" x-cloak>
                    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" x-on:click="detailKamar = null"></div>
                    <div class="relative bg-white dark:bg-surface-elevated rounded-2xl shadow-2xl border border-slate-100 dark:border-white/[0.08] w-full max-w-lg max-h-[85vh] overflow-y-auto"
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0 scale-95"
                         x-transition:enter-end="opacity-100 scale-100"
                         x-transition:leave="transition ease-in duration-150"
                         x-transition:leave-start="opacity-100 scale-100"
                         x-transition:leave-end="opacity-0 scale-95">
                        <div class="sticky top-0 bg-white dark:bg-surface-elevated border-b border-slate-100 dark:border-white/[0.08] px-6 py-4 flex items-center justify-between rounded-t-2xl z-10">
                            <h3 class="text-sm font-bold text-slate-900 dark:text-slate-50">Detail Kamar</h3>
                            <button type="button" x-on:click="detailKamar = null"
                                    class="w-8 h-8 rounded-full flex items-center justify-center text-slate-500 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition"
                                    aria-label="Tutup detail kamar">
                                <i class="ri-close-line text-lg"></i>
                            </button>
                        </div>

                        <div class="p-6 space-y-5">
                            {{-- Photo --}}
                            <template x-if="detailKamar.photo">
                                <div class="rounded-xl overflow-hidden bg-slate-100 dark:bg-surface-elevated">
                                    <img :src="detailKamar.photo" :alt="'Foto Kamar ' + detailKamar.room_number" class="w-full h-48 object-cover">
                                </div>
                            </template>

                            {{-- Header --}}
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="text-lg font-bold text-slate-900 dark:text-slate-50" x-text="'Kamar ' + detailKamar.room_number"></p>
                                    <p class="text-xs text-slate-500 dark:text-slate-500 mt-0.5" x-text="detailKamar.room_name"></p>
                                </div>
                                <span class="shrink-0 text-xs font-bold px-2.5 py-1 rounded-lg bg-primary-50 dark:bg-primary-500/10 text-primary-600 dark:text-primary-300" x-text="detailKamar.room_type"></span>
                            </div>

                            {{-- Status --}}
                            <div class="flex items-center gap-2">
                                <span class="inline-flex items-center gap-1.5 text-xs font-semibold px-2.5 py-1 rounded-lg"
                                      :class="{
                                          'bg-green-50 dark:bg-green-500/10 text-green-700 dark:text-green-300': detailKamar.status === 'available',
                                          'bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-300': detailKamar.status === 'booked',
                                          'bg-blue-50 dark:bg-blue-500/10 text-blue-700 dark:text-blue-300': detailKamar.status === 'occupied',
                                          'bg-red-50 dark:bg-red-500/10 text-red-700 dark:text-red-300': detailKamar.status === 'maintenance',
                                      }">
                                    <span class="w-1.5 h-1.5 rounded-full"
                                          :class="{
                                              'bg-green-500': detailKamar.status === 'available',
                                              'bg-amber-500': detailKamar.status === 'booked',
                                              'bg-blue-500': detailKamar.status === 'occupied',
                                              'bg-red-500': detailKamar.status === 'maintenance',
                                          }"></span>
                                    <span x-text="detailKamar.status_label"></span>
                                </span>
                            </div>

                            {{-- Info Grid --}}
                            <div class="grid grid-cols-2 gap-3">
                                <template x-if="detailKamar.floor">
                                    <div class="metric-card text-center">
                                        <p class="text-label">Lantai</p>
                                        <p class="mt-0.5 text-sm font-semibold text-slate-900 dark:text-slate-50" x-text="detailKamar.floor"></p>
                                    </div>
                                </template>
                                <template x-if="detailKamar.area">
                                    <div class="metric-card text-center">
                                        <p class="text-label">Ukuran</p>
                                        <p class="mt-0.5 text-sm font-semibold text-slate-900 dark:text-slate-50" x-text="detailKamar.area"></p>
                                    </div>
                                </template>
                                <template x-if="detailKamar.daily_price">
                                    <div class="metric-card text-center">
                                        <p class="text-label">Harga Harian</p>
                                        <p class="mt-0.5 text-sm font-semibold text-slate-900 dark:text-slate-50" x-text="'Rp ' + Number(detailKamar.daily_price).toLocaleString('id-ID')"></p>
                                    </div>
                                </template>
                                <template x-if="detailKamar.monthly_price">
                                    <div class="metric-card text-center">
                                        <p class="text-label">Harga Bulanan</p>
                                        <p class="mt-0.5 text-sm font-semibold text-slate-900 dark:text-slate-50" x-text="'Rp ' + Number(detailKamar.monthly_price).toLocaleString('id-ID')"></p>
                                    </div>
                                </template>
                            </div>

                            {{-- Description --}}
                            <template x-if="detailKamar.description">
                                <div>
                                    <h4 class="text-label">Deskripsi</h4>
                                    <p class="mt-1.5 text-sm text-slate-600 dark:text-slate-300 leading-relaxed" x-text="detailKamar.description"></p>
                                </div>
                            </template>

                            {{-- Facilities --}}
                            <div>
                                <h4 class="text-label">Fasilitas Kamar</h4>
                                <template x-if="detailKamar.fasilitas && detailKamar.fasilitas.length > 0">
                                    <ul class="mt-2.5 flex flex-wrap gap-2">
                                        <template x-for="f in detailKamar.fasilitas" :key="f.name">
                                            <li class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-700 dark:text-slate-300 bg-slate-50 dark:bg-surface-elevated border border-slate-100 dark:border-white/[0.08] px-3 py-1.5 rounded-lg">
                                                <i class="ri-check-line text-green-600 dark:text-green-400 font-bold"></i>
                                                <span x-text="f.name"></span>
                                            </li>
                                        </template>
                                    </ul>
                                </template>
                                <template x-if="!detailKamar.fasilitas || detailKamar.fasilitas.length === 0">
                                    <p class="mt-1.5 text-xs text-slate-500 dark:text-slate-500">Belum ada informasi fasilitas.</p>
                                </template>
                            </div>

                            {{-- CTA --}}
                            <div class="pt-2">
                                <template x-if="detailKamar.status === 'available'">
                                    @auth('web')
                                        <a :href="'{{ route('tenant.booking.create', ['kos_id' => $kos->id]) }}&kamar_id=' + detailKamar.id"
                                           class="btn-primary w-full block">
                                            Booking Sekarang
                                        </a>
                                    @endauth
                                    @guest
                                        <a href="{{ route('login') }}"
                                           class="btn-primary w-full block">
                                            Masuk untuk Booking
                                        </a>
                                    @endguest
                                </template>
                                <template x-if="detailKamar.status !== 'available'">
                                    <div class="w-full text-center text-xs font-semibold py-3 rounded-xl border border-slate-200 dark:border-white/[0.08] text-slate-500 dark:text-slate-500">
                                        Kamar Tidak Tersedia
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>
            </template>
        </div>

        {{-- Google Maps Location --}}
        <div class="bg-white dark:bg-surface-elevated rounded-xl border border-slate-200 dark:border-slate-700 overflow-hidden">
            <div class="p-6">
                @php
                    $hasCoordinates = $kos->hasValidCoordinates();
                    $googleMapsUrl = $kos->googleMapsSearchUrl();
                    $directionsUrl = $kos->googleMapsDirectionsUrl();
                @endphp

                <h2 class="flex items-center gap-2 text-sm font-bold text-slate-900 dark:text-slate-50">
                    <i class="ri-map-pin-2-fill text-primary-500"></i> Lokasi Kos
                </h2>

                @if($hasCoordinates)
                    <p class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">{{ $kos->address }}</p>

                    <div class="mt-4 rounded-xl overflow-hidden border border-slate-100 dark:border-white/[0.08] bg-white dark:bg-surface-elevated">
                        <a href="{{ $googleMapsUrl }}"
                           target="_blank" rel="noopener noreferrer"
                           aria-label="Lihat lokasi {{ $kos->name }} di Google Maps"
                           class="group relative block focus:outline-none focus-visible:ring-4 focus-visible:ring-primary-500/50">
                            <iframe
                                src="https://maps.google.com/maps?q={{ urlencode($kos->coordinatesDestination()) }}&z=15&output=embed"
                                width="100%" height="300" style="border:0;" allowfullscreen="" loading="lazy"
                                referrerpolicy="no-referrer-when-downgrade"
                                title="Peta lokasi {{ $kos->name }}"
                                class="w-full block"
                            ></iframe>
                            <span aria-hidden="true"
                                  class="absolute inset-0 block cursor-pointer transition group-hover:bg-black/10 group-focus-visible:bg-black/10"></span>
                            <span aria-hidden="true"
                                  class="pointer-events-none absolute bottom-3 left-1/2 -translate-x-1/2 inline-flex items-center gap-1.5 bg-white/95 dark:bg-surface-elevated/95 backdrop-blur text-xs font-bold text-slate-700 dark:text-slate-200 px-3 py-2 rounded-lg shadow-lg whitespace-nowrap">
                                <i class="ri-external-link-line"></i> Klik untuk membuka Maps
                            </span>
                        </a>
                    </div>

                    <div class="mt-4 flex flex-wrap gap-3">
                        <a href="{{ $googleMapsUrl }}"
                           target="_blank" rel="noopener noreferrer"
                           aria-label="Buka lokasi {{ $kos->name }} di Google Maps"
                           class="btn-primary">
                            <i class="ri-google-fill"></i> Buka di Google Maps
                        </a>
                        <x-kos-directions-button :kos="$kos" label="Petunjuk Arah" variant="ghost" />
                    </div>
                @elseif($directionsUrl)
                        <div class="rounded-xl section-tint p-5">
                        <p class="text-sm text-slate-600 dark:text-slate-300 flex items-start gap-2">
                            <i class="ri-map-pin-2-line text-primary-500 shrink-0 mt-0.5" aria-hidden="true"></i>
                            <span>{{ $kos->address }}</span>
                        </p>
                        <div class="mt-4">
                            <x-kos-directions-button :kos="$kos" label="Arah ke Kos" />
                        </div>
                    </div>
                @else
                    <div class="mt-4 rounded-xl section-tint p-5 text-center">
                        <div class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-surface-elevated flex items-center justify-center mx-auto">
                            <i class="ri-map-pin-line text-lg text-slate-500 dark:text-slate-500"></i>
                        </div>
                        <p class="mt-3 text-sm font-semibold text-slate-700 dark:text-slate-300">Lokasi peta belum tersedia.</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-500">Alamat kos belum tersedia.</p>
                    </div>
                @endif
            </div>
        </div>

        {{-- Similar Kos --}}
        @if($similarKos->isNotEmpty())
            <div>
                <h2 class="text-base font-bold text-slate-900 dark:text-slate-50 mb-4">Kos Lain yang Mungkin Kamu Suka</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach($similarKos as $sk)
                        <a href="{{ route('tenant.kos.show', $sk) }}"
                           class="card-property block">
                             @php $skInitials = strtoupper(mb_substr(preg_replace('/\s+/', '', $sk->name), 0, 2)); @endphp
                            <div class="relative h-36 overflow-hidden bg-gradient-to-br from-primary-100/60 via-primary-50 to-primary-50/40 dark:from-surface-elevated dark:via-surface-elevated dark:to-surface-elevated">
                                <div class="absolute -right-6 -top-6 w-24 h-24 rounded-full bg-primary-100/70 dark:bg-surface-elevated/60"></div>
                                <div class="absolute -left-8 bottom-[-2rem] w-28 h-28 rounded-full bg-primary-100/60 dark:bg-surface-elevated/40"></div>
                                @if($sk->photo)
                                    <img src="{{ asset('storage/' . $sk->photo) }}" alt="Foto {{ $sk->name }}"
                                         class="absolute inset-0 w-full h-full object-cover"
                                         loading="lazy" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                    <div class="absolute inset-0 hidden items-center justify-center bg-gradient-to-br from-primary-100/60 via-primary-50 to-primary-50/40 dark:from-surface-elevated dark:via-surface-elevated dark:to-surface-elevated z-[1]">
                                        <span class="text-4xl font-bold text-primary-300/70 dark:text-primary-400/30 select-none">{{ $skInitials }}</span>
                                    </div>
                                @else
                                    <div class="absolute inset-0 flex items-center justify-center">
                                        <span class="text-4xl font-bold text-primary-300/70 dark:text-primary-400/30 select-none">{{ $skInitials }}</span>
                                    </div>
                                @endif
                                <span class="absolute top-2.5 right-2.5 inline-flex items-center gap-1 rounded-full text-[11px] font-semibold bg-white/95 dark:bg-surface-elevated/95 backdrop-blur px-2.5 py-0.5 shadow-sm text-green-700 dark:text-green-300">
                                    <i class="ri-door-open-line text-[10px]"></i> {{ $sk->kamar_tersedia }} kamar
                                </span>
                            </div>
                            <div class="p-4">
                                <h3 class="font-semibold not-italic text-sm text-slate-900 dark:text-slate-50 leading-snug line-clamp-2 break-words">{{ $sk->name }}</h3>
                                <p class="text-meta mt-1.5 flex items-start gap-1">
                                    <i class="ri-map-pin-2-fill mt-0.5 shrink-0 text-primary-500" aria-hidden="true"></i>
                                    <span class="min-w-0 line-clamp-2 break-words">{{ $sk->address }}</span>
                                </p>
                                <div class="mt-2.5 flex flex-wrap items-center justify-between gap-x-2 gap-y-1 border-t border-slate-100 pt-2.5 dark:border-white/[0.08]">
                                    @if(!is_null($sk->harga_mulai))
                                        <p class="whitespace-nowrap text-xs font-semibold text-slate-900 dark:text-slate-50">Rp {{ number_format($sk->harga_mulai, 0, ',', '.') }}<span class="text-meta">/bln</span></p>
                                    @else
                                        <p class="text-meta">Hubungi pemilik</p>
                                    @endif
                                    <span class="ml-auto flex shrink-0 items-center gap-0.5 whitespace-nowrap text-[11px] font-semibold text-primary-500">Lihat <i class="ri-arrow-right-s-line" aria-hidden="true"></i></span>
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Iklan detail — advertiser PIHAK KETIGA, terpisah dari info kos organik --}}
        @if(($detailAds ?? collect())->isNotEmpty())
            <div>
                <div class="flex items-center justify-between gap-3 mb-4">
                    <h2 class="text-base font-bold text-slate-900 dark:text-slate-50">Partner untuk Penghuni Kos</h2>
                    <span class="inline-flex items-center gap-1 rounded-full text-[11px] font-semibold px-2.5 py-1 bg-slate-100 dark:bg-white/[0.06] text-slate-600 dark:text-slate-300">
                        Iklan
                    </span>
                </div>
                <div class="space-y-2.5">
                    @foreach($detailAds as $ad)
                        @include('tenant.partials.partner-ad', ['ad' => $ad, 'placement' => 'detail', 'variant' => 'compact'])
                    @endforeach
                </div>
            </div>
        @endif
    </div>
    <div class="h-24 lg:hidden"></div>

    {{-- Record this kos into recently-viewed (localStorage) --}}
    @php
        $recentRecord = [
            'id' => $kos->id,
            'name' => $kos->name,
            'address' => $kos->address,
            'url' => route('tenant.kos.show', $kos),
            'price' => !is_null($hargaMulai) ? 'Rp '.number_format($hargaMulai, 0, ',', '.').'/bln' : 'Harga hubungi pemilik',
        ];
    @endphp
    <script type="application/json" id="record-view">{{ json_encode($recentRecord) }}</script>
    <script>
        (function () {
            var KEY = 'kosmanager:recently_viewed';
            var MAX = 6;
            var el = document.getElementById('record-view');
            if (!el) return;
            try {
                var item = JSON.parse(el.textContent);
                var list = JSON.parse(localStorage.getItem(KEY) || '[]');
                list = Array.isArray(list) ? list.filter(function (i) { return i.id !== item.id; }) : [];
                list.unshift(item);
                localStorage.setItem(KEY, JSON.stringify(list.slice(0, MAX)));
            } catch (e) {}
        })();
    </script>
</x-app-layout>
