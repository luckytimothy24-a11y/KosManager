<?php

namespace App\Services\Rbac;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * Defense-in-depth global scope berbasis role.
 *
 * Scope ini melengkapi policy + middleware: policy menentukan apakah user
 * boleh mengakses sebuah record, sedangkan scope memastikan query listing
 * (index, laporan, ekspor) tidak pernah membocorkan data lintas tenant.
 *
 * Prinsip desain:
 * - Tidak pernah memakai Eloquent untuk subquery internal, hanya query
 *   builder biasa, sehingga tidak ada rekursi global scope.
 * - Tidak aktif di luar konteks request (console, queue, seeder) karena
 *   Auth::user() null.
 * - Super admin selalu bypass.
 * - Role/table yang tidak punya aturan eksplisit di-deny (fail closed).
 */
class RoleScopeService
{
    /**
     * Tabel katalog publik: pencari boleh melihat seluruh kos/kamar.
     */
    private const PUBLIC_CATALOGUE_TABLES = ['kos', 'kamar'];

    public function apply(Builder $builder, ?User $user): void
    {
        if ($user === null) {
            return;
        }

        if (! config('roles.scope.enabled', true)) {
            return;
        }

        if (in_array($builder->getModel()::class, config('roles.scope.except', []), true)) {
            return;
        }

        if ($user->isSuperAdmin()) {
            return;
        }

        $table = $builder->getModel()->getTable();

        if ($user->isTechnician()) {
            $this->applyTechnician($builder, $table, $user);

            return;
        }

        if ($user->isPencari()) {
            $this->applyPencari($builder, $table, $user);

            return;
        }

        if ($user->isOwner() || $user->isAdmin()) {
            $this->applyManager($builder, $table, $user);

            return;
        }

        $this->deny($builder);
    }

    private function applyPencari(Builder $builder, string $table, User $user): void
    {
        // Katalog kos/kamar tetap terbuka untuk pencarian.
        if (in_array($table, self::PUBLIC_CATALOGUE_TABLES, true)) {
            return;
        }

        $penghuniIds = $this->penghuniIdsForUser($user);
        $bookingIds = $this->bookingIdsForUser($user);

        match ($table) {
            'penghunis',
            'bookings',
            'favorites',
            'damage_reports',
            'disputes',
            'work_orders' => $builder->where($builder->qualifyColumn('user_id'), $user->id),

            'tagihans',
            'kontraks',
            'check_ins',
            'check_outs' => $builder->whereIn($builder->qualifyColumn('penghuni_id'), $penghuniIds),

            'pembayarans' => $builder->where(function (Builder $query) use ($penghuniIds, $bookingIds) {
                $query->whereIn($query->qualifyColumn('penghuni_id'), $penghuniIds)
                    ->orWhereIn($query->qualifyColumn('booking_id'), $bookingIds);
            }),

            default => $this->deny($builder),
        };
    }

    private function applyManager(Builder $builder, string $table, User $user): void
    {
        $kosIds = $this->kosIdsForManager($user);
        $kamarIds = $this->kamarIdsForKos($kosIds);

        match ($table) {
            'kos' => $builder->whereIn($builder->qualifyColumn('id'), $kosIds),

            'kamar',
            'penghunis',
            'bookings',
            'kontraks',
            'damage_reports',
            'work_orders' => $builder->whereIn($builder->qualifyColumn('kos_id'), $kosIds),

            'tagihans' => $builder->where(function (Builder $query) use ($kosIds, $kamarIds) {
                $query->whereIn($query->qualifyColumn('kamar_id'), $kamarIds)
                    ->orWhereIn($query->qualifyColumn('penghuni_id'), $this->penghuniIdsForKos($kosIds))
                    ->orWhereIn($query->qualifyColumn('kontrak_id'), $this->kontrakIdsForKos($kosIds));
            }),

            'check_ins',
            'check_outs' => $builder->where(function (Builder $query) use ($kosIds, $kamarIds) {
                $query->whereIn($query->qualifyColumn('kamar_id'), $kamarIds)
                    ->orWhereIn($query->qualifyColumn('penghuni_id'), $this->penghuniIdsForKos($kosIds));
            }),

            'pembayarans' => $builder->where(function (Builder $query) use ($kosIds, $kamarIds) {
                $query
                    ->whereIn($query->qualifyColumn('tagihan_id'), function (QueryBuilder $sub) use ($kamarIds) {
                        $sub->select('id')->from('tagihans')->whereIn('kamar_id', $kamarIds);
                    })
                    ->orWhereIn($query->qualifyColumn('booking_id'), function (QueryBuilder $sub) use ($kosIds) {
                        $sub->select('id')->from('bookings')->whereIn('kos_id', $kosIds);
                    })
                    ->orWhereIn($query->qualifyColumn('penghuni_id'), function (QueryBuilder $sub) use ($kosIds) {
                        $sub->select('id')->from('penghunis')->whereIn('kos_id', $kosIds);
                    });
            }),

            'disputes' => $builder->where(function (Builder $query) use ($kosIds, $kamarIds) {
                $query->whereIn(
                    $query->qualifyColumn('user_id'),
                    $this->userIdsForKos($kosIds)
                )->orWhereIn(
                    $query->qualifyColumn('booking_id'),
                    function (QueryBuilder $sub) use ($kosIds) {
                        $sub->select('id')->from('bookings')->whereIn('kos_id', $kosIds);
                    }
                )->orWhereIn(
                    $query->qualifyColumn('tagihan_id'),
                    function (QueryBuilder $sub) use ($kamarIds) {
                        $sub->select('id')->from('tagihans')->whereIn('kamar_id', $kamarIds);
                    }
                )->orWhereIn(
                    $query->qualifyColumn('pembayaran_id'),
                    function (QueryBuilder $sub) use ($kosIds, $kamarIds) {
                        $sub->select('id')
                            ->from('pembayarans')
                            ->where(function (QueryBuilder $p) use ($kosIds, $kamarIds) {
                                $p->whereIn('tagihan_id', function (QueryBuilder $t) use ($kamarIds) {
                                    $t->select('id')->from('tagihans')->whereIn('kamar_id', $kamarIds);
                                })->orWhereIn('booking_id', function (QueryBuilder $b) use ($kosIds) {
                                    $b->select('id')->from('bookings')->whereIn('kos_id', $kosIds);
                                })->orWhereIn('penghuni_id', function (QueryBuilder $ph) use ($kosIds) {
                                    $ph->select('id')->from('penghunis')->whereIn('kos_id', $kosIds);
                                });
                            });
                    }
                );
            }),

            default => $this->deny($builder),
        };
    }

