<?php

namespace Tests\Unit;

use App\Models\Complaint;
use App\Models\Facility;
use App\Models\Reservation;
use App\Models\User;
use App\Notifications\ComplaintStatusChanged;
use App\Notifications\ReservationReviewed;
use Tests\TestCase;

/**
 * The notification classes only build a message from a model, so they can be
 * tested without saving anything to the database.
 */
class NotificationMessagesTest extends TestCase
{
    public function test_only_the_database_channel_is_used_for_now(): void
    {
        // Email or SMS would be added to via() later, and this test would then change
        $this->assertSame(['database'], (new ComplaintStatusChanged(new Complaint()))->via(new User()));
    }

    public function test_complaint_message_names_the_complaint_and_the_new_status(): void
    {
        $complaint = (new Complaint())->forceFill(['id' => 12, 'title' => 'Broken street light', 'status' => 'Resolved']);

        $data = (new ComplaintStatusChanged($complaint))->toArray(new User());

        $this->assertSame('complaint', $data['kind']);
        $this->assertSame('Your complaint "Broken street light" is now Resolved.', $data['message']);
        $this->assertSame('/complaints/12', $data['url']); // a path inside the site, never a full URL
    }

    public function test_an_approved_reservation_message(): void
    {
        $data = (new ReservationReviewed($this->reservation('Approved')))->toArray(new User());

        $this->assertSame('reservation', $data['kind']);
        $this->assertStringContainsString('Community House', $data['message']);
        $this->assertStringContainsString('Dec 20, 2026', $data['message']);
        $this->assertStringContainsString('2:00 PM-5:00 PM', $data['message']);
        $this->assertStringContainsString('was approved', $data['message']);
    }

    public function test_a_declined_reservation_message_includes_the_reason(): void
    {
        $reservation = $this->reservation('Declined', 'The court is under repair.');

        $data = (new ReservationReviewed($reservation))->toArray(new User());

        $this->assertStringContainsString('was declined', $data['message']);
        $this->assertStringContainsString('Reason: The court is under repair.', $data['message']);
    }

    public function test_a_declined_reservation_without_a_reason_has_no_reason_text(): void
    {
        $data = (new ReservationReviewed($this->reservation('Declined')))->toArray(new User());

        $this->assertStringNotContainsString('Reason:', $data['message']);
    }

    private function reservation(string $status, ?string $declineMessage = null): Reservation
    {
        $reservation = (new Reservation())->forceFill([
            'id' => 5,
            'facility_id' => 1,
            'reservation_date' => '2026-12-20',
            'start_time' => '14:00:00',
            'end_time' => '17:00:00',
            'status' => $status,
            'decline_message' => $declineMessage,
        ]);
        $reservation->setRelation('facility', (new Facility())->forceFill(['name' => 'Community House']));

        return $reservation;
    }
}