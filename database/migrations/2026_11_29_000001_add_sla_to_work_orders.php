<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('work_orders', function (Blueprint $table) {
            $table->timestamp('due_at')->nullable()->after('priority');
            $table->timestamp('escalated_at')->nullable()->after('due_at');
            $table->unsignedTinyInteger('escalation_level')->default(0)->after('escalated_at');
            $table->index(['status', 'due_at']);
        });
    }

    public function down(): void
    {
        Schema::table('work_orders', function (Blueprint $table) {
            $table->dropIndex(['status', 'due_at']);
            $table->dropColumn(['due_at', 'escalated_at', 'escalation_level']);
        });
    }
};
