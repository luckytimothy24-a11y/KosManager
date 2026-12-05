<x-app-layout>
    <x-slot name="header">
        <x-page-header title="Verifikasi Owner" description="Lengkapi identitas Anda agar kos dapat dipublikasikan." icon="ri-shield-check-line">
            <x-button href="{{ route('dashboard') }}" type="secondary"><i class="ri-arrow-left-line"></i> Dashboard</x-button>
        </x-page-header>
    </x-slot>

    <div class="max-w-2xl space-y-6">
        <x-alert />

        <div class="card-surface p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-label">Status Verifikasi</p>
                    <div class="mt-1.5">
                        <x-status-badge :status="$profile->verification_status" context="owner_verification" />
                    </div>
                </div>
                @if($profile->verified_at)
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Disetujui {{ $profile->verified_at->translatedFormat('d M Y H:i') }}
                    </p>
                @endif
            </div>

            @if($profile->isVerified())
                <div class="mt-4 rounded-xl border border-green-100 dark:border-green-500/20 bg-green-50/70 dark:bg-green-500/[0.06] px-4 py-3">
                    <p class="text-sm text-green-800 dark:text-green-300">
                        Akun Anda sudah terverifikasi. Kos baru tetap melalui moderasi sebelum tayang di marketplace.
                    </p>
                </div>
            @elseif($profile->isRejected())
                <div class="mt-4 rounded-xl border border-red-100 dark:border-red-500/20 bg-red-50/70 dark:bg-red-500/[0.06] px-4 py-3">
                    <p class="text-sm font-semibold text-red-800 dark:text-red-300">Verifikasi sebelumnya ditolak.</p>
                    <p class="mt-1 text-sm text-red-700 dark:text-red-300">{{ $profile->rejection_reason ?: 'Silakan periksa kembali data Anda dan ajukan ulang.' }}</p>
                </div>
            @else
                <div class="mt-4 rounded-xl border border-amber-100 dark:border-amber-500/20 bg-amber-50/70 dark:bg-amber-500/[0.06] px-4 py-3">
                    <p class="text-sm text-amber-800 dark:text-amber-300">
                        Selama verifikasi belum selesai, kos yang Anda buat disimpan sebagai draft dan belum dapat dipublikasikan.
                    </p>
                </div>
            @endif
        </div>

        @unless($profile->isVerified())
            <div class="card-surface p-6 sm:p-8">
                <div class="form-section-title">
                    <i class="ri-id-card-line text-primary-500"></i>
                    <h3 class="text-section-title">Data Identitas</h3>
                </div>

                <form method="POST" action="{{ route('owner.verification.update') }}" enctype="multipart/form-data" class="space-y-5" x-data="{ submitting: false }" x-on:submit="submitting = true">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="id_card_number" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Nomor KTP (NIK)</label>
                        <input id="id_card_number" name="id_card_number" type="text" inputmode="numeric" maxlength="16" required
                               value="{{ old('id_card_number', $profile->id_card_number) }}"
                               class="field-input w-full" placeholder="16 digit sesuai KTP" autocomplete="off">
                        <p class="mt-1.5 text-[11px] text-slate-500 dark:text-slate-400">Nomor KTP disimpan terenkripsi dan tidak ditampilkan ke publik.</p>
                        <x-input-error :messages="$errors->get('id_card_number')" class="mt-1.5" />
                    </div>

                    <div>
                        <label for="id_card_image" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Foto KTP</label>
                        <input id="id_card_image" name="id_card_image" type="file" accept="image/jpeg,image/png,image/webp"
                               class="field-input w-full file:mr-3 file:rounded-lg file:border-0 file:bg-primary-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-primary-700 dark:file:bg-primary-500/10 dark:file:text-primary-300">
                        <p class="mt-1.5 text-[11px] text-slate-500 dark:text-slate-400">Format JPG, PNG, atau WEBP. Maksimal 2 MB. Foto disimpan di penyimpanan privat.</p>
                        <x-input-error :messages="$errors->get('id_card_image')" class="mt-1.5" />

                        @if($profile->id_card_image)
                            <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">
                                Foto KTP sudah diunggah.
                                <a href="{{ route('owner.verification.id-card') }}" target="_blank" rel="noopener"
                                   class="font-semibold text-primary-600 dark:text-primary-400 hover:underline">Lihat foto</a>
                            </p>
                        @endif
                    </div>

                    <div class="rounded-xl border border-slate-100 dark:border-white/[0.08] bg-slate-50/70 dark:bg-white/[0.03] px-4 py-3">
                        <p class="text-xs text-slate-600 dark:text-slate-400">
                            Pastikan nama, nomor KTP, dan foto terbaca jelas. Data yang tidak sesuai akan ditolak oleh Super Admin.
                        </p>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-1">
                        <x-button href="{{ route('dashboard') }}" type="secondary">Nanti Saja</x-button>
                        <button type="submit" :disabled="submitting"
                                class="btn-primary inline-flex items-center gap-2 px-5 py-2.5 text-sm disabled:opacity-60">
                            <i class="ri-send-plane-line" x-show="!submitting"></i>
                            <svg x-show="submitting" x-cloak class="animate-spin w-4 h-4" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                            </svg>
                            <span x-text="submitting ? 'Mengirim...' : 'Kirim Verifikasi'">Kirim Verifikasi</span>
                        </button>
                    </div>
                </form>
            </div>
        @endunless
    </div>
</x-app-layout>
