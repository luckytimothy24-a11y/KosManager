<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payouts', function (Blueprint $table) {
            $table->bigInteger('gross_amount_rp')->nullable()->after('gross_amount');
            $table->bigInteger('platform_fee_rp')->nullable()->after('platform_fee');
            $table->bigInteger('commission_total_rp')->nullable()->after('commission_total');
            $table->bigInteger('penalty_excluded_total_rp')->nullable()->after('penalty_excluded_total');
            $table->bigInteger('amount_rp')->nullable()->after('amount');
        });

        Schema::table('payout_items', function (Blueprint $table) {
            $table->bigInteger('gross_rent_rp')->nullable()->after('gross_rent');
            $table->bigInteger('penalty_excluded_rp')->nullable()->after('penalty_excluded');
            $table->bigInteger('commission_amount_rp')->nullable()->after('commission_amount');
            $table->bigInteger('net_amount_rp')->nullable()->after('net_amount');
        });

        Schema::table('payout_disbursements', function (Blueprint $table) {
            $table->bigInteger('amount_rp')->nullable()->after('amount');
        });

        Schema::table('payout_adjustments', function (Blueprint $table) {
            $table->bigInteger('amount_rp')->nullable()->after('amount');
            $table->bigInteger('commission_delta_rp')->nullable()->after('commission_delta');
        });

        Schema::table('payment_distributions', function (Blueprint $table) {
            $table->bigInteger('gross_amount_rp')->nullable()->after('gross_amount');
            $table->bigInteger('platform_fee_rp')->nullable()->after('platform_fee');
            $table->bigInteger('owner_amount_rp')->nullable()->after('owner_amount');
        });

        $cast = DB::getDriverName() === 'sqlite' ? 'INTEGER' : 'SIGNED';

        $maps = [
            'payouts' => ['gross_amount' => 'gross_amount_rp', 'platform_fee' => 'platform_fee_rp', 'commission_total' => 'commission_total_rp', 'penalty_excluded_total' => 'penalty_excluded_total_rp', 'amount' => 'amount_rp'],
            'payout_items' => ['gross_rent' => 'gross_rent_rp', 'penalty_excluded' => 'penalty_excluded_rp', 'commission_amount' => 'commission_amount_rp', 'net_amount' => 'net_amount_rp'],
            'payout_disbursements' => ['amount' => 'amount_rp'],
            'payout_adjustments' => ['amount' => 'amount_rp', 'commission_delta' => 'commission_delta_rp'],
            'payment_distributions' => ['gross_amount' => 'gross_amount_rp', 'platform_fee' => 'platform_fee_rp', 'owner_amount' => 'owner_amount_rp'],
        ];

        foreach ($maps as $table => $map) {
            foreach ($map as $from => $to) {
                DB::statement("UPDATE `{$table}` SET `{$to}` = CAST(ROUND(COALESCE(`{$from}`, 0)) AS {$cast}) WHERE `{$from}` IS NOT NULL");
            }
        }
    }

    public function down(): void
    {
        Schema::table('payment_distributions', function (Blueprint $table) {
            $table->dropColumn(['gross_amount_rp', 'platform_fee_rp', 'owner_amount_rp']);
        });
        Schema::table('payout_adjustments', function (Blueprint $table) {
            $table->dropColumn(['amount_rp', 'commission_delta_rp']);
        });
        Schema::table('payout_disbursements', function (Blueprint $table) {
            $table->dropColumn('amount_rp');
        });
        Schema::table('payout_items', function (Blueprint $table) {
            $table->dropColumn(['gross_rent_rp', 'penalty_excluded_rp', 'commission_amount_rp', 'net_amount_rp']);
        });
        Schema::table('payouts', function (Blueprint $table) {
            $table->dropColumn(['gross_amount_rp', 'platform_fee_rp', 'commission_total_rp', 'penalty_excluded_total_rp', 'amount_rp']);
        });
    }
};
