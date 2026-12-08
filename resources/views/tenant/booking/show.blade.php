<x-app-layout>
    <x-slot name="header">
        <x-page-header title="Booking {{ $booking->booking_code }}" description="Detail booking kamar Anda.">
            <x-button href="{{ route('tenant.booking.index') }}" type="secondary"><i class="ri-arrow-left-line"></i> Kembali</x-button>
        </x-page-header>
    </x-slot>

    <div class="space-y-6">
        <x-breadcrumb :items="[
            ['label' => 'Booking Saya', 'url' => route('tenant.booking.index')],
            ['label' => 'Booking ' . $booking->booking_code],
        ]" />
        <x-alert />

        <div class="max-w-3xl space-y-6">
            {{-- Status & Booking Code --}}
            <div class="card-surface p-6 sm:p-8">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <p class="text-label">Kode Booking</p>
                        <p class="mt-1 text-xl font-bold font-mono text-slate-900 dark:text-slate-50">{{ $booking->booking_code }}</p>
                    </div>
                    <x-status-badge :status="$booking->status" context="booking" />
                </div>

                @if($booking->status === 'approved')
                    @php $idStatus = $booking->identityStatus(); @endphp
                    <div class="mt-5 flex items-start gap-2.5 rounded-xl border border-green-100 dark:border-green-500/20 bg-green-50/70 dark:bg-green-500/[0.06] px-4 py-3">
                        <i class="ri-check-double-line text-green-600 dark:text-green-400 mt-0.5"></i>
                        <div>
                            <p class="text-sm font-bold text-green-800 dark:text-green-300">Booking dikonfirmasi</p>
                            <p class="text-sm text-green-800/90 dark:text-green-300/80 mt-0.5">
                                @if($idStatus === 'not_submitted')
                                    Kamar telah dipesan untuk Anda. Verifikasi data diri untuk mengajukan check-in.
                                @elseif($idStatus === 'pending')
                                    Kamar telah dipesan. Data check-in Anda sedang direview owner.
                                @elseif($idStatus === 'rejected')
                                    Kamar telah dipesan, tetapi pengajuan check-in ditolak. Perbaiki data identitas.
                                @elseif($idStatus === 'confirmed')
                                    Kamar telah dipesan. Data check-in disetujui — datang pada tanggal mulai untuk check-in fisik.
                                @else
                                    Kamar telah dipesan untuk Anda.
                                @endif
                            </p>
                        </div>
                    </div>
                @elseif($booking->status === 'pending')
                    @php $paymentStatus = isset($bookingPayment) ? ($bookingPayment->verification_status ?? 'none') : 'none'; @endphp
                    @if($paymentStatus === 'none')
                        <div class="mt-5 flex items-start gap-2.5 rounded-xl border border-yellow-100 dark:border-yellow-500/20 bg-yellow-50/70 dark:bg-yellow-500/[0.06] px-4 py-3">
                            <i class="ri-time-line text-yellow-600 dark:text-yellow-400 mt-0.5"></i>
                            <div>
                                <p class="text-sm font-bold text-yellow-800 dark:text-yellow-300">Booking berhasil dikirim — Status: Menunggu pembayaran</p>
                                <p class="text-sm text-yellow-800 dark:text-yellow-300/90 mt-1">Silakan lakukan pembayaran untuk melanjutkan. Booking belum dikonfirmasi sampai pembayaran diverifikasi pemilik kos.</p>
                            </div>
                        </div>
                    @elseif($paymentStatus === 'pending')
                        <div class="mt-5 flex items-start gap-2.5 rounded-xl border border-amber-100 dark:border-amber-500/20 bg-amber-50/70 dark:bg-amber-500/[0.06] px-4 py-3">
                            <i class="ri-bank-card-line text-amber-600 dark:text-amber-400 mt-0.5"></i>
                            <div>
                                <p class="text-sm font-bold text-amber-800 dark:text-amber-300">Status pembayaran: Menunggu verifikasi Owner</p>
                                <p class="text-sm text-amber-800 dark:text-amber-300/90 mt-1">Pembayaran sudah dikirim. Booking masih menunggu konfirmasi pemilik kos.</p>
                            </div>
                        </div>
                    @elseif($paymentStatus === 'approved')
                        <div class="mt-5 flex items-start gap-2.5 rounded-xl border border-blue-100 dark:border-blue-500/20 bg-blue-50/70 dark:bg-blue-500/[0.06] px-4 py-3">
                            <i class="ri-shield-check-line text-blue-600 dark:text-blue-400 mt-0.5"></i>
                            <div>
                                <p class="text-sm font-bold text-blue-800 dark:text-blue-300">Pembayaran terverifikasi</p>
                                <p class="text-sm text-blue-800 dark:text-blue-300/90 mt-1">Status booking: Menunggu konfirmasi Owner</p>
                            </div>
                        </div>
                    @elseif($paymentStatus === 'rejected')
                        <div class="mt-5 flex items-start gap-2.5 rounded-xl border border-red-100 dark:border-red-500/20 bg-red-50/70 dark:bg-red-500/[0.06] px-4 py-3">
                            <i class="ri-close-circle-line text-red-600 dark:text-red-400 mt-0.5"></i>
                            <div>
                                <p class="text-sm font-bold text-red-800 dark:text-red-300">Pembayaran ditolak</p>
                                <p class="text-sm text-red-800 dark:text-red-300/90 mt-1">Silakan periksa alasan penolakan dan lakukan pembayaran kembali. Booking masih berstatus pending.</p>
                            </div>
                        </div>
                    @endif
                @elseif($booking->status === 'completed')
                    <div class="mt-5 flex items-start gap-2.5 rounded-xl border border-blue-100 dark:border-blue-500/20 bg-blue-50/70 dark:bg-blue-500/[0.06] px-4 py-3">
                        <i class="ri-door-open-line text-blue-600 dark:text-blue-400 mt-0.5"></i>
                        <p class="text-sm text-blue-800 dark:text-blue-300/90">Booking selesai. Anda telah terdaftar sebagai penghuni dan proses check-in sudah dilakukan.</p>
                    </div>
                @elseif($booking->status === 'expired')
                    <div class="mt-5 flex items-start gap-2.5 rounded-xl border border-slate-200 dark:border-white/[0.08] bg-slate-50 dark:bg-surface-elevated/50 px-4 py-3">
                        <i class="ri-time-zone-line text-slate-500 dark:text-slate-400 mt-0.5"></i>
                        <p class="text-sm text-slate-600 dark:text-slate-300">Periode sewa booking ini telah berakhir tanpa proses check-in, sehingga statusnya menjadi kedaluwarsa.</p>
                    </div>
                @elseif($booking->status === 'rejected')
                    <div class="mt-5 flex items-start gap-2.5 rounded-xl border border-red-100 dark:border-red-500/20 bg-red-50/70 dark:bg-red-500/[0.06] px-4 py-3">
                        <i class="ri-close-circle-line text-red-600 dark:text-red-400 mt-0.5"></i>
                        <p class="text-sm text-red-800 dark:text-red-300/90">Booking ditolak oleh pemilik kos.</p>
                    </div>
                @elseif($booking->status === 'cancelled')
                    <div class="mt-5 flex items-start gap-2.5 rounded-xl border border-slate-200 dark:border-white/[0.08] bg-slate-50 dark:bg-surface-elevated/50 px-4 py-3">
                        <i class="ri-forbid-line text-slate-500 dark:text-slate-400 mt-0.5"></i>
                        <p class="text-sm text-slate-600 dark:text-slate-300">Booking ini telah dibatalkan.</p>
                    </div>
                @endif

                @if($booking->nextAction())
                    <div class="mt-3 flex items-start gap-2.5 rounded-xl border border-amber-100 dark:border-amber-500/20 bg-amber-50/70 dark:bg-amber-500/[0.06] px-4 py-3">
                        <i class="ri-lightbulb-flash-line text-amber-500 dark:text-amber-400 mt-0.5"></i>
                        <div class="flex-1">
                            <p class="text-label text-amber-700 dark:text-amber-400">Langkah Selanjutnya</p>
                            <p class="mt-0.5 text-sm text-amber-800 dark:text-amber-300/90">{{ $booking->nextAction() }}</p>
                            @if($booking->status === 'approved' && in_array($booking->identityStatus(), ['not_submitted', 'rejected']))
                                <a href="{{ route('tenant.checkin.identity', $booking) }}" class="mt-3 inline-flex items-center gap-1.5 rounded-xl bg-primary-700 px-4 py-2 text-xs font-bold text-white shadow-sm hover:bg-primary-700 transition">
                                    <i class="ri-send-plane-line"></i> {{ $booking->identityStatus() === 'rejected' ? 'Perbaiki & Ajukan Ulang' : 'Verifikasi Data Diri' }}
                                </a>
                            @elseif($booking->status === 'approved' && $booking->identityStatus() === 'pending')
                                <a href="{{ route('tenant.checkin.identity', $booking) }}" class="mt-3 inline-flex items-center gap-1.5 text-xs font-semibold text-amber-700 dark:text-amber-300 hover:text-amber-800">
                                    <i class="ri-eye-line"></i> Lihat Status Pengajuan <i class="ri-arrow-right-s-line"></i>
                                </a>
                            @elseif($booking->status === 'approved' && $booking->identityStatus() === 'confirmed')
                                <a href="{{ route('tenant.checkin.identity', $booking) }}" class="mt-3 inline-flex items-center gap-1.5 text-xs font-semibold text-green-700 dark:text-green-300 hover:text-green-800">
                                    <i class="ri-shield-check-line"></i> Lihat Detail <i class="ri-arrow-right-s-line"></i>
                                </a>
                            @endif
                        </div>
                    </div>
                @endif

                @if(in_array($booking->status, ['rejected', 'cancelled', 'expired']))
                    <div class="mt-4 flex flex-wrap items-center gap-3">
                        <a href="{{ route('tenant.kos.index') }}"
                           class="btn-primary">
                            <i class="ri-search-line"></i> Cari Kos
                        </a>
                        @if(in_array($booking->status, ['cancelled', 'rejected']))
                            <a href="{{ route('tenant.booking.create') }}"
                               class="btn-secondary">
                                <i class="ri-add-line"></i> Booking Baru
                            </a>
                        @endif
                    </div>
                @endif
            </div>

            {{-- Booking Timeline / Terminal State --}}
            @php
                $isCompleted = $booking->status === 'completed';
                $isApproved = $booking->status === 'approved';
                $isTerminal = $booking->isTerminal();
                $timelinePaymentStatus = isset($bookingPayment) ? ($bookingPayment->verification_status ?? 'none') : 'none';
                $timelineUsesDp = $booking->usesDownPayment();
                $paymentStepState = $timelinePaymentStatus === 'approved'
                    ? 'done'
                    : ($timelinePaymentStatus === 'pending'
                        ? 'waiting'
                        : ($booking->status === 'pending' ? 'current' : 'upcoming'));
            @endphp
            <div class="card-surface p-6 sm:p-8">
                @if($isTerminal)
                    {{-- Status terminal (dibatalkan/ditolak/kedaluwarsa) tidak lagi berupa progres --}}
                    <h3 class="flex items-center gap-2 text-sm font-bold text-slate-900 dark:text-slate-50 mb-5">
                        <i class="ri-stop-circle-line text-red-500"></i> Status Booking
                    </h3>
                    @if($isCompleted)
                        <div class="flex items-center gap-4 rounded-xl border border-green-100 dark:border-green-500/20 bg-green-50/70 dark:bg-green-500/[0.06] px-4 py-4">
                            <div class="w-11 h-11 rounded-full bg-green-100 dark:bg-green-500/15 flex items-center justify-center shrink-0">
                                <i class="ri-checkbox-circle-line text-green-600 dark:text-green-400 text-lg"></i>
                            </div>
                            <div>
                                <p class="text-sm font-bold text-green-800 dark:text-green-300">Check-In Berhasil</p>
                                <p class="mt-0.5 text-sm text-green-700/80 dark:text-green-300/80">
                                    Anda telah terdaftar sebagai penghuni aktif. Kontrak dan tagihan sewa Anda tersedia di bawah.
                                </p>
                            </div>
                        </div>
                    @else
                        <div class="flex items-center gap-4 rounded-xl border border-red-100 dark:border-red-500/20 bg-red-50/70 dark:bg-red-500/[0.06] px-4 py-4">
                            <div class="w-11 h-11 rounded-full bg-red-100 dark:bg-red-500/15 flex items-center justify-center shrink-0">
                                <i class="{{ $booking->status === 'expired' ? 'ri-time-zone-line' : 'ri-close-circle-line' }} text-red-600 dark:text-red-400 text-lg"></i>
                            </div>
                            <div>
                                <p class="text-sm font-bold text-red-800 dark:text-red-300">{{ \StatusLabels::bookingLabel($booking->status) }}</p>
                                <p class="mt-0.5 text-sm text-red-700/80 dark:text-red-300/80">
                                    {{ $booking->status === 'expired'
                                        ? 'Periode sewa berakhir tanpa check-in; booking tidak berlanjut.'
                                        : ($booking->status === 'rejected'
                                            ? 'Booking tidak dilanjutkan oleh pengelola kos.'
                                            : 'Booking dihentikan dan tidak dapat dilanjutkan.') }}
                                </p>
                            </div>
                        </div>
                    @endif
                @else
                    <h3 class="flex items-center gap-2 text-sm font-bold text-slate-900 dark:text-slate-50 mb-5">
                        <i class="ri-road-map-line text-primary-500"></i> Status Booking
                    </h3>
                    @php
                        $identityStatus = $booking->identityStatus();
                        $steps = [
                            ['key' => 'booking', 'label' => 'Booking Dibuat', 'short' => 'Booking', 'state' => 'done'],
                            ['key' => 'payment', 'label' => $timelineUsesDp ? 'Pembayaran DP' : 'Pembayaran', 'short' => $timelineUsesDp ? 'DP' : 'Bayar', 'state' => $paymentStepState],
                            ['key' => 'confirmed', 'label' => 'Booking Dikonfirmasi', 'short' => 'Konfirmasi', 'state' => ($isApproved || $isCompleted) ? 'done' : 'upcoming'],
                            ['key' => 'identity', 'label' => 'Verifikasi Data Check-In', 'short' => 'Verifikasi', 'state' => $isApproved
                                ? match ($identityStatus) {
                                    'not_submitted' => 'current',
                                    'pending' => 'waiting',
                                    'rejected' => 'waiting',
                                    'confirmed' => 'done',
                                    default => 'upcoming',
                                }
                                : ($isCompleted ? 'done' : 'upcoming')],
                            ['key' => 'checkin', 'label' => 'Check-In di Kos', 'short' => 'Check-In', 'state' => $isCompleted ? 'done' : ($isApproved && $identityStatus === 'confirmed' ? 'current' : 'upcoming')],
                            ['key' => 'checkout', 'label' => 'Check-Out', 'short' => 'Check-Out', 'state' => $hasCheckOut ? 'done' : 'upcoming'],
                        ];
                    @endphp
                    {{-- Mobile: ringkasan tahap aktif --}}
                    <div class="sm:hidden mb-4">
                        @php
                            $currentStepNum = 1;
                            $currentStepName = 'Booking Dibuat';
                            foreach ($steps as $i => $s) {
                                if (in_array($s['state'], ['current', 'waiting'])) {
                                    $currentStepNum = $i + 1;
                                    $currentStepName = $s['label'];
                                    break;
                                }
                                if ($s['state'] === 'done') {
                                    $currentStepNum = $i + 2;
                                    if ($i + 1 < count($steps)) {
                                        $currentStepName = $steps[$i + 1]['label'];
                                    }
                                }
                            }
                            if ($currentStepNum > count($steps)) {
                                $currentStepNum = count($steps);
                                $currentStepName = $steps[count($steps) - 1]['label'];
                            }
                        @endphp
                        <div class="flex items-center gap-3 rounded-xl bg-primary-50 dark:bg-primary-500/10 px-4 py-3 mb-3">
                            <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-primary-600 text-white text-xs font-bold">{{ $currentStepNum }}</span>
                            <div>
                                <p class="text-xs font-semibold text-primary-700 dark:text-primary-300">Tahap {{ $currentStepNum }} dari {{ count($steps) }}</p>
                                <p class="text-sm font-bold text-slate-900 dark:text-slate-50">{{ $currentStepName }}</p>
                            </div>
                        </div>
                        <details class="group">
                            <summary class="flex items-center justify-between cursor-pointer text-xs font-semibold text-slate-500 dark:text-slate-400 hover:text-primary-600 dark:hover:text-primary-400 transition py-2">
                                <span>Lihat semua tahap</span>
                                <i class="ri-arrow-down-s-line transition group-open:rotate-180"></i>
                            </summary>
                            <div class="mt-2 space-y-2 pl-2">
                                @foreach($steps as $i => $step)
                                    @php
                                        $state = $step['state'];
                                        $isDone = $state === 'done';
                                        $isWaiting = $state === 'waiting';
                                        $isCurrent = $state === 'current';
                                        $color = $isDone ? 'bg-green-500' : ($isWaiting ? 'bg-amber-500' : ($isCurrent ? 'bg-blue-500' : 'bg-slate-300 dark:bg-slate-600'));
                                    @endphp
                                    <div class="flex items-center gap-3 py-1.5" @if($isCurrent) aria-current="step" @endif>
                                        <div class="w-6 h-6 rounded-full {{ $color }} flex items-center justify-center shrink-0">
                                            @if($isDone)
                                                <i class="ri-check-line text-white text-[10px]"></i>
                                            @elseif($isWaiting)
                                                <i class="ri-time-line text-white text-[10px]"></i>
                                            @elseif($isCurrent)
                                                <div class="w-2 h-2 rounded-full bg-white animate-pulse"></div>
                                            @else
                                                <div class="w-1.5 h-1.5 rounded-full bg-white/60"></div>
                                            @endif
                                        </div>
                                        <span class="text-xs {{ $isDone ? 'text-green-600 dark:text-green-400' : ($isWaiting ? 'text-amber-600 dark:text-amber-400' : ($isCurrent ? 'text-blue-600 dark:text-blue-400' : 'text-slate-400 dark:text-slate-500')) }} font-medium">{{ $step['label'] }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </details>
                    </div>

                    {{-- Desktop: horizontal timeline --}}
                    <div class="hidden sm:flex items-start gap-0">
                        @foreach($steps as $i => $step)
                            @php
                                $state = $step['state'];
                                $isDone = $state === 'done';
                                $isWaiting = $state === 'waiting';
                                $isCurrent = $state === 'current';
                                $color = $isDone ? 'bg-green-500' : ($isWaiting ? 'bg-amber-500' : ($isCurrent ? 'bg-blue-500' : 'bg-slate-300 dark:bg-slate-600'));
                                $textColor = $isDone ? 'text-green-600 dark:text-green-400' : ($isWaiting ? 'text-amber-600 dark:text-amber-400' : ($isCurrent ? 'text-blue-600 dark:text-blue-400' : 'text-slate-500 dark:text-slate-500'));
                                $nextDone = $i < count($steps) - 1 && $steps[$i + 1]['state'] === 'done';
                                $lineColor = $isDone && $nextDone ? 'bg-green-500' : 'bg-slate-200 dark:bg-surface-elevated';
                            @endphp
                            <div class="flex min-w-0 flex-1 flex-col items-center" data-step="{{ $step['key'] }}" data-state="{{ $state }}">
                                <div class="w-7 h-7 rounded-full {{ $color }} flex items-center justify-center shrink-0">
                                    @if($isDone)
                                        <i class="ri-check-line text-white text-xs"></i>
                                    @elseif($isWaiting)
                                        <i class="ri-time-line text-white text-xs"></i>
                                    @elseif($isCurrent)
                                        <div class="w-2.5 h-2.5 rounded-full bg-white animate-pulse"></div>
                                    @else
                                        <div class="w-2 h-2 rounded-full bg-white/60"></div>
                                    @endif
                                </div>
                                <p class="mt-2 text-[9px] font-semibold {{ $textColor }} text-center leading-tight sm:text-[11px]">
                                    <span class="whitespace-nowrap sm:hidden">{{ $step['short'] }}</span>
                                    <span class="hidden sm:inline">{{ $step['label'] }}</span>
                                </p>
                            </div>
                            @if($i < count($steps) - 1)
                                <div class="mt-[13px] h-0.5 w-2 shrink-0 {{ $lineColor }} sm:mx-1 sm:w-auto sm:flex-1"></div>
                            @endif
                        @endforeach
                    </div>
                @endif
                @if($booking->start_date && $booking->end_date)
                    <div class="mt-5 pt-4 border-t border-slate-100 dark:border-white/[0.08] flex items-center justify-between text-xs text-slate-500 dark:text-slate-400">
                        <span><i class="ri-calendar-line mr-1"></i> Mulai: {{ $booking->start_date->format('d M Y') }}</span>
                        <span>Selesai: {{ $booking->end_date->format('d M Y') }} <i class="ri-calendar-line ml-1"></i></span>
                    </div>
                @endif
            </div>

            @if($booking->status === 'approved')
                @php $identityStatus = $booking->identityStatus(); @endphp
                <div class="card-surface p-6 sm:p-8 border-l-4 {{ $identityStatus === 'confirmed' ? 'border-green-500' : ($identityStatus === 'pending' ? 'border-amber-400' : ($identityStatus === 'rejected' ? 'border-red-400' : 'border-primary-500')) }}">
                    <h3 class="flex items-center gap-2 text-sm font-bold text-slate-900 dark:text-slate-50">
                        <i class="{{ $identityStatus === 'pending' ? 'ri-time-line text-amber-500' : ($identityStatus === 'confirmed' ? 'ri-check-double-line text-green-500' : ($identityStatus === 'rejected' ? 'ri-close-circle-line text-red-500' : 'ri-login-box-line text-primary-500')) }}"></i>
                        Verifikasi Data Check-In
                        @if($identityStatus === 'pending')
                            <span class="ml-1 inline-flex items-center rounded-full bg-amber-100 dark:bg-amber-500/20 text-amber-700 dark:text-amber-300 px-2 py-0.5 text-[11px] font-bold">Menunggu Review Owner</span>
                        @elseif($identityStatus === 'confirmed')
                            <span class="ml-1 inline-flex items-center rounded-full bg-green-100 dark:bg-green-500/15 text-green-700 dark:text-green-300 px-2 py-0.5 text-[11px] font-bold">Menunggu Proses Owner</span>
                        @elseif($identityStatus === 'rejected')
                            <span class="ml-1 inline-flex items-center rounded-full bg-red-100 dark:bg-red-500/15 text-red-700 dark:text-red-300 px-2 py-0.5 text-[11px] font-bold">Ditolak — Perlu Perbaikan</span>
                        @endif
                    </h3>
                    @if($identityStatus === 'not_submitted')
                        <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">Booking telah dikonfirmasi. Verifikasi data diri untuk mengajukan check-in.</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Langkah ini memverifikasi data Anda sebelum tiba di kos, bukan proses check-in fisik.</p>
                        <a href="{{ route('tenant.checkin.identity', $booking) }}" class="mt-4 inline-flex items-center gap-2 rounded-xl bg-primary-700 px-5 py-2.5 text-sm font-bold text-white shadow-soft hover:bg-primary-700 transition">
                            <i class="ri-send-plane-line"></i> Verifikasi Data Diri — Ajukan Check-In
                        </a>
                    @elseif($identityStatus === 'pending')
                        <p class="mt-2 text-sm text-amber-800 dark:text-amber-200">Pengajuan telah dikirim pada {{ $booking->identity_data_submitted_at?->translatedFormat('d F Y, H:i') }}. Menunggu konfirmasi owner — tidak perlu kirim ulang.</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Jika ada kesalahan data, Anda dapat memperbaikinya di halaman pengajuan.</p>
                        <a href="{{ route('tenant.checkin.identity', $booking) }}" class="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold text-amber-700 dark:text-amber-300 hover:text-amber-800">
                            <i class="ri-eye-line"></i> Lihat Status Pengajuan <i class="ri-arrow-right-s-line"></i>
                        </a>
                    @elseif($identityStatus === 'rejected')
                        <p class="mt-2 text-sm text-red-700 dark:text-red-300">Pengajuan ditolak owner.</p>
                        @if($booking->identity_rejection_reason)
                            <p class="mt-2 rounded-lg border border-red-200 dark:border-red-500/20 bg-red-50 dark:bg-red-500/[0.06] px-3 py-2 text-sm text-slate-700 dark:text-slate-200">Alasan: {{ $booking->identity_rejection_reason }}</p>
                        @endif
                        <a href="{{ route('tenant.checkin.identity', $booking) }}" class="mt-4 inline-flex items-center gap-2 rounded-xl bg-red-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-red-700 transition">
                            <i class="ri-edit-line"></i> Perbaiki &amp; Ajukan Ulang
                        </a>
                    @elseif($identityStatus === 'confirmed')
                        <p class="mt-2 text-sm text-green-800 dark:text-green-300">Identitas dikonfirmasi owner pada {{ $booking->identity_confirmed_at?->translatedFormat('d F Y, H:i') }}. Silakan datang sesuai periode sewa — owner akan memproses check-in final.</p>
                        <a href="{{ route('tenant.checkin.identity', $booking) }}" class="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold text-green-700 dark:text-green-300 hover:text-green-800">
                            <i class="ri-shield-check-line"></i> Lihat Detail <i class="ri-arrow-right-s-line"></i>
                        </a>
                    @endif
                </div>
            @endif

            {{-- Jembatan Kontrak & Tagihan untuk booking selesai (G3) --}}
            @if($booking->status === 'completed' && ($kontrak || $tagihan))
                <div class="bg-white dark:bg-surface-elevated rounded-2xl shadow-sm border border-blue-100 dark:border-blue-500/20 p-6 sm:p-8">
                    <h3 class="flex items-center gap-2 text-sm font-bold text-slate-900 dark:text-slate-50 pb-4 mb-4 border-b border-slate-100 dark:border-white/[0.08]">
                        <i class="ri-file-list-3-line text-primary-500"></i> Kontrak &amp; Tagihan
                    </h3>
                    <p class="text-sm text-slate-500 dark:text-slate-400 mb-4">Booking Anda telah menjadi kontrak aktif. Kelola tagihan sewa Anda di bawah ini.</p>
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-5 text-sm">
                        @if($kontrak)
                            <div class="rounded-xl border border-slate-100 dark:border-white/[0.08] p-3">
                                <dt class="text-label">Nomor Kontrak</dt>
                                <dd class="mt-0.5 font-mono font-bold text-slate-900 dark:text-slate-50">{{ $kontrak->contract_number }}</dd>
                            </div>
                        @endif
                        @if($kontrak)
                            <div class="rounded-xl border border-slate-100 dark:border-white/[0.08] p-3">
                                <dt class="text-label">Status Kontrak</dt>
                                <dd class="mt-0.5 font-semibold text-slate-700 dark:text-slate-200">{{ \StatusLabels::kontrakLabel($kontrak->status) }}</dd>
                            </div>
                        @endif
                    </dl>
                    @if($tagihan)
                        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-5 text-sm">
                            <div class="rounded-xl border border-slate-100 dark:border-white/[0.08] p-3">
                                <dt class="text-label">Periode Tagihan</dt>
                                <dd class="mt-0.5 font-semibold text-slate-900 dark:text-slate-50">{{ $tagihan->period_start->format('d M Y') }} ? {{ $tagihan->period_end->format('d M Y') }}</dd>
                            </div>
                            <div class="rounded-xl border border-slate-100 dark:border-white/[0.08] p-3">
                                <dt class="text-label">Jatuh Tempo</dt>
                                <dd class="mt-0.5 font-semibold text-slate-900 dark:text-slate-50">{{ $tagihan->due_date->format('d M Y') }}</dd>
                            </div>
                            <div class="rounded-xl border border-slate-100 dark:border-white/[0.08] p-3">
                                <dt class="text-label">Subtotal</dt>
                                <dd class="mt-0.5 font-semibold text-slate-900 dark:text-slate-50">Rp {{ number_format((float) $tagihan->subtotal, 0, ',', '.') }}</dd>
                            </div>
                            <div class="rounded-xl border border-slate-100 dark:border-white/[0.08] p-3">
                                <dt class="text-label">Potongan DP</dt>
                                <dd class="mt-0.5 font-semibold text-slate-900 dark:text-slate-50">Rp {{ number_format((float) $tagihan->down_payment_discount, 0, ',', '.') }}</dd>
                            </div>
                            <div class="rounded-xl border border-slate-100 dark:border-white/[0.08] p-3">
                                <dt class="text-label">Total Tagihan</dt>
                                <dd class="mt-0.5 text-base font-bold text-slate-900 dark:text-slate-50">Rp {{ number_format((float) $tagihan->total, 0, ',', '.') }}</dd>
                            </div>
                            <div class="rounded-xl border border-slate-100 dark:border-white/[0.08] p-3">
                                <dt class="text-label">Status Tagihan</dt>
                                <dd class="mt-0.5"><x-status-badge :status="$tagihan->status" context="tagihan" /></dd>
                            </div>
                        </dl>
                        <a href="{{ route('tenant.tagihan.show', $tagihan) }}"
                           class="btn-primary">
                            <i class="ri-wallet-3-line"></i> Lihat Tagihan Terbaru
                        </a>
                    @else
                        <div class="rounded-xl border border-amber-100 dark:border-amber-500/20 bg-amber-50/70 dark:bg-amber-500/[0.06] p-4">
                            <p class="text-sm font-semibold text-amber-800 dark:text-amber-300">Tagihan pertama belum tersedia</p>
                            <p class="mt-1 text-xs text-amber-700/80 dark:text-amber-300/80">
                                Tagihan akan muncul setelah proses check-in selesai atau sesuai tanggal mulai kontrak.
                            </p>
                        </div>
                    @endif
                </div>
            @endif

            {{-- Detail Penyewa --}}
            <div class="card-surface overflow-hidden">
                <h3 class="flex items-center gap-2 text-sm font-bold text-slate-900 dark:text-slate-50 px-6 py-4 border-b border-slate-100 dark:border-white/[0.08]">
                    <i class="ri-user-heart-line text-primary-500"></i> Informasi Penyewa
                </h3>
                <dl class="px-6 py-5 grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-4 text-sm">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="w-9 h-9 rounded-full bg-primary-100 dark:bg-primary-500/15 text-primary-700 dark:text-primary-300 flex items-center justify-center text-sm font-bold shrink-0">{{ strtoupper(substr($booking->user->name, 0, 1)) }}</span>
                        <div class="min-w-0">
                            <dt class="sr-only">Nama penyewa</dt>
                            <dd class="font-semibold text-slate-900 dark:text-slate-50 truncate">{{ $booking->user->name }}</dd>
                            <dd class="text-xs text-slate-500 dark:text-slate-500 truncate">{{ $booking->user->email }}</dd>
                        </div>
                    </div>
                    <div class="flex items-start gap-2.5">
                        <i class="ri-calendar-close-line text-slate-500 dark:text-slate-500 mt-0.5"></i>
                        <div>
                            <dt class="text-label">Tanggal Booking</dt>
                            <dd class="mt-0.5 font-medium text-slate-700 dark:text-slate-200">{{ $booking->booking_date->translatedFormat('d F Y') }}</dd>
                        </div>
                    </div>
                </dl>
            </div>

            {{-- Kamar & Periode --}}
            <div class="card-surface overflow-hidden">
                <h3 class="flex items-center gap-2 text-sm font-bold text-slate-900 dark:text-slate-50 px-6 py-4 border-b border-slate-100 dark:border-white/[0.08]">
                    <i class="ri-door-open-line text-primary-500"></i> Kamar &amp; Periode Sewa
                </h3>
                <dl class="px-6 py-5 grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-4 text-sm">
                    <div class="flex items-start gap-2.5">
                        <i class="ri-building-2-line text-slate-500 dark:text-slate-500 mt-0.5"></i>
                        <div>
                            <dt class="text-label">Kos</dt>
                            <dd class="mt-0.5 font-medium text-slate-700 dark:text-slate-200">{{ $booking->kos->name }}</dd>
                        </div>
                    </div>
                    <div class="flex items-start gap-2.5">
                        <i class="ri-price-tag-3-line text-slate-500 dark:text-slate-500 mt-0.5"></i>
                        <div>
                            <dt class="text-label">Kamar</dt>
                            <dd class="mt-0.5 font-medium text-slate-700 dark:text-slate-200">{{ $booking->kamar->room_number }} · {{ $booking->kamar->room_type }}</dd>
                        </div>
                    </div>
                    <div class="flex items-start gap-2.5">
                        <i class="ri-play-circle-line text-slate-500 dark:text-slate-500 mt-0.5"></i>
                        <div>
                            <dt class="text-label">Mulai</dt>
                            <dd class="mt-0.5 font-medium text-slate-700 dark:text-slate-200">{{ $booking->start_date->translatedFormat('d F Y') }}</dd>
                        </div>
                    </div>
                    <div class="flex items-start gap-2.5">
                        <i class="ri-flag-line text-slate-500 dark:text-slate-500 mt-0.5"></i>
                        <div>
                            <dt class="text-label">Selesai</dt>
                            <dd class="mt-0.5 font-medium text-slate-700 dark:text-slate-200">{{ $booking->end_date->translatedFormat('d F Y') }}</dd>
                        </div>
                    </div>
                    <div class="flex items-start gap-2.5">
                        <i class="ri-repeat-line text-slate-500 dark:text-slate-500 mt-0.5"></i>
                        <div>
                            <dt class="text-label">Tipe Sewa</dt>
                            <dd class="mt-0.5 font-medium text-slate-700 dark:text-slate-200">{{ \StatusLabels::rentalTypeLabel($booking->rental_type) }}</dd>
                        </div>
                    </div>
                    <div class="flex items-start gap-2.5">
                        <i class="ri-user-line text-slate-500 dark:text-slate-500 mt-0.5"></i>
                        <div>
                            <dt class="text-label">Penghuni</dt>
                            <dd class="mt-0.5 font-medium text-slate-700 dark:text-slate-200">1 orang (satu kamar untuk satu penghuni)</dd>
                        </div>
                    </div>
                    <div class="flex items-start gap-2.5">
                        <i class="ri-wallet-3-line text-slate-500 dark:text-slate-500 mt-0.5"></i>
                        <div>
                            <dt class="text-label">Pembayaran</dt>
                            <dd class="mt-0.5 font-medium text-slate-700 dark:text-slate-200">Tagihan pribadi</dd>
                            <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">Seluruh biaya kamar menjadi tanggunganmu.</p>
                        </div>
                    </div>
                </dl>
            </div>

            {{-- Rincian Biaya --}}
            <div class="card-surface p-6 sm:p-8">
                <h3 class="flex items-center gap-2 text-sm font-bold text-slate-900 dark:text-slate-50 pb-4 mb-4 border-b border-slate-100 dark:border-white/[0.08]">
                    <i class="ri-money-dollar-circle-line text-primary-500"></i> Rincian Biaya
                </h3>
                <div class="flex items-center justify-between">
                    <div class="text-sm text-slate-500 dark:text-slate-400">
                        <p>Harga sewa ({{ \StatusLabels::rentalTypeLabel($booking->rental_type) }})</p>
                        <p class="text-xs text-slate-500 dark:text-slate-500 mt-0.5">Tarif {{ $booking->priceUnitLabel() }} untuk periode yang dipilih.</p>
                    </div>
                    <span class="text-lg font-bold text-primary-600 dark:text-primary-400">Rp {{ number_format($booking->price, 0, ',', '.') }}</span>
                </div>
            </div>

            {{-- Foto Kos & Kamar --}}
            <div class="card-surface overflow-hidden">
                <h3 class="flex items-center gap-2 text-sm font-bold text-slate-900 dark:text-slate-50 px-6 py-4 border-b border-slate-100 dark:border-white/[0.08]">
                    <i class="ri-image-line text-primary-500"></i> Foto Kos &amp; Kamar
                </h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 p-5">
                    <div>
                        <p class="text-label mb-2">Kos</p>
                        <div class="relative rounded-xl overflow-hidden bg-gradient-to-br from-slate-100 via-primary-50 to-blue-100 dark:from-surface-elevated dark:via-surface-elevated dark:to-surface-elevated aspect-[16/9]">
                            @if($booking->kos->photo)
                                <img src="{{ asset('storage/' . $booking->kos->photo) }}" alt="Foto {{ $booking->kos->name }}"
                                     class="absolute inset-0 w-full h-full object-cover"
                                     loading="lazy" onerror="this.style.display='none'">
                            @endif
                            <span class="absolute inset-0 flex items-center justify-center text-[4rem] leading-none font-bold uppercase text-primary-900/[0.08] dark:text-slate-50/5 select-none pointer-events-none" aria-hidden="true">{{ mb_substr($booking->kos->name, 0, 1) }}</span>
                        </div>
                        <p class="mt-2 text-xs font-medium text-slate-600 dark:text-slate-300">{{ $booking->kos->name }}</p>
                    </div>
                    <div>
                        <p class="text-label mb-2">Kamar</p>
                        <div class="relative rounded-xl overflow-hidden bg-gradient-to-br from-slate-100 via-primary-50 to-blue-100 dark:from-surface-elevated dark:via-surface-elevated dark:to-surface-elevated aspect-[16/9]">
                            @if($booking->kamar->photo)
                                <img src="{{ asset('storage/' . $booking->kamar->photo) }}" alt="Foto Kamar {{ $booking->kamar->room_number }}"
                                     class="absolute inset-0 w-full h-full object-cover"
                                     loading="lazy" onerror="this.style.display='none'">
                            @endif
                            <span class="absolute inset-0 flex items-center justify-center text-[4rem] leading-none font-bold uppercase text-primary-900/[0.08] dark:text-slate-50/5 select-none pointer-events-none" aria-hidden="true">{{ mb_substr($booking->kamar->room_number, 0, 2) }}</span>
                        </div>
                        <p class="mt-2 text-xs font-medium text-slate-600 dark:text-slate-300">Kamar {{ $booking->kamar->room_number }} · {{ $booking->kamar->room_type }}</p>
                    </div>
                </div>
            </div>

            @if($booking->notes)
                <div class="rounded-2xl border border-blue-100 dark:border-blue-500/20 p-6 bg-blue-50/50 dark:bg-blue-500/[0.06]">
                    <h3 class="flex items-center gap-2 text-sm font-bold text-blue-900 dark:text-blue-200">
                        <i class="ri-chat-quote-line"></i> Catatan
                    </h3>
                    <p class="mt-2.5 text-sm text-blue-800/90 dark:text-blue-300/90 leading-relaxed whitespace-pre-line">{{ $booking->notes }}</p>
                </div>
            @endif

            {{-- Pembayaran booking (prerequisite konfirmasi) --}}
            @if($booking->status === 'pending')
                @php
                    $paymentStatus = isset($bookingPayment) ? ($bookingPayment->verification_status ?? 'none') : 'none';
                    $paymentAmount = $booking->expectedBookingPaymentAmount();
                    $usesDp = $booking->usesDownPayment();
                    $paymentInitialStep = ($errors->has('proof_file') || $errors->has('notes')) ? 3 : 1;
                    $paymentMethodDefault = in_array(old('payment_method'), ['qris', 'transfer_bank'], true) ? old('payment_method') : 'qris';
                    $paymentMethodLabel = $bookingPayment ? \PaymentLabels::paymentMethod($bookingPayment->payment_method) : null;
                @endphp
                <div id="pembayaran" class="card-surface p-6 sm:p-8 scroll-mt-24"
                     x-data="{
                         step: {{ $paymentInitialStep }},
                         method: @js($paymentMethodDefault),
                         submitting: false,
                         proof: { name: '', oversize: false, preview: null },
                         handleProofChange(event) {
                             const file = event.target.files && event.target.files[0];
                             if (!file) { this.proof = { name: '', oversize: false, preview: null }; return; }
                             const sizeMb = file.size / (1024 * 1024);
                             const preview = file.type.startsWith('image/') ? URL.createObjectURL(file) : null;
                             this.proof = { name: file.name, oversize: sizeMb > 5, preview: preview };
                         },
                         clearProof() {
                             if (this.proof.preview) URL.revokeObjectURL(this.proof.preview);
                             this.proof = { name: '', oversize: false, preview: null };
                             this.$refs.proofInput.value = '';
                         },
                         goStep(target) {
                             this.step = target;
                             this.$nextTick(() => {
                                 const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                                 this.$refs.paymentForm?.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'start' });
                             });
                         }
                     }">
                    <h3 class="flex items-center gap-2 text-sm font-bold text-slate-900 dark:text-slate-50 pb-4 mb-4 border-b border-slate-100 dark:border-white/[0.08]">
                        <i class="ri-wallet-3-line text-primary-500"></i> {{ $usesDp ? 'Pembayaran DP Booking' : 'Pembayaran Booking' }}
                    </h3>

                    {{-- Ringkasan nominal --}}
                    <div class="rounded-2xl border border-primary-100 dark:border-primary-500/20 bg-gradient-to-br from-primary-50/90 to-white dark:from-primary-500/[0.08] dark:to-transparent p-4 sm:p-5">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-label">{{ $usesDp ? 'Nominal DP' : 'Total Pembayaran' }}</p>
                                <p class="mt-1 text-2xl font-extrabold tracking-tight text-primary-700 dark:text-primary-300 sm:text-3xl">Rp {{ number_format($paymentAmount, 0, ',', '.') }}</p>
                                <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">Booking <span class="font-mono font-semibold">{{ $booking->booking_code }}</span> &middot; nominal dihitung otomatis oleh server</p>
                            </div>
                            @if($usesDp)
                                <span class="inline-flex shrink-0 items-center gap-1 rounded-full bg-primary-600 px-2.5 py-1 text-[10px] font-bold text-white shadow-sm">
                                    <i class="ri-secure-payment-line"></i> DP
                                </span>
                            @endif
                        </div>
                        @if($usesDp)
                            <div class="mt-4 flex items-start gap-2.5 rounded-xl border border-red-200 bg-red-50/80 px-3.5 py-3 dark:border-red-500/25 dark:bg-red-500/[0.08]">
                                <i class="ri-error-warning-line mt-0.5 shrink-0 text-red-500 dark:text-red-400"></i>
                                <p class="text-[11px] leading-relaxed text-red-700 dark:text-red-300">
                                    <strong class="font-bold">DP tidak dapat dikembalikan.</strong>
                                    Nominal ini dipotongkan dari tagihan sewa pertama dan hangus jika booking ditolak atau dibatalkan.
                                </p>
                            </div>
                        @endif
                    </div>

                    {{-- Status pembayaran sebelumnya --}}
                    @if($bookingPayment)
                        @if($paymentStatus === 'rejected')
                            <div class="mt-4 rounded-xl border border-red-200 bg-red-50/70 p-4 dark:border-red-500/25 dark:bg-red-500/[0.06]">
                                <div class="flex items-start gap-3">
                                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-red-100 text-red-600 dark:bg-red-500/15 dark:text-red-400">
                                        <i class="ri-close-circle-line text-lg"></i>
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm font-bold text-red-800 dark:text-red-300">Pembayaran sebelumnya ditolak</p>
                                        <p class="mt-0.5 text-xs text-red-700/90 dark:text-red-300/80">Metode: {{ $paymentMethodLabel }}. Kirim ulang pembayaran dengan bukti yang benar.</p>
                                        @if(filled($bookingPayment->admin_notes))
                                            <div class="mt-3 rounded-lg border border-red-200/80 bg-white/70 px-3 py-2 dark:border-red-500/20 dark:bg-white/[0.04]">
                                                <p class="text-[11px] font-bold text-red-800 dark:text-red-300">Alasan penolakan</p>
                                                <p class="mt-0.5 text-xs leading-relaxed text-red-700/90 dark:text-red-300/90">{{ $bookingPayment->admin_notes }}</p>
                                            </div>
                                        @endif
                                        @if($bookingPayment->proof_file && \Storage::disk('private')->exists($bookingPayment->proof_file))
                                            <a href="{{ route('pembayaran.proof', $bookingPayment) }}" target="_blank" rel="noopener" class="mt-2 inline-flex items-center gap-1 text-xs font-semibold text-red-700 hover:underline dark:text-red-300">
                                                <i class="ri-file-line"></i> Lihat bukti sebelumnya
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @elseif($paymentStatus === 'pending')
                            <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50/70 p-4 dark:border-amber-500/25 dark:bg-amber-500/[0.06]">
                                <div class="flex items-start gap-3">
                                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-amber-100 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400">
                                        <i class="ri-time-line text-lg"></i>
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <p class="text-sm font-bold text-amber-800 dark:text-amber-300">Menunggu Verifikasi</p>
                                            <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-700 dark:bg-amber-500/15 dark:text-amber-300">PENDING</span>
                                        </div>
                                        <p class="mt-0.5 text-xs text-amber-800/90 dark:text-amber-300/80">Pembayaran via {{ $paymentMethodLabel }} sudah dikirim {{ $bookingPayment->created_at?->diffForHumans() }}. Pemilik kos akan memverifikasi.</p>
                                        @if($bookingPayment->proof_file && \Storage::disk('private')->exists($bookingPayment->proof_file))
                                            <a href="{{ route('pembayaran.proof', $bookingPayment) }}" target="_blank" rel="noopener" class="mt-2 inline-flex items-center gap-1 text-xs font-semibold text-amber-700 hover:underline dark:text-amber-300">
                                                <i class="ri-file-line"></i> Lihat bukti pembayaran
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @elseif($paymentStatus === 'approved')
                            <div class="mt-4 rounded-xl border border-green-200 bg-green-50/70 p-4 dark:border-green-500/25 dark:bg-green-500/[0.06]">
                                <div class="flex items-start gap-3">
                                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-green-100 text-green-600 dark:bg-green-500/15 dark:text-green-400">
                                        <i class="ri-shield-check-line text-lg"></i>
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <p class="text-sm font-bold text-green-800 dark:text-green-300">Pembayaran Terverifikasi</p>
                                            <span class="rounded-full bg-green-100 px-2 py-0.5 text-[10px] font-bold text-green-700 dark:bg-green-500/15 dark:text-green-300">DISETUJUI</span>
                                        </div>
                                        <p class="mt-0.5 text-xs text-green-800/90 dark:text-green-300/80">Pembayaran via {{ $paymentMethodLabel }} sudah dicek pemilik kos. Booking menunggu konfirmasi owner.</p>
                                        @if($bookingPayment->proof_file && \Storage::disk('private')->exists($bookingPayment->proof_file))
                                            <a href="{{ route('pembayaran.proof', $bookingPayment) }}" target="_blank" rel="noopener" class="mt-2 inline-flex items-center gap-1 text-xs font-semibold text-green-700 hover:underline dark:text-green-300">
                                                <i class="ri-file-line"></i> Lihat bukti pembayaran
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endif
                    @endif

                    @if($paymentStatus === 'none' || $paymentStatus === 'rejected')
                        {{-- Stepper ringkas --}}
                        <div class="mt-5">
                            <ol class="flex items-start" aria-label="Langkah pembayaran">
                                @foreach(['Pilih Metode', 'Instruksi', 'Unggah Bukti'] as $i => $label)
                                    @php $stepNum = $i + 1; @endphp
                                    <li class="flex min-w-0 items-center {{ $stepNum < 3 ? 'flex-1' : '' }}">
                                        <button type="button"
                                                @click="if ({{ $stepNum }} < step) goStep({{ $stepNum }})"
                                                :disabled="{{ $stepNum }} > step"
                                                :aria-current="step === {{ $stepNum }} ? 'step' : null"
                                                class="flex w-16 shrink-0 flex-col items-center rounded-xl py-1 text-center focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500/40 disabled:cursor-default sm:w-20">
                                            <span class="grid h-8 w-8 place-items-center rounded-full text-xs font-bold transition-colors"
                                                  :class="step > {{ $stepNum }}
                                                      ? 'bg-green-500 text-white'
                                                      : (step === {{ $stepNum }}
                                                          ? 'bg-primary-600 text-white ring-4 ring-primary-100 dark:ring-primary-500/20'
                                                          : 'bg-slate-200 text-slate-500 dark:bg-slate-700 dark:text-slate-400')">
                                                <template x-if="step > {{ $stepNum }}"><i class="ri-check-line text-sm"></i></template>
                                                <template x-if="step <= {{ $stepNum }}"><span>{{ $stepNum }}</span></template>
                                            </span>
                                            <span class="mt-1.5 block text-[10px] font-semibold leading-tight sm:text-xs"
                                                  :class="step >= {{ $stepNum }} ? 'text-primary-700 dark:text-primary-300' : 'text-slate-400 dark:text-slate-500'">{{ $label }}</span>
                                        </button>
                                        @if($stepNum < 3)
                                            <span class="mx-1 mt-4 h-0.5 flex-1 rounded-full sm:mx-2"
                                                  :class="step > {{ $stepNum }} ? 'bg-green-500' : 'bg-slate-200 dark:bg-slate-700'"></span>
                                        @endif
                                    </li>
                                @endforeach
                            </ol>
                        </div>

                        <form method="POST" action="{{ route('tenant.booking.payment.store', $booking) }}" enctype="multipart/form-data"
                              x-ref="paymentForm"
                              x-on:submit="submitting = true"
                              class="mt-5 scroll-mt-24">
                            @csrf

                            {{-- Langkah 1: pilih metode --}}
                            <div x-show="step === 1" x-cloak>
                                <div class="rounded-2xl border border-slate-200 p-4 dark:border-white/[0.08] sm:p-5">
                                    <p class="text-sm font-bold text-slate-900 dark:text-slate-50">Pilih Metode Pembayaran</p>
                                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Pilih cara bayar. Instruksi pembayaran muncul di langkah berikutnya.</p>
                                    <div class="mt-4 grid grid-cols-1 gap-2.5 sm:grid-cols-2" role="radiogroup" aria-label="Metode pembayaran">
                                        <label for="method-transfer_bank" class="relative flex min-h-[68px] cursor-pointer items-center gap-3 rounded-xl border-[1.5px] p-3.5 transition select-none"
                                               :class="method === 'transfer_bank'
                                                   ? 'border-primary-500 bg-primary-50 text-primary-700 ring-2 ring-primary-500/15 dark:bg-primary-500/10 dark:text-primary-200'
                                                   : 'border-slate-200 text-slate-600 hover:border-slate-300 hover:bg-slate-50/60 dark:border-white/[0.08] dark:text-slate-300 dark:hover:bg-white/[0.03]'">
                                            <input type="radio" id="method-transfer_bank" name="payment_method" value="transfer_bank" x-model="method" class="sr-only">
                                            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-blue-100 text-blue-600 dark:bg-blue-500/15 dark:text-blue-400">
                                                <i class="ri-bank-line text-lg"></i>
                                            </span>
                                            <span class="min-w-0 flex-1">
                                                <span class="block text-sm font-bold">Transfer Bank</span>
                                                <span class="block text-[11px] font-normal text-slate-500 dark:text-slate-400">Transfer ke rekening pemilik kos</span>
                                            </span>
                                            <i class="ri-checkbox-circle-fill text-lg text-primary-600 dark:text-primary-400" x-show="method === 'transfer_bank'" x-cloak></i>
                                        </label>
                                        <label for="method-qris" class="relative flex min-h-[68px] cursor-pointer items-center gap-3 rounded-xl border-[1.5px] p-3.5 transition select-none"
                                               :class="method === 'qris'
                                                   ? 'border-primary-500 bg-primary-50 text-primary-700 ring-2 ring-primary-500/15 dark:bg-primary-500/10 dark:text-primary-200'
                                                   : 'border-slate-200 text-slate-600 hover:border-slate-300 hover:bg-slate-50/60 dark:border-white/[0.08] dark:text-slate-300 dark:hover:bg-white/[0.03]'">
                                            <input type="radio" id="method-qris" name="payment_method" value="qris" x-model="method" class="sr-only">
                                            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-100 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400">
                                                <i class="ri-qr-code-2-line text-lg"></i>
                                            </span>
                                            <span class="min-w-0 flex-1">
                                                <span class="flex items-center gap-1.5 text-sm font-bold">QRIS <span class="rounded bg-slate-500 px-1.5 py-0.5 text-[9px] font-bold text-white">MANUAL</span></span>
                                                <span class="block text-[11px] font-normal text-slate-500 dark:text-slate-400">Scan QRIS, lalu unggah bukti</span>
                                            </span>
                                            <i class="ri-checkbox-circle-fill text-lg text-primary-600 dark:text-primary-400" x-show="method === 'qris'" x-cloak></i>
                                        </label>
                                    </div>
                                    @error('payment_method') <p class="mt-2 text-xs text-red-500" aria-live="polite">{{ $message }}</p> @enderror
                                </div>
                                <div class="mt-4 flex justify-end">
                                    <button type="button" @click="goStep(2)" :disabled="!method" class="btn-primary w-full sm:w-auto">
                                        Lanjut ke Instruksi <i class="ri-arrow-right-line"></i>
                                    </button>
                                </div>
                            </div>

                            {{-- Langkah 2: instruksi pembayaran --}}
                            <div x-show="step === 2" x-cloak>
                                <div x-show="method === 'transfer_bank'" x-cloak>
                                    @include('tenant.partials.owner-bank-account', [
                                        'bankAccount' => $booking->kos->owner?->bankAccount,
                                        'paymentInfo' => $booking->kos->payment_info,
                                        'title' => 'Bayar ke Pemilik Kos',
                                    ])
                                    <div class="rounded-2xl border border-blue-200 bg-blue-50/70 p-4 dark:border-blue-500/30 dark:bg-blue-500/[0.06]">
                                        <div class="flex items-start gap-3">
                                            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-blue-100 text-blue-600 dark:bg-blue-500/15 dark:text-blue-400">
                                                <i class="ri-bank-line text-lg"></i>
                                            </span>
                                            <div>
                                                <p class="text-sm font-bold text-blue-800 dark:text-blue-200">Transfer sesuai nominal</p>
                                                <p class="mt-0.5 text-xs leading-relaxed text-blue-800/90 dark:text-blue-200/80">Transfer <strong>Rp {{ number_format($paymentAmount, 0, ',', '.') }}</strong> ke rekening di atas. Simpan bukti transfer untuk diunggah.</p>
                                                <p class="mt-2 text-[11px] font-medium text-blue-700 dark:text-blue-300">Wajib unggah bukti transfer (JPG/PNG/PDF, maks 5MB).</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div x-show="method === 'qris'" x-cloak>
                                    <div class="rounded-2xl border border-emerald-200 bg-gradient-to-br from-emerald-50 to-white p-4 dark:border-emerald-500/30 dark:from-emerald-500/[0.08] dark:to-transparent sm:p-5">
                                        <div class="flex items-center gap-2.5">
                                            <span class="grid h-10 w-10 place-items-center rounded-xl bg-emerald-500 text-white">
                                                <i class="ri-qr-code-2-line text-lg"></i>
                                            </span>
                                            <div>
                                                <p class="text-sm font-bold text-emerald-800 dark:text-emerald-200">QRIS (Verifikasi Manual)</p>
                                                <p class="text-[11px] text-emerald-600 dark:text-emerald-400">Bayar, lalu unggah bukti</p>
                                            </div>
                                        </div>
                                        <div class="mt-4 rounded-xl border border-emerald-100 bg-white/80 p-4 text-center dark:border-emerald-500/20 dark:bg-white/[0.04]">
                                            <p class="text-[11px] text-slate-500 dark:text-slate-400">Total Pembayaran</p>
                                            <p class="mt-0.5 text-2xl font-extrabold text-emerald-700 dark:text-emerald-300">Rp {{ number_format($paymentAmount, 0, ',', '.') }}</p>
                                            <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">Booking {{ $booking->booking_code }}</p>
                                        </div>
                                        @if(filled($booking->kos->payment_info))
                                            <div class="mt-3 rounded-xl border border-emerald-100 bg-white/60 p-3 dark:border-emerald-500/20 dark:bg-white/[0.03]">
                                                <p class="text-[11px] font-bold text-emerald-800 dark:text-emerald-300">Instruksi dari pemilik kos</p>
                                                <p class="mt-1 whitespace-pre-line text-xs leading-relaxed text-slate-700 dark:text-slate-300">{{ $booking->kos->payment_info }}</p>
                                            </div>
                                        @endif
                                        <p class="mt-3 text-xs leading-relaxed text-slate-600 dark:text-slate-300">
                                            Scan QRIS milik pemilik kos, bayar sesuai nominal, lalu unggah bukti pembayaran. Pemilik kos memverifikasi bukti secara manual.
                                        </p>
                                        <button type="button" @click="method = 'transfer_bank'" class="mt-3 inline-flex items-center gap-1 text-xs font-semibold text-emerald-700 hover:underline dark:text-emerald-300">
                                            <i class="ri-exchange-line"></i> Belum ada QRIS? Gunakan transfer bank
                                        </button>
                                    </div>
                                </div>

                                <div class="mt-4 flex flex-col-reverse gap-2 sm:flex-row sm:items-center sm:justify-between">
                                    <button type="button" @click="goStep(1)" class="btn-secondary w-full sm:w-auto">
                                        <i class="ri-arrow-left-line"></i> Ganti Metode
                                    </button>
                                    <button type="button" @click="goStep(3)" class="btn-primary w-full sm:w-auto">
                                        Saya Sudah Bayar <i class="ri-arrow-right-line"></i>
                                    </button>
                                </div>
                            </div>

                            {{-- Langkah 3: unggah bukti & kirim --}}
                            <div x-show="step === 3" x-cloak>
                                @if($paymentStatus === 'rejected')
                                    <div class="mb-4 flex items-start gap-2 rounded-xl border border-amber-200 bg-amber-50/70 px-3.5 py-2.5 dark:border-amber-500/25 dark:bg-amber-500/[0.06]">
                                        <i class="ri-information-line mt-0.5 text-amber-600 dark:text-amber-400"></i>
                                        <p class="text-[11px] leading-relaxed text-amber-800 dark:text-amber-300/90">Pembayaran baru akan diverifikasi ulang. Pembayaran lama tetap tercatat sebagai ditolak.</p>
                                    </div>
                                @endif
                                <div class="rounded-2xl border border-slate-200 p-4 dark:border-white/[0.08] sm:p-5">
                                    <p class="text-sm font-bold text-slate-900 dark:text-slate-50">Unggah bukti pembayaran</p>
                                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Pastikan nominal, tujuan, dan tanggal transfer terlihat jelas.</p>

                                    <div class="mt-4">
                                        <label for="proof_file" class="field-label">
                                            Bukti Pembayaran
                                            <span class="font-normal">(wajib &mdash; JPG/PNG/PDF, maks 5MB)</span>
                                        </label>
                                        <input type="file" id="proof_file" name="proof_file" x-ref="proofInput" accept=".jpg,.jpeg,.png,.pdf"
                                               x-bind:required="step === 3"
                                               @change="handleProofChange($event)"
                                               class="field-input cursor-pointer file:mr-4 file:rounded-xl file:border-0 file:bg-primary-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-primary-700 hover:file:bg-primary-100">
                                        <div x-show="proof.name" x-cloak class="mt-2">
                                            <div class="flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50/70 p-3 dark:border-white/[0.08] dark:bg-surface-elevated/50">
                                                <template x-if="proof.preview">
                                                    <img :src="proof.preview" alt="Preview bukti" class="h-11 w-11 shrink-0 rounded-lg object-cover">
                                                </template>
                                                <template x-if="!proof.preview">
                                                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-lg bg-red-50 dark:bg-red-500/10"><i class="ri-file-line text-lg text-red-500"></i></span>
                                                </template>
                                                <div class="min-w-0 flex-1">
                                                    <p class="truncate text-sm font-semibold text-slate-800 dark:text-slate-200" x-text="proof.name"></p>
                                                    <p x-show="proof.oversize" class="text-xs font-semibold text-red-600 dark:text-red-400">Melebihi 5MB &mdash; pilih file lain.</p>
                                                    <p x-show="!proof.oversize" class="text-[11px] text-green-600 dark:text-green-400"><i class="ri-check-line"></i> Siap diunggah</p>
                                                </div>
                                                <button type="button" @click="clearProof()" class="shrink-0 text-slate-500 transition hover:text-red-500" aria-label="Hapus bukti terpilih">
                                                    <i class="ri-close-circle-line text-lg"></i>
                                                </button>
                                            </div>
                                        </div>
                                        @error('proof_file') <p class="mt-1.5 text-xs text-red-500" aria-live="polite">{{ $message }}</p> @enderror
                                    </div>

                                    <div class="mt-4">
                                        <label for="notes" class="field-label">Catatan <span class="font-normal">(opsional)</span></label>
                                        <textarea id="notes" name="notes" rows="2" maxlength="2000"
                                                  class="field-input resize-none" placeholder="Contoh: Saya sudah transfer, mohon dicek...">{{ old('notes') }}</textarea>
                                        @error('notes') <p class="mt-1 text-xs text-red-500" aria-live="polite">{{ $message }}</p> @enderror
                                    </div>
                                </div>

                                <div class="mt-4 rounded-xl bg-slate-50 px-4 py-3 dark:bg-white/[0.03]">
                                    <div class="flex items-center justify-between gap-3 text-xs">
                                        <span class="text-slate-500 dark:text-slate-400">Metode</span>
                                        <span class="font-semibold text-slate-800 dark:text-slate-200" x-text="method === 'transfer_bank' ? 'Transfer Bank' : 'QRIS'"></span>
                                    </div>
                                    <div class="mt-1.5 flex items-center justify-between gap-3 text-xs">
                                        <span class="text-slate-500 dark:text-slate-400">Nominal</span>
                                        <span class="font-semibold text-slate-800 dark:text-slate-200">Rp {{ number_format($paymentAmount, 0, ',', '.') }}</span>
                                    </div>
                                </div>

                                <div class="mt-4 flex flex-col-reverse gap-2 sm:flex-row sm:items-center sm:justify-between">
                                    <button type="button" @click="goStep(2)" class="btn-secondary w-full sm:w-auto">
                                        <i class="ri-arrow-left-line"></i> Kembali
                                    </button>
                                    <button type="submit" x-bind:disabled="step !== 3 || submitting || proof.oversize" class="btn-primary w-full sm:w-auto">
                                        <i class="ri-upload-2-line" x-show="!submitting"></i>
                                        <span x-show="!submitting">{{ $paymentStatus === 'rejected' ? 'Bayar Ulang' : 'Bayar Sekarang' }}</span>
                                        <i class="ri-loader-4-line animate-spin" x-show="submitting" x-cloak></i>
                                        <span x-show="submitting" x-cloak>Mengirim...</span>
                                    </button>
                                </div>
                                <p class="mt-3 text-center text-[11px] text-slate-500 dark:text-slate-400">Booking dikonfirmasi setelah pembayaran diverifikasi pemilik kos.</p>
                            </div>
                        </form>
                    @endif
                </div>
            @endif

            {{-- Aksi Pengajuan Pembatalan --}}
            @if($booking->isCancellable())
                <div class="card-surface p-6 sm:p-8">
                    <p class="text-xs text-slate-500 dark:text-slate-400 mb-3">
                        Mengajukan pembatalan <strong>tidak langsung membatalkan booking</strong>. Pemilik kos perlu menyetujui terlebih dahulu.
                    </p>
                    <div class="flex flex-wrap items-center justify-end gap-3">
                        <x-confirm-dialog
                            title="Ajukan pembatalan booking?"
                            description="Pengajuan booking &ldquo;{{ $booking->booking_code }}&rdquo; akan dikirim ke pemilik kos. Booking tetap berstatus {{ \StatusLabels::bookingLabel($booking->status) }} sampai disetujui."
                            confirmText="Kirim Pengajuan"
                            triggerClass="inline-flex items-center gap-2 px-5 py-2.5 text-sm font-semibold text-red-600 dark:text-red-400 bg-red-50 dark:bg-red-500/10 rounded-xl hover:bg-red-100 dark:hover:bg-red-500/20 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500"
                            aria-label="Ajukan pembatalan booking {{ $booking->booking_code }}"
                        >
                            <x-slot name="slot"><i class="ri-close-circle-line"></i> Ajukan Pembatalan</x-slot>
                            <x-slot name="actions">
                                <form method="POST" action="{{ route('tenant.booking.cancel', $booking) }}" x-data="{ submitting: false }" x-on:submit="submitting = true">
                                    @csrf
                                    <input type="hidden" name="reason" value="Diajukan oleh tenant melalui halaman booking.">
                                    <button type="submit" :disabled="submitting"
                                            class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-bold text-white bg-red-600 hover:bg-red-700 transition shadow-sm shadow-red-600/30 disabled:opacity-50 disabled:cursor-not-allowed">
                                        <span x-show="!submitting">Ya, Ajukan</span>
                                        <span x-show="submitting" x-cloak>Mengirim...</span>
                                    </button>
                                </form>
                            </x-slot>
                        </x-confirm-dialog>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
