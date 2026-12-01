@extends('layouts.app')
@section('content')
<div class="container mx-auto p-4">
    <h1 class="text-xl font-bold mb-4">Instruksi Pembayaran Gateway</h1>
    <p><strong>Nomor Pembayaran:</strong> {{ $pembayaran->payment_number }}</p>
    <p><strong>Nominal:</strong> Rp {{ number_format((float) $pembayaran->amount, 0, ',', '.') }}</p>
    <p><strong>Provider:</strong> {{ $pembayaran->gateway_provider }}</p>
    <p><strong>Berlaku sampai:</strong> {{ $pembayaran->gateway_expires_at?->format('d M Y H:i') }}</p>
    @if($pembayaran->gateway_instructions)
        <pre class="bg-gray-100 p-3 rounded mt-3 text-sm overflow-auto">{{ $pembayaran->gateway_instructions }}</pre>
    @endif
    <p class="mt-4 text-sm text-gray-600">Setelah pembayaran berhasil, status akan diperbarui otomatis via webhook.</p>
</div>
@endsection