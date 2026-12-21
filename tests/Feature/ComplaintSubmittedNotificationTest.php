<?php

namespace Tests\Feature;

use App\Notifications\ComplaintSubmitted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesUsers;
use Tests\TestCase;

/**
 * When a resident files a complaint, every HOA Admin gets a bell notification.
 */
class ComplaintSubmittedNotificationTest extends TestCase
{
    use MakesUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp(); 
        $this->seedRoles(); 
    }

    public function test_filing_a_complaint_notifies_every_hoa_admin(): void
    {
        $resident = $this->makeUser();
        $adminOne = $this->makeUser('HOA Admin');
        $adminTwo = $this->makeUser('HOA Admin');

        $this->actingAs($resident)->post(route('complaints.store'), [
            'title' => 'Broken streetlight',
            'description' => 'Near block 4.',
        ])->assertRedirect(route('complaints.index')); #Chine-check kung pagkatapos ng submission ay nire-redirect sa complaints list.

        foreach ([$adminOne, $adminTwo] as $admin) {
            $this->assertSame(1, $admin->unreadNotifications()->count());
            $this->assertSame(
                'New complaint: "Broken streetlight" from '.$resident->name.'.',
                $admin->unreadNotifications->first()->data['message']
            );
        }
    }

    public function test_the_admin_notification_opens_that_complaint(): void
    {
        $resident = $this->makeUser();
        $admin = $this->makeUser('HOA Admin');

        $this->actingAs($resident)->post(route('complaints.store'), [
            'title' => 'Noise',
            'description' => 'Late at night.',
        ]);

        $notification = $admin->unreadNotifications->first(); #Kinukuha ang unang unread notification ng Admin.

        $this->actingAs($admin)
            ->post(route('notifications.read', $notification->id))
            ->assertRedirect($notification->data['url']);
    }

    public function test_residents_and_staff_are_not_notified_of_new_complaints(): void
    {
        $resident = $this->makeUser();
        $otherResident = $this->makeUser();
        $staff = $this->makeUser('Facility Staff');
        $this->makeUser('HOA Admin');

        $this->actingAs($resident)->post(route('complaints.store'), [
            'title' => 'Trash',
            'description' => 'Not collected.',
        ]);

        $this->assertSame(0, $resident->notifications()->count());
        $this->assertSame(0, $otherResident->notifications()->count());
        $this->assertSame(0, $staff->notifications()->count());
    }

    public function test_an_admin_who_files_a_complaint_is_not_notified_about_it(): void
    {
        $admin = $this->makeUser('HOA Admin');
        $otherAdmin = $this->makeUser('HOA Admin');

        $this->actingAs($admin)->post(route('complaints.store'), [
            'title' => 'Gate',
            'description' => 'Broken.',
        ]);

        $this->assertSame(0, $admin->notifications()->count());
        $this->assertSame(1, $otherAdmin->notifications()->count());
    }

    public function test_an_invalid_complaint_sends_no_notification(): void
    {
        $this->makeUser('HOA Admin');

        $this->actingAs($this->makeUser())
            ->post(route('complaints.store'), ['title' => '', 'description' => ''])
            ->assertSessionHasErrors(['title', 'description']);

        $this->assertDatabaseCount('notifications', 0);
    }
}