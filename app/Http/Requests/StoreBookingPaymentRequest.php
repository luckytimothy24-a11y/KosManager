<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Submit pembayaran booking (prerequisite konfirmasi).
 * amount TIDAK dipercaya — server memakai DP booking baru atau harga penuh
 * untuk booking legacy.
 */
class StoreBookingPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isTenant() ?? false;
    }

    protected function prepareForValidation(): void
    {
        // Status tidak boleh dikontrol dari client.
        foreach (['status', 'payment_status', 'verification_status', 'tenant_status', 'amount', 'price', 'total'] as $key) {
            $this->request->remove($key);
        }
    }

    public function rules(): array
    {
        return [
            'payment_method' => ['required', 'in:qris,transfer_bank'],
            // QRIS manual tidak lewat gateway, jadi bukti tetap wajib.
            'proof_file' => [
                'required',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'max:5120',
            ],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
