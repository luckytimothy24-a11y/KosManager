<?php

namespace App\Services\Notification;

use App\Contracts\NotificationChannel;
use App\Services\Notification\Channels\MailChannel;
use App\Services\Notification\Channels\PushChannel;
use App\Services\Notification\Channels\WhatsAppChannel;

class ChannelManager
{
    /**
     * @return array<string, NotificationChannel>
     */
    public function channels(): array
    {
        $map = [
            'mail' => new MailChannel,
            'push' => new PushChannel,
            'whatsapp' => new WhatsAppChannel,
        ];

        $active = (array) config('notifications.channels', ['mail', 'push']);

        $result = [];
        foreach ($active as $name) {
            $name = trim((string) $name);
            if (isset($map[$name])) {
                $result[$name] = $map[$name];
            }
        }

        return $result;
    }
}
