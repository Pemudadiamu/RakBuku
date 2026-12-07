<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\User;

class NotificationService
{
    public function notify(User $user, string $type, string $title, string $message, ?string $url = null): AppNotification
    {
        return AppNotification::create([
            'user_id' => $user->id,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'url' => $url,
        ]);
    }

    public function notifyAdmins(string $type, string $title, string $message, ?string $url = null): void
    {
        User::where('is_admin', true)->get()->each(function (User $admin) use ($type, $title, $message, $url) {
            $this->notify($admin, $type, $title, $message, $url);
        });
    }
}
