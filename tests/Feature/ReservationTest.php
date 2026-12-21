<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\Reservation;
use App\Models\ReservationChatMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\MakesUsers;
use Tests\TestCase;

/**
 * Facility reservations: create, read, update, delete, the booking rules,
 * and the staff review (approve or decline).
 */
class ReservationTest extends TestCase
{
    use MakesUsers, RefreshDatabase;

    private Facility $facility;

    protected function setUp(): void
    {
        parent::setUp(); #Inihahanda ang testing environment.
        $this->seedRoles(); #Gumagawa ng required roles.
        $this->facility = $this->makeFacility('Basketball Court'); #Gumagawa ng Basketball Court facility.
    }

    private function day(int $daysAhead = 5): string 
    {
        return now()->addDays($daysAhead)->toDateString();
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([ #Gumagamit ng array_merge() para madaling baguhin ang specific fields.
            'facility_id' => $this->facility->id,
            'reservation_date' => $this->day(),
            'start_time' => '10:00',
            'end_time' => '12:00',
            'purpose' => 'Birthday party',
        ], $overrides);
    }

    private function reservationFor(\App\Models\User $user, string $status = 'Pending', array $overrides = []): Reservation
    {
        $reservation = new Reservation(array_merge([
            'facility_id' => $this->facility->id,
            'reservation_date' => $this->day(),
            'start_time' => '10:00',
            'end_time' => '12:00',
            'purpose' => 'Existing booking',
        ], $overrides));
        $reservation->user_id = $user->id;
        $reservation->status = $status;
        $reservation->save();

        return $reservation;
    }

    // ---------------- Create ----------------

    public function test_a_resident_booking_starts_as_pending(): void
    {
        $resident = $this->makeUser();

        $this->actingAs($resident)
            ->postJson(route('reservations.calendar.store'), $this->payload())
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertDatabaseHas('reservations', [
            'user_id' => $resident->id,
            'facility_id' => $this->facility->id,
            'status' => 'Pending',
        ]);
    }

    public function test_a_staff_booking_is_approved_straight_away(): void
    {
        $staff = $this->makeUser('Facility Staff');

        $this->actingAs($staff)->postJson(route('reservations.calendar.store'), $this->payload())->assertOk();

        $this->assertDatabaseHas('reservations', ['user_id' => $staff->id, 'status' => 'Approved']);
    }

    public function test_status_and_owner_cannot_be_set_from_the_request(): void
    {
        // Mass assignment: the controller sets status and user_id itself
        $resident = $this->makeUser();
        $other = $this->makeUser();

        $this->actingAs($resident)->postJson(route('reservations.calendar.store'), $this->payload([
            'status' => 'Approved',
            'user_id' => $other->id,
        ]))->assertOk();

        $this->assertDatabaseHas('reservations', ['user_id' => $resident->id, 'status' => 'Pending']);
        $this->assertDatabaseMissing('reservations', ['user_id' => $other->id]);
    }

    #[DataProvider('invalidBookings')]
    public function test_invalid_bookings_are_rejected(array $overrides, string $errorField): void
    {
        $this->actingAs($this->makeUser())
            ->postJson(route('reservations.calendar.store'), $this->payload($overrides))
            ->assertStatus(422)
            ->assertJsonValidationErrors($errorField);

        $this->assertDatabaseCount('reservations', 0);
    }

    public static function invalidBookings(): array
    {
        return [
            'no facility' => [['facility_id' => null], 'facility_id'],
            'facility that does not exist' => [['facility_id' => 9999], 'facility_id'],
            'date in the past' => [['reservation_date' => '2020-01-01'], 'reservation_date'],
            'wrong date format' => [['reservation_date' => '12/25/2030'], 'reservation_date'],
            'end before start' => [['start_time' => '12:00', 'end_time' => '10:00'], 'end_time'],
            'end equal to start' => [['start_time' => '10:00', 'end_time' => '10:00'], 'end_time'],
            'before opening time (6:00 AM)' => [['start_time' => '05:00', 'end_time' => '07:00'], 'start_time'],
            'after closing time (10:00 PM)' => [['start_time' => '21:00', 'end_time' => '23:00'], 'start_time'],
        ];
    }

    // ---------------- Booking rules: no double booking ----------------

