<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Owner lama tetap dapat login dan mengelola kos yang sudah tayang, tetapi
     * dibuatkan profil pending agar setiap owner masuk ke alur verifikasi.
     * Kos lama yang sudah aktif tidak diubah oleh migrasi ini.
     */
    public function up(): void
    {
        $now = now();

        DB::table('users')
            ->where('role', 'owner')
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('owner_profiles')
                    ->whereColumn('owner_profiles.user_id', 'users.id');
            })
            ->orderBy('id')
            ->chunkById(100, function ($owners) use ($now) {
                $rows = $owners->map(fn ($owner) => [
                    'user_id' => $owner->id,
                    'verification_status' => 'pending',
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all();

                DB::table('owner_profiles')->insertOrIgnore($rows);
            });
    }

    public function down(): void
    {
        // Sengaja no-op: profil yang sudah ada tidak dapat dibedakan dengan aman
        // dari profil yang dibuat melalui onboarding.
    }
};
