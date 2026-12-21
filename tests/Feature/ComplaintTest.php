<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MakesUploads;
use Tests\Concerns\MakesUsers;
use Tests\TestCase;

/**
 * Complaints are the second core entity. A resident files and reads their own
 * complaints; only the HOA Admin sees all of them and changes the status.
 */
class ComplaintTest extends TestCase
{
    use MakesUploads, MakesUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        Storage::fake('local');
    }

    private function complaintBy(User $user, array $attributes = []): Complaint
    {
        return $user->complaints()->create(array_merge(
            ['title' => 'Broken street light', 'description' => 'The light on Block 4 is off.'],
            $attributes
        ));
    }

    // ---------------- Create ----------------

    public function test_a_resident_can_file_a_complaint(): void
    {
        $resident = $this->makeUser();

        $this->actingAs($resident)
            ->post(route('complaints.store'), ['title' => 'Noise', 'description' => 'Loud music at night.'])
            ->assertRedirect(route('complaints.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('complaints', [
            'title' => 'Noise',
            'user_id' => $resident->id,
            'status' => 'Pending', // every new complaint starts as Pending
        ]);
    }

    public function test_the_status_and_owner_cannot_be_set_from_the_form(): void
    {
        // Mass assignment: only title and description are fillable
        $resident = $this->makeUser();
        $other = $this->makeUser();

        $this->actingAs($resident)->post(route('complaints.store'), [
            'title' => 'Sneaky',
            'description' => 'Trying to skip the queue.',
            'status' => 'Resolved',
            'user_id' => $other->id,
        ]);

        $this->assertDatabaseHas('complaints', [
            'title' => 'Sneaky',
            'status' => 'Pending',
            'user_id' => $resident->id,
        ]);
    }

    public function test_title_and_description_are_required(): void
    {
        $this->actingAs($this->makeUser())
            ->post(route('complaints.store'), ['title' => '', 'description' => ''])
            ->assertSessionHasErrors(['title', 'description']);

        $this->assertDatabaseCount('complaints', 0);
    }

    // ---------------- Read: who sees what ----------------

    public function test_a_resident_only_sees_their_own_complaints(): void
    {
        $resident = $this->makeUser();
        $neighbour = $this->makeUser();
        $this->complaintBy($resident, ['title' => 'My own complaint']);
        $this->complaintBy($neighbour, ['title' => 'Neighbour complaint']);

        $this->actingAs($resident)->get(route('complaints.index'))
            ->assertOk()
            ->assertSee('My own complaint')
            ->assertDontSee('Neighbour complaint');
    }

    public function test_the_admin_sees_every_complaint(): void
    {
        $this->complaintBy($this->makeUser(), ['title' => 'First complaint']);
        $this->complaintBy($this->makeUser(), ['title' => 'Second complaint']);

        $this->actingAs($this->makeUser('HOA Admin'))->get(route('complaints.index'))
            ->assertOk()
            ->assertSee('First complaint')
            ->assertSee('Second complaint');
    }

    public function test_a_resident_cannot_open_another_residents_complaint(): void
    {
        $complaint = $this->complaintBy($this->makeUser());

        $this->actingAs($this->makeUser())->get(route('complaints.show', $complaint))->assertForbidden();
    }

    public function test_the_owner_and_the_admin_can_open_a_complaint(): void
    {
        $owner = $this->makeUser();
        $complaint = $this->complaintBy($owner);

        $this->actingAs($owner)->get(route('complaints.show', $complaint))->assertOk()->assertSee('Broken street light');
        $this->actingAs($this->makeUser('HOA Admin'))->get(route('complaints.show', $complaint))->assertOk();
    }

    // ---------------- Update the status ----------------

    public function test_the_admin_can_change_the_status(): void
    {
        $complaint = $this->complaintBy($this->makeUser());

        $this->actingAs($this->makeUser('HOA Admin'))
            ->put(route('complaints.status', $complaint), ['status' => 'In Progress'])
            ->assertRedirect(route('complaints.show', $complaint));

        $this->assertSame('In Progress', $complaint->fresh()->status);
    }

    public function test_an_invalid_status_is_rejected(): void
    {
        $complaint = $this->complaintBy($this->makeUser());

        $this->actingAs($this->makeUser('HOA Admin'))
            ->put(route('complaints.status', $complaint), ['status' => 'Deleted'])
            ->assertSessionHasErrors('status');

        $this->assertSame('Pending', $complaint->fresh()->status); #kumukuha ng bagong version ng model mula sa database.   
    }

    public function test_residents_and_facility_staff_cannot_change_the_status(): void
    {
        $owner = $this->makeUser();
        $complaint = $this->complaintBy($owner);

        $this->actingAs($owner)->put(route('complaints.status', $complaint), ['status' => 'Resolved'])->assertForbidden();
        $this->actingAs($this->makeUser('Facility Staff'))
            ->put(route('complaints.status', $complaint), ['status' => 'Resolved'])->assertForbidden();

        $this->assertSame('Pending', $complaint->fresh()->status);
    }

    // ---------------- Attachments are private ----------------

    private function complaintWithPhoto(User $owner): Complaint
    {
        $this->actingAs($owner)->post(route('complaints.store'), [
            'title' => 'With photo',
            'description' => 'See the picture.',
            'media' => [UploadedFile::fake()->image('leak.jpg', 300, 300)],
        ])->assertRedirect();

        return Complaint::where('title', 'With photo')->firstOrFail();
    }

    public function test_a_complaint_photo_is_saved_in_a_folder_for_that_complaint(): void
    {
        $complaint = $this->complaintWithPhoto($this->makeUser());
        $attachment = $complaint->attachments()->firstOrFail();

        $this->assertStringStartsWith("complaints/{$complaint->id}/", $attachment->path);
        $this->assertTrue(Storage::disk('local')->exists($attachment->path)); #Chine-check kung talagang na-save ang file.
    }

    public function test_only_the_owner_and_the_admin_can_download_a_complaint_photo(): void
    {
        $owner = $this->makeUser();
        $attachment = $this->complaintWithPhoto($owner)->attachments()->firstOrFail();

        $this->actingAs($owner)->get(route('attachments.show', $attachment))->assertOk();
        $this->actingAs($this->makeUser('HOA Admin'))->get(route('attachments.show', $attachment))->assertOk();
        $this->actingAs($this->makeUser())->get(route('attachments.show', $attachment))->assertForbidden();
    }

    public function test_a_guest_cannot_download_a_photo(): void
    {
        $attachment = $this->complaintWithPhoto($this->makeUser())->attachments()->firstOrFail();

        /** @var \Illuminate\Contracts\Auth\StatefulGuard $guard */
        $guard = auth()->guard();
        $guard->logout();
        $this->get(route('attachments.show', $attachment))->assertRedirect('/login');
    }

    public function test_a_php_file_renamed_to_jpg_is_rejected(): void
    {
        $this->actingAs($this->makeUser())->post(route('complaints.store'), [
            'title' => 'Bad upload',
            'description' => 'Text',
            'media' => [$this->phpFileDisguisedAsImage()],
        ])->assertSessionHasErrors('media.0');

        $this->assertDatabaseCount('complaints', 0); // the whole request is refused, nothing half-saved
    }
}