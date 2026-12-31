<?php

namespace Tests\Feature;

use App\Models\CommunityEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesUsers;
use Tests\TestCase;

/**
 * When staff post a community event, residents are notified and can see it on the feed and on their home page.
 */
class CommunityEventNotificationTest extends TestCase
{
    use MakesUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    private function payload(): array
    {
        return [
            'title' => 'Barangay Cleanup',
            'type' => 'cleanup',
            'start_at' => now()->addDays(3)->setTime(9, 0)->format('Y-m-d\TH:i'),
            'end_at' => now()->addDays(3)->setTime(11, 0)->format('Y-m-d\TH:i'),
        ];
    }

    public function test_posting_an_event_notifies_residents_but_not_the_poster(): void
    {
        $admin = $this->makeUser('HOA Admin');
        $resident = $this->makeUser();

        $this->actingAs($admin)->postJson('/community-events', $this->payload())->assertSuccessful();

        $this->assertSame(1, $resident->unreadNotifications()->count());
        $this->assertStringContainsString('Barangay Cleanup', $resident->unreadNotifications->first()->data['message']);
        $this->assertSame(0, $admin->unreadNotifications()->count());
    }

    public function test_resident_sees_the_new_event_in_the_feed_and_on_home(): void
    {
        $admin = $this->makeUser('HOA Admin');
        $resident = $this->makeUser();

        $this->actingAs($admin)->postJson('/community-events', $this->payload())->assertSuccessful();

        $this->actingAs($resident)->getJson(route('community-events.feed'))
            ->assertOk()
            ->assertJsonFragment(['title' => 'Barangay Cleanup']);

        $this->actingAs($resident)->get('/')
            ->assertOk()
            ->assertSee('Barangay Cleanup');
    }

    public function test_resident_cannot_post_an_event_and_nobody_is_notified(): void
    {
        $resident = $this->makeUser();
        $other = $this->makeUser();

        $this->actingAs($resident)->postJson('/community-events', $this->payload())->assertForbidden();

        $this->assertSame(0, $other->unreadNotifications()->count());
        $this->assertSame(0, CommunityEvent::count());
    }
}