<?php

namespace App\Notifications;

use App\Models\CommunityEvent;
use Illuminate\Notifications\Notification;

/**
 * Sent to every other user when an HOA Admin / Facility Staff adds a community event,
 * so residents see it in the bell without having to open the Events calendar.
 */
class CommunityEventPosted extends Notification
{
    public function __construct(public CommunityEvent $event)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'event',
            'event_id' => $this->event->id,
            'message' => "New event: \"{$this->event->title}\" on {$this->event->start_at->format('M j, g:i A')}.",
            'url' => route('community-events.index', [], false),
        ];
    }
}