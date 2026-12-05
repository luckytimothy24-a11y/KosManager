<?php

namespace App\Http\Requests;

use App\Rules\SafeImage;
use Illuminate\Foundation\Http\FormRequest;

class OwnerVerificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isOwner();
    }

    public function rules(): array
    {
        return [
            'id_card_number' => ['required', 'string', 'digits:16'],
            'id_card_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', new SafeImage],
        ];
    }

    public function messages(): array
    {
        return [
            'id_card_number.required' => 'Nomor KTP wajib diisi.',
            'id_card_number.digits' => 'Nomor KTP harus terdiri dari 16 digit.',
            'id_card_image.image' => 'Foto KTP harus berupa gambar.',
            'id_card_image.mimes' => 'Foto KTP harus berformat JPG, PNG, atau WEBP.',
            'id_card_image.max' => 'Ukuran foto KTP maksimal 2 MB.',
        ];
    }
}
