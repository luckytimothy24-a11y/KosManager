<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Pembayaran;
use App\Models\Penghuni;
use App\Models\Tagihan;
use App\Models\User;
use App\Services\PaymentGateway\PaymentGatewayContract;
use App\Services\PaymentGateway\PaymentGatewayManager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class PaymentService
{
    /**
     * Buat pembayaran manual (QRIS) dengan business rule existing:
     * - transaction + lockForUpdate pada tagihan untuk cegah race condition,
     * - cek status tagihan PAYABLE (unpaid/overdue),
     * - cek nominal pembayaran harus sesuai total tagihan,
     * - cek tidak ada pembayaran aktif (pending/approved) untuk tagihan yang sama,
     * - simpan bukti (opsional) ke disk privat (storage/app/bukti-pembayaran),
     * - set status tagihan ke pending_verification.
     *
     * @param  array<string, mixed>  $payload  [penghuni, tagihan, amount, payment_method, proof_file(optional)]
     * @return array{ok: bool, error?: string, message?: string, pembayaran?: Pembayaran, tagihan?: Tagihan}
     */
    public function createManual(array $payload): array
    {
        $penghuni = $payload['penghuni'];
        $tagihan = $payload['tagihan'];

        $saved = \DB::transaction(function () use ($payload, $penghuni, $tagihan) {
            $locked = Tagihan::whereKey($tagihan->id)->lockForUpdate()->first();

            if (! $locked || ! in_array($locked->status, Tagihan::PAYABLE)) {
                return 'terminal';
            }

            $hasActivePayment = Pembayaran::where('tagihan_id', $locked->id)
                ->whereIn('verification_status', Pembayaran::ACTIVE_VERIFICATIONS)
                ->exists();

            if ($hasActivePayment) {
                return 'duplicate';
            }

            $amount = round((float) ($payload['amount'] ?? 0), 2);
            $total = round((float) $locked->total, 2);

            if ($amount <= 0 || $amount !== $total) {
                return 'invalid_amount';
            }

            $proofPath = $payload['proof_file'] ?? null;

            $rentAmount = null;
            $penaltyAmount = null;
            if ($locked->penalty !== null) {
                $penaltyAmount = round((float) $locked->penalty, 2);
                $rentAmount = round((float) $payload['amount'] - $penaltyAmount, 2);
                if ($rentAmount < 0) {
                    $rentAmount = round((float) $payload['amount'], 2);
                    $penaltyAmount = 0;
                }
            }

            try {
                $pembayaran = Pembayaran::create([
                    'payment_number' => 'PY-'.strtoupper(Str::random(12)),
                    'tagihan_id' => $locked->id,
                    'penghuni_id' => $penghuni->id,
                    'amount' => $payload['amount'],
                    'rent_amount' => $rentAmount,
                    'penalty_amount' => $penaltyAmount,
                    'payment_date' => now(),
                    'payment_method' => $payload['payment_method'],
                    'proof_file' => $proofPath,
                    'verification_status' => Pembayaran::STATUS_PENDING,
                    'active_payment_key' => $locked->id,
                    'notes' => $payload['notes'] ?? null,
                ]);

                $locked->update(['status' => Tagihan::STATUS_PAYMENT_PENDING]);
            } catch (\Throwable $e) {
                if ($proofPath) {
                    \Storage::disk('private')->delete($proofPath);
                }

                throw $e;
            }

            return [$locked, $pembayaran];
        });

        if ($saved === 'terminal') {
            return [
                'ok' => false,
                'error' => 'terminal',
                'message' => 'Tagihan ini tidak dapat dibayar (sudah dibayar atau menunggu verifikasi).',
            ];
        }

        if ($saved === 'duplicate') {
            return [
                'ok' => false,
                'error' => 'duplicate',
                'message' => 'Tagihan ini tidak dapat dibayar (sudah dibayar atau menunggu verifikasi).',
            ];
        }

        if ($saved === 'invalid_amount') {
            return [
                'ok' => false,
                'error' => 'invalid_amount',
                'message' => 'Nominal pembayaran harus lebih dari 0 dan sesuai total tagihan.',
            ];
        }

        if (! is_array($saved)) {
            return [
                'ok' => false,
                'error' => 'terminal',
                'message' => 'Tagihan ini tidak dapat dibayar (sudah dibayar atau menunggu verifikasi).',
            ];
        }

        return [
            'ok' => true,
            'tagihan' => $saved[0],
            'pembayaran' => $saved[1],
        ];
    }

    /**
     * Buat pembayaran booking (prerequisite konfirmasi booking).
     *
     * - amount SELALU dari server: DP untuk booking baru, harga penuh untuk
     *   booking legacy (down_payment_amount NULL). Request client diabaikan.
     * - verification_status SELALU pending (tenant tidak bisa approve sendiri).
     * - booking.status TIDAK berubah.
     * - hanya pemilik booking (tenant) yang boleh submit.
     * - satu payment aktif per booking.
     *
     * @return array{ok: bool, error?: string, message?: string, pembayaran?: Pembayaran}
     */
    public function createForBooking(Booking $booking, User $tenant, string $paymentMethod, ?string $proofPath = null, ?string $notes = null): array
    {
        if ((int) $booking->user_id !== (int) $tenant->id) {
            return [
                'ok' => false,
                'error' => 'forbidden',
                'message' => 'Anda tidak memiliki akses untuk booking ini.',
            ];
        }

        if ($booking->status !== Booking::STATUS_PENDING) {
            return [
                'ok' => false,
                'error' => 'not_pending',
                'message' => 'Pembayaran booking hanya untuk booking berstatus pending.',
            ];
        }

        if (! in_array($paymentMethod, ['qris', 'transfer_bank'], true)) {
            return [
                'ok' => false,
                'error' => 'invalid_method',
                'message' => 'Metode pembayaran tidak valid.',
            ];
        }

        // QRIS manual tidak melewati gateway, jadi tetap wajib bukti.
        if (! $proofPath) {
            return [
                'ok' => false,
                'error' => 'proof_required',
                'message' => 'Bukti pembayaran wajib diunggah.',
            ];
        }

        $saved = \DB::transaction(function () use ($booking, $tenant, $paymentMethod, $proofPath, $notes) {
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->first();

            if (! $locked || $locked->status !== Booking::STATUS_PENDING) {
                return 'invalid_state';
            }

            if ((int) $locked->user_id !== (int) $tenant->id) {
                return 'forbidden';
            }

            $hasActive = Pembayaran::where('booking_id', $locked->id)
                ->whereIn('verification_status', Pembayaran::ACTIVE_VERIFICATIONS)
                ->exists();

            if ($hasActive) {
                return 'duplicate';
            }

            // NOMINAL DARI SERVER — bukan request client.
            $amount = $locked->expectedBookingPaymentAmount();

            if ($amount <= 0) {
                return 'invalid_amount';
            }

            try {
                $pembayaran = Pembayaran::create([
                    'payment_number' => 'PY-'.strtoupper(Str::random(12)),
                    'booking_id' => $locked->id,
                    'tagihan_id' => null,
                    'penghuni_id' => null,
                    'amount' => $amount,
                    'payment_date' => now(),
                    'payment_method' => $paymentMethod,
                    'proof_file' => $proofPath,
                    'verification_status' => Pembayaran::STATUS_PENDING,
                    'notes' => $notes,
                ]);
            } catch (\Throwable $e) {
                if ($proofPath) {
                    \Storage::disk('private')->delete($proofPath);
                }

                throw $e;
            }

            return $pembayaran;
        });

        if ($saved === 'invalid_state') {
            return [
                'ok' => false,
                'error' => 'not_pending',
                'message' => 'Pembayaran booking hanya untuk booking berstatus pending.',
            ];
        }

        if ($saved === 'forbidden') {
            return [
                'ok' => false,
                'error' => 'forbidden',
                'message' => 'Anda tidak memiliki akses untuk booking ini.',
            ];
        }

        if ($saved === 'duplicate') {
            return [
                'ok' => false,
                'error' => 'duplicate',
                'message' => 'Pembayaran untuk booking ini sudah dikirim dan menunggu verifikasi.',
            ];
        }

        if ($saved === 'invalid_amount') {
            return [
                'ok' => false,
                'error' => 'invalid_amount',
                'message' => 'Nominal pembayaran booking tidak valid.',
            ];
        }

        return [
            'ok' => true,
            'pembayaran' => $saved,
        ];
    }

    /**
     * Tagihan aktif milik user tenant. `null` bila tenant tidak memiliki penghuni aktif
     * atau bukan pemilik tagihan.
     */
    public function resolveOwnTagihan(int $tagihanId, int $userId): ?Model
    {
        $tagihan = Tagihan::find($tagihanId);

        if (! $tagihan) {
            return null;
        }

        $hasOwnership = Penghuni::where('user_id', $userId)
            ->where('status', 'active')
            ->where('id', $tagihan->penghuni_id)
            ->exists();

        return $hasOwnership ? $tagihan : null;
    }

    /**
     * Buat pembayaran via payment gateway (QRIS/VA).
     *
     * @return array{ok: bool, error?: string, message?: string, pembayaran?: Pembayaran, tagihan?: Tagihan, instructions?: array}
     */
    public function createGateway(array $payload): array
    {
        $penghuni = $payload['penghuni'];
        $tagihan = $payload['tagihan'];

        try {
            $gateway = PaymentGatewayManager::driver();
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => 'gateway_unavailable', 'message' => $e->getMessage()];
        }

        $saved = \DB::transaction(function () use ($payload, $penghuni, $tagihan, $gateway) {
            $locked = Tagihan::whereKey($tagihan->id)->lockForUpdate()->first();

            if (! $locked || ! in_array($locked->status, Tagihan::PAYABLE)) {
                return 'terminal';
            }

            $hasActivePayment = Pembayaran::where('tagihan_id', $locked->id)
                ->whereIn('verification_status', Pembayaran::ACTIVE_VERIFICATIONS)
                ->exists();

            if ($hasActivePayment) {
                return 'duplicate';
            }

            $amount = round((float) ($payload['amount'] ?? 0), 2);
            $total = round((float) $locked->total, 2);

            if ($amount <= 0 || $amount !== $total) {
                return 'invalid_amount';
            }

            $paymentNumber = 'PY-'.strtoupper(Str::random(12));
            $previousStatus = $locked->status;
            $penalty = $locked->penalty !== null ? (int) round((float) $locked->penalty) : 0;

            $pembayaran = Pembayaran::create([
                'payment_number' => $paymentNumber,
                'tagihan_id' => $locked->id,
                'penghuni_id' => $penghuni->id,
                'amount' => $amount,
                'rent_amount' => max(0, (int) $amount - $penalty),
                'penalty_amount' => $penalty,
                'payment_date' => now(),
                'payment_method' => $this->gatewayPaymentMethod($gateway),
                'verification_status' => Pembayaran::STATUS_PENDING,
                'active_payment_key' => $locked->id,
                'gateway_provider' => $gateway->id(),
                'notes' => $payload['notes'] ?? null,
            ]);

            $locked->update(['status' => Tagihan::STATUS_PAYMENT_PENDING]);

            return [$locked, $pembayaran, $gateway, $previousStatus];
        });

        if ($saved === 'terminal') {
            return ['ok' => false, 'error' => 'terminal', 'message' => 'Tagihan ini tidak dapat dibayar.'];
        }
        if ($saved === 'duplicate') {
            return ['ok' => false, 'error' => 'duplicate', 'message' => 'Tagihan ini tidak dapat dibayar (sudah ada pembayaran aktif).'];
        }
        if ($saved === 'invalid_amount') {
            return ['ok' => false, 'error' => 'invalid_amount', 'message' => 'Nominal pembayaran harus sesuai total tagihan.'];
        }
        if (! is_array($saved)) {
            return ['ok' => false, 'error' => 'unknown', 'message' => 'Gagal membuat pembayaran.'];
        }

        [$locked, $pembayaran, $gateway, $previousStatus] = $saved;

        try {
            $charge = $gateway->createCharge([
                'payment_number' => $pembayaran->payment_number,
                'amount' => (int) $pembayaran->amount,
                'description' => 'Sewa Kos',
                'customer_name' => $penghuni->user->name ?? 'Pencari Kos',
                'customer_email' => $penghuni->user->email ?? '',
                'customer_phone' => $penghuni->user->phone ?? '',
            ]);

            $pembayaran->update([
                'gateway_reference' => $charge['reference'] ?? null,
                'gateway_instructions' => json_encode($charge),
                'gateway_expires_at' => now()->addHours((int) (config('payment-gateway.providers.'.config('payment-gateway.default').'.lifetime_hours') ?? 24)),
            ]);
        } catch (\Throwable $e) {
            \Log::warning('Gateway charge failed: '.$e->getMessage());

            // Kompensasi: jangan tinggalkan tagihan/pembayaran menggantung.
            \DB::transaction(function () use ($pembayaran, $locked, $previousStatus, $e) {
                $freshPayment = Pembayaran::whereKey($pembayaran->id)->lockForUpdate()->first();

                if ($freshPayment && $freshPayment->verification_status === Pembayaran::STATUS_PENDING) {
                    $freshPayment->update([
                        'verification_status' => Pembayaran::STATUS_REJECTED,
                        'active_payment_key' => null,
                        'admin_notes' => 'Gagal membuat charge gateway: '.$e->getMessage(),
                    ]);
                }

                $freshTagihan = Tagihan::whereKey($locked->id)->lockForUpdate()->first();

                if ($freshTagihan && $freshTagihan->status === Tagihan::STATUS_PAYMENT_PENDING) {
                    $freshTagihan->update(['status' => $previousStatus]);
                }
            });

            return [
                'ok' => false,
                'error' => 'charge_failed',
                'message' => 'Gagal membuat pembayaran online. Silakan coba lagi atau gunakan transfer manual.',
            ];
        }

        $kosOwner = $locked->kamar->kos->owner_id;
        if ($kosOwner) {
            NotificationService::paymentSubmitted($kosOwner, $penghuni->user->name, $locked->bill_number);
        }
        AuditLogService::create('Pembayaran', "Pembayaran gateway untuk tagihan {$locked->bill_number} dibuat oleh {$penghuni->user->name}", ['tagihan_id' => $locked->id, 'pembayaran_id' => $pembayaran->id]);

        return [
            'ok' => true,
            'pembayaran' => $pembayaran->fresh(),
            'tagihan' => $locked,
            'instructions' => $charge,
        ];
    }

    /**
     * Nilai payment_method harus lolos CHECK constraint tabel pembayarans.
     * Driver dengan metode di luar whitelist dipetakan ke QRIS.
     */
    private function gatewayPaymentMethod(PaymentGatewayContract $gateway): string
    {
        $method = $gateway->paymentMethod();

        return in_array($method, ['transfer_bank', 'qris', 'e_wallet'], true) ? $method : 'qris';
    }
}
