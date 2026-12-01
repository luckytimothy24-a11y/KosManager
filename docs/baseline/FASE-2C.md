# Fase 2C — Work Order SLA, Eskalasi, Notifikasi (Hasil)

**Branch:** `chore/fase-0-baseline` @ `86118c7`
**Status:** Selesai. Menunggu persetujuan eksplisit sebelum slice berikutnya.

## Ringkasan

- SLA berbasis prioritas: urgent 8 jam, high 24 jam, normal 48 jam, low 72 jam.
- Kolom baru pada `work_orders`: `due_at`, `escalated_at`, `escalation_level`.
- `due_at` diisi otomatis saat work order dibuat.
- Notifikasi in-app ke owner kos saat work order baru, ke teknisi saat ditugaskan,
  ke pelapor saat resolved/closed.
- Command `workorder:escalate` (terjadwal tiap jam) mengeskalasi work order yang
  melewati SLA dan belum selesai; idempoten dalam 24 jam.
- NotificationType `WORK_ORDER` ditambahkan.

## Verifikasi

- SQLite full suite: **2438 passed**, 8419 assertion, exit 0 (3x hijau).
- Pint: passed.
- CI run #39 (`86118c7`): **success**.

## File berubah

### Baru
- `database/migrations/2026_11_29_000001_add_sla_to_work_orders.php`
- `app/Console/Commands/EscalateWorkOrders.php`
- `tests/Feature/WorkOrderSlaTest.php` (3 test)

### Dimodifikasi
- `app/Models/WorkOrder.php` (SLA helpers, casts, fillable)
- `app/Http/Controllers/Owner/WorkOrderController.php` (due_at, notifikasi)
- `app/Console/Kernel.php` (jadwal workorder:escalate)
- `app/Support/NotificationType.php` (WORK_ORDER)

## Gate berikutnya

Slice berikutnya: F2-D (channel notifikasi WhatsApp), F2-B (cutover tabel uang lain),
F2-E (QRIS/VA), F2-F (global role scope). Butuh persetujuan eksplisit.
