<?php

namespace App\Services\Notification\Channels;

use App\Contracts\NotificationChannel;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppChannel implements NotificationChannel
{
    public function name(): string
    {
        return 'whatsapp';
    }

    public function send(Notification $notification, User $user): void
    {
        if (! config('notifications.whatsapp.enabled')) {
            return;
        }

        $phone = $user->phone ?? null;
        if (! $phone) {
            return;
        }

        $apiUrl = config('notifications.whatsapp.api_url');
        $apiToken = config('notifications.whatsapp.api_token');
        $sender = config('notifications.whatsapp.sender');

        if (! $apiUrl || ! $apiToken) {
            return;
        }

        try {
            Http::withToken($apiToken)
                ->timeout(10)
                ->post($apiUrl, [
                    'to' => $phone,
                    'from' => $sender,
                    'message' => $notification->title."\n".$notification->message,
                ]);
        } catch (\Throwable $e) {
            Log::warning('WhatsApp notification failed: '.$e->getMessage());
        }
    }
}
