<?php

namespace App\Contracts;

use App\Models\Notification;
use App\Models\User;

interface NotificationChannel
{
    /**
     * Kirim notifikasi melalui channel ini. Implementasi harus fail-soft
     * (menangkap exception sendiri atau membiarkan caller menangkap).
     */
    public function send(Notification $notification, User $user): void;

    /**
     * Nama channel (mail, push, whatsapp, ...).
     */
    public function name(): string;
}
