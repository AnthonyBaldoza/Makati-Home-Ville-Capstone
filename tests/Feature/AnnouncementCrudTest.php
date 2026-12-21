<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Attachment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MakesUploads;
use Tests\Concerns\MakesUsers;
use Tests\TestCase;

/**
 * Announcements are the first core entity: full create, read, update, delete.
 * Only the HOA Admin can write; every logged-in user can read.
 */
class AnnouncementCrudTest extends TestCase
{
    use MakesUploads, MakesUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp(); #prepares Laravel testing
        $this->seedRoles(); #creates the required roles.
        Storage::fake('local'); // uploads go to a temporary folder, not storage/app/private
    }

    private function announcement(array $attributes = []): Announcement #nagawa ng sample announcement
    {
        $author = $this->makeUser('HOA Admin');

        return $author->announcements()->create(array_merge(
            ['title' => 'Water interruption', 'body' => 'No water on Saturday morning.'],
            $attributes
        ));
    }

    // ---------------- Create ----------------

    public function test_the_admin_can_post_an_announcement(): void
    {
        $admin = $this->makeUser('HOA Admin');

        $this->actingAs($admin) #nag sisismulate na naka login na admin 
            ->post(route('announcements.store'), ['title' => 'Clean-up drive', 'body' => 'Bring gloves.'])
            ->assertRedirect(route('announcements.index')) #chineccheck natin kung na redirect nma sa may annoucment list 
            ->assertSessionHas('success');

        $this->assertDatabaseHas('announcements', [ #Tine-test din kung talagang na-save ang announcement sa database at tama ang author.
            'title' => 'Clean-up drive',
            'user_id' => $admin->id, // the author is the logged-in user
        ]);
    }

    public function test_the_author_cannot_be_forged_through_the_form(): void
    {
        // Mass assignment: user_id is not fillable, and the controller only passes title and body
        $admin = $this->makeUser('HOA Admin');
        $other = $this->makeUser('Resident');

        $this->actingAs($admin)->post(route('announcements.store'), [
            'title' => 'Fake author',
            'body' => 'Text',
            'user_id' => $other->id,
        ]);

        $this->assertDatabaseHas('announcements', ['title' => 'Fake author', 'user_id' => $admin->id]);
    }

    public function test_title_and_body_are_required(): void
    {
        $admin = $this->makeUser('HOA Admin');

        $this->actingAs($admin)
            ->post(route('announcements.store'), ['title' => '', 'body' => ''])
            ->assertSessionHasErrors(['title', 'body']); #Chine-check kung may validation errors sa parehong fields.

        $this->assertDatabaseCount('announcements', 0);
    }

    public function test_the_title_has_a_maximum_length(): void
    {
        $admin = $this->makeUser('HOA Admin');

        $this->actingAs($admin)
            ->post(route('announcements.store'), ['title' => str_repeat('a', 151), 'body' => 'Text']) #gumagawa ng 151 letters na a
            ->assertSessionHasErrors('title');
    }

    // ---------------- Read ----------------

    public function test_a_resident_can_read_the_list_and_a_single_announcement(): void
    {
        $announcement = $this->announcement();
        $resident = $this->makeUser('Resident');

        $this->actingAs($resident)->get(route('announcements.index'))
            ->assertOk()
            ->assertSee('Water interruption');

        $this->actingAs($resident)->get(route('announcements.show', $announcement)) #binubuksan ang specific announcement 
            ->assertOk()
            ->assertSee('No water on Saturday morning.');
    }

    public function test_a_missing_announcement_is_a_404(): void
    {
        $this->actingAs($this->makeUser())->get(route('announcements.show', 9999))->assertNotFound(); #HTTP 404.
    }

    // ---------------- Update ----------------

    public function test_the_admin_can_edit_an_announcement(): void
    {
        $announcement = $this->announcement();
        $admin = $this->makeUser('HOA Admin');

        $this->actingAs($admin)
            ->put(route('announcements.update', $announcement), ['title' => 'Updated title', 'body' => 'Updated body'])
            ->assertRedirect(route('announcements.show', $announcement));

        $this->assertDatabaseHas('announcements', ['id' => $announcement->id, 'title' => 'Updated title']); #Chine-check kung na-update talaga ang record.
    }

    // ---------------- Delete ----------------

    public function test_the_admin_can_delete_an_announcement(): void
    {
        $announcement = $this->announcement();

        $this->actingAs($this->makeUser('HOA Admin'))
            ->delete(route('announcements.destroy', $announcement))
            ->assertRedirect(route('announcements.index'));

        $this->assertDatabaseMissing('announcements', ['id' => $announcement->id]); #upang ma-verify na matagumpay na nabura ang announcement record pagkatapos ng DELETE request.
    }

    public function test_deleting_an_announcement_also_removes_its_attachments(): void
    {
        $admin = $this->makeUser('HOA Admin');

        $this->actingAs($admin)->post(route('announcements.store'), [
            'title' => 'With photo',
            'body' => 'See the photo.',
            'media' => [UploadedFile::fake()->image('notice.jpg', 300, 300)],
        ]);

        $announcement = Announcement::firstOrFail(); #Kinukuha ang announcement mula database
        $attachment = $announcement->attachments()->firstOrFail(); #Kinukuha ang related attachment.
        $this->assertTrue(Storage::disk('local')->exists($attachment->path)); #Chine-check kung existing ang physical file bago mag-delete.

        $this->actingAs($admin)->delete(route('announcements.destroy', $announcement));

        $this->assertDatabaseMissing('attachments', ['id' => $attachment->id]); #chinecheck kung nabura na ang attachment sa may datbase 
        $this->assertFalse(Storage::disk('local')->exists($attachment->path));              // and the file is removed too
    }

    // ---------------- Who is allowed ----------------

    public function test_a_resident_cannot_write_announcements(): void
    {
        $announcement = $this->announcement();
        $resident = $this->makeUser('Resident');

        $this->actingAs($resident)->get(route('announcements.create'))->assertForbidden();
        $this->actingAs($resident)->post(route('announcements.store'), ['title' => 'x', 'body' => 'y'])->assertForbidden();
        $this->actingAs($resident)->get(route('announcements.edit', $announcement))->assertForbidden();
        $this->actingAs($resident)->put(route('announcements.update', $announcement), ['title' => 'x', 'body' => 'y'])->assertForbidden();
        $this->actingAs($resident)->delete(route('announcements.destroy', $announcement))->assertForbidden();

        $this->assertDatabaseHas('announcements', ['id' => $announcement->id, 'title' => 'Water interruption']);
    }

    public function test_facility_staff_cannot_write_announcements_either(): void
    {
        $staff = $this->makeUser('Facility Staff');

        $this->actingAs($staff)->post(route('announcements.store'), ['title' => 'x', 'body' => 'y'])->assertForbidden();
    }

    // ---------------- Uploads ----------------

    public function test_an_image_attachment_is_saved_with_its_details(): void
    {
        $admin = $this->makeUser('HOA Admin');
        $photo = UploadedFile::fake()->image('road.png', 400, 300);

        $this->actingAs($admin)->post(route('announcements.store'), [
            'title' => 'Road works',
            'body' => 'Expect delays.',
            'media' => [$photo],
        ])->assertRedirect(route('announcements.index'));

        $attachment = Attachment::firstOrFail(); #Kinukuha ang saved attachment record.
 
        $this->assertSame('road.png', $attachment->original_name);
        $this->assertSame('image/png', $attachment->mime_type);
        $this->assertNotSame('road.png', basename($attachment->path)); // stored under a random name
        $this->assertTrue(Storage::disk('local')->exists($attachment->path)); #Chine-check kung existing ang uploaded file.
    }

    public function test_a_file_that_is_not_an_image_or_video_is_rejected(): void
    {
        $admin = $this->makeUser('HOA Admin');
        $script = $this->phpFileDisguisedAsImage();

        $this->actingAs($admin)->post(route('announcements.store'), [
            'title' => 'Bad file',
            'body' => 'Text',
            'media' => [$script],
        ])->assertSessionHasErrors('media.0');

        // The extension says jpg, but the content is PHP, so the content check catches it
        $this->assertDatabaseCount('announcements', 0);
        $this->assertDatabaseCount('attachments', 0);
    }

    public function test_at_most_five_files_can_be_attached(): void
    {
        $admin = $this->makeUser('HOA Admin');
        $files = array_map(fn ($i) => UploadedFile::fake()->image("p{$i}.jpg", 100, 100), range(1, 6));

        $this->actingAs($admin)->post(route('announcements.store'), [
            'title' => 'Too many',
            'body' => 'Text',
            'media' => $files,
        ])->assertSessionHasErrors('media');
    }

    public function test_a_file_over_20_mb_is_rejected(): void
    {
        $admin = $this->makeUser('HOA Admin');
        $big = UploadedFile::fake()->create('clip.mp4', 20481, 'video/mp4'); // size is in KB

        $this->actingAs($admin)->post(route('announcements.store'), [
            'title' => 'Too big',
            'body' => 'Text',
            'media' => [$big],
        ])->assertSessionHasErrors('media.0');
    }
}