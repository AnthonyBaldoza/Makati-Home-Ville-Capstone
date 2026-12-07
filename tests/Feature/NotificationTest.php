<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\User;
use App\Notifications\ComplaintStatusChanged;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Concerns\MakesUsers;
use Tests\TestCase;

/**
 * The bell: a resident is told when their complaint changes status,
 * and can only ever read their own notifications.
 */
class NotificationTest extends TestCase
{
    use MakesUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    private function complaintBy(User $user): Complaint
    {
        return $user->complaints()->create(['title' => 'Leaking pipe', 'description' => 'Near the gate.']);
    }

    // ---------------- When a notification is created ----------------

    public function test_changing_the_status_notifies_the_resident_who_filed_it(): void
    {
        $resident = $this->makeUser();
        $complaint = $this->complaintBy($resident);

        $this->actingAs($this->makeUser('HOA Admin'))
            ->put(route('complaints.status', $complaint), ['status' => 'Resolved']);

        $this->assertSame(1, $resident->unreadNotifications()->count());
        $this->assertSame(
            'Your complaint "Leaking pipe" is now Resolved.',
            $resident->unreadNotifications->first()->data['message']
        );
    }

    public function test_saving_the_same_status_again_does_not_notify(): void
    {
        $resident = $this->makeUser();
        $complaint = $this->complaintBy($resident); // already Pending

        $this->actingAs($this->makeUser('HOA Admin'))
            ->put(route('complaints.status', $complaint), ['status' => 'Pending']);

        $this->assertSame(0, $resident->notifications()->count());
    }

    public function test_the_admin_is_not_notified_about_their_own_complaint(): void
    {
        $admin = $this->makeUser('HOA Admin');
        $complaint = $this->complaintBy($admin);

        $this->actingAs($admin)->put(route('complaints.status', $complaint), ['status' => 'Resolved']);

        $this->assertSame(0, $admin->notifications()->count());
    }

    // ---------------- The bell and the list ----------------

    public function test_the_bell_shows_how_many_are_unread(): void
    {
        $resident = $this->makeUser();
        $resident->notify(new ComplaintStatusChanged($this->complaintBy($resident)));
        $resident->notify(new ComplaintStatusChanged($this->complaintBy($resident)));

        $this->actingAs($resident)->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Notifications: 2 unread');
    }

    public function test_the_bell_has_no_badge_when_everything_is_read(): void
    {
        $this->actingAs($this->makeUser())->get(route('notifications.index'))
            ->assertOk()
            ->assertDontSee('bell-count');
    }

    // ---------------- Reading ----------------

    public function test_opening_a_notification_marks_it_read_and_goes_to_the_complaint(): void
    {
        $resident = $this->makeUser();
        $complaint = $this->complaintBy($resident);
        $resident->notify(new ComplaintStatusChanged($complaint));
        $notification = $resident->unreadNotifications->first();

        $this->actingAs($resident)
            ->post(route('notifications.read', $notification->id))
            ->assertRedirect(route('complaints.show', $complaint));

        $this->assertNotNull($notification->fresh()->read_at);
        $this->assertSame(0, $resident->unreadNotifications()->count());
    }

    public function test_mark_all_as_read(): void
    {
        $resident = $this->makeUser();
        $complaint = $this->complaintBy($resident);
        $resident->notify(new ComplaintStatusChanged($complaint));
        $resident->notify(new ComplaintStatusChanged($complaint));

        $this->actingAs($resident)->post(route('notifications.read-all'))->assertRedirect();

        $this->assertSame(0, $resident->unreadNotifications()->count());
    }

    public function test_one_user_cannot_read_anothers_notification(): void
    {
        $owner = $this->makeUser();
        $owner->notify(new ComplaintStatusChanged($this->complaintBy($owner)));
        $notification = $owner->unreadNotifications->first();

        $this->actingAs($this->makeUser())
            ->post(route('notifications.read', $notification->id))
            ->assertNotFound(); // looked up through the user's own notifications

        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_mark_all_does_not_touch_other_peoples_notifications(): void
    {
        $owner = $this->makeUser();
        $owner->notify(new ComplaintStatusChanged($this->complaintBy($owner)));

        $this->actingAs($this->makeUser())->post(route('notifications.read-all'));

        $this->assertSame(1, $owner->unreadNotifications()->count());
    }

    public function test_a_stored_url_that_leaves_the_site_is_never_followed(): void
    {
        // Protection against an open redirect: only paths that start with a single "/" are followed
        $resident = $this->makeUser();
        $id = (string) Str::uuid();
        DB::table('notifications')->insert([
            'id' => $id,
            'type' => 'test',
            'notifiable_type' => User::class,
            'notifiable_id' => $resident->id,
            'data' => json_encode(['message' => 'x', 'url' => 'https://evil.example/phish']),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($resident)
            ->post(route('notifications.read', $id))
            ->assertRedirect(route('notifications.index'));
    }
}