    private function applyTechnician(Builder $builder, string $table, User $user): void
    {
        match ($table) {
            'work_orders' => $builder->where(
                $builder->qualifyColumn('assigned_technician_id'),
                $user->id
            ),

            'kos' => $builder->whereIn(
                $builder->qualifyColumn('id'),
                function (QueryBuilder $query) use ($user): void {
                    $query->select('kos_id')
                        ->from('work_orders')
                        ->where('assigned_technician_id', $user->id)
                        ->whereNull('deleted_at');
                }
            ),

            'kamar' => $builder->whereIn(
                $builder->qualifyColumn('id'),
                function (QueryBuilder $query) use ($user): void {
                    $query->select('kamar_id')
                        ->from('work_orders')
                        ->where('assigned_technician_id', $user->id)
                        ->whereNull('deleted_at')
                        ->whereNotNull('kamar_id');
                }
            ),

            default => $this->deny($builder),
        };
    }

    /**
     * Subquery id penghuni milik user (pencari).
     */
    private function penghuniIdsForUser(User $user): \Closure
    {
        return function (QueryBuilder $query) use ($user): void {
            $query->select('id')->from('penghunis')->where('user_id', $user->id);
        };
    }

    /**
     * Subquery id booking milik user (pencari).
     */
    private function bookingIdsForUser(User $user): \Closure
    {
        return function (QueryBuilder $query) use ($user): void {
            $query->select('id')->from('bookings')->where('user_id', $user->id);
        };
    }

    /**
     * Subquery id kos yang dikelola owner/admin.
     */
    private function kosIdsForManager(User $user): \Closure
    {
        return function (QueryBuilder $query) use ($user): void {
            $query->select('kos.id')->from('kos');

            if ($user->isOwner()) {
                $query->where('kos.owner_id', $user->id);

                return;
            }

            $query->join('kos_user', 'kos_user.kos_id', '=', 'kos.id')
                ->where('kos_user.user_id', $user->id);
        };
    }

    /**
     * Subquery id penghuni pada sekumpulan kos.
     */
    private function penghuniIdsForKos(\Closure $kosIds): \Closure
    {
        return function (QueryBuilder $query) use ($kosIds): void {
            $query->select('id')->from('penghunis')->whereIn('kos_id', $kosIds);
        };
    }

    /**
     * Subquery id kontrak pada sekumpulan kos.
     */
    private function kontrakIdsForKos(\Closure $kosIds): \Closure
    {
        return function (QueryBuilder $query) use ($kosIds): void {
            $query->select('id')->from('kontraks')->whereIn('kos_id', $kosIds);
        };
    }

    /**
     * Subquery id kamar untuk sekumpulan kos.
     */
    private function kamarIdsForKos(\Closure $kosIds): \Closure
    {
        return function (QueryBuilder $query) use ($kosIds): void {
            $query->select('id')->from('kamar')->whereIn('kos_id', $kosIds);
        };
    }

    /**
     * Subquery id user penghuni pada sekumpulan kos.
     */
    private function userIdsForKos(\Closure $kosIds): \Closure
    {
        return function (QueryBuilder $query) use ($kosIds): void {
            $query->select('user_id')->from('penghunis')->whereIn('kos_id', $kosIds);
        };
    }

    private function deny(Builder $builder): void
    {
        $builder->whereRaw('1 = 0');
    }
}
