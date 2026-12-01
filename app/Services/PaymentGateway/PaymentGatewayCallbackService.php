<?php

namespace App\Services\PaymentGateway;

use App\Models\Pembayaran;
use App\Models\Tagihan;
use App\Services\AuditLogService;
use App\Services\EscrowService;
use App\Services\NotificationService;
use App\Services\PaymentDistributionService;

/**
 * Verifikasi callback payment gateway.
 *
 * Mendukung dua bentuk payload:
 * - Sandbox/legacy: gateway_reference + status + amount (signature header).
 * - Midtrans Snap: order_id + transaction_status + gross_amount + signature_key.
 *
 * Dipisahkan dari controller agar alur simulasi lokal memakai logika yang sama
 * persis dengan webhook produksi.
 */
class PaymentGatewayCallbackService
{
    /**
     * @param  array<string, mixed>  $payload
     * @return array{status: int, message: string}
     */
    public function handle(array $payload, string $signature): array
    {
        try {
            $gateway = PaymentGatewayManager::driver();
        } catch (\InvalidArgumentException $e) {
            // Secret belum terkonfigurasi/hanya placeholder -> fail closed.
            return ['status' => 403, 'message' => 'Payment gateway tidak terkonfigurasi.'];
        }

        $signature = $this->resolveSignature($payload, $signature);

        if (! $gateway->verifySignature($payload, $signature)) {
            return ['status' => 403, 'message' => 'Signature tidak valid.'];
        }

        $reference = $payload['gateway_reference'] ?? $payload['order_id'] ?? null;

        if (! is_string($reference) || $reference === '') {
            return ['status' => 422, 'message' => 'gateway_reference wajib diisi.'];
        }

        $payment = Pembayaran::where('gateway_reference', $reference)
            ->where('gateway_provider', $gateway->id())
            ->first();

        if (! $payment) {
            return ['status' => 404, 'message' => 'Pembayaran tidak ditemukan.'];
        }

        $status = strtolower((string) ($payload['status'] ?? $payload['transaction_status'] ?? ''));

        if (! $this->isSuccessfulStatus($status, $payload)) {
            return ['status' => 200, 'message' => 'Status bukan success, diabaikan.'];
        }

        if ($payment->verification_status !== Pembayaran::STATUS_PENDING) {
            return ['status' => 200, 'message' => 'Pembayaran sudah diproses sebelumnya.'];
        }

        $amount = $payload['amount'] ?? $payload['gross_amount'] ?? null;

        if ($amount === null || round((float) $payment->amount, 2) !== round((float) $amount, 2)) {
            return ['status' => 422, 'message' => 'Nominal callback tidak sesuai.'];
        }

        \DB::transaction(function () use ($payment) {
            $locked = Pembayaran::whereKey($payment->id)->lockForUpdate()->first();

            if (! $locked || $locked->verification_status !== Pembayaran::STATUS_PENDING) {
                return;
            }

            $locked->update([
                'verification_status' => Pembayaran::STATUS_APPROVED,
                'verified_at' => now(),
                'verified_by' => null, // System auto-verifikasi via webhook (nullable FK)
            ]);

            $tagihan = $locked->tagihan;
            if ($tagihan && $tagihan->status !== Tagihan::STATUS_PAID) {
                $tagihan->update(['status' => Tagihan::STATUS_PAID]);
            }

            // H-01: Buat escrow setelah payment diverifikasi.
            //      Melakukan booking lock dan menciptakan pending escrow yang idempotent.
            if ($locked->booking_id) {
                app(EscrowService::class)->holdEscrow($locked);
            }

            // Booking payment → catat distribution (pending; ready setelah booking confirm).
            if ($locked->booking_id) {
                app(PaymentDistributionService::class)->recordFromApprovedPayment($locked);
            }
        });

        $payment->refresh();

        try {
            if ($payment->booking_id) {
                NotificationService::bookingPaymentVerified($payment->booking->user_id, $payment->booking->booking_code);
                AuditLogService::approve(
                    'Pembayaran',
                    "Pembayaran booking {$payment->booking->booking_code} terverifikasi otomatis (gateway {$payment->gateway_provider})",
                    ['pembayaran_id' => $payment->id]
                );
            } elseif ($payment->penghuni && $payment->tagihan) {
                NotificationService::paymentVerified($payment->penghuni->user_id, $payment->tagihan->bill_number);
                AuditLogService::approve('Pembayaran', "Pembayaran {$payment->payment_number} terverifikasi otomatis (gateway {$payment->gateway_provider})", ['pembayaran_id' => $payment->id]);
            }
            if ($payment->tagihan) {
                try {
                    AuditLogService::update('Tagihan', "Tagihan {$payment->tagihan->bill_number} ditandai lunas (webhook {$payment->gateway_provider})", [
                        'tagihan_id' => $payment->tagihan->id,
                        'pembayaran_id' => $payment->id,
                    ]);
                } catch (\Exception $e) {
                    \Log::warning('Tagihan webhook audit failed: '.$e->getMessage());
                }
            }
        } catch (\Exception $e) {
            \Log::warning('Payment webhook verification notification/audit failed: '.$e->getMessage());
        }

        return ['status' => 200, 'message' => 'Pembayaran berhasil diverifikasi.'];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function resolveSignature(array $payload, string $signature): string
    {
        $bodySignature = $payload['signature_key'] ?? null;

        return is_string($bodySignature) && $bodySignature !== '' ? $bodySignature : $signature;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function isSuccessfulStatus(string $status, array $payload): bool
    {
        if (in_array($status, ['success', 'settlement'], true)) {
            return true;
        }

        if ($status !== 'capture') {
            return false;
        }

        // Midtrans: capture hanya final bila fraud_status accept/kosong.
        $fraud = strtolower((string) ($payload['fraud_status'] ?? ''));

        return $fraud === '' || $fraud === 'accept';
    }
}
