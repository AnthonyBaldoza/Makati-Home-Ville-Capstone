<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class NewChatMessage extends Notification
{
    public function __construct(public string $senderName, public int $residentId)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'chat',
            'resident_id' => $this->residentId,
            'message' => "New message from {$this->senderName}.",
            'url' => '/?chat='.$this->residentId,
        ];
    }
}
