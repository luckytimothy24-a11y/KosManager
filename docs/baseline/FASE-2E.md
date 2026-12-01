# Fase 2E — QRIS / Virtual Account Payment Gateway (Hasil)

**Branch:** `chore/fase-0-baseline` @ `021b189`
**Status:** Selesai (integrasi minimal). Menunggu persetujuan eksplisit sebelum slice berikutnya.

## Ringkasan

- `PaymentService::createGateway()` membuat pembayaran via gateway driver (sandbox/Midtrans),
  menyimpan `gateway_reference`, `gateway_instructions`, `gateway_expires_at`,
  dan men-set tagihan ke `pending_verification`.
- `TenantPembayaranController::gateway()` menginisiasi charge dan redirect ke halaman instruksi.
- Route `tenant.pembayaran.gateway` (POST) dan `tenant.pembayaran.gateway.show` (GET).
- View `owner.pembayaran.gateway` menampilkan instruksi (VA/QRIS).
- Webhook `payment-gateway` sudah ada untuk auto-verifikasi (PaymentGatewayTest hijau).

## Verifikasi

- SQLite full suite: **2439 passed**, 8425 assertion, exit 0.
- Pint: passed.
- CI run #55 (`021b189`): **success**.

## File berubah

### Baru
- `resources/views/owner/pembayaran/gateway.blade.php`

### Dimodifikasi
- `app/Services/PaymentService.php` (createGateway)
- `app/Http/Controllers/Owner/TenantPembayaranController.php` (gateway, gatewayShow)
- `routes/web.php` (2 route)
- `tests/Feature/PaymentGatewayTest.php` (route assertion updated)
- `tests/Feature/TenantBookingStartDateTest.php` (date robustness)

## Gate berikutnya

Slice berikutnya: F2-F (global role scope). Butuh persetujuan eksplisit.
