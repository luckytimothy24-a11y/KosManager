<?php

namespace App\Services\Notification\Channels;

use App\Contracts\NotificationChannel;
use App\Models\Notification;
use App\Models\User;
use App\Services\PushNotificationService;

class PushChannel implements NotificationChannel
{
    public function name(): string
    {
        return 'push';
    }

    public function send(Notification $notification, User $user): void
    {
        $pushService = new PushNotificationService;
        if ($pushService->isAvailable()) {
            $pushService->sendToUser(
                $user->id,
                $notification->title,
                $notification->message,
                $notification->data['url'] ?? null,
                $notification->data
            );
        }
    }
}
