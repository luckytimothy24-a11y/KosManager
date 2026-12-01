<?php

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use App\Services\PaymentGateway\PaymentGatewayCallbackService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Menerima callback payment gateway untuk auto-verifikasi.
 *
 * Endpoint ini publik (tanpa auth/session) sehingga otentikasi dilakukan
 * lewat signature gateway: header X-Gateway-Signature (sandbox/legacy)
 * atau field signature_key di body (Midtrans).
 */
class PaymentGatewayWebhookController extends Controller
{
    public function handle(Request $request, PaymentGatewayCallbackService $callbackService): JsonResponse
    {
        $result = $callbackService->handle(
            $request->json()->all(),
            (string) $request->header('X-Gateway-Signature', '')
        );

        return response()->json(['message' => $result['message']], $result['status']);
    }
}
