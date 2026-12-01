<?php

namespace App\Services\Notification\Channels;

use App\Contracts\NotificationChannel;
use App\Mail\KosManagerMail;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

class MailChannel implements NotificationChannel
{
    public function name(): string
    {
        return 'mail';
    }

    public function send(Notification $notification, User $user): void
    {
        Mail::to($user->email)->queue(
            new KosManagerMail($notification->title, $notification->message, url('/dashboard'))
        );
    }
}
