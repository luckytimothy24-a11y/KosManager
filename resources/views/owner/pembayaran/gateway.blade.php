<x-app-layout>
    <x-slot name="header">
        <x-page-header title="Instruksi Pembayaran Online" description="Selesaikan pembayaran sebelum batas waktu.">
            @if($pembayaran->tagihan)
                <x-button href="{{ route('tenant.tagihan.show', $pembayaran->tagihan) }}" type="secondary"><i class="ri-arrow-left-line"></i> Kembali ke Tagihan</x-button>
            @else
                <x-button href="{{ route('tenant.pembayaran.index') }}" type="secondary"><i class="ri-arrow-left-line"></i> Kembali</x-button>
            @endif
        </x-page-header>
    </x-slot>

    <div class="max-w-2xl mx-auto space-y-6">
        <x-alert />

        <div class="card-surface overflow-hidden">
            <div class="px-6 py-5 border-b border-slate-100 dark:border-white/[0.08] flex items-center justify-between gap-3">
                <h3 class="flex items-center gap-2 font-bold text-slate-900 dark:text-slate-50">
                    <i class="ri-secure-payment-line text-primary-500"></i> Pembayaran Online
                </h3>
                <x-status-badge :status="$pembayaran->verification_status" context="verification" />
            </div>

            <div class="p-6 space-y-5 text-sm">
                <dl class="divide-y divide-slate-100 dark:divide-white/[0.06] -mx-1">
                    <div class="flex items-center justify-between gap-4 px-1 py-2.5">
                        <dt class="text-label">No. Pembayaran</dt>
                        <dd class="font-mono font-semibold text-slate-900 dark:text-slate-50">{{ $pembayaran->payment_number }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 px-1 py-2.5">
                        <dt class="text-label">Nominal</dt>
                        <dd class="font-semibold text-slate-900 dark:text-slate-50 whitespace-nowrap">Rp {{ number_format($pembayaran->amount, 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 px-1 py-2.5">
                        <dt class="text-label">Metode</dt>
                        <dd class="text-slate-700 dark:text-slate-200">{{ \PaymentLabels::paymentMethod($pembayaran->payment_method) }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 px-1 py-2.5">
                        <dt class="text-label">Provider</dt>
                        <dd class="text-slate-700 dark:text-slate-200">{{ ucfirst($pembayaran->gateway_provider ?? '-') }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 px-1 py-2.5">
                        <dt class="text-label">Referensi</dt>
                        <dd class="font-mono text-slate-700 dark:text-slate-200 break-all text-right">{{ $pembayaran->gateway_reference ?? '-' }}</dd>
                    </div>
                    @if($pembayaran->gateway_expires_at)
                        <div class="flex items-center justify-between gap-4 px-1 py-2.5">
                            <dt class="text-label">Berlaku sampai</dt>
                            <dd class="text-slate-700 dark:text-slate-200 whitespace-nowrap">{{ $pembayaran->gateway_expires_at->translatedFormat('d M Y H:i') }} WIB</dd>
                        </div>
                    @endif
                </dl>

                @if($pembayaran->gatewayInstructionText())
                    <div class="rounded-xl border border-primary-100 dark:border-primary-500/20 bg-primary-50/70 dark:bg-primary-500/10 p-4">
                        <p class="text-label text-primary-700 dark:text-primary-300 mb-1.5"><i class="ri-information-line mr-1"></i> Cara Pembayaran</p>
                        <p class="text-sm leading-relaxed text-slate-700 dark:text-slate-200 whitespace-pre-line">{{ $pembayaran->gatewayInstructionText() }}</p>
                    </div>
                @endif

                @if($pembayaran->gatewayRedirectUrl())
                    <a href="{{ $pembayaran->gatewayRedirectUrl() }}" target="_blank" rel="noopener noreferrer" class="btn-primary w-full">
                        <i class="ri-external-link-line"></i> Buka Halaman Pembayaran
                    </a>
                @endif

                @if($pembayaran->verification_status === 'approved')
                    <div class="rounded-xl border border-green-100 dark:border-green-500/20 bg-green-50/70 dark:bg-green-500/[0.06] p-4 text-sm text-green-800 dark:text-green-300 flex items-start gap-2">
                        <i class="ri-checkbox-circle-line mt-0.5"></i>
                        <span>Pembayaran sudah <strong>terverifikasi</strong> pada {{ $pembayaran->verified_at?->translatedFormat('d M Y H:i') ?? '-' }}.</span>
                    </div>
                @elseif($pembayaran->verification_status === 'pending')
                    <p class="text-meta flex items-start gap-1.5">
                        <i class="ri-time-line mt-0.5"></i>
                        <span>Status akan diperbarui otomatis setelah gateway mengirim callback pembayaran sukses. Jangan menutup halaman ini sebelum pembayaran selesai.</span>
                    </p>

                    @if(app()->environment(['local', 'testing']) && $pembayaran->gateway_provider === 'sandbox' && config('payment-gateway.default') === 'sandbox')
                        <form method="POST" action="{{ route('tenant.pembayaran.gateway.simulate', $pembayaran) }}">
                            @csrf
                            <button type="submit" class="btn-secondary w-full border-dashed">
                                <i class="ri-flask-line"></i> Simulasi Pembayaran Berhasil (Sandbox)
                            </button>
                        </form>
                    @endif
                @endif
            </div>
        </div>

        <p class="text-meta text-center">
            KosManager tidak menahan dana Anda. Pembayaran diteruskan ke pemilik kos sesuai mekanisme platform.
        </p>
    </div>
</x-app-layout>
