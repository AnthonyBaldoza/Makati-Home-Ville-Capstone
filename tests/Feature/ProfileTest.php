<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\MakesUploads;
use Tests\Concerns\MakesUsers;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use MakesUploads, MakesUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        Storage::fake('local'); 
    }

    private function form(array $overrides = []): array #Gumagawa ng reusable profile form data.
    {
        return array_merge([ 
            'name' => 'Maria Santos', 
            'block' => '4',
            'lot' => '12',
            'mobile_number' => '09171234567',
        ], $overrides);
    }

    public function test_a_user_can_update_their_details(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->put(route('profile.update'), $this->form())
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Maria Santos', 'mobile_number' => '09171234567']);
    }

    public function test_email_and_role_cannot_be_changed_from_the_profile(): void
    {
        $user = $this->makeUser('Resident', ['email' => 'maria@example.com']);
        $adminRoleId = $this->makeUser('HOA Admin')->role_id;

        $this->actingAs($user)->put(route('profile.update'), $this->form([
            'email' => 'hacker@example.com',
            'role_id' => $adminRoleId,
        ]));

        $user->refresh(); #reload
        $this->assertSame('maria@example.com', $user->email);
        $this->assertSame('Resident', $user->role->name);
    }

    #[DataProvider('invalidDetails')] 
    public function test_invalid_details_are_rejected(array $overrides, string $errorField): void 
    {
        $this->actingAs($this->makeUser())->put(route('profile.update'), $this->form($overrides))
            ->assertSessionHasErrors($errorField); #check kung may validation error 
    }

    public static function invalidDetails(): array
    {
        return [
            'empty name' => [['name' => ''], 'name'],
            'name too long' => [['name' => str_repeat('a', 51)], 'name'],
            'bad mobile number' => [['mobile_number' => '12345'], 'mobile_number'],
            'resident without block' => [['block' => ''], 'block'],
        ];
    }

    public function test_the_mobile_number_must_be_unique_but_you_can_keep_your_own(): void
    {
        $this->makeUser('Resident', ['mobile_number' => '09170000001']);
        $me = $this->makeUser('Resident', ['mobile_number' => '09170000002']);

        $this->actingAs($me)->put(route('profile.update'), $this->form(['mobile_number' => '09170000001']))
            ->assertSessionHasErrors('mobile_number');

        $this->actingAs($me)->put(route('profile.update'), $this->form(['mobile_number' => '09170000002']))
            ->assertSessionHasNoErrors();
    }

    // ---------------- Profile picture ----------------

    public function test_a_valid_picture_is_stored_on_the_private_disk_under_a_random_name(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->put(route('profile.update'), $this->form([
            'avatar' => UploadedFile::fake()->image('my face.png', 300, 300),
        ]))->assertSessionHasNoErrors();

        $path = $user->fresh()->avatar_path; #kinukuha and update avatar path sa database

        $this->assertStringStartsWith("avatars/{$user->id}/", $path); #chinecheck kung nasa tamang specific folder naba ang avatar
        $this->assertStringNotContainsString('my face', $path); // the client's file name is never used
        $this->assertTrue(Storage::disk('local')->exists($path)); #chinecheck kung existing yung physical image sa fake storage
    }

    public function test_a_new_picture_replaces_and_deletes_the_old_one(): void
    {
        $user = $this->makeUser();
        $this->actingAs($user)->put(route('profile.update'), $this->form(['avatar' => UploadedFile::fake()->image('a.png', 200, 200)]));
        $oldPath = $user->fresh()->avatar_path; #Ini-store ang original avatar path.

        $this->actingAs($user)->put(route('profile.update'), $this->form(['avatar' => UploadedFile::fake()->image('b.png', 200, 200)]));

        $this->assertNotSame($oldPath, $user->fresh()->avatar_path); #Chine-check kung nagbago ang avatar path.
        $this->assertFalse(Storage::disk('local')->exists($oldPath)); #Chine-check kung nabura ang lumang physical file.
    }

    public function test_the_picture_can_be_removed(): void
    {
        $user = $this->makeUser();
        $this->actingAs($user)->put(route('profile.update'), $this->form(['avatar' => UploadedFile::fake()->image('a.png', 200, 200)]));
        $path = $user->fresh()->avatar_path; #Ini-store ang file path.

        $this->actingAs($user)->put(route('profile.update'), $this->form(['remove_avatar' => '1']));

        $this->assertNull($user->fresh()->avatar_path); #expected na dapat wala na yung avatar
        $this->assertFalse(Storage::disk('local')->exists($path));
    }

    public function test_a_php_file_renamed_to_jpg_is_rejected(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->put(route('profile.update'), $this->form(['avatar' => $this->phpFileDisguisedAsImage()]))
            ->assertSessionHasErrors('avatar');

        $this->assertNull($user->fresh()->avatar_path);
    }

    public function test_a_picture_over_2_mb_is_rejected(): void
    {
        $this->actingAs($this->makeUser())->put(route('profile.update'), $this->form([
            'avatar' => UploadedFile::fake()->image('big.jpg', 500, 500)->size(2049),
        ]))->assertSessionHasErrors('avatar');
    }

    public function test_a_tiny_picture_is_rejected(): void
    {
        $this->actingAs($this->makeUser())->put(route('profile.update'), $this->form([
            'avatar' => UploadedFile::fake()->image('tiny.png', 20, 20),
        ]))->assertSessionHasErrors('avatar');
    }

    public function test_the_picture_is_served_only_to_logged_in_users(): void
    {
        $user = $this->makeUser();
        $this->actingAs($user)->put(route('profile.update'), $this->form(['avatar' => UploadedFile::fake()->image('a.png', 200, 200)]));

        $this->actingAs($this->makeUser())->get(route('avatars.show', $user))->assertOk();

        Auth::logout();
        $this->get(route('avatars.show', $user))->assertRedirect('/login');
    }

    public function test_a_user_without_a_picture_gets_a_404(): void
    {
        $this->actingAs($this->makeUser())->get(route('avatars.show', $this->makeUser()))->assertNotFound();
    }
}
