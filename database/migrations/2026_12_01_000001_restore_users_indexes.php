<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration korektif untuk database yang sudah menjalankan rebuild tabel
 * `users` (migrasi role technician) sebelum index ikut dipulihkan.
 *
 * Rebuild SQLite membuang `users_email_unique` dan index
 * `users_identity_number_hash_index`. Migration ini mengembalikan keduanya
 * secara idempotent, sehingga aman dijalankan pada database baru maupun lama.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        $indexes = Schema::getIndexes('users');

        if (! $this->hasIndexOn($indexes, ['email'], true)) {
            Schema::table('users', function (Blueprint $table) {
                $table->unique('email');
            });
        }

        if (Schema::hasColumn('users', 'identity_number_hash')
            && ! $this->hasIndexOn($indexes, ['identity_number_hash'], false)) {
            Schema::table('users', function (Blueprint $table) {
                $table->index('identity_number_hash');
            });
        }
    }

    public function down(): void
    {
        // Sengaja no-op: unique email dan index hash NIK adalah invariant
        // struktur data, bukan perubahan yang boleh dihapus saat rollback.
    }

    /**
     * @param  array<int, array{name: string, columns: array<int, string>, unique: bool}>  $indexes
     * @param  array<int, string>  $columns
     */
    private function hasIndexOn(array $indexes, array $columns, bool $requireUnique): bool
    {
        foreach ($indexes as $index) {
            $indexColumns = array_values($index['columns'] ?? []);

            if ($indexColumns !== $columns) {
                continue;
            }

            if (! $requireUnique || ($index['unique'] ?? false)) {
                return true;
            }
        }

        return false;
    }
};
