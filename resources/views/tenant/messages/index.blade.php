<x-app-layout>
    <x-slot name="header">
        <x-page-header title="Pesan" description="Chat privat dengan owner kos — pertanyaan, balasan, dan langkah berikutnya dalam satu thread." icon="ri-customer-service-2-line">
            @if(!empty($owner))
                <span class="hidden items-center gap-2 rounded-full border border-slate-200/80 bg-white/80 px-3 py-1.5 text-[11px] font-bold text-slate-600 shadow-sm backdrop-blur sm:inline-flex dark:border-white/[0.08] dark:bg-white/[0.04] dark:text-slate-300">
                    <i class="ri-lock-2-line text-[11px] text-emerald-500"></i>
                    Chat privat
                </span>
            @endif
        </x-page-header>
    </x-slot>

    <div class="mx-auto max-w-6xl space-y-5 sm:space-y-6">
        @if(!$owner)
            <div class="card-surface relative overflow-hidden p-8 text-center sm:p-10">
                <div class="pointer-events-none absolute -top-24 -right-24 h-56 w-56 rounded-full bg-primary-500/10 blur-3xl"></div>
                <div class="pointer-events-none absolute -bottom-24 -left-24 h-56 w-56 rounded-full bg-amber-300/10 blur-3xl"></div>
                <div class="relative mx-auto grid h-20 w-20 place-items-center rounded-[1.75rem] bg-gradient-to-br from-primary-500 to-primary-600 text-white shadow-xl shadow-primary-500/25 ring-8 ring-white/70 dark:ring-white/5">
                    <i class="ri-customer-service-2-line text-4xl"></i>
                </div>
                <h2 class="relative mt-5 text-xl font-bold tracking-tight text-slate-900 dark:text-slate-50">Belum ada percakapan</h2>
                <p class="relative mx-auto mt-2 max-w-md text-sm leading-relaxed text-slate-500 dark:text-slate-400">
                    Mulai chat dengan owner kos aktif — tanpa perlu check-in dulu. Pilih kos di bawah atau cari kos untuk bertanya soal kamar, harga, dan fasilitas.
                </p>
                @if(($preSalesKos ?? collect())->isNotEmpty())
                    <div class="relative mt-7 grid grid-cols-1 gap-3 text-left sm:grid-cols-2">
                        @foreach($preSalesKos as $psKos)
                            <a href="{{ route('tenant.messages.index', ['kos' => $psKos->id]) }}" class="group flex items-center gap-3 rounded-2xl border border-slate-100 bg-white p-3.5 transition hover:-translate-y-0.5 hover:border-primary-200 hover:shadow-lg hover:shadow-primary-500/5 dark:border-white/[0.08] dark:bg-surface-elevated dark:hover:border-primary-500/30">
                                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-gradient-to-br from-primary-500 to-primary-600 text-sm font-bold text-white shadow-sm">{{ strtoupper(mb_substr($psKos->name, 0, 1)) }}</span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-bold text-slate-900 dark:text-slate-50">{{ $psKos->name }}</span>
                                    <span class="block truncate text-xs text-slate-500 dark:text-slate-400">{{ $psKos->address }}</span>
                                </span>
                                <span class="shrink-0 text-xs font-bold text-primary-600 transition group-hover:translate-x-0.5 dark:text-primary-300">Mulai Chat <i class="ri-arrow-right-line"></i></span>
                            </a>
                        @endforeach
                    </div>
                @endif
                <div class="relative mt-7 flex flex-wrap justify-center gap-3">
                    <a href="{{ route('tenant.kos.index') }}" class="btn-primary"><i class="ri-search-eye-line"></i> Cari Kos</a>
                    <a href="{{ route('dashboard') }}" class="btn-secondary">Ke Dashboard</a>
                </div>
            </div>
        @else
            @php
                $kosPublished = $kos->isPublished();

                $quickReplies = $penghuni
                    ? ['Ada kendala di kamar', 'Tanya tagihan', 'Fasilitas perlu diperbaiki', 'Terima kasih']
                    : ['Kamar masih tersedia?', 'Bisa survei kapan?', 'Fasilitas apa saja?', 'Harga termasuk apa?'];

                $starterPrompts = $penghuni
                    ? ['AC atau air bermasalah', 'Tagihan bulan ini', 'Minta jadwal perbaikan', 'Tanya aturan kos']
                    : ['Kamar masih tersedia?', 'Berapa harga per bulan?', 'Fasilitas apa saja?', 'Bisa jadwal survei?'];

                $threadCategories = $threadCategories ?? $messages->pluck('category')->filter()->unique()->values();
            @endphp

            <x-chat-shell listTitle="Percakapan" :listCount="count($threads)" mobile="panel"
                          panelHeight="h-[calc(100dvh_-_18rem)] min-h-[18rem] lg:h-[calc(100dvh_-_9.5rem)] lg:min-h-[30rem] lg:max-h-[56rem]">
                <x-slot name="list">
                    <div x-data="{ q: '' }">
                        @if(count($threads) > 3)
                            <div class="border-b border-slate-100/80 px-4 py-3 dark:border-white/[0.08]">
                                <label class="relative block">
                                    <span class="sr-only">Cari percakapan</span>
                                    <i class="ri-search-line pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-sm text-slate-400"></i>
                                    <input type="search" x-model="q" placeholder="Cari owner atau kos..."
                                           class="h-10 w-full rounded-xl border border-slate-200/80 bg-white pl-9 pr-3 text-xs font-medium text-slate-700 placeholder-slate-400 outline-none transition focus:border-primary-300 focus:ring-4 focus:ring-primary-500/10 dark:border-white/[0.08] dark:bg-white/[0.04] dark:text-slate-200 dark:placeholder-slate-500">
                                </label>
                            </div>
                        @endif
                        <ul class="divide-y divide-slate-100/80 dark:divide-white/[0.06]">
                            @foreach($threads as $thread)
                                @php
                                    $snippet = $thread['last_message']
                                        ? ((int) ($thread['last_sender_id'] ?? 0) === (int) auth()->id() ? 'Kamu: ' : '').\Illuminate\Support\Str::limit($thread['last_message'], 46)
                                        : 'Mulai percakapan';
                                @endphp
                                <li x-show="!q.trim() || $el.dataset.search.includes(q.trim().toLowerCase())"
                                    data-search="{{ \Illuminate\Support\Str::lower($thread['owner']->name.' '.$thread['kos']->name) }}">
                                    <x-chat-list-item
                                        :href="route('tenant.messages.index', ['kos' => $thread['kos_id']])"
                                        :name="$thread['owner']->name"
                                        :context="$thread['kos']->name"
                                        :snippet="$snippet"
                                        :time="$thread['last_at']?->diffForHumans()"
                                        :unread="$thread['unread']"
                                        :badge="$thread['is_active_stay'] ? 'Penghuni' : 'Calon'"
                                        :badge-tone="$thread['is_active_stay'] ? 'emerald' : 'sky'"
                                        :active="(int) $thread['kos_id'] === (int) $kos->id" />
                                </li>
                            @endforeach
                        </ul>
                        <div class="p-3">
                            <a href="{{ route('tenant.kos.index') }}" class="flex items-center gap-2 rounded-xl border border-dashed border-slate-200 px-3 py-2.5 text-[11px] font-semibold text-slate-500 transition hover:border-primary-300 hover:text-primary-600 dark:border-white/10 dark:text-slate-400 dark:hover:border-primary-500/30 dark:hover:text-primary-300">
                                <i class="ri-add-circle-line text-sm"></i> Mulai chat dengan kos lain
                            </a>
                        </div>
                    </div>
                </x-slot>

                <x-slot name="panel">
                    @include('components.chat-poll-script')
                    <div class="flex min-h-0 flex-1 flex-col" x-data="chatPoll('{{ route('tenant.messages.latest', ['kos' => $kos->id]) }}', {{ $messages->max('id') ?? 0 }}, 'chat-draft-tenant-{{ $kos->id }}', '{{ route('tenant.messages.feed', ['kos' => $kos->id]) }}', {{ $kosPublished ? 'true' : 'false' }})" x-init="start()">
                        <div class="px-4 pb-2 pt-3 sm:px-5" x-show="fresh > 0" x-cloak>
                            <button type="button" @click="showNew()" :disabled="loading"
                                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-primary-500 to-primary-600 px-4 py-2.5 text-xs font-bold text-white shadow-lg shadow-primary-500/25 transition hover:from-primary-600 hover:to-primary-700 disabled:cursor-wait disabled:opacity-70">
                                <i class="ri-arrow-down-line" :class="loading ? 'animate-spin' : 'animate-bounce'"></i>
                                <span x-text="loading ? 'Memuat pesan baru...' : fresh + ' pesan baru — tampilkan'"></span>
                            </button>
                        </div>

                        <a href="{{ route('tenant.messages.index') }}" class="inline-flex items-center gap-1 border-b border-slate-100 px-4 py-2 text-xs font-semibold text-primary-600 dark:border-white/[0.08] dark:text-primary-300 lg:hidden">
                            <i class="ri-arrow-left-line"></i> Kembali ke daftar
                        </a>
                        <div x-show="pollError" x-cloak class="border-b border-amber-100 bg-amber-50 px-4 py-2 text-xs font-semibold text-amber-700 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300 sm:px-5" x-text="pollError"></div>

                        {{-- Header percakapan --}}
                        <div class="relative shrink-0 overflow-hidden border-b border-slate-100 bg-gradient-to-r from-orange-50/90 via-white to-white px-4 py-3 dark:border-white/[0.08] dark:from-primary-950/25 dark:via-surface-elevated dark:to-surface-elevated sm:px-5 sm:py-3.5">
                            <div class="pointer-events-none absolute -right-10 -top-12 h-32 w-32 rounded-full bg-primary-400/10 blur-3xl"></div>
                            <div class="relative flex items-center gap-3">
                                <span class="relative grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-gradient-to-br from-primary-500 to-primary-600 text-lg font-black text-white shadow-lg shadow-primary-500/25 ring-4 ring-white/70 dark:ring-white/5 sm:h-12 sm:w-12">
                                    {{ mb_strtoupper(mb_substr($owner->name, 0, 1)) }}
                                    <span class="absolute -bottom-1 -right-1 grid h-5 w-5 place-items-center rounded-full bg-white text-primary-600 shadow-sm ring-1 ring-slate-200/70 dark:bg-surface-elevated dark:text-primary-300 dark:ring-white/10">
                                        <i class="ri-store-2-line text-[9px]"></i>
                                    </span>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="hidden text-[10px] font-bold uppercase tracking-[0.16em] text-primary-600 dark:text-primary-300 sm:block">Chat dengan Owner</p>
                                    <h2 class="truncate text-[15px] font-bold text-slate-900 dark:text-slate-50">{{ $owner->name }}</h2>
                                    <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                        <span class="inline-flex min-w-0 items-center gap-1 rounded-full bg-white/80 px-2 py-0.5 text-[11px] font-semibold text-slate-600 ring-1 ring-slate-200/80 dark:bg-white/[0.06] dark:text-slate-300 dark:ring-white/10">
                                            <i class="ri-building-2-line text-primary-500"></i>
                                            <span class="max-w-[11rem] truncate">{{ $kos->name }}</span>
                                        </span>
                                        @if($penghuni)
                                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-bold text-emerald-700 ring-1 ring-emerald-200/70 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20">
                                                <i class="ri-checkbox-circle-line text-[10px]"></i> Penghuni
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 rounded-full bg-sky-50 px-2 py-0.5 text-[11px] font-bold text-sky-700 ring-1 ring-sky-200/70 dark:bg-sky-500/10 dark:text-sky-300 dark:ring-sky-500/20">
                                                <i class="ri-user-search-line text-[10px]"></i> Calon penghuni
                                            </span>
                                        @endif
                                    </div>
                                </div>
                                <div class="flex shrink-0 items-center gap-1.5">
                                    @if($penghuni)
                                        <a href="{{ route('tenant.tagihan.index') }}"
                                           class="inline-flex h-9 items-center justify-center gap-1.5 rounded-xl bg-primary-600 px-2.5 text-[11px] font-bold text-white shadow-sm shadow-primary-500/25 transition hover:bg-primary-700 active:scale-[0.98] sm:px-3"
                                           aria-label="Lihat tagihan">
                                            <i class="ri-file-list-3-line"></i><span class="hidden sm:inline">Tagihan</span>
                                        </a>
                                    @elseif($kosPublished)
                                        <a href="{{ route('tenant.booking.create', ['kos_id' => $kos->id]) }}"
                                           class="inline-flex h-9 items-center justify-center gap-1.5 rounded-xl bg-primary-600 px-2.5 text-[11px] font-bold text-white shadow-sm shadow-primary-500/25 transition hover:bg-primary-700 active:scale-[0.98] sm:px-3"
                                           aria-label="Ajukan booking">
                                            <i class="ri-calendar-check-line"></i><span class="hidden sm:inline">Booking</span>
                                        </a>
                                    @else
                                        <span class="inline-flex h-9 items-center justify-center gap-1.5 rounded-xl bg-slate-100 px-2.5 text-[11px] font-bold text-slate-500 dark:bg-white/[0.06] dark:text-slate-400 sm:px-3"
                                              title="Kos sedang tidak tayang">
                                            <i class="ri-eye-off-line"></i><span class="hidden sm:inline">Tidak tayang</span>
                                        </span>
                                    @endif
                                    @if($kosPublished)
                                        <a href="{{ route('tenant.kos.show', $kos) }}" class="hidden h-9 shrink-0 items-center gap-1.5 rounded-xl border border-slate-200/80 bg-white px-3 text-[11px] font-bold text-slate-600 shadow-sm transition hover:border-primary-200 hover:text-primary-600 dark:border-white/10 dark:bg-white/[0.04] dark:text-slate-300 dark:hover:border-primary-500/30 dark:hover:text-primary-300 sm:inline-flex">
                                            Lihat Kos <i class="ri-arrow-right-up-line text-[11px]"></i>
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- Status pasca-kirim: jelas, jujur, dan memberi langkah berikutnya. --}}
                        @if(session('success'))
                            <div class="flex shrink-0 flex-wrap items-center gap-3 border-b border-emerald-100 bg-emerald-50/90 px-4 py-3 dark:border-emerald-500/20 dark:bg-emerald-500/10 sm:px-5" role="status" aria-live="polite">
                                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-500 text-white shadow-sm">
                                    <i class="ri-check-line text-lg"></i>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs font-bold text-emerald-800 dark:text-emerald-200">
                                        {{ session('chat_status') === 'updated' ? 'Pertanyaan diperbarui' : 'Pesan terkirim' }}
                                    </p>
                                    <p class="mt-0.5 text-[11px] leading-relaxed text-emerald-700 dark:text-emerald-300">{{ session('success') }}</p>
                                </div>
                                @if($penghuni)
                                    <a href="{{ route('tenant.tagihan.index') }}" class="inline-flex shrink-0 items-center gap-1 rounded-lg bg-white px-2.5 py-1.5 text-[11px] font-bold text-emerald-700 shadow-sm ring-1 ring-emerald-200 transition hover:bg-emerald-50 dark:bg-white/10 dark:text-emerald-200 dark:ring-emerald-500/20">
                                        Lihat tagihan <i class="ri-arrow-right-line text-[10px]"></i>
                                    </a>
                                @elseif($kosPublished)
                                    <a href="{{ route('tenant.booking.create', ['kos_id' => $kos->id]) }}" class="inline-flex shrink-0 items-center gap-1 rounded-lg bg-white px-2.5 py-1.5 text-[11px] font-bold text-emerald-700 shadow-sm ring-1 ring-emerald-200 transition hover:bg-emerald-50 dark:bg-white/10 dark:text-emerald-200 dark:ring-emerald-500/20">
                                        Ajukan booking <i class="ri-arrow-right-line text-[10px]"></i>
                                    </a>
                                @else
                                    <a href="{{ route('tenant.kos.index') }}" class="inline-flex shrink-0 items-center gap-1 rounded-lg bg-white px-2.5 py-1.5 text-[11px] font-bold text-emerald-700 shadow-sm ring-1 ring-emerald-200 transition hover:bg-emerald-50 dark:bg-white/10 dark:text-emerald-200 dark:ring-emerald-500/20">
                                        Cari kos lain <i class="ri-arrow-right-line text-[10px]"></i>
                                    </a>
                                @endif
                            </div>
                        @endif

                        @if(!$kosPublished)
                            <div class="flex shrink-0 items-start gap-2.5 border-b border-amber-100 bg-amber-50/90 px-4 py-3 dark:border-amber-500/20 dark:bg-amber-500/10 sm:px-5" role="status">
                                <i class="ri-eye-off-line mt-0.5 text-base text-amber-600 dark:text-amber-400"></i>
                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-amber-800 dark:text-amber-200">Kos ini sedang tidak tayang</p>
                                    <p class="mt-0.5 text-[11px] leading-relaxed text-amber-700 dark:text-amber-300">Riwayat chat tetap bisa dibaca, tetapi pesan baru dinonaktifkan sampai kos tayang kembali.</p>
                                </div>
                            </div>
                        @endif

                        {{-- Area pesan + filter topik --}}
                        <div class="relative flex min-h-0 flex-1 flex-col"
                             x-data="{
                                 showJump: false,
                                 topicFilter: '',
                                 scrollBottom() {
                                     this.$refs.canvas.scrollTop = this.$refs.canvas.scrollHeight;
                                     this.showJump = false;
                                 },
                                 onScroll() {
                                     const el = this.$refs.canvas;
                                     this.showJump = el.scrollHeight - el.scrollTop - el.clientHeight > 160;
                                 }
                             }" @if($messages->isNotEmpty()) x-init="$nextTick(() => scrollBottom())" @endif>
                            @if($threadCategories->isNotEmpty())
                                <div class="flex shrink-0 items-center gap-1.5 overflow-x-auto border-b border-slate-100 bg-slate-50/60 px-4 py-2 dark:border-white/[0.08] dark:bg-white/[0.02] sm:px-5 sm:py-2.5" role="toolbar" aria-label="Filter topik">
                                    <span class="mr-1 hidden shrink-0 text-[10px] font-bold uppercase tracking-[0.12em] text-slate-400 dark:text-slate-500 sm:inline">Topik</span>
                                    <button type="button" @click="topicFilter = ''; $nextTick(() => scrollBottom())"
                                            :class="topicFilter === '' ? 'border-primary-500 bg-primary-500 text-white shadow-sm' : 'border-slate-200 bg-white text-slate-600 hover:border-primary-300 hover:text-primary-600 dark:border-white/[0.08] dark:bg-surface-elevated dark:text-slate-300'"
                                            class="inline-flex shrink-0 items-center rounded-full border px-3 py-1.5 text-[11px] font-bold transition">Semua</button>
                                    @foreach($threadCategories as $cat)
                                        <button type="button" @click="topicFilter = @js($cat); $nextTick(() => scrollBottom())"
                                                :class="topicFilter === @js($cat) ? 'border-primary-500 bg-primary-500 text-white shadow-sm' : 'border-slate-200 bg-white text-slate-600 hover:border-primary-300 hover:text-primary-600 dark:border-white/[0.08] dark:bg-surface-elevated dark:text-slate-300'"
                                                class="inline-flex shrink-0 items-center gap-1 rounded-full border px-3 py-1.5 text-[11px] font-bold transition">
                                            <i class="ri-price-tag-3-line text-[10px]"></i> {{ \App\Models\Message::CATEGORIES[$cat] ?? $cat }}
                                        </button>
                                    @endforeach
                                </div>
                            @endif

                            <div x-ref="canvas" @scroll.debounce.100ms="onScroll()" data-chat-canvas
                                 class="chat-canvas chat-scroll h-full overflow-y-auto px-4 py-4 sm:px-5" aria-live="polite">
                                @if($messages->isEmpty())
                                    <div class="flex min-h-full flex-col items-center justify-center gap-3 py-4 text-center sm:gap-5 sm:py-8">
                                        <div class="relative">
                                            <span class="absolute inset-0 -m-3 rounded-[2rem] bg-primary-500/10 blur-xl"></span>
                                            <span class="relative grid h-14 w-14 place-items-center rounded-[1.75rem] bg-gradient-to-br from-primary-500 to-primary-600 text-white shadow-xl shadow-primary-500/25 ring-8 ring-white/70 dark:ring-white/5 sm:h-16 sm:w-16">
                                                <i class="ri-chat-smile-2-line text-2xl sm:text-3xl"></i>
                                            </span>
                                            <span class="absolute -right-2 -top-1 grid h-6 w-6 place-items-center rounded-full bg-amber-400 text-white shadow-md ring-4 ring-white/80 dark:ring-surface-elevated sm:h-7 sm:w-7">
                                                <i class="ri-sparkling-2-line text-[10px] sm:text-xs"></i>
                                            </span>
                                        </div>
                                        <div class="space-y-1">
                                            <p class="text-sm font-bold text-slate-900 dark:text-slate-50 sm:text-base">
                                                {{ $kosPublished ? 'Mulai percakapan dengan '.$owner->name : 'Pesan baru dinonaktifkan' }}
                                            </p>
                                            <p class="mx-auto max-w-sm text-[11px] leading-relaxed text-slate-500 dark:text-slate-400 sm:text-xs">
                                                @if(!$kosPublished)
                                                    Kos ini sedang tidak tayang. Riwayat percakapan tetap tersimpan, tetapi kamu belum bisa mengirim pesan baru sampai kos tayang kembali.
                                                @elseif($penghuni)
                                                    Sampaikan kendala kamar, tagihan, atau kebutuhan perbaikan. Owner akan membalas di thread privat ini.
                                                @else
                                                    Tanyakan ketersediaan kamar, harga, fasilitas, atau jadwal survei untuk
                                                    <span class="font-semibold text-slate-700 dark:text-slate-300">{{ $kos->name }}</span>.
                                                @endif
                                            </p>
                                        </div>
                                        @if($kosPublished)
                                        <div class="grid w-full max-w-md grid-cols-2 gap-2" role="group" aria-label="Contoh pertanyaan">
                                            @foreach($starterPrompts as $prompt)
                                                <button type="button" @click="$dispatch('chat-prompt', { text: @js($prompt) })"
                                                        class="group flex items-center gap-2 rounded-xl border border-slate-200/80 bg-white px-2.5 py-2 text-left shadow-sm transition hover:-translate-y-0.5 hover:border-primary-300 hover:shadow-md hover:shadow-primary-500/5 dark:border-white/[0.08] dark:bg-white/[0.04] dark:hover:border-primary-500/30 sm:px-3 sm:py-2.5">
                                                    <span class="hidden h-8 w-8 shrink-0 place-items-center rounded-lg bg-primary-50 text-primary-600 transition group-hover:bg-primary-500 group-hover:text-white dark:bg-primary-500/10 dark:text-primary-300 sm:grid">
                                                        <i class="ri-chat-quote-line text-sm"></i>
                                                    </span>
                                                    <span class="min-w-0 flex-1 text-[10px] font-semibold leading-snug text-slate-700 dark:text-slate-200 sm:text-[11px]">{{ $prompt }}</span>
                                                    <i class="ri-arrow-right-up-line hidden shrink-0 text-[11px] text-slate-300 transition group-hover:text-primary-500 dark:text-slate-600 sm:block"></i>
                                                </button>
                                            @endforeach
                                        </div>
                                        @endif
                                        <p class="hidden items-center gap-1 text-[10px] font-medium text-slate-400 dark:text-slate-500 sm:flex">
                                            <i class="ri-lock-2-line text-emerald-500"></i> Privat — hanya kamu &amp; owner kos ini
                                        </p>
                                    </div>
                                @else
                                    @include('tenant.messages.partials.messages', [
                                        'messages' => $messages,
                                        'firstUnreadId' => $firstUnreadId ?? null,
                                        'editableIds' => $editableIds ?? collect(),
                                        'filterable' => true,
                                    ])
                                @endif
                            </div>
                            <button type="button" x-show="showJump" x-cloak @click="scrollBottom()"
                                    aria-label="Ke pesan terbaru"
                                    class="absolute bottom-4 right-4 z-10 inline-flex h-10 w-10 items-center justify-center rounded-full border border-slate-200 bg-white/95 text-slate-600 shadow-lg backdrop-blur transition hover:border-primary-200 hover:text-primary-600 active:scale-95 dark:border-white/10 dark:bg-surface-elevated/95 dark:text-slate-300 dark:hover:border-primary-500/30 dark:hover:text-primary-300">
                                <i class="ri-arrow-down-line text-lg"></i>
                            </button>
                        </div>
                    </div>

                    {{-- Composer --}}
                    @if($kosPublished)
                    <form method="POST" action="{{ route('tenant.messages.store') }}" novalidate
                          class="shrink-0 border-t border-slate-100 bg-white px-3 py-3 dark:border-white/[0.08] dark:bg-surface-elevated sm:px-5 sm:py-4"
                          x-data="{
                              submitting: false,
                              clientError: '',
                              message: '',
                              autoGrow(el) {
                                  el.style.height = 'auto';
                                  el.style.height = Math.min(el.scrollHeight, 152) + 'px';
                              },
                              applyQuick(text) {
                                  this.message = text;
                                  this.clientError = '';
                                  this.$nextTick(() => {
                                      this.autoGrow(this.$refs.ta);
                                      this.$refs.ta.focus();
                                  });
                              },
                              validate() {
                                  this.clientError = '';
                                  if (!this.message.trim()) {
                                      this.clientError = 'Tulis pesan terlebih dahulu sebelum mengirim.';
                                      return false;
                                  }
                                  return true;
                              }
                          }"
                          x-on:chat-prompt.window="applyQuick($event.detail.text)"
                          x-on:submit.prevent="if (submitting) return; if (validate()) { submitting = true; $el.submit(); } else { $refs.ta.focus(); }">
                        @csrf
                        <input type="hidden" name="kos_id" value="{{ $kos->id }}">

                        <div class="mb-2" x-show="!message.trim()">
                            <div class="flex items-center gap-1.5 overflow-x-auto pb-0.5" role="group" aria-label="Balasan cepat">
                                <span class="shrink-0 text-[10px] font-bold uppercase tracking-[0.12em] text-slate-400 dark:text-slate-500" aria-hidden="true">
                                    <i class="ri-flashlight-line text-primary-500"></i>
                                </span>
                                @foreach($quickReplies as $quick)
                                    <button type="button" @click="applyQuick(@js($quick))"
                                            class="shrink-0 rounded-full border border-slate-200/80 bg-white px-3 py-1.5 text-[11px] font-semibold text-slate-600 transition hover:border-primary-300 hover:bg-primary-50 hover:text-primary-600 dark:border-white/[0.08] dark:bg-white/[0.04] dark:text-slate-300 dark:hover:border-primary-500/30 dark:hover:bg-primary-500/10 dark:hover:text-primary-300">
                                        {{ $quick }}
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <div class="flex items-end gap-2">
                            <div class="min-w-0 flex-1 rounded-2xl border bg-slate-50/80 p-2.5 transition-all duration-200 focus-within:bg-white focus-within:shadow-sm dark:bg-white/[0.04] dark:focus-within:bg-surface-elevated sm:p-3"
                                 :class="clientError
                                    ? 'border-red-300 focus-within:border-red-400 focus-within:ring-4 focus-within:ring-red-500/10'
                                    : 'border-slate-200/80 focus-within:border-primary-300 focus-within:ring-4 focus-within:ring-primary-500/10 dark:border-white/[0.08]'">
                                <label for="message" class="sr-only">Tulis pesan</label>
                                <textarea id="message" name="message" x-ref="ta" x-model="message" rows="2" required maxlength="2000"
                                          placeholder="Tulis pesan untuk {{ $owner->name }} — mis. kamar masih tersedia, tagihan, atau kendala kamar..."
                                          x-init="autoGrow($el)"
                                          x-on:input="autoGrow($event.target)"
                                          x-on:keydown.enter="if (window.matchMedia('(min-width: 640px)').matches && !$event.shiftKey && !$event.isComposing) { $event.preventDefault(); $el.form.requestSubmit(); }"
                                          class="block w-full resize-none border-0 bg-transparent px-1 py-1 text-sm leading-relaxed text-slate-900 placeholder:text-slate-400 focus:ring-0 dark:text-slate-50 dark:placeholder:text-slate-500"></textarea>
                                <div class="mt-1 hidden items-center justify-between gap-3 border-t border-slate-200/60 px-1 pt-2 dark:border-white/[0.06] sm:flex">
                                    <p class="flex items-center gap-1 text-[11px] font-medium text-slate-400 dark:text-slate-500">
                                        <i class="ri-lock-2-line text-emerald-500"></i>
                                        <span>Privat — hanya kamu &amp; owner kos ini</span>
                                    </p>
                                    <p class="shrink-0 text-[11px] font-semibold tabular-nums transition-colors"
                                       :class="message.length > 1900 ? 'text-red-500' : 'text-slate-400 dark:text-slate-500'"
                                       x-text="message.length + '/2000'"></p>
                                </div>
                            </div>

                            <button type="submit" :disabled="submitting" aria-label="Kirim ke Owner"
                                    class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-primary-500 to-primary-600 text-white shadow-lg shadow-primary-500/25 transition hover:from-primary-600 hover:to-primary-700 active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-60 sm:hidden">
                                <template x-if="!submitting"><i class="ri-send-plane-2-line text-lg"></i></template>
                                <template x-if="submitting" x-cloak><i class="ri-loader-4-line animate-spin"></i></template>
                            </button>
                        </div>

                        @if($errors->has('message') || $errors->has('kos_id'))
                            <div class="mt-2 flex items-start gap-1.5 rounded-xl bg-red-50 px-3 py-2 text-xs font-medium text-red-600 dark:bg-red-500/10 dark:text-red-300" role="alert">
                                <i class="ri-error-warning-line mt-0.5"></i>
                                <span>{{ $errors->first('message') ?: $errors->first('kos_id') }}</span>
                            </div>
                        @endif

                        <p x-show="clientError" x-cloak role="alert" class="mt-2 flex items-start gap-1.5 rounded-xl bg-red-50 px-3 py-2 text-xs font-medium text-red-600 dark:bg-red-500/10 dark:text-red-300">
                            <i class="ri-error-warning-line mt-0.5"></i>
                            <span x-text="clientError"></span>
                        </p>

                        <div class="mt-2 hidden flex-col items-stretch gap-2 sm:flex sm:flex-row sm:items-center sm:justify-between">
                            <p class="hidden items-center gap-1.5 text-[11px] text-slate-400 dark:text-slate-500 sm:flex">
                                <span class="rounded-md border border-slate-200 bg-white px-1.5 py-0.5 font-mono text-[10px] font-semibold text-slate-500 dark:border-white/10 dark:bg-white/[0.06] dark:text-slate-400">Enter</span>
                                kirim
                                <span class="mx-0.5 text-slate-300 dark:text-slate-600">·</span>
                                <span class="rounded-md border border-slate-200 bg-white px-1.5 py-0.5 font-mono text-[10px] font-semibold text-slate-500 dark:border-white/10 dark:bg-white/[0.06] dark:text-slate-400">Shift + Enter</span>
                                baris baru
                            </p>
                            <button type="submit" :disabled="submitting"
                                    class="hidden items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-primary-500 to-primary-600 px-6 py-3 text-sm font-bold text-white shadow-lg shadow-primary-500/25 transition hover:from-primary-600 hover:to-primary-700 hover:shadow-primary-500/30 active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-60 sm:inline-flex">
                                <template x-if="!submitting">
                                    <span class="flex items-center gap-2"><i class="ri-send-plane-2-line text-base"></i> Kirim ke Owner</span>
                                </template>
                                <template x-if="submitting" x-cloak>
                                    <span class="flex items-center gap-2"><i class="ri-loader-4-line animate-spin"></i> Mengirim...</span>
                                </template>
                            </button>
                        </div>
                    </form>
                    @else
                        <div class="shrink-0 border-t border-slate-100 bg-slate-50/80 px-4 py-4 text-center dark:border-white/[0.08] dark:bg-white/[0.02] sm:px-5" role="status">
                            <p class="flex items-center justify-center gap-1.5 text-xs font-semibold text-slate-500 dark:text-slate-400">
                                <i class="ri-lock-2-line"></i>
                                Pesan baru dinonaktifkan selama kos tidak tayang.
                            </p>
                            <a href="{{ route('tenant.kos.index') }}" class="mt-2 inline-flex items-center gap-1 text-[11px] font-bold text-primary-600 hover:text-primary-700 dark:text-primary-300">
                                Cari kos lain <i class="ri-arrow-right-line text-[10px]"></i>
                            </a>
                        </div>
                    @endif
                </x-slot>
            </x-chat-shell>
        @endif
    </div>
</x-app-layout>
