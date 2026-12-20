<?php

namespace App\Notifications;

use App\Models\Complaint;
use Illuminate\Notifications\Notification;

/**
 * Sent to every HOA Admin when a resident files a new complaint,
 * so the admin sees it in the bell without opening the Complaints page.
 */
class ComplaintSubmitted extends Notification
{
    public function __construct(public Complaint $complaint)
    {
    }

    /**
     * Stored in the database (the bell), same as the other notifications.
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'complaint',
            'complaint_id' => $this->complaint->id,
            'message' => "New complaint: \"{$this->complaint->title}\" from {$this->complaint->user->name}.",
            'url' => route('complaints.show', $this->complaint, false),
        ];
    }
}