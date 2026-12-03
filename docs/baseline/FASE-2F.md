# Fase 2F — Global Role Scope (Opt-in)

**Branch:** `feat/f2-f-global-role-scope`
**Status:** Selesai — 3x full suite hijau, siap merge.

## Ringkasan

F2-F mengaktifkan defense-in-depth berbasis role pada query Eloquent. Scope ini
melengkapi middleware + policy: policy menentukan boleh/tidaknya akses satu
record, sedangkan scope memastikan query listing, laporan, dan ekspor tidak
membocorkan data lintas tenant.

Perubahan bersifat **opt-in per model** dan memiliki kill switch operasional.

## Desain

- `app/Services/Rbac/RoleScopeService.php`
  - Menentukan aturan per role dan per tabel.
  - Subquery memakai query builder biasa (`DB`/`QueryBuilder`), bukan Eloquent,
    sehingga tidak ada rekursi global scope.
  - Role/tabel tanpa aturan eksplisit di-deny (fail closed).
- `app/Traits/HasRoleScope.php`
  - Mendaftarkan global scope `role`.
  - `resolveRouteBindingQuery()` dan `resolveChildRouteBindingQuery()` melewati
    scope agar route model binding tetap menghasilkan **403** (policy), bukan
    404. Scope tetap aktif untuk listing/export/report.
- `config/roles.php`
  - `roles.scope.enabled` — kill switch (`RBAC_ROLE_SCOPE_ENABLED`, default true).
  - `roles.scope.except` — daftar model yang dikecualikan sementara.

## Model yang diaktifkan

`Kos`, `Kamar`, `Penghuni`, `Booking`, `Tagihan`, `Pembayaran`, `Kontrak`,
`CheckIn`, `CheckOut`, `DamageReport`, `Dispute`, `WorkOrder`, `Favorite`.

## Aturan scope

| Role | Cakupan |
|---|---|
| `super_admin` | Bypass seluruh scope |
| `pencari` | `kos`/`kamar` publik; data lain hanya milik sendiri (penghuni, booking, pembayaran termasuk booking payment tanpa `penghuni_id`, kontrak, check-in/out, damage report, dispute, work order, favorit) |
| `owner` | Kos miliknya; kamar/penghuni/booking/kontrak/damage report/work order berdasarkan `kos_id`; tagihan berdasarkan kamar/penghuni/kontrak; check-in/out berdasarkan kamar/penghuni; pembayaran berdasarkan tagihan/booking/penghuni; dispute berdasarkan penghuni/booking/tagihan/pembayaran |
| `admin` | Sama seperti owner, tetapi kos berasal dari assignment `kos_user` |
| `technician` | Hanya work order yang di-assign; kos/kamar terkait work order tersebut; model lain deny |
| Tanpa auth | Tidak ada filter (console, queue, seeder, factory) |

## Relasi up-chain

Relasi `belongsTo` yang dipakai untuk resolusi ownership (mis. `Kamar->kos`,
`Kontrak->kamar`, `Tagihan->penghuni`, `Pembayaran->tagihan`) memakai
`withoutGlobalScope('role')`. Ini menjaga policy dan halaman detail tetap
konsisten ketika scope menyaring query top-level, tanpa membuka query listing.

## Perbaikan saat verifikasi

Full suite menemukan 11 regresi yang tidak tertangkap targeted test:

1. **404 vs 403 pada query otorisasi** — `Kos::findOrFail()` dan
   `Kontrak::findOrFail()` di controller ikut ter-scope, sehingga record
   lintas tenant menjadi 404 sebelum policy sempat menolak. Query otorisasi
   sekarang memakai `withoutGlobalScope('role')`; policy tetap menentukan 403.
2. **Scope tagihan terlalu sempit** — tagihan yang hanya punya `penghuni_id`
   (tanpa `kamar_id`) tidak terlihat oleh owner. Scope tagihan diperluas ke
   `kamar_id` / `penghuni_id` / `kontrak_id` dalam kos yang dikelola.
3. **Check-out dengan kamar tidak sinkron** — scope check-out kini memakai
   `kamar_id` atau `penghuni_id`; lock internal setelah policy memakai
   `withoutGlobalScope('role')` agar tidak berubah menjadi 400.
4. **Dua assertion test** yang memang perlu melihat data tenant lain memakai
   `withoutGlobalScope('role')` secara eksplisit.
5. **Flake TOTP** — waktu dibekukan pada test challenge agar timestamp tidak
   bergeser satu detik.

## Verifikasi

- Targeted F2-F + boundary: `71 passed (148 assertions)`.
- File regresi (9 file): `134 passed (359 assertions)`.
- Full suite 3x (5 chunk berurutan per pass, SQLite in-memory):
  **2487 passed (8543 assertions)** per pass — 3/3 hijau.
- Pint: passed.
- `npm run build`: passed.
- CI: dipantau setelah push.

## Catatan / risiko

- Scope tidak menggantikan policy; keduanya harus tetap ada.
- Untuk operasi internal yang perlu menembus batas role, gunakan
  `Model::withoutGlobalScope('role')` secara eksplisit dan dokumentasikan.
- Kill switch dapat dimatikan lewat `RBAC_ROLE_SCOPE_ENABLED=false` bila terjadi
  insiden data (mis. pivot admin belum lengkap).
- Model `Message`, `CsConversation`, `BookingOccupant`, dan
  `BookingCancellationRequest` belum memakai trait; kandidat F2-F lanjutan.
- **Temuan terbuka (D1, belum diperbaiki):** `app/Http/Controllers/Tenant/DisputeController.php`
  memakai aturan validasi `exists:pembayarans,id`, `exists:tagihans,id`, dan
  `exists:bookings,id` yang tidak memeriksa kepemilikan tenant. Ini berpotensi
  IDOR (tenant memakai ID milik tenant lain), bukan sekadar 404/403. Perbaikan
  dipisahkan dari F2-F.

## Berikutnya

Fase 1 — fondasi registrasi role Owner/Pencari dan onboarding Owner.
