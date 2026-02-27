<?php

namespace App\Services;

use App\Events\NewNotification;
use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;

class NotificationService
{
    public function sendToUser(User $user, string $title, string $body, string $type = 'general', array $data = []): void
    {
        $notification = $user->notifications()->create([
            'id' => \Illuminate\Support\Str::uuid(),
            'type' => $type,
            'data' => array_merge(['title' => $title, 'body' => $body], $data),
        ]);

        broadcast(new NewNotification($user->id, $notification->toArray()))->toOthers();
    }

    public function markAsRead(DatabaseNotification $notification): void
    {
        $notification->markAsRead();
    }

    public function markAllRead(User $user): void
    {
        $user->unreadNotifications->markAsRead();
    }
}