    public function test_a_time_that_overlaps_an_existing_booking_is_rejected(): void
    {
        $this->reservationFor($this->makeUser(), 'Approved'); // 10:00 to 12:00

        $this->actingAs($this->makeUser())
            ->postJson(route('reservations.calendar.store'), $this->payload(['start_time' => '11:00', 'end_time' => '13:00']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('start_time');
    }

    public function test_a_booking_right_after_another_one_is_allowed(): void
    {
        $this->reservationFor($this->makeUser(), 'Approved'); // ends at 12:00

        $this->actingAs($this->makeUser())
            ->postJson(route('reservations.calendar.store'), $this->payload(['start_time' => '12:00', 'end_time' => '14:00']))
            ->assertOk();
    }

    public function test_the_same_time_is_allowed_for_a_different_facility_or_day(): void
    {
        $this->reservationFor($this->makeUser(), 'Approved');
        $resident = $this->makeUser();

        $this->actingAs($resident)->postJson(route('reservations.calendar.store'), $this->payload([
            'facility_id' => $this->makeFacility('Community House')->id,
        ]))->assertOk();

        $this->actingAs($resident)->postJson(route('reservations.calendar.store'), $this->payload([
            'reservation_date' => $this->day(6),
        ]))->assertOk();
    }

    public function test_a_declined_booking_no_longer_blocks_the_time(): void
    {
        $this->reservationFor($this->makeUser(), 'Declined');

        $this->actingAs($this->makeUser())
            ->postJson(route('reservations.calendar.store'), $this->payload())
            ->assertOk();
    }

    public function test_the_classic_form_also_blocks_an_overlap(): void
    {
        // This route goes through the PreventReservationOverlap middleware first
        $this->reservationFor($this->makeUser(), 'Approved');

        $this->actingAs($this->makeUser())
            ->from(route('reservations.create'))
            ->post(route('reservations.store'), $this->payload(['start_time' => '11:00', 'end_time' => '13:00']))
            ->assertSessionHasErrors('start_time');

        $this->assertDatabaseCount('reservations', 1);
    }

    public function test_the_classic_form_saves_a_valid_request_as_pending(): void
    {
        $resident = $this->makeUser();

        $this->actingAs($resident)
            ->post(route('reservations.store'), $this->payload(['start_time' => '15:00', 'end_time' => '17:00']))
            ->assertRedirect(route('reservations.index'));

        $this->assertDatabaseHas('reservations', ['user_id' => $resident->id, 'status' => 'Pending']);
    }

    // ---------------- Read ----------------

    public function test_the_calendar_feed_lists_the_bookings_of_the_month(): void
    {
        $resident = $this->makeUser();
        $this->reservationFor($resident, 'Approved');

        $feed = $this->actingAs($resident)
            ->getJson(route('reservations.calendar.feed', ['start' => now()->startOfMonth()->toDateString(), 'end' => now()->addMonths(2)->toDateString()]))
            ->assertOk()
            ->json();

        $this->assertSame('reservation', $feed[0]['extendedProps']['type']);
        $this->assertSame('Approved', $feed[0]['extendedProps']['status']);
    }

    // ---------------- Update and delete: only the owner ----------------

    public function test_the_owner_can_edit_a_pending_reservation(): void
    {
        $owner = $this->makeUser();
        $reservation = $this->reservationFor($owner);

        $this->actingAs($owner)
            ->putJson(route('reservations.calendar.update', $reservation), $this->payload(['start_time' => '14:00', 'end_time' => '16:00']))
            ->assertOk();

        $this->assertSame('14:00:00', $reservation->fresh()->start_time);
    }

    public function test_nobody_else_can_edit_or_delete_it(): void
    {
        $reservation = $this->reservationFor($this->makeUser());
        $stranger = $this->makeUser();
        $admin = $this->makeUser('HOA Admin');

        foreach ([$stranger, $admin] as $user) {
            $this->actingAs($user)->putJson(route('reservations.calendar.update', $reservation), $this->payload())->assertForbidden();
            $this->actingAs($user)->deleteJson(route('reservations.calendar.destroy', $reservation))->assertForbidden();
        }

        $this->assertDatabaseHas('reservations', ['id' => $reservation->id]);
    }

    public function test_a_resident_cannot_edit_after_it_was_reviewed(): void
    {
        $owner = $this->makeUser();
        $reservation = $this->reservationFor($owner, 'Approved');

        $this->actingAs($owner)
            ->putJson(route('reservations.calendar.update', $reservation), $this->payload(['purpose' => 'Changed']))
            ->assertForbidden();
    }

    public function test_the_owner_can_delete_their_reservation(): void
    {
        $owner = $this->makeUser();
        $reservation = $this->reservationFor($owner);

        $this->actingAs($owner)->deleteJson(route('reservations.calendar.destroy', $reservation))->assertOk();

        $this->assertDatabaseMissing('reservations', ['id' => $reservation->id]);
    }

    // ---------------- Review by staff ----------------

    public function test_staff_can_approve_a_reservation(): void
    {
        $resident = $this->makeUser();
        $reservation = $this->reservationFor($resident);

        $this->actingAs($this->makeUser('Facility Staff'))
            ->postJson(route('reservations.calendar.review', $reservation), ['action' => 'approve'])
            ->assertOk();

        $this->assertSame('Approved', $reservation->fresh()->status);
    }

    public function test_approving_sends_a_chat_message_and_a_notification_to_the_resident(): void
    {
        $resident = $this->makeUser();
        $staff = $this->makeUser('Facility Staff');
        $reservation = $this->reservationFor($resident);

        $this->actingAs($staff)->postJson(route('reservations.calendar.review', $reservation), ['action' => 'approve']);

        $this->assertDatabaseHas('reservation_chat_messages', ['resident_id' => $resident->id, 'sender_id' => $staff->id]);
        $this->assertStringContainsString('APPROVED', ReservationChatMessage::firstOrFail()->body);

        $this->assertSame(1, $resident->unreadNotifications()->count());
        $this->assertStringContainsString('was approved', $resident->unreadNotifications->first()->data['message']);
    }

    public function test_declining_needs_a_reason_and_saves_it(): void
    {
        $resident = $this->makeUser();
        $reservation = $this->reservationFor($resident);
        $staff = $this->makeUser('HOA Admin');

        $this->actingAs($staff)
            ->postJson(route('reservations.calendar.review', $reservation), ['action' => 'decline', 'message' => ''])
            ->assertStatus(422)
            ->assertJsonValidationErrors('message');
        $this->assertSame('Pending', $reservation->fresh()->status);

        $this->actingAs($staff)
            ->postJson(route('reservations.calendar.review', $reservation), ['action' => 'decline', 'message' => 'Court is under repair.'])
            ->assertOk();

        $reservation->refresh();
        $this->assertSame('Declined', $reservation->status);
        $this->assertSame('Court is under repair.', $reservation->decline_message);
        $this->assertStringContainsString('Reason: Court is under repair.', $resident->unreadNotifications->first()->data['message']);
    }

    public function test_a_reservation_cannot_be_approved_if_the_time_is_taken(): void
    {
        $this->reservationFor($this->makeUser(), 'Approved');
        $waiting = $this->reservationFor($this->makeUser(), 'Pending'); // same time, still pending

        $this->actingAs($this->makeUser('Facility Staff'))
            ->postJson(route('reservations.calendar.review', $waiting), ['action' => 'approve'])
            ->assertStatus(422);

        $this->assertSame('Pending', $waiting->fresh()->status);
    }

    public function test_a_resident_cannot_review_reservations(): void
    {
        $reservation = $this->reservationFor($this->makeUser());

        $this->actingAs($this->makeUser())
            ->postJson(route('reservations.calendar.review', $reservation), ['action' => 'approve'])
            ->assertForbidden();

        $this->assertSame('Pending', $reservation->fresh()->status);
    }

    public function test_staff_cannot_review_their_own_reservation(): void
    {
        $staff = $this->makeUser('Facility Staff');
        $reservation = $this->reservationFor($staff, 'Pending');

        $this->actingAs($staff)
            ->postJson(route('reservations.calendar.review', $reservation), ['action' => 'approve'])
            ->assertForbidden();
    }

    public function test_an_unknown_review_action_is_rejected(): void
    {
        $reservation = $this->reservationFor($this->makeUser());

        $this->actingAs($this->makeUser('HOA Admin'))
            ->postJson(route('reservations.calendar.review', $reservation), ['action' => 'delete-everything'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('action');
    }
}