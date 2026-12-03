<?php

namespace App\Traits;

use App\Services\Rbac\RoleScopeService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Global scope role (opt-in per model).
 *
 * Trait ini hanya membatasi query Eloquent; ia tidak menggantikan policy.
 * Gunakan `Model::withoutGlobalScope('role')` pada operasi internal yang
 * memang perlu menembus batas role (mis. job/queue, laporan lintas tenant,
 * atau kompensasi pembayaran).
 */
trait HasRoleScope
{
    public static function bootHasRoleScope(): void
    {
        static::addGlobalScope('role', function (Builder $builder) {
            app(RoleScopeService::class)->apply($builder, Auth::user());
        });
    }

    /**
     * Route model binding tetap menggunakan query tanpa global scope agar
     * policy layer tetap bisa mengembalikan 403 (bukan 404) untuk data
     * lintas tenant. Scope tetap aktif untuk listing/export/report.
     */
    public function resolveRouteBindingQuery($query, $value, $field = null)
    {
        return parent::resolveRouteBindingQuery(
            $query->withoutGlobalScope('role'),
            $value,
            $field
        );
    }

    public function resolveChildRouteBindingQuery($query, $value, $field)
    {
        return parent::resolveChildRouteBindingQuery(
            $query->withoutGlobalScope('role'),
            $value,
            $field
        );
    }
}
