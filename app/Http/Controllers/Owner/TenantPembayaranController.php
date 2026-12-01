<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePembayaranRequest;
use App\Models\Pembayaran;
use App\Models\Penghuni;
use App\Services\AuditLogService;
use App\Services\NotificationService;
use App\Services\PaymentGateway\PaymentGatewayCallbackService;
use App\Services\PaymentService;
use Illuminate\Http\Request;

class TenantPembayaranController extends Controller
{
    public function store(StorePembayaranRequest $request, PaymentService $paymentService)
    {
        $user = $request->user();

        $tagihan = $paymentService->resolveOwnTagihan((int) $request->tagihan_id, $user->id);
        abort_unless($tagihan, 403);

        $penghuni = Penghuni::where('id', $tagihan->penghuni_id)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->first();
        abort_unless($penghuni, 403);

        if (round((float) $request->amount, 2) !== round((float) $tagihan->total, 2)) {
            return back()->withErrors([
                'amount' => 'Nominal pembayaran harus sesuai total tagihan (Rp '.number_format((float) $tagihan->total, 0, ',', '.').').',
            ])->withInput();
        }

        $result = $paymentService->createManual([
            'penghuni' => $penghuni,
            'tagihan' => $tagihan,
            'amount' => $request->amount,
            'payment_method' => $request->payment_method,
            'proof_file' => $request->hasFile('proof_file')
                ? $request->file('proof_file')->store('bukti-pembayaran', 'private')
                : null,
            'notes' => $request->notes,
        ]);

        if (! $result['ok']) {
            return back()->withErrors([
                'amount' => $result['message'],
            ]);
        }

        $tagihan = $result['tagihan'];

        $kosOwner = $tagihan->kamar->kos->owner_id;
        NotificationService::paymentSubmitted($kosOwner, $user->name, $tagihan->bill_number);
        AuditLogService::create('Pembayaran', "Pembayaran untuk tagihan {$tagihan->bill_number} dikirim oleh {$user->name}", ['tagihan_id' => $tagihan->id]);

        return redirect()->route('tenant.tagihan.show', $tagihan)->with('success', 'Pembayaran berhasil dikirim. Menunggu verifikasi pengelola.');
    }

    public function gateway(Request $request, PaymentService $paymentService)
    {
        $user = $request->user();

        $tagihan = $paymentService->resolveOwnTagihan((int) $request->tagihan_id, $user->id);
        abort_unless($tagihan, 403);

        $penghuni = Penghuni::where('id', $tagihan->penghuni_id)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->first();
        abort_unless($penghuni, 403);

        if (round((float) $tagihan->total, 2) <= 0) {
            return back()->withErrors(['gateway' => 'Tagihan tidak valid.']);
        }

        $result = $paymentService->createGateway([
            'penghuni' => $penghuni,
            'tagihan' => $tagihan,
            'amount' => $tagihan->total,
            'notes' => $request->notes,
        ]);

        if (! $result['ok']) {
            return back()->withErrors(['gateway' => $result['message'] ?? 'Gagal membuat pembayaran gateway.']);
        }

        return redirect()->route('tenant.pembayaran.gateway.show', $result['pembayaran'])
            ->with('success', 'Instruksi pembayaran gateway berhasil dibuat.');
    }

    public function gatewayShow(Pembayaran $pembayaran)
    {
        $this->authorize('view', $pembayaran);

        return view('owner.pembayaran.gateway', compact('pembayaran'));
    }

    /**
     * Simulasi callback sukses untuk driver sandbox. Hanya tersedia di
     * local/testing agar demo tidak membutuhkan provider eksternal.
     */
    public function gatewaySimulate(Pembayaran $pembayaran, PaymentGatewayCallbackService $callbackService)
    {
        abort_unless(app()->environment(['local', 'testing']), 404);
        abort_unless(config('payment-gateway.default') === 'sandbox', 404);
        abort_unless($pembayaran->isFromGateway() && $pembayaran->gateway_provider === 'sandbox', 404);

        $this->authorize('view', $pembayaran);

        abort_unless($pembayaran->verification_status === Pembayaran::STATUS_PENDING, 403);
        abort_if(blank($pembayaran->gateway_reference), 422);

        $payload = [
            'gateway_reference' => $pembayaran->gateway_reference,
            'status' => 'success',
            'amount' => (float) $pembayaran->amount,
        ];

        $signature = hash_hmac(
            'sha256',
            (string) json_encode($payload),
            (string) config('payment-gateway.signature_key')
        );

        $result = $callbackService->handle($payload, $signature);

        if ($result['status'] !== 200) {
            return back()->withErrors(['gateway' => $result['message']]);
        }

        return redirect()
            ->route('tenant.pembayaran.show', $pembayaran)
            ->with('success', 'Simulasi pembayaran berhasil diverifikasi.');
    }
}
