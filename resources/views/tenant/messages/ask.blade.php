<x-app-layout>
    <x-slot name="header">
        <x-page-header title="Tanya Owner" description="Mulai percakapan privat dengan pemilik kos. Setelah terkirim, kamu langsung masuk ke thread chat." icon="ri-question-answer-line">
            <span class="hidden items-center gap-1.5 rounded-full border border-slate-200/80 bg-white/80 px-2.5 py-1 text-[11px] font-bold text-slate-600 shadow-sm sm:inline-flex dark:border-white/[0.08] dark:bg-white/[0.04] dark:text-slate-300">
                <i class="ri-lock-2-line text-[11px] text-emerald-500"></i> Chat privat
            </span>
        </x-page-header>
    </x-slot>

    <div class="mx-auto max-w-2xl space-y-5 sm:space-y-6">
        <x-alert />

        <div class="card-surface relative overflow-hidden p-5">
            <div class="pointer-events-none absolute -right-10 -top-12 h-32 w-32 rounded-full bg-primary-400/10 blur-3xl"></div>
            <div class="relative flex items-center gap-4">
                <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-gradient-to-br from-primary-500 to-primary-600 text-lg font-bold uppercase text-white shadow-lg shadow-primary-500/20">{{ mb_substr($owner?->name ?? '?', 0, 1) }}</span>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-bold text-slate-900 dark:text-slate-50">{{ $kos->name }}</p>
                    <p class="mt-0.5 flex items-center gap-1.5 truncate text-xs text-slate-500 dark:text-slate-400">
                        <i class="ri-user-star-line text-primary-500"></i> Pemilik: {{ $owner?->name ?? '-' }}
                    </p>
                </div>
                <a href="{{ route('tenant.kos.show', $kos) }}" class="hidden shrink-0 items-center gap-1 rounded-xl border border-slate-200 bg-white px-3 py-2 text-[11px] font-bold text-slate-600 shadow-sm transition hover:border-primary-200 hover:text-primary-600 sm:inline-flex dark:border-white/10 dark:bg-white/[0.04] dark:text-slate-300">
                    Lihat kos <i class="ri-arrow-right-up-line text-[10px]"></i>
                </a>
            </div>
        </div>

        <form method="POST" action="{{ route('tenant.kos.ask.store', $kos) }}" class="form-section space-y-5"
              x-data="{ category: '{{ old('category', '') }}', message: @js(old('message', '')) }">
            @csrf

            <div>
                <p class="field-label">Topik Pertanyaan <span class="font-normal text-slate-400">(opsional)</span></p>
                <input type="hidden" name="category" :value="category">
                <div class="mt-2 flex flex-wrap gap-1.5" role="group" aria-label="Topik pertanyaan">
                    <button type="button"
                            @click="category = ''"
                            :aria-pressed="category === ''"
                            class="inline-flex items-center rounded-full border px-3.5 py-2 text-xs font-bold transition"
                            :class="category === '' ? 'border-primary-500 bg-primary-500 text-white shadow' : 'border-slate-200 dark:border-white/[0.08] bg-white dark:bg-surface-elevated/60 text-slate-600 dark:text-slate-300 hover:border-primary-300 hover:text-primary-600'">
                        Umum
                    </button>
                    @foreach(['kamar' => 'Kamar', 'fasilitas' => 'Fasilitas', 'booking' => 'Booking', 'lainnya' => 'Lainnya'] as $key => $label)
                        <button type="button"
                                @click="category = (category === '{{ $key }}' ? '' : '{{ $key }}')"
                                :aria-pressed="category === '{{ $key }}'"
                                class="inline-flex items-center gap-1 rounded-full border px-3.5 py-2 text-xs font-bold transition"
                                :class="category === '{{ $key }}' ? 'border-primary-500 bg-primary-500 text-white shadow' : 'border-slate-200 dark:border-white/[0.08] bg-white dark:bg-surface-elevated/60 text-slate-600 dark:text-slate-300 hover:border-primary-300 hover:text-primary-600'">
                            <i class="ri-price-tag-3-line"></i> {{ $label }}
                        </button>
                    @endforeach
                </div>
                @error('category')<p role="alert" class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="message" class="field-label">Pertanyaan</label>
                <div class="mt-1 flex flex-wrap gap-1.5" role="group" aria-label="Contoh pertanyaan">
                    @foreach(['Kamar masih tersedia?', 'Berapa harga per bulan?', 'Fasilitas apa saja?', 'Bisa jadwal survei?'] as $prompt)
                        <button type="button" @click="message = @js($prompt); $refs.askMessage.focus()"
                                class="inline-flex items-center gap-1 rounded-full border border-slate-200/80 bg-slate-50 px-2.5 py-1 text-[11px] font-semibold text-slate-500 transition hover:border-primary-300 hover:bg-primary-50 hover:text-primary-600 dark:border-white/[0.08] dark:bg-white/[0.04] dark:text-slate-400 dark:hover:border-primary-500/30 dark:hover:text-primary-300">
                            <i class="ri-add-line text-[10px]"></i> {{ $prompt }}
                        </button>
                    @endforeach
                </div>
                <textarea name="message" id="message" x-ref="askMessage" x-model="message" rows="4" required maxlength="2000" placeholder="Contoh: Apakah masih ada kamar kosong untuk bulan depan? Berapa harga termurahnya?" class="field-input mt-2 resize-none">{{ old('message') }}</textarea>
                @error('message')<p role="alert" class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div class="rounded-2xl border border-primary-100 bg-primary-50/70 px-4 py-3 dark:border-primary-500/15 dark:bg-primary-500/10">
                <p class="flex items-start gap-2 text-[11px] leading-relaxed text-primary-700 dark:text-primary-300">
                    <i class="ri-chat-forward-line mt-0.5 text-sm"></i>
                    <span>Setelah terkirim, kamu langsung masuk ke thread chat. Semua balasan owner dan riwayat pertanyaan ada di sana.</span>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <button type="submit" class="btn-primary"><i class="ri-send-plane-2-line"></i> Kirim Pertanyaan</button>
                <a href="{{ route('tenant.kos.show', $kos) }}" class="text-sm font-semibold text-slate-500 hover:text-slate-700 dark:text-slate-400">Batal</a>
            </div>
        </form>
    </div>
</x-app-layout>
