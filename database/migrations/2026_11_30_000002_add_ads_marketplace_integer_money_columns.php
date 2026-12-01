<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('advertising_packages', function (Blueprint $table) {
            $table->bigInteger('price_rp')->nullable()->after('price');
        });
        Schema::table('advertising_orders', function (Blueprint $table) {
            $table->bigInteger('amount_rp')->nullable()->after('amount');
        });
        Schema::table('advertising_campaigns', function (Blueprint $table) {
            $table->bigInteger('budget_rp')->nullable()->after('budget');
        });
        Schema::table('marketplace_items', function (Blueprint $table) {
            $table->bigInteger('price_rp')->nullable()->after('price');
        });
        Schema::table('marketplace_transactions', function (Blueprint $table) {
            $table->bigInteger('price_rp')->nullable()->after('price');
        });

        $cast = DB::getDriverName() === 'sqlite' ? 'INTEGER' : 'SIGNED';

        $maps = [
            'advertising_packages' => ['price' => 'price_rp'],
            'advertising_orders' => ['amount' => 'amount_rp'],
            'advertising_campaigns' => ['budget' => 'budget_rp'],
            'marketplace_items' => ['price' => 'price_rp'],
            'marketplace_transactions' => ['price' => 'price_rp'],
        ];

        foreach ($maps as $table => $map) {
            foreach ($map as $from => $to) {
                DB::statement("UPDATE `{$table}` SET `{$to}` = CAST(ROUND(COALESCE(`{$from}`, 0)) AS {$cast}) WHERE `{$from}` IS NOT NULL");
            }
        }
    }

    public function down(): void
    {
        Schema::table('marketplace_transactions', function (Blueprint $table) {
            $table->dropColumn('price_rp');
        });
        Schema::table('marketplace_items', function (Blueprint $table) {
            $table->dropColumn('price_rp');
        });
        Schema::table('advertising_campaigns', function (Blueprint $table) {
            $table->dropColumn('budget_rp');
        });
        Schema::table('advertising_orders', function (Blueprint $table) {
            $table->dropColumn('amount_rp');
        });
        Schema::table('advertising_packages', function (Blueprint $table) {
            $table->dropColumn('price_rp');
        });
    }
};
