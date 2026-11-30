# Fase 2B — Integer Rupiah Cutover (Tabel Lainnya) (Hasil)

**Branch:** `chore/fase-0-baseline` @ `b909b5f`
**Status:** Selesai (payout + ads + marketplace). WalletTransaction sudah integer sejak awal; commission rates tetap decimal (persentase).

## Ringkasan

- Migrasi additive untuk tabel: `payouts`, `payout_items`, `payout_disbursements`,
  `payout_adjustments`, `payment_distributions`, `advertising_packages`,
  `advertising_orders`, `advertising_campaigns`, `marketplace_items`,
  `marketplace_transactions`.
- Kolom `*_rp` (integer) paralel + backfill driver-aware (SQLite INTEGER / MySQL SIGNED).
- Trait `HasIntegerRupiah` diterapkan pada model: `Payout`, `PayoutItem`,
  `PayoutDisbursement`, `PayoutAdjustment`, `PaymentDistribution`,
  `AdvertisingPackage`, `AdvertisingOrder`, `AdvertisingCampaign`,
  `MarketplaceItem`, `MarketplaceTransaction`.
- Kolom decimal lama tetap (rollback-able).

## Verifikasi

- SQLite full suite: **2438 passed**, 8419 assertion, exit 0 (3x hijau).
- Pint: passed.
- CI run #49 (payout) & #51 (ads/marketplace): **success**.
- Test payout/ads/marketplace: hijau.

## File berubah

### Baru
- `database/migrations/2026_11_30_000001_add_payout_integer_money_columns.php`
- `database/migrations/2026_11_30_000002_add_ads_marketplace_integer_money_columns.php`

### Dimodifikasi
- `app/Models/Payout.php`, `PayoutItem.php`, `PayoutDisbursement.php`,
  `PayoutAdjustment.php`, `PaymentDistribution.php`
- `app/Models/AdvertisingPackage.php`, `AdvertisingOrder.php`, `AdvertisingCampaign.php`
- `app/Models/MarketplaceItem.php`, `MarketplaceTransaction.php`

## Gate berikutnya

Slice berikutnya: F2-E (QRIS/VA payment), F2-F (global role scope). Butuh persetujuan eksplisit.